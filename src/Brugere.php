<?php
declare(strict_types=1);

namespace Regnskab;

use Regnskab\Sikkerhed\Adgang;
use Regnskab\Sikkerhed\Adgangskode;
use Regnskab\Sikkerhed\Krypto;
use Regnskab\Sikkerhed\Sessioner;

/**
 * Brugere, roller, invitationer og uafhængig godkendelse af følsomme ændringer (§ 3.6, § 19).
 * Alle regler håndhæves her på serveren – ikke kun ved at skjule knapper.
 */
final class Brugere
{
    public function __construct(
        private Db $db,
        private Aendringslog $log,
        private Post $post,
        private Sessioner $sessioner,
        private Config $cfg,
    ) {
    }

    // ------------------------------------------------------------------ opslag

    /** @return array<string,mixed>|null */
    public function hent(string $id): ?array
    {
        return $this->db->en(
            'SELECT b.*, br.rolle_kode AS rolle FROM brugere b
             LEFT JOIN brugerroller br ON br.bruger_id = b.id AND br.gyldig_til IS NULL WHERE b.id = ?',
            [$id]
        );
    }

    /** @return array<string,mixed>|null */
    public function hentEmail(string $email): ?array
    {
        $id = $this->db->vaerdi('SELECT id FROM brugere WHERE LOWER(email) = LOWER(?)', [$email]);
        return $id === null ? null : $this->hent((string) $id);
    }

    /** @return list<array<string,mixed>> */
    public function oversigt(): array
    {
        return $this->db->alle(
            'SELECT b.id, b.navn, b.email, b.status, b.sidste_login_tid, b.oprettet_tid, b.mfa_aktiv,
                    br.rolle_kode AS rolle,
                    (SELECT r2.rolle_kode FROM brugerroller r2 WHERE r2.bruger_id = b.id ORDER BY r2.gyldig_fra DESC LIMIT 1) AS seneste_rolle
             FROM brugere b LEFT JOIN brugerroller br ON br.bruger_id = b.id AND br.gyldig_til IS NULL
             ORDER BY b.navn'
        );
    }

    /** @return list<array<string,mixed>> */
    public function aabneInvitationer(): array
    {
        return $this->db->alle("SELECT * FROM invitationer WHERE status IN ('afventer_godkendelse','sendt') ORDER BY oprettet_tid DESC");
    }

    /** @return list<array<string,mixed>> anmodninger, som denne bruger må behandle */
    public function anmodningerTil(array $bruger): array
    {
        $alle = $this->db->alle(
            "SELECT a.*, an.navn AS anmoder_navn, b.navn AS bruger_navn, b.email AS bruger_email
             FROM rolleanmodninger a JOIN brugere an ON an.id = a.anmodet_af LEFT JOIN brugere b ON b.id = a.bruger_id
             WHERE a.status = 'afventer' ORDER BY a.anmodet_tid"
        );
        return array_values(array_filter($alle, fn ($a) => $this->maaBehandle($bruger, $a) === null));
    }

    public function antalAktiveMedRolle(string $rolle): int
    {
        return (int) $this->db->vaerdi(
            "SELECT COUNT(*) FROM brugere b JOIN brugerroller br ON br.bruger_id = b.id AND br.gyldig_til IS NULL
             WHERE b.status = 'aktiv' AND br.rolle_kode = ?",
            [$rolle]
        );
    }

    // ------------------------------------------------------------------ opsætning

    /** Førstegangsopsætning fra kommandolinjen: kun når der ingen brugere findes. */
    public function opretFoersteAdministrator(string $navn, string $email, string $kode): string
    {
        return $this->db->transaktion(function () use ($navn, $email, $kode) {
            if ((int) $this->db->vaerdi('SELECT COUNT(*) FROM brugere') > 0) {
                throw new Fejl('Der findes allerede brugere. Nye brugere inviteres fra brugerfladen.');
            }
            $this->validerEmail($email);
            if (($f = Adgangskode::valider($kode, $email)) !== null) {
                throw new Fejl($f);
            }
            $id = Db::uuid();
            $this->db->indsaet('brugere', ['id' => $id, 'email' => $email, 'navn' => $navn, 'status' => 'aktiv',
                'pw_hash' => Adgangskode::hash($kode), 'oprettet_tid' => Ur::iso()]);
            $this->db->indsaet('brugerroller', ['id' => Db::uuid(), 'bruger_id' => $id, 'rolle_kode' => 'administrator',
                'gyldig_fra' => Ur::iso(), 'tildelt_af' => null]);
            $this->log->skriv('admin', 'opsaetning.foerste_administrator', 'bruger', $id, null, null, ['email' => $email]);
            return $id;
        });
    }

