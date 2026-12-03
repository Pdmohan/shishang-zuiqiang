<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * 投稿配图存储。
 *
 * 落盘规则：storage/uploads/YYYY/MM/<随机名>.jpg|png|webp
 * 对外地址：/uploads/YYYY/MM/<随机名>.<ext>
 *
 * 三件事必须做对，否则就是一个开放的上传洞：
 * 1) 类型判断只看 finfo 嗅探出的真实 MIME，不看扩展名和客户端给的类型；
 * 2) 再用 getimagesize 解一次，确认真的是图片且像素在合理范围（防解压炸弹）；
 * 3) 文件名一律重新生成，绝不使用用户上传时的原始名字（防路径穿越与覆盖）。
 */
final class UploadService
{
    /** 单文件上限，与 php.ini 的 upload_max_filesize 保持一致 */
    public const MAX_BYTES = 8 * 1024 * 1024;

    /** 允许的类型 => 落盘扩展名 */
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** 原图最长边上限，超过直接拒绝 */
    private const MAX_EDGE = 6000;

    /** 存入的主图最长边 */
    private const MAIN_EDGE = 1600;

    /** 缩略图最长边 */
    private const THUMB_EDGE = 480;

    private string $root;

    public function __construct(?string $storageDirectory = null)
    {
        $root = $storageDirectory ?? dirname(__DIR__, 2) . '/storage';
        $this->root = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . 'uploads';
    }

    /**
     * 保存一个上传文件，返回主图与缩略图信息。
     *
     * @param array<string, mixed> $file 单个 $_FILES 条目
     * @return array{url: string, thumb: string, width: int, height: int, bytes: int}
     */
    public function store(array $file): array
    {
        $this->assertUploadOk($file);

        $tmp = (string) $file['tmp_name'];
        $bytes = (int) $file['size'];

        if ($bytes <= 0 || $bytes > self::MAX_BYTES) {
            throw new RuntimeException('图片大小需在 8MB 以内。');
        }

        $mime = $this->detectMime($tmp);
        if (!isset(self::ALLOWED[$mime])) {
            throw new RuntimeException('只支持 JPG、PNG、WebP 格式的图片。');
        }

        $info = @getimagesize($tmp);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw new RuntimeException('这个文件不是有效的图片。');
        }

        [$srcWidth, $srcHeight] = $info;
        if ($srcWidth > self::MAX_EDGE || $srcHeight > self::MAX_EDGE) {
            throw new RuntimeException('图片尺寸过大，最长边请控制在 6000 像素以内。');
        }

        // 像素总量兜底：6000×6000 的图解码后约 137MB，超出 256M 内存限制会有风险
        if ($srcWidth * $srcHeight > 24_000_000) {
            throw new RuntimeException('图片像素过高，请压缩后再上传。');
        }

        $source = $this->createImage($tmp, $mime);
        if ($source === null) {
            throw new RuntimeException('图片解析失败，请换一张试试。');
        }

        $source = $this->applyExifOrientation($source, $tmp, $mime);
        $source = $this->flatten($source);

