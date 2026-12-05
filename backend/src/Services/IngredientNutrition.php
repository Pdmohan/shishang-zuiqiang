<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * UApi 食材营养详情代理。
 *
 * UApi 的匿名额度按调用方 IP 计算，而且浏览器直连没有 CORS 头，
 * 所以统一由后端请求，并把成功结果缓存 7 天。
 */
final class IngredientNutrition
{
    private readonly string $cacheDirectory;
    private readonly string $baseUrl;
    private readonly int $ttl;

    public function __construct(
        ?string $cacheDirectory = null,
        ?string $baseUrl = null,
        ?int $ttl = null,
    ) {
        $this->cacheDirectory = $cacheDirectory ?? dirname(__DIR__, 2) . '/storage/cache/nutrition';
        $this->baseUrl = $baseUrl ?? 'https://uapis.cn/api/v1/food/ingredient/detail';
        $this->ttl = $ttl ?? 604800;
    }

    /**
     * @return array<string, mixed>
     */
    public function lookup(string $name, string $code = ''): array
    {
        $name = trim($name);
        $code = trim($code);

        if ($name === '' && $code === '') {
            throw new RuntimeException('请提供食材名称或编码。');
        }

        $key = sha1($code !== '' ? 'code:' . $code : 'name:' . $name);
        $cached = $this->readCache($key);

        if ($cached !== null) {
            return $cached + ['cached' => true];
        }

        $query = $code !== '' ? ['code' => $code] : ['name' => $name];
        $url = $this->baseUrl . '?' . http_build_query($query);
        [$status, $body] = $this->request($url);
        $payload = json_decode($body, true);

        if ($status === 429) {
            throw new RuntimeException('营养服务调用过于频繁，请稍后再试。');
        }

        if ($status < 200 || $status >= 300 || !is_array($payload)) {
            $message = is_array($payload) && is_string($payload['message'] ?? null)
                ? $payload['message']
                : '营养服务暂时不可用。';
            throw new RuntimeException($message);
        }

        $normalized = $this->normalize($payload);
        $this->writeCache($key, $normalized);

        return $normalized + ['cached' => false];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function normalize(array $payload): array
    {
        return [
            'code' => (string) ($payload['code'] ?? ''),
            'name' => (string) ($payload['name'] ?? ''),
            'calories' => $this->number($payload['calory'] ?? null),
            'kilojoules' => $this->number($payload['calory_kj'] ?? null),
            'servingWeight' => $this->number($payload['weight'] ?? null),
            'healthLight' => (int) ($payload['health_light'] ?? 0),
            'isLiquid' => (bool) ($payload['is_liquid'] ?? false),
            'protein' => $this->number($payload['protein'] ?? null),
            'fat' => $this->number($payload['fat'] ?? null),
            'fiber' => $this->number($payload['fiber_dietary'] ?? null),
            'carbohydrate' => $this->number($payload['carbohydrate'] ?? null),
            'sodium' => $this->number($payload['natrium'] ?? null),
        ];
    }

    private function number(mixed $value): float
    {
        return is_numeric($value) ? round((float) $value, 2) : 0.0;
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function request(string $url): array
    {
        if (function_exists('curl_init')) {
            $handle = curl_init($url);

            if ($handle === false) {
                throw new RuntimeException('无法初始化营养服务请求。');
            }

            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
                CURLOPT_USERAGENT => 'shishang-zuiqiang/1.0',
            ]);

            $body = curl_exec($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $error = curl_error($handle);
            curl_close($handle);

            if ($body === false || $error !== '') {
                throw new RuntimeException('营养服务连接失败：' . $error);
            }

            return [$status, (string) $body];
        }

        $context = stream_context_create([
            'http' => [
                'timeout' => 8,
                'header' => "Accept: application/json\r\nUser-Agent: shishang-zuiqiang/1.0\r\n",
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $context);

        if ($body === false) {
            throw new RuntimeException('营养服务连接失败。');
        }

        $status = 0;
        $headers = $http_response_header ?? [];

        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $match)) {
                $status = (int) $match[1];
            }
        }

        return [$status, $body];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readCache(string $key): ?array
    {
        $file = $this->cacheDirectory . '/' . $key . '.json';

        if (!is_file($file) || filemtime($file) < time() - $this->ttl) {
            return null;
        }

        $payload = json_decode((string) file_get_contents($file), true);

        return is_array($payload) ? $payload : null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function writeCache(string $key, array $payload): void
    {
        if (!is_dir($this->cacheDirectory) && !mkdir($this->cacheDirectory, 0700, true) && !is_dir($this->cacheDirectory)) {
            return;
        }

        @file_put_contents(
            $this->cacheDirectory . '/' . $key . '.json',
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX,
        );
    }
}