    // ------------------------------------------------------------------ invitationer

    /**
     * Administratoren inviterer en ny bruger. Følsomme roller sendes først, når formanden
     * (eller ved formandsrollen: en revisor) har godkendt.
     * @return array{status:string,link:?string}
     */
    public function inviter(array $udfoerer, string $navn, string $email, string $rolle, string $begrundelse): array
    {
        $this->kraev($udfoerer, 'admin.inviter');
        if (!in_array($rolle, Adgang::ROLLER, true)) {
            throw new Fejl('Ukendt rolle.');
        }
        $navn = trim($navn);
        if ($navn === '' || mb_strlen($navn) > 120) {
            throw new Fejl('Angiv brugerens navn.');
        }
        $this->validerEmail($email);
        if (strcasecmp($email, (string) $udfoerer['email']) === 0) {
            throw new Fejl('Du kan ikke invitere din egen e-mailadresse.');
        }
        if ($this->hentEmail($email) !== null) {
            throw new Fejl('Der findes allerede en bruger med den e-mail. Rolleskift sker via "Skift rolle".');
        }
        if ((int) $this->db->vaerdi("SELECT COUNT(*) FROM invitationer WHERE LOWER(email) = LOWER(?) AND status IN ('afventer_godkendelse','sendt')", [$email]) > 0) {
            throw new Fejl('Der er allerede en åben invitation til den e-mail.');
        }
        $foelsom = Adgang::erFoelsom($rolle);
        if ($foelsom && trim($begrundelse) === '') {
            throw new Fejl('Følsomme roller kræver en begrundelse, fx "Valgt på generalforsamlingen 14.03.2026".');
        }
        // Opstart: Den første formand kan ikke godkendes af en anden formand. Invitationen sendes,
        // men markeres tydeligt i loggen, og formanden ser ved første login, hvem der inviterede.
        $opstart = $rolle === 'formand' && $this->antalAktiveMedRolle('formand') === 0 && $this->antalAktiveMedRolle('revisor') === 0;

        return $this->db->transaktion(function () use ($udfoerer, $navn, $email, $rolle, $begrundelse, $foelsom, $opstart) {
            $invId = Db::uuid();
            $anmodningId = null;
            if ($foelsom && !$opstart) {
                $anmodningId = Db::uuid();
                $this->db->indsaet('rolleanmodninger', ['id' => $anmodningId, 'type' => 'tildel_rolle', 'bruger_id' => null,
                    'rolle_kode' => $rolle, 'ny_email' => $email, 'begrundelse' => trim($begrundelse),
                    'anmodet_af' => $udfoerer['id'], 'anmodet_tid' => Ur::iso(), 'status' => 'afventer']);
            }
            $this->db->indsaet('invitationer', ['id' => $invId, 'email' => $email, 'navn' => $navn, 'rolle_kode' => $rolle,
                'status' => $anmodningId ? 'afventer_godkendelse' : 'sendt', 'oprettet_af' => $udfoerer['id'],
                'oprettet_tid' => Ur::iso(), 'anmodning_id' => $anmodningId]);
            $this->log->skriv('admin', 'invitation.oprettet', 'invitation', $invId, $udfoerer['id'], null,
                ['email' => $email, 'rolle' => $rolle, 'opstart' => $opstart, 'kraever_godkendelse' => (bool) $anmodningId], $begrundelse ?: null);
            if ($anmodningId) {
                $this->notificerGodkendere($rolle, 'Rolletildeling afventer din godkendelse', '/godkendelser');
                return ['status' => 'afventer_godkendelse', 'link' => null];
            }
            return ['status' => 'sendt', 'link' => $this->sendInvitation($invId)];
        });
    }

