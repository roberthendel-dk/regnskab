<?php
declare(strict_types=1);

namespace Regnskab\Kontrol;

use Regnskab\App;
use Regnskab\Domaene\Beloeb;
use Regnskab\Fejl;
use Regnskab\Http\Request;
use Regnskab\Http\Response;
use Regnskab\Sikkerhed\Adgang;

/** Fælles hjælpere for kontrollerne. Rettigheder er allerede tjekket af App, før en metode kaldes. */
abstract class Grund
{
    public function __construct(protected App $app)
    {
    }

    /** Side med årsvælger. Et nyt årsvalg (?aar=) huskes i en cookie. */
    protected function side(Request $req, array $b, string $skabelon, array $data, string $titel, int $status = 200): Response
    {
        $aar = $data['valgt_aar'] ?? $this->app->valgtAar($req);
        $data += ['aarliste' => $this->app->aar->alle(), 'valgt_aar' => $aar, 'besked' => App::besked($req),
            'kan_skrive' => Adgang::kan((string) $b['rolle'], 'regnskab.skriv')];
        $res = $this->app->side($skabelon, $data, $b, $titel, $status);
        if (is_string($req->query['aar'] ?? null) && $aar) {
            $res->cookie('regnskab_aar', (string) $aar['id'], 0, $this->app->sessioner->sikker($req->https));
        }
        return $res;
    }

    /** @return array<string,mixed> */
    protected function kraevAar(Request $req): array
    {
        return $this->app->valgtAar($req) ?? throw new Fejl('Opret først et regnskabsår under "Regnskabsår".');
    }

    protected function oere(Request $req, string $felt): int
    {
        return Beloeb::tilOere($req->felt($felt));
    }

    protected function tilbage(string $til, string $besked): Response
    {
        return $this->app->medBesked($til, $besked);
    }

    protected function fejl(string $til, Fejl $f): Response
    {
        return $this->app->medBesked($til, 'Fejl: ' . $f->getMessage());
    }
}