        $relative = gmdate('Y/m');
        $directory = $this->root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            imagedestroy($source);
            throw new RuntimeException('图片保存失败，请稍后再试。');
        }

        $ext = self::ALLOWED[$mime];
        $name = bin2hex(random_bytes(16));
        $mainName = $name . '.' . $ext;
        $thumbName = $name . '-thumb.' . $ext;

        $mainWidth = min($srcWidth, self::MAIN_EDGE);
        $mainHeight = (int) max(1, round($srcHeight * ($mainWidth / $srcWidth)));
        $main = $this->resize($source, $mainWidth, $mainHeight);

        $thumbWidth = min($srcWidth, self::THUMB_EDGE);
        $thumbHeight = (int) max(1, round($srcHeight * ($thumbWidth / $srcWidth)));
        $thumb = $this->resize($source, $thumbWidth, $thumbHeight);

        $ok = $this->write($main, $directory . DIRECTORY_SEPARATOR . $mainName, $mime)
            && $this->write($thumb, $directory . DIRECTORY_SEPARATOR . $thumbName, $mime);

        imagedestroy($main);
        imagedestroy($thumb);
        imagedestroy($source);

        if (!$ok) {
            @unlink($directory . DIRECTORY_SEPARATOR . $mainName);
            @unlink($directory . DIRECTORY_SEPARATOR . $thumbName);
            throw new RuntimeException('图片保存失败，请稍后再试。');
        }

        $base = '/uploads/' . $relative . '/';

        return [
            'url' => $base . $mainName,
            'thumb' => $base . $thumbName,
            'width' => $mainWidth,
            'height' => $mainHeight,
            'bytes' => (int) @filesize($directory . DIRECTORY_SEPARATOR . $mainName),
        ];
    }

    /**
     * 把 /uploads/... 的公开地址还原成磁盘路径，做前缀校验防止 ../ 穿越。
     * 找不到或越界一律返回 null。
     */
    public function locate(string $publicPath): ?string
    {
        if (!str_starts_with($publicPath, '/uploads/')) {
            return null;
        }

        $relative = substr($publicPath, strlen('/uploads/'));
        if ($relative === '' || str_contains($relative, '..') || str_contains($relative, "\0")) {
            return null;
        }

        $target = realpath($this->root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
        $base = realpath($this->root);

        if ($target === false || $base === false || !str_starts_with($target, $base)) {
            return null;
        }

        return is_file($target) ? $target : null;
    }

    /**
     * 删除一张图及其缩略图；地址不合法时什么都不做。
     */
    public function remove(?string $publicPath): void
    {
        if ($publicPath === null || $publicPath === '') {
            return;
        }

        $main = $this->locate($publicPath);
        if ($main === null) {
            return;
        }

        $dot = strrpos($main, '.');
        if ($dot !== false) {
            @unlink(substr($main, 0, $dot) . '-thumb' . substr($main, $dot));
        }

        @unlink($main);
    }

    /**
     * 校验上传是否正常完成（PHP 的超限会体现在 error 码上）。
     *
     * @param array<string, mixed> $file
     */
    private function assertUploadOk(array $file): void
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_OK) {
            if (empty($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
                throw new RuntimeException('没有收到有效的图片。');
            }

            return;
        }

        throw match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => new RuntimeException('图片超过 8MB，请压缩后再上传。'),
            UPLOAD_ERR_PARTIAL => new RuntimeException('图片只上传了一半，请重试。'),
            UPLOAD_ERR_NO_FILE => new RuntimeException('请选择一张图片。'),
            default => new RuntimeException('图片上传失败，请重试。'),
        };
    }

    private function detectMime(string $path): string
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $path);
                finfo_close($finfo);
                if (is_string($mime)) {
                    return strtolower($mime);
                }
            }
        }

        return '';
    }

    /** @return \GdImage|null */
    private function createImage(string $path, string $mime)
    {
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default => null,
        };

        return $image instanceof \GdImage ? $image : null;
    }

    /**
     * 手机拍的照片常带 EXIF 方向标记，不按它旋转会出现「图躺倒」。
     *
     * @param \GdImage $image
     * @return \GdImage
     */
    private function applyExifOrientation($image, string $path, string $mime)
    {
        if ($mime !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated instanceof \GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    /**
     * PNG/WebP 的透明区域转成白底，避免存成 JPEG 时变成黑块。
     *
     * @param \GdImage $image
     * @return \GdImage
     */
    private function flatten($image)
    {
        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
        if ($canvas === false) {
            return $image;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, imagesx($canvas), imagesy($canvas), $white);
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imagedestroy($image);

        return $canvas;
    }

    /**
     * @param \GdImage $image
     * @return \GdImage
     */
    private function resize($image, int $width, int $height)
    {
        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            return $image;
        }

        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $canvas;
    }

    /**
     * @param \GdImage $image
     */
    private function write($image, string $path, string $mime): bool
    {
        return match ($mime) {
            'image/jpeg' => @imagejpeg($image, $path, 85),
            'image/png' => @imagepng($image, $path, 6),
            'image/webp' => @imagewebp($image, $path, 85),
            default => false,
        };
    }
}
