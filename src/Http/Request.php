<?php
declare(strict_types=1);

namespace Regnskab\Http;

final class Request
{
    /** @var array<string,string> */
    public array $params = [];

    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed> $post
     * @param array<string,string> $cookies
     * @param array<string,string> $headers  (små bogstaver)
     */
    public function __construct(
        public readonly string $metode,
        public readonly string $sti,
        public readonly array $query = [],
        public readonly array $post = [],
        public readonly array $cookies = [],
        public readonly array $headers = [],
        public readonly string $ip = '127.0.0.1',
        public readonly bool $https = false,
    ) {
    }

    public static function fraGlobals(): self
    {
        $sti = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $headers = [];
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($k, 5)))] = (string) $v;
            }
        }
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            rtrim($sti, '/') ?: '/',
            $_GET,
            $_POST,
            array_map('strval', $_COOKIE),
            $headers,
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        );
    }

    public function felt(string $navn, string $standard = ''): string
    {
        $v = $this->post[$navn] ?? $standard;
        return is_string($v) ? trim($v) : $standard;
    }

    public function header(string $navn): ?string
    {
        return $this->headers[strtolower($navn)] ?? null;
    }
}