    private function sendInvitation(string $invId): string
    {
        [$token, $hash] = Krypto::token();
        $this->db->koer("UPDATE invitationer SET token_hash = ?, udloeber_tid = ?, status = 'sendt' WHERE id = ?",
            [$hash, Ur::iso(Ur::nu() + 7 * 86400), $invId]);
        $inv = $this->db->en('SELECT * FROM invitationer WHERE id = ?', [$invId]);
        $link = rtrim((string) $this->cfg->get('app_url'), '/') . '/invitation/' . $token;
        $this->post->send((string) $inv['email'], 'Invitation til foreningens regnskabssystem',
            "Hej {$inv['navn']}\n\nDu er inviteret til foreningens regnskabssystem som " . self::rollenavn((string) $inv['rolle_kode']) .
            ".\n\nOpret din adgang her (linket virker i 7 dage):\n$link\n\nHvis du ikke forventede denne mail, kan du se bort fra den.\n");
        return $link;
    }

    /** @return array<string,mixed>|null gyldig invitation */
    public function invitationFraToken(string $token): ?array
    {
        $inv = $this->db->en("SELECT * FROM invitationer WHERE token_hash = ? AND status = 'sendt'", [Krypto::tokenHash($token)]);
        if ($inv === null || strtotime((string) $inv['udloeber_tid']) < Ur::nu()) {
            return null;
        }
        return $inv;
    }

    /** Den inviterede opretter sin adgang. @return string bruger-id */
    public function accepterInvitation(string $token, string $kode): string
    {
        $inv = $this->invitationFraToken($token);
        if ($inv === null) {
            throw new Fejl('Invitationen er ugyldig eller udløbet. Bed administratoren om en ny.');
        }
        if (($f = Adgangskode::valider($kode, (string) $inv['email'])) !== null) {
            throw new Fejl($f);
        }
        return $this->db->transaktion(function () use ($inv, $kode) {
            if ($this->hentEmail((string) $inv['email']) !== null) {
                throw new Fejl('Der findes allerede en bruger med den e-mail.');
            }
            $id = Db::uuid();
            $this->db->indsaet('brugere', ['id' => $id, 'email' => $inv['email'], 'navn' => $inv['navn'], 'status' => 'aktiv',
                'pw_hash' => Adgangskode::hash($kode), 'oprettet_tid' => Ur::iso()]);
            $this->db->indsaet('brugerroller', ['id' => Db::uuid(), 'bruger_id' => $id, 'rolle_kode' => $inv['rolle_kode'],
                'gyldig_fra' => Ur::iso(), 'tildelt_af' => $inv['oprettet_af'], 'anmodning_id' => $inv['anmodning_id']]);
            $this->db->koer("UPDATE invitationer SET status = 'brugt', brugt_tid = ? WHERE id = ?", [Ur::iso(), $inv['id']]);
            $this->log->skriv('admin', 'invitation.accepteret', 'bruger', $id, $id, null, ['rolle' => $inv['rolle_kode']]);
            return $id;
        });
    }

    public function annullerInvitation(array $udfoerer, string $invId): void
    {
        $this->kraev($udfoerer, 'admin.inviter');
        $inv = $this->db->en("SELECT * FROM invitationer WHERE id = ? AND status IN ('afventer_godkendelse','sendt')", [$invId]);
        if ($inv === null) {
            throw new IkkeFundet();
        }
        $this->db->transaktion(function () use ($udfoerer, $inv) {
            $this->db->koer("UPDATE invitationer SET status = 'annulleret' WHERE id = ?", [$inv['id']]);
            if ($inv['anmodning_id']) {
                $this->db->koer("UPDATE rolleanmodninger SET status = 'annulleret' WHERE id = ? AND status = 'afventer'", [$inv['anmodning_id']]);
            }
            $this->log->skriv('admin', 'invitation.annulleret', 'invitation', $inv['id'], $udfoerer['id']);
        });
    }

    // ------------------------------------------------------------------ anmodninger (four-eyes)

