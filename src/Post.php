<?php
declare(strict_types=1);

namespace Regnskab;

/**
 * Afsendelse af e-mail. På webhotellet bruges PHP mail() (webhotellets egen SMTP).
 * Under udvikling og test gemmes mails som filer i storage/mail, så intet sendes ved en fejl.
 */
final class Post
{
    /** @var list<array{til:string,emne:string,tekst:string}> sendte mails i denne proces (til tests) */
    public array $sendt = [];

    public function __construct(private Config $cfg)
    {
    }

    public function send(string $til, string $emne, string $tekst): bool
    {
        if (!filter_var($til, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $this->sendt[] = ['til' => $til, 'emne' => $emne, 'tekst' => $tekst];
        $fra = (string) $this->cfg->get('mail_fra');
        if ($this->cfg->get('mail_transport') === 'mail') {
            $headers = "From: $fra\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
            return mail($til, '=?UTF-8?B?' . base64_encode($emne) . '?=', $tekst, $headers);
        }
        $mappe = $this->cfg->get('privat_mappe') . '/mail';
        if (!is_dir($mappe)) {
            @mkdir($mappe, 0700, true);
        }
        if (is_dir($mappe)) {
            file_put_contents($mappe . '/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt', "Til: $til\nFra: $fra\nEmne: $emne\n\n$tekst\n");
        }
        return true;
    }
}
