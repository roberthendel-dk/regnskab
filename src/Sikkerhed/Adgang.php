<?php
declare(strict_types=1);

namespace Regnskab\Sikkerhed;

/**
 * Rettighedsmatrixen i kode (docs/02-rettighedsmatrix.md). Fastlåst: kan ikke ændres fra brugerfladen,
 * så ingen – heller ikke administratoren – kan give sig selv adgang til flere moduler.
 */
final class Adgang
{
    public const ROLLER = ['administrator', 'kasserer', 'formand', 'revisor', 'medlem'];
    public const FOELSOMME = ['administrator', 'kasserer', 'formand', 'revisor'];

    /** Rolle-kombinationer, som serveren afviser for samme person (§ 3.6). */
    public const ULOVLIGE_KOMBINATIONER = [
        ['kasserer', 'revisor'], ['formand', 'revisor'], ['administrator', 'kasserer'], ['administrator', 'revisor'],
    ];

    /** @var array<string,list<string>> rettighed => roller */
    public const MATRIX = [
        // Fælles
        'konto.egen' => ['administrator', 'kasserer', 'formand', 'revisor', 'medlem'],
        // Regnskab (etape 2+)
        'regnskab.laes' => ['kasserer', 'formand', 'revisor'],
        'regnskab.skriv' => ['kasserer'],
        'regnskab.indstillinger' => ['kasserer'],
        'regnskab.formandsflade' => ['formand'],
        // Revision (etape 4)
        'revision.modul' => ['revisor'],
        'revision.henvendelser.svar' => ['kasserer'],
        // Medlemsvisning (etape 5)
        'medlem.portal' => ['medlem'],
        'medlemsvisning.preview' => ['kasserer', 'formand'],
        'medlemsvisning.offentliggoer' => ['kasserer'],
        // Brugeradministration
        'admin.brugere' => ['administrator'],
        'admin.inviter' => ['administrator'],
        'admin.teknik' => ['administrator'],
        'admin.log' => ['administrator', 'formand'],
        'brugere.oversigt' => ['administrator', 'formand'],
        'brugere.deaktiver' => ['administrator', 'formand'],
        'anmodninger.behandl' => ['formand', 'revisor'],
    ];

    public static function kan(?string $rolle, string $rettighed): bool
    {
        if ($rolle === null) {
            return false;
        }
        if (!isset(self::MATRIX[$rettighed])) {
            throw new \LogicException("Ukendt rettighed: $rettighed");
        }
        return in_array($rolle, self::MATRIX[$rettighed], true);
    }

    public static function erFoelsom(string $rolle): bool
    {
        return in_array($rolle, self::FOELSOMME, true);
    }

    /**
     * Hvem må godkende en anmodning om at tildele/fjerne en rolle?
     * Formanden godkender alt, undtagen ændringer af selve formandsrollen, som en revisor godkender.
     */
    public static function godkenderRolle(string $maalRolle): string
    {
        return $maalRolle === 'formand' ? 'revisor' : 'formand';
    }

    /** Startside efter login. */
    public static function forside(string $rolle): string
    {
        return match ($rolle) {
            'administrator' => '/admin/brugere',
            'kasserer' => '/kasserer',
            'formand' => '/formand',
            'revisor' => '/revision',
            'medlem' => '/medlem',
        };
    }
}