    /** Administratoren anmoder om rolleskift, e-mailændring, nulstilling af totrinslogin eller genaktivering. */
    public function anmod(array $udfoerer, string $type, string $brugerId, ?string $rolle, ?string $nyEmail, string $begrundelse): string
    {
        $this->kraev($udfoerer, 'admin.brugere');
        $maal = $this->hent($brugerId) ?? throw new IkkeFundet();
        if ($maal['id'] === $udfoerer['id']) {
            throw new Fejl('Du kan ikke ændre din egen konto via en anmodning.');
        }
        if (trim($begrundelse) === '') {
            throw new Fejl('Angiv en begrundelse.');
        }
        if (!in_array($type, ['tildel_rolle', 'aendr_email', 'nulstil_mfa'], true)) {
            throw new Fejl('Ukendt anmodning.');
        }
        if ($type === 'tildel_rolle' && !in_array($rolle, Adgang::ROLLER, true)) {
            throw new Fejl('Ukendt rolle.');
        }
        if ($type === 'aendr_email') {
            $this->validerEmail((string) $nyEmail);
            if (strcasecmp((string) $nyEmail, (string) $udfoerer['email']) === 0 || $this->hentEmail((string) $nyEmail) !== null) {
                throw new Fejl('Den e-mail kan ikke bruges.');
            }
        }
        // Hvilken rolle afgør godkenderen? Den nye rolle ved rolleskift, ellers brugerens nuværende/seneste rolle.
        $maalRolle = $type === 'tildel_rolle' ? (string) $rolle : (string) ($maal['rolle'] ?? $this->senesteRolle($brugerId));
        $id = Db::uuid();
        $this->db->transaktion(function () use ($id, $type, $brugerId, $rolle, $nyEmail, $begrundelse, $udfoerer, $maalRolle) {
            $this->db->indsaet('rolleanmodninger', ['id' => $id, 'type' => $type, 'bruger_id' => $brugerId, 'rolle_kode' => $type === 'tildel_rolle' ? $rolle : $maalRolle,
                'ny_email' => $type === 'aendr_email' ? $nyEmail : null, 'begrundelse' => trim($begrundelse),
                'anmodet_af' => $udfoerer['id'], 'anmodet_tid' => Ur::iso(), 'status' => 'afventer']);
            $this->log->skriv('admin', 'anmodning.oprettet', 'rolleanmodning', $id, $udfoerer['id'], null,
                ['type' => $type, 'bruger_id' => $brugerId, 'rolle' => $rolle, 'ny_email' => $nyEmail], $begrundelse);
            $this->notificerGodkendere($maalRolle, 'Anmodning afventer din godkendelse', '/godkendelser');
        });
        return $id;
    }

    /** @return string|null fejl, hvis brugeren ikke må behandle anmodningen */
    public function maaBehandle(array $bruger, array $a): ?string
    {
        if (!Adgang::kan($bruger['rolle'] ?? null, 'anmodninger.behandl')) {
            return 'Du kan ikke behandle anmodninger.';
        }
        if ($a['anmodet_af'] === $bruger['id']) {
            return 'Du kan ikke godkende din egen anmodning.';
        }
        if ($a['bruger_id'] !== null && $a['bruger_id'] === $bruger['id']) {
            return 'Du kan ikke godkende en ændring af din egen konto.';
        }
        if ($a['ny_email'] !== null && strcasecmp((string) $a['ny_email'], (string) $bruger['email']) === 0) {
            return 'Du kan ikke godkende en ændring, der vedrører din egen e-mail.';
        }
        $kraevet = Adgang::godkenderRolle((string) $a['rolle_kode']);
        if ($bruger['rolle'] !== $kraevet) {
            return 'Denne anmodning skal godkendes af ' . ($kraevet === 'formand' ? 'formanden' : 'en revisor') . '.';
        }
        return null;
    }

