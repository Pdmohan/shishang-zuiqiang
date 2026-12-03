<?php

declare(strict_types=1);

namespace App\Support;

/**
 * 文本长度按「字符」而非「字节」计算。
 *
 * 中文在 UTF-8 里占 3 字节，用 strlen() 会把「8 个汉字」算成 24，
 * 导致长度校验误判。这里优先用 mbstring，缺扩展时退回字节特征统计。
 */
final class Text
{
    public static function length(string $value): int
    {
        if ($value === '') {
            return 0;
        }

        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        if (function_exists('iconv_strlen')) {
            $length = iconv_strlen($value, 'UTF-8');

            if ($length !== false) {
                return $length;
            }
        }

        // 兜底：统计非续接字节（UTF-8 续接字节形如 10xxxxxx）
        $length = 0;
        $bytes = strlen($value);

        for ($index = 0; $index < $bytes; $index++) {
            if ((ord($value[$index]) & 0xC0) !== 0x80) {
                $length++;
            }
        }

        return $length;
    }
}
