<?php
declare(strict_types=1);

namespace Regnskab;

use Regnskab\Sikkerhed\Adgang;

/** Serverrenderede sider. Al tekst escapes med e(). */
final class Visning
{
    public function __construct(private string $skabeloner)
    {
    }

    /** @param array<string,mixed> $data */
    public function side(string $skabelon, array $data, ?array $bruger = null, string $titel = ''): string
    {
        $indhold = $this->del($skabelon, $data + ['bruger' => $bruger]);
        return $this->del('layout', ['indhold' => $indhold, 'bruger' => $bruger, 'titel' => $titel,
            'menu' => $bruger ? self::menu((string) $bruger['rolle']) : [], 'aktiv' => $data['aktiv'] ?? '',
            'csrf' => $bruger['csrf'] ?? '', 'besked' => $data['besked'] ?? null, 'fejl' => $data['fejl'] ?? null,
            'undertitel' => $data['undertitel'] ?? '', 'antal_notif' => $data['antal_notif'] ?? 0,
            'aarliste' => $data['aarliste'] ?? null, 'valgt_aar' => $data['valgt_aar'] ?? null]);
    }

    /** @param array<string,mixed> $data */
    public function del(string $skabelon, array $data): string
    {
        $sti = $this->skabeloner . '/' . $skabelon . '.php';
        if (!is_file($sti)) {
            throw new \RuntimeException("Skabelon mangler: $skabelon");
        }
        // Skabelonen køres i et eget scope, så dens variabler ikke kan kollidere med lokale variabler her
        $koer = static function (string $__skabelon, array $__data): void {
            extract($__data, EXTR_SKIP);
            require $__skabelon;
        };
        ob_start();
        try {
            $koer($sti, $data);
        } catch (\Throwable $t) {
            ob_end_clean();
            throw $t;
        }
        return (string) ob_get_clean();
    }

    /**
     * Menupunkter pr. rolle (§ 4). Kun funktioner, rollen har adgang til, og som er bygget.
     * @return list<array{0:string,1:string}>
     */
    public static function menu(string $rolle): array
    {
        $m = [
            'administrator' => [['Brugere', '/admin/brugere'], ['Adgangslog', '/admin/log']],
            'kasserer' => [['Overblik', '/kasserer'], ['Posteringer', '/posteringer'], ['Bilag', '/bilag'], ['Bankafstemning', '/bank'],
                ['Kontoplan', '/kontoplan'], ['Regnskabsår', '/regnskabsaar']],
            'formand' => [['Overblik', '/formand'], ['Posteringer', '/posteringer'], ['Bilag', '/bilag'], ['Bankafstemning', '/bank'],
                ['Kontoplan', '/kontoplan'], ['Godkendelser', '/godkendelser'], ['Brugere', '/brugere'], ['Adgangslog', '/admin/log']],
            'revisor' => [['Revisionsoverblik', '/revision'], ['Godkendelser', '/godkendelser']],
            'medlem' => [['Økonomisk overblik', '/medlem']],
        ];
        return $m[$rolle] ?? [];
    }
}