    public function behandl(array $godkender, string $anmodningId, bool $godkend): void
    {
        $a = $this->db->en("SELECT * FROM rolleanmodninger WHERE id = ? AND status = 'afventer'", [$anmodningId]) ?? throw new IkkeFundet();
        if (($f = $this->maaBehandle($godkender, $a)) !== null) {
            throw new Forbudt($f);
        }
        $this->db->transaktion(function () use ($godkender, $a, $godkend) {
            $this->db->koer("UPDATE rolleanmodninger SET status = ?, behandlet_af = ?, behandlet_tid = ? WHERE id = ? AND status = 'afventer'",
                [$godkend ? 'godkendt' : 'afvist', $godkender['id'], Ur::iso(), $a['id']]);
            $omraade = 'admin';
            if (!$godkend) {
                if ($a['type'] === 'tildel_rolle' && $a['bruger_id'] === null) {
                    $this->db->koer("UPDATE invitationer SET status = 'afvist' WHERE anmodning_id = ?", [$a['id']]);
                }
                $this->log->skriv($omraade, 'anmodning.afvist', 'rolleanmodning', $a['id'], $godkender['id']);
                return;
            }
            switch ($a['type']) {
                case 'tildel_rolle':
                    if ($a['bruger_id'] === null) {
                        $inv = $this->db->en('SELECT id FROM invitationer WHERE anmodning_id = ?', [$a['id']]);
                        if ($inv) {
                            $this->sendInvitation((string) $inv['id']);
                        }
                    } else {
                        $this->db->koer('UPDATE brugerroller SET gyldig_til = ? WHERE bruger_id = ? AND gyldig_til IS NULL', [Ur::iso(), $a['bruger_id']]);
                        $this->db->indsaet('brugerroller', ['id' => Db::uuid(), 'bruger_id' => $a['bruger_id'], 'rolle_kode' => $a['rolle_kode'],
                            'gyldig_fra' => Ur::iso(), 'tildelt_af' => $a['anmodet_af'], 'anmodning_id' => $a['id']]);
                        $this->db->koer("UPDATE brugere SET status = 'aktiv', deaktiveret_tid = NULL WHERE id = ?", [$a['bruger_id']]);
                        $this->sessioner->tilbagekaldAlle((string) $a['bruger_id']);
                    }
                    break;
                case 'aendr_email':
                    $this->db->koer('UPDATE brugere SET email = ? WHERE id = ?', [$a['ny_email'], $a['bruger_id']]);
                    $this->sessioner->tilbagekaldAlle((string) $a['bruger_id']);
                    break;
                case 'nulstil_mfa':
                    $this->db->koer('UPDATE brugere SET mfa_aktiv = 0, mfa_secret_enc = NULL, mfa_sidste_trin = NULL WHERE id = ?', [$a['bruger_id']]);
                    $this->sessioner->tilbagekaldAlle((string) $a['bruger_id']);
                    break;
            }
            $this->log->skriv($omraade, 'anmodning.godkendt', 'rolleanmodning', $a['id'], $godkender['id'], null,
                ['type' => $a['type'], 'bruger_id' => $a['bruger_id'], 'rolle' => $a['rolle_kode']]);
        });
    }

    // ------------------------------------------------------------------ deaktivering

    public function deaktiver(array $udfoerer, string $brugerId, string $begrundelse): void
    {
        $this->kraev($udfoerer, 'brugere.deaktiver');
        $maal = $this->hent($brugerId) ?? throw new IkkeFundet();
        if ($maal['id'] === $udfoerer['id']) {
            throw new Fejl('Du kan ikke deaktivere din egen konto.');
        }
        if ($maal['status'] === 'deaktiveret') {
            return;
        }
        $this->db->transaktion(function () use ($udfoerer, $maal, $begrundelse) {
            $this->db->koer("UPDATE brugere SET status = 'deaktiveret', deaktiveret_tid = ? WHERE id = ?", [Ur::iso(), $maal['id']]);
            // Rollen afsluttes, men bevares i historikken. Genaktivering kræver ny godkendelse.
            $this->db->koer('UPDATE brugerroller SET gyldig_til = ? WHERE bruger_id = ? AND gyldig_til IS NULL', [Ur::iso(), $maal['id']]);
            $this->sessioner->tilbagekaldAlle((string) $maal['id']);
            $this->log->skriv('admin', 'bruger.deaktiveret', 'bruger', $maal['id'], $udfoerer['id'], ['status' => $maal['status'], 'rolle' => $maal['rolle']],
                ['status' => 'deaktiveret'], $begrundelse ?: null);
        });
    }

    /** Genaktivering: medlem straks; følsomme roller via anmodning til godkendelse. @return string 'aktiv'|'afventer' */
    public function genaktiver(array $udfoerer, string $brugerId, string $begrundelse): string
    {
        $this->kraev($udfoerer, 'admin.brugere');
        $maal = $this->hent($brugerId) ?? throw new IkkeFundet();
        if ($maal['status'] !== 'deaktiveret') {
            throw new Fejl('Brugeren er ikke deaktiveret.');
        }
        $rolle = $this->senesteRolle($brugerId);
        if ($rolle !== null && Adgang::erFoelsom($rolle)) {
            $this->anmod($udfoerer, 'tildel_rolle', $brugerId, $rolle, null, $begrundelse ?: 'Genaktivering');
            return 'afventer';
        }
        $this->db->transaktion(function () use ($udfoerer, $brugerId) {
            $this->db->koer("UPDATE brugere SET status = 'aktiv', deaktiveret_tid = NULL WHERE id = ?", [$brugerId]);
            $this->db->indsaet('brugerroller', ['id' => Db::uuid(), 'bruger_id' => $brugerId, 'rolle_kode' => 'medlem',
                'gyldig_fra' => Ur::iso(), 'tildelt_af' => $udfoerer['id']]);
            $this->log->skriv('admin', 'bruger.genaktiveret', 'bruger', $brugerId, $udfoerer['id']);
        });
        return 'aktiv';
    }

