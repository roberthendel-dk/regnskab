<?php
declare(strict_types=1);

namespace Regnskab\Http;

final class Response
{
    /** @var array<string,string> */
    public array $headers = [];
    /** @var list<string> */
    public array $cookies = [];

    public function __construct(public int $status = 200, public string $krop = '')
    {
        $this->headers['Content-Type'] = 'text/html; charset=utf-8';
    }

    public static function html(string $krop, int $status = 200): self
    {
        return new self($status, $krop);
    }

    public static function videre(string $til): self
    {
        $r = new self(303);
        $r->headers['Location'] = $til;
        return $r;
    }

    public function cookie(string $navn, string $vaerdi, int $udloeber, bool $sikker): self
    {
        $dele = [rawurlencode($navn) . '=' . rawurlencode($vaerdi), 'Path=/', 'HttpOnly', 'SameSite=Strict'];
        if ($udloeber > 0) {
            $dele[] = 'Expires=' . gmdate('D, d M Y H:i:s \G\M\T', $udloeber);
        } elseif ($udloeber < 0) {
            $dele[] = 'Max-Age=0';
        }
        if ($sikker) {
            $dele[] = 'Secure';
        }
        $this->cookies[] = implode('; ', $dele);
        return $this;
    }

    /** Sikkerhedsheadere på alle svar (§ 24). */
    public function sikkerhedsheadere(bool $https): void
    {
        $this->headers += [
            'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(self), geolocation=(), microphone=()',
            'Cache-Control' => 'no-store',
        ];
        if ($https) {
            $this->headers['Strict-Transport-Security'] = 'max-age=31536000';
        }
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $k => $v) {
            header("$k: $v");
        }
        foreach ($this->cookies as $c) {
            header('Set-Cookie: ' . $c, false);
        }
        echo $this->krop;
    }
}
