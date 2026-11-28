<?php
declare(strict_types=1);

namespace Regnskab\Sikkerhed;

use Regnskab\Config;
use Regnskab\Db;
use Regnskab\Ur;

/** Begrænsning af gentagne loginforsøg (§ 24) pr. e-mail og pr. IP-præfiks. */
final class Loginvagt
{
    public function __construct(private Db $db, private Config $cfg)
    {
    }

    /** @return list<string> */
    private function noegler(string $email, string $ip): array
    {
        // IPv4: /24, IPv6: /64 – så et helt hjemmenetværk ikke kan rotere adresser
        $praefiks = str_contains($ip, ':') ? implode(':', array_slice(explode(':', $ip), 0, 4)) : implode('.', array_slice(explode('.', $ip), 0, 3));
        return ['e:' . hash('sha256', mb_strtolower($email)), 'i:' . hash('sha256', $praefiks)];
    }

    public function erSpaerret(string $email, string $ip): bool
    {
        $fra = Ur::iso(Ur::nu() - 60 * (int) $this->cfg->get('login_vindue_min'));
        $max = (int) $this->cfg->get('login_max_forsoeg');
        [$e, $i] = $this->noegler($email, $ip);
        $fejlEmail = (int) $this->db->vaerdi('SELECT COUNT(*) FROM loginforsoeg WHERE noegle = ? AND succes = 0 AND tid >= ?', [$e, $fra]);
        $fejlIp = (int) $this->db->vaerdi('SELECT COUNT(*) FROM loginforsoeg WHERE noegle = ? AND succes = 0 AND tid >= ?', [$i, $fra]);
        return $fejlEmail >= $max || $fejlIp >= $max * 4;
    }

    public function registrer(string $email, string $ip, bool $succes): void
    {
        foreach ($this->noegler($email, $ip) as $n) {
            $this->db->indsaet('loginforsoeg', ['noegle' => $n, 'tid' => Ur::iso(), 'succes' => $succes ? 1 : 0]);
        }
        if ($succes) {
            // En vellykket login nulstiller tælleren for e-mailen
            [$e] = $this->noegler($email, $ip);
            $this->db->koer('DELETE FROM loginforsoeg WHERE noegle = ? AND succes = 0', [$e]);
        }
    }
}