    private function senesteRolle(string $brugerId): ?string
    {
        $r = $this->db->vaerdi('SELECT rolle_kode FROM brugerroller WHERE bruger_id = ? ORDER BY gyldig_fra DESC LIMIT 1', [$brugerId]);
        return $r === null ? null : (string) $r;
    }

    // ------------------------------------------------------------------ adgangskoder

    /** Brugeren beder selv om et link. Svaret afslører ikke, om e-mailen findes. */
    public function glemtAdgangskode(string $email): void
    {
        $b = $this->hentEmail($email);
        if ($b === null || $b['status'] !== 'aktiv') {
            return;
        }
        [$token, $hash] = Krypto::token();
        $this->db->indsaet('nulstillinger', ['id' => Db::uuid(), 'bruger_id' => $b['id'], 'token_hash' => $hash,
            'oprettet_tid' => Ur::iso(), 'udloeber_tid' => Ur::iso(Ur::nu() + 3600)]);
        $link = rtrim((string) $this->cfg->get('app_url'), '/') . '/nulstil/' . $token;
        $this->post->send((string) $b['email'], 'Ny adgangskode til foreningens regnskabssystem',
            "Hej {$b['navn']}\n\nDu (eller nogen) har bedt om en ny adgangskode. Vælg en ny her (linket virker i 1 time):\n$link\n\nHvis det ikke var dig, kan du se bort fra mailen. Din adgangskode er uændret.\n");
        $this->log->skriv('admin', 'adgangskode.nulstilling_anmodet', 'bruger', $b['id'], null);
    }

    public function nulstilAdgangskode(string $token, string $kode): void
    {
        $n = $this->db->en('SELECT * FROM nulstillinger WHERE token_hash = ? AND brugt_tid IS NULL', [Krypto::tokenHash($token)]);
        if ($n === null || strtotime((string) $n['udloeber_tid']) < Ur::nu()) {
            throw new Fejl('Linket er ugyldigt eller udløbet. Bed om et nyt.');
        }
        $b = $this->hent((string) $n['bruger_id']);
        if ($b === null || $b['status'] !== 'aktiv') {
            throw new Fejl('Linket er ugyldigt eller udløbet. Bed om et nyt.');
        }
        if (($f = Adgangskode::valider($kode, (string) $b['email'])) !== null) {
            throw new Fejl($f);
        }
        $this->db->transaktion(function () use ($n, $b, $kode) {
            $this->db->koer('UPDATE brugere SET pw_hash = ? WHERE id = ?', [Adgangskode::hash($kode), $b['id']]);
            $this->db->koer('UPDATE nulstillinger SET brugt_tid = ? WHERE id = ?', [Ur::iso(), $n['id']]);
            $this->sessioner->tilbagekaldAlle((string) $b['id']);
            $this->log->skriv('admin', 'adgangskode.nulstillet', 'bruger', $b['id'], $b['id']);
        });
    }

    // ------------------------------------------------------------------ hjælpere

    private function kraev(array $bruger, string $rettighed): void
    {
        if (!Adgang::kan($bruger['rolle'] ?? null, $rettighed)) {
            throw new IkkeFundet();
        }
    }

    private function validerEmail(string $email): void
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            throw new Fejl('Ugyldig e-mailadresse.');
        }
    }

    private function notificerGodkendere(string $maalRolle, string $titel, string $link): void
    {
        $godkenderRolle = Adgang::godkenderRolle($maalRolle);
        foreach ($this->db->alle(
            "SELECT b.id FROM brugere b JOIN brugerroller br ON br.bruger_id = b.id AND br.gyldig_til IS NULL
             WHERE b.status = 'aktiv' AND br.rolle_kode = ?", [$godkenderRolle]) as $r) {
            $this->db->indsaet('notifikationer', ['id' => Db::uuid(), 'bruger_id' => $r['id'], 'type' => 'anmodning',
                'titel' => $titel, 'link' => $link, 'oprettet_tid' => Ur::iso()]);
        }
    }

    public static function rollenavn(string $kode): string
    {
        return ['administrator' => 'administrator', 'kasserer' => 'kasserer', 'formand' => 'formand', 'revisor' => 'revisor', 'medlem' => 'medlem'][$kode] ?? $kode;
    }
}
