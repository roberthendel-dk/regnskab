<?php
declare(strict_types=1);

namespace Regnskab\Domaene;

use Regnskab\Aendringslog;
use Regnskab\Config;
use Regnskab\Db;
use Regnskab\Fejl;
use Regnskab\IkkeFundet;
use Regnskab\Ur;

/**
 * Digitalt bilagsarkiv (§ 7). Originalfilerne gemmes uændret i en privat mappe uden for webroden
 * og udleveres kun gennem applikationen efter rettighedstjek. Filtypen kontrolleres ud fra indholdet.
 */
final class Bilagsarkiv
{
    public const MAKS_BYTES = 20 * 1024 * 1024;
    /** Tilladte typer, bestemt ud fra filens indhold (ikke filendelsen) */
    public const TYPER = ['application/pdf' => 'PDF', 'image/jpeg' => 'JPG', 'image/png' => 'PNG', 'image/heic' => 'HEIC', 'image/heif' => 'HEIC'];
    public const DOKUMENTTYPER = ['kvittering' => 'Kvittering', 'faktura' => 'Faktura', 'kontoudtog' => 'Kontoudtog', 'kontrakt' => 'Kontrakt', 'referat' => 'Referat', 'andet' => 'Andet'];

    public function __construct(private Db $db, private Aendringslog $log, private Config $cfg)
    {
    }

    /**
     * Gem en uploadet fil. Kun filer modtaget via HTTP-upload accepteres (undtagen i testmiljøet).
     * @param array{navn:string,sti:string,stoerrelse:int,fejl:int} $fil
     * @return string bilag-id
     */
    public function gem(array $bruger, array $fil, string $dokumenttype = 'kvittering', string $beskrivelse = '', ?int $beloeb = null): string
    {
        if ($fil['fejl'] === UPLOAD_ERR_INI_SIZE || $fil['fejl'] === UPLOAD_ERR_FORM_SIZE) {
            throw new Fejl("{$fil['navn']}: Filen er for stor (højst 20 MB).");
        }
        if ($fil['fejl'] !== UPLOAD_ERR_OK) {
            throw new Fejl("{$fil['navn']}: Filen blev ikke modtaget korrekt. Prøv igen.");
        }
        if (!is_uploaded_file($fil['sti']) && $this->cfg->get('miljoe') !== 'test') {
            throw new Fejl('Ugyldig fil.');
        }
        $stoerrelse = (int) filesize($fil['sti']);
        if ($stoerrelse === 0) {
            throw new Fejl("{$fil['navn']}: Filen er tom.");
        }
        if ($stoerrelse > self::MAKS_BYTES) {
            throw new Fejl("{$fil['navn']}: Filen er for stor (højst 20 MB).");
        }
        $mime = $this->filtype($fil['sti']);
        if ($mime === null) {
            throw new Fejl("{$fil['navn']}: Filtypen er ikke tilladt. Brug PDF, JPG, PNG eller HEIC.");
        }
        if (!isset(self::DOKUMENTTYPER[$dokumenttype])) {
            $dokumenttype = 'andet';
        }
        $id = Db::uuid();
        $noegle = 'bilag/' . gmdate('Y/m', Ur::nu()) . '/' . $id;
        $maal = $this->sti($noegle);
        if (!is_dir(dirname($maal)) && !mkdir(dirname($maal), 0700, true) && !is_dir(dirname($maal))) {
            throw new \RuntimeException('Kunne ikke oprette bilagsmappe');
        }
        $sha = hash_file('sha256', $fil['sti']);
        if (!(is_uploaded_file($fil['sti']) ? move_uploaded_file($fil['sti'], $maal) : copy($fil['sti'], $maal))) {
            throw new \RuntimeException('Kunne ikke gemme bilag');
        }
        @chmod($maal, 0600);
        $filnavn = mb_substr(preg_replace('/[^\p{L}\p{N} ._\-()]/u', '_', basename($fil['navn'])) ?: 'bilag', 0, 150);
        try {
            $this->db->transaktion(function () use ($id, $noegle, $filnavn, $mime, $stoerrelse, $sha, $dokumenttype, $beskrivelse, $beloeb, $bruger) {
                $this->db->indsaet('bilag', ['id' => $id, 'fil_noegle' => $noegle, 'filnavn' => $filnavn, 'mimetype' => $mime === 'image/heif' ? 'image/heic' : $mime,
                    'stoerrelse_bytes' => $stoerrelse, 'sha256' => $sha, 'dokumenttype' => $dokumenttype, 'beskrivelse' => trim($beskrivelse) ?: null,
                    'beloeb_oere' => $beloeb, 'status' => 'afventer', 'uploadet_tid' => Ur::iso(), 'uploadet_af' => $bruger['id']]);
                $this->log->skriv('regnskab', 'bilag.uploadet', 'bilag', $id, $bruger['id'], null, ['filnavn' => $filnavn, 'sha256' => $sha, 'type' => $dokumenttype]);
            });
        } catch (\Throwable $t) {
            @unlink($maal);
            throw $t;
        }
        return $id;
    }

