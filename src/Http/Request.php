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
        /** @var array<string,mixed> $_FILES-format */
        public readonly array $filer = [],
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
            $_FILES,
        );
    }

    public function felt(string $navn, string $standard = ''): string
    {
        $v = $this->post[$navn] ?? $standard;
        return is_string($v) ? trim($v) : $standard;
    }

    /**
     * Uploadede filer for et felt (understøtter name="filer[]"). Kun filer, PHP selv har modtaget.
     * @return list<array{navn:string,sti:string,stoerrelse:int,fejl:int}>
     */
    public function uploads(string $felt): array
    {
        $f = $this->filer[$felt] ?? null;
        if (!is_array($f) || !isset($f['tmp_name'])) {
            return [];
        }
        $ud = [];
        foreach ((array) $f['tmp_name'] as $i => $tmp) {
            $ud[] = ['navn' => (string) ((array) $f['name'])[$i], 'sti' => (string) $tmp,
                'stoerrelse' => (int) ((array) $f['size'])[$i], 'fejl' => (int) ((array) $f['error'])[$i]];
        }
        return $ud;
    }

    /** @return list<string> */
    public function liste(string $navn): array
    {
        $v = $this->post[$navn] ?? [];
        return array_values(array_filter(array_map('strval', is_array($v) ? $v : [$v]), static fn ($x) => $x !== ''));
    }

    public function header(string $navn): ?string
    {
        return $this->headers[strtolower($navn)] ?? null;
    }
}
