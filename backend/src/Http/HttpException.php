<?php

declare(strict_types=1);

namespace App\Http;

use RuntimeException;

/**
 * 可以直接转成 JSON 响应的业务异常。
 *
 * 与原来的 JsonApi::send() 不同：这里只抛异常，不 echo、不 exit，
 * 由 JsonErrorMiddleware 统一转成响应。控制器因此可以正常 return。
 */
final class HttpException extends RuntimeException
{
    /** @param array<string, mixed> $extra */
    public function __construct(
        private readonly int $status,
        string $message,
        private readonly array $extra = [],
        private readonly array $headers = [],
    ) {
        parent::__construct($message);
    }

    public static function badRequest(string $message): self
    {
        return new self(400, $message);
    }

    public static function unauthorized(string $message): self
    {
        return new self(401, $message);
    }

    public static function forbidden(string $message, array $extra = []): self
    {
        return new self(403, $message, $extra);
    }

    public static function notFound(string $message = '没有找到对应的内容。'): self
    {
        return new self(404, $message);
    }

    public static function conflict(string $message, array $extra = []): self
    {
        return new self(409, $message, $extra);
    }

    public static function unprocessable(string $message, array $extra = []): self
    {
        return new self(422, $message, $extra);
    }

    /**
     * @param array<string, mixed> $extra
     * @param array<string, string> $headers
     */
    public static function tooManyRequests(string $message, array $extra = [], array $headers = []): self
    {
        return new self(429, $message, $extra, $headers);
    }

    public function status(): int
    {
        return $this->status;
    }

    /** @return array<string, mixed> */
    public function extra(): array
    {
        return $this->extra;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }
}