    /** Filtype ud fra indholdet (magic bytes). */
    public function filtype(string $sti): ?string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($sti) ?: '';
        if (isset(self::TYPER[$mime])) {
            return $mime;
        }
        // Ældre libmagic kender ikke HEIC: genkend 'ftyp' + heic/heix/mif1-varianter
        $hoved = (string) file_get_contents($sti, false, null, 0, 16);
        if (substr($hoved, 4, 4) === 'ftyp' && in_array(substr($hoved, 8, 4), ['heic', 'heix', 'heim', 'heis', 'mif1', 'msf1'], true)) {
            return 'image/heic';
        }
        return null;
    }

    /** @return array<string,mixed> */
    public function hent(string $id): array
    {
        return $this->db->en('SELECT b.*, u.navn AS uploadet_af_navn FROM bilag b JOIN brugere u ON u.id = b.uploadet_af WHERE b.id = ?', [$id]) ?? throw new IkkeFundet();
    }

    /** Absolut sti til filen. Kontrollerer, at den ikke er ændret siden upload. */
    public function filsti(array $bilag): string
    {
        $sti = $this->sti((string) $bilag['fil_noegle']);
        if (!is_file($sti)) {
            throw new IkkeFundet();
        }
        if (!hash_equals((string) $bilag['sha256'], (string) hash_file('sha256', $sti))) {
            $this->log->skriv('teknik', 'sikkerhed.bilag_aendret', 'bilag', (string) $bilag['id'], null);
            throw new \RuntimeException('Bilagsfilen er ændret siden upload. Hændelsen er logget.');
        }
        return $sti;
    }

    /** @return list<array<string,mixed>> */
    public function bakke(): array
    {
        return $this->db->alle("SELECT b.*, u.navn AS uploadet_af_navn,
                (SELECT p.id FROM bilagsrelationer r JOIN posteringer p ON p.id = r.postering_id WHERE r.bilag_id = b.id AND r.fjernet_tid IS NULL LIMIT 1) AS postering_id
            FROM bilag b JOIN brugere u ON u.id = b.uploadet_af
            WHERE b.status IN ('afventer','tilknyttet_kladde') AND b.dokumenttype <> 'kontoudtog' AND b.original_bilag_id IS NULL
            ORDER BY b.uploadet_tid DESC");
    }

    /** @return list<array<string,mixed>> */
    public function arkiv(string $aarId, string $soeg = '', string $type = ''): array
    {
        $p = [$aarId];
        $ekstra = '';
        if ($soeg !== '') {
            $ekstra .= " AND (LOWER(b.filnavn) LIKE ? OR LOWER(COALESCE(b.beskrivelse,'')) LIKE ? OR LOWER(p.beskrivelse) LIKE ? OR CAST(p.bilagsnummer AS CHAR) = ?)";
            $s = '%' . mb_strtolower($soeg) . '%';
            array_push($p, $s, $s, $s, $soeg);
        }
        if ($type !== '' && isset(self::DOKUMENTTYPER[$type])) {
            $ekstra .= ' AND b.dokumenttype = ?';
            $p[] = $type;
        }
        return $this->db->alle("SELECT b.*, p.id AS postering_id, p.bilagsnummer, p.dato, p.beskrivelse AS postering_beskrivelse,
                (SELECT SUM(l.debet_oere) FROM posteringslinjer l WHERE l.postering_id = p.id) AS beloeb,
                (SELECT COUNT(*) FROM bilagsrelationer r2 WHERE r2.bilag_id = b.id AND r2.fjernet_tid IS NOT NULL) AS fjernede
            FROM bilag b JOIN bilagsrelationer r ON r.bilag_id = b.id AND r.fjernet_tid IS NULL
            JOIN posteringer p ON p.id = r.postering_id
            WHERE p.status = 'bogfoert' AND p.regnskabsaar_id = ? $ekstra
            ORDER BY p.bilagsnummer DESC", $p);
    }

    /** @return list<array<string,mixed>> bilag tilknyttet en postering (aktive og fjernede) */
    public function forPostering(string $posteringId): array
    {
        return $this->db->alle('SELECT b.*, r.tilknyttet_tid, r.fjernet_tid, r.fjernet_begrundelse FROM bilagsrelationer r JOIN bilag b ON b.id = r.bilag_id
            WHERE r.postering_id = ? ORDER BY r.fjernet_tid IS NOT NULL, r.tilknyttet_tid', [$posteringId]);
    }

    /** Slet et bilag, der endnu ikke er knyttet til noget. */
    public function slet(array $bruger, string $id): void
    {
        $b = $this->hent($id);
        if ($b['status'] !== 'afventer' || (int) $this->db->vaerdi('SELECT COUNT(*) FROM bilagsrelationer WHERE bilag_id = ?', [$id]) > 0) {
            throw new Fejl('Bilaget er knyttet til en postering og kan ikke slettes.');
        }
        if ((int) $this->db->vaerdi('SELECT COUNT(*) FROM bankimporter WHERE kildefil_bilag_id = ?', [$id]) > 0) {
            throw new Fejl('Kontoudtoget er brugt til en bankimport og bevares som dokumentation.');
        }
        $this->db->transaktion(function () use ($b, $bruger) {
            $this->db->koer('DELETE FROM bilag WHERE id = ?', [$b['id']]);
            $this->log->skriv('regnskab', 'bilag.slettet', 'bilag', $b['id'], $bruger['id'], ['filnavn' => $b['filnavn'], 'sha256' => $b['sha256']]);
        });
        @unlink($this->sti((string) $b['fil_noegle']));
    }

    private function sti(string $noegle): string
    {
        if (str_contains($noegle, '..')) {
            throw new IkkeFundet();
        }
        return rtrim((string) $this->cfg->get('privat_mappe'), '/') . '/' . $noegle;
    }
}
