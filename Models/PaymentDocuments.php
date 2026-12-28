<?php
/** Models/PaymentDocuments.php — reçu d'échéance et relevé de paiement au format PDF. */
require_once __DIR__ . '/SimplePdf.php';
require_once __DIR__ . '/PaymentPlan.php';

final class PaymentDocuments
{
    private const NAVY = '#111c29', ORANGE = '#f58232', MUTED = '#64748b', LIGHT = '#f3f5f8', LINE = '#e2e8f0', GREEN = '#15803d', RED = '#b91c1c';

    private static function money(string $d): string { return BillingGuardian::money($d); }
    private static function dt(?string $d, bool $time = false): string { return $d ? (new DateTimeImmutable($d))->format($time ? 'd/m/Y H:i' : 'd/m/Y') : '—'; }

    private static function header(SimplePdf $p, string $title, string $subtitle): void
    {
        $p->rect(0, 0, SimplePdf::W, 96, self::NAVY);
        $p->rect(0, 96, SimplePdf::W, 4, self::ORANGE);
        $p->text(40, 52, 'CivLink', 28, '#ffffff', true);
        $p->text(40, 72, 'Services publics en ligne - Factures et paiements', 9, '#bdc9d7');
        $p->text(SimplePdf::W - 40, 48, $title, 16, '#ffffff', true, 'R');
        $p->text(SimplePdf::W - 40, 68, $subtitle, 10, '#f7c9a3', false, 'R');
    }

    private static function footer(SimplePdf $p, int $page): void
    {
        $p->line(40, 790, SimplePdf::W - 40, 790);
        $y = 804;
        foreach ($p->wrap('Paiement SIMULÉ à des fins de démonstration : aucun montant réel n\'a été débité et ce document n\'a pas de valeur comptable ou libératoire auprès de la STEG ou de la SONEDE. Document généré électroniquement par CivLink le ' . date('d/m/Y à H:i') . '.', SimplePdf::W - 80 - 40, 7.5) as $l) { $p->text(40, $y, $l, 7.5, self::MUTED); $y += 10; }
        $p->text(SimplePdf::W - 40, 804, 'Page ' . $page, 8, self::MUTED, false, 'R');
    }

    private static function kv(SimplePdf $p, float $x, float $y, float $w, string $label, string $value, bool $bold = false): void
    {
        $p->text($x, $y, mb_strtoupper($label), 7.5, self::MUTED, true);
        $lines = $p->wrap($value, $w, 10.5, $bold) ?: ['—'];
        foreach ($lines as $i => $l) $p->text($x, $y + 14 + $i * 13, $l, 10.5, self::NAVY, $bold);
    }

    private static function progress(SimplePdf $p, float $x, float $y, float $w, int $pct): void
    {
        $p->rect($x, $y, $w, 9, '#e5e7eb');
        if ($pct > 0) $p->rect($x, $y, $w * min(100, $pct) / 100, 9, self::GREEN);
    }

    // ------------------------------------------------------------------ reçu
    public static function receipt(array $r): string
    {
        $p = new SimplePdf();
        self::header($p, 'REÇU DE PAIEMENT', 'N° ' . $r['numeroRecu']);
        $citizen = trim($r['prenom'] . ' ' . $r['nom']);
        $total = self::dtotal($r);
        $paidTotal = BillingGuardian::fromMillimes(BillingGuardian::toMillimes($total) - BillingGuardian::toMillimes((string)$r['soldeRestant']));
        $pct = BillingGuardian::toMillimes($total) > 0 ? (int)floor(BillingGuardian::toMillimes($paidTotal) * 100 / BillingGuardian::toMillimes($total)) : 0;

        $p->text(40, 140, 'Paiement confirmé', 20, self::NAVY, true);
        $p->text(40, 158, 'Échéance ' . $r['numero'] . ' sur ' . $r['nbEcheances'] . ' - facture ' . $r['referenceFacture'], 10.5, self::MUTED);
        $p->text(40, 174, 'Base : ' . self::money((string)$r['montantBase']) . '  |  Intérêts (' . rtrim(rtrim(number_format((float)$r['tauxInteret'], 2, '.', ''), '0'), '.') . '%) : ' . self::money((string)$r['montantInterets']) . '  |  Total : ' . self::money((string)$r['montantTotal']), 9, self::MUTED);

        $p->rect(40, 190, SimplePdf::W - 80, 78, self::LIGHT, self::LINE);
        $p->text(60, 217, 'MONTANT PAYÉ', 8, self::MUTED, true);
        $p->text(60, 250, self::money((string)$r['montant']), 26, self::ORANGE, true);
        $p->text(SimplePdf::W - 60, 217, 'SOLDE RESTANT', 8, self::MUTED, true, 'R');
        $p->text(SimplePdf::W - 60, 250, self::money((string)$r['soldeRestant']), 18, self::NAVY, true, 'R');

        $y = 300; $c1 = 40; $c2 = 310; $w = 235;
        $rows = [
            [['Citoyen', $citizen, true], ['Date de la transaction', self::dt($r['datePaiement'], true), false]],
            [['Référence de la facture', $r['referenceFacture'], true], ['Fournisseur', $r['fournisseur'] . ' - ' . $r['libelle'], false]],
            [['Période de facturation', $r['periode'], false], ['Échéance payée', $r['numero'] . ' / ' . $r['nbEcheances'] . ' (prévue le ' . self::dt($r['dateEcheanceEch']) . ')', false]],
            [['Mode de paiement', $r['mode'] . ' (simulation)', false], ['Référence de transaction', $r['referencePaiement'], false]],
        ];
        foreach ($rows as $row) {
            foreach ($row as $i => [$l, $v, $b]) self::kv($p, $i ? $c2 : $c1, $y, $w, $l, $v, $b);
            $y += 52;
            $p->line(40, $y - 14, SimplePdf::W - 40, $y - 14);
        }

        $p->text(40, $y + 14, 'Progression du plan de paiement', 11, self::NAVY, true);
        self::progress($p, 40, $y + 24, SimplePdf::W - 80, $pct);
        $p->text(40, $y + 52, 'Total de la facture : ' . self::money($total) . '   |   Déjà payé : ' . self::money($paidTotal) . '   |   Reste à payer : ' . self::money((string)$r['soldeRestant']), 9.5, self::MUTED);
        if (BillingGuardian::toMillimes((string)$r['soldeRestant']) === 0) {
            $p->rect(40, $y + 72, SimplePdf::W - 80, 30, '#dcfce7', '#86efac');
            $p->text(SimplePdf::W / 2, $y + 91, 'Facture entièrement soldée - merci pour votre paiement.', 11, self::GREEN, true, 'C');
        }
        self::footer($p, 1);
        return $p->output();
    }

    private static function dtotal(array $r): string { return (string)$r['montantTotal']; }

    // ------------------------------------------------------------------ relevé complet
    public static function statement(array $plan): string
    {
        $p = new SimplePdf();
        $page = 1;
        self::header($p, 'RELEVÉ DE PAIEMENT', 'Facture ' . $plan['referenceFacture']);
        $citizen = trim($plan['prenom'] . ' ' . $plan['nom']);

        $p->text(40, 138, 'Relevé de paiement échelonné', 18, self::NAVY, true);
        $p->text(40, 155, 'Édité le ' . date('d/m/Y à H:i'), 9.5, self::MUTED);
        self::kv($p, 40, 182, 235, 'Citoyen', $citizen, true);
        self::kv($p, 310, 182, 235, 'Facture', $plan['referenceFacture'] . ' - ' . $plan['fournisseur'], true);
        self::kv($p, 40, 226, 235, 'Libellé / période', $plan['libelle'] . ' - ' . $plan['periode']);
        self::kv($p, 310, 226, 235, 'Statut du plan', ($plan['statut'] === 'solde' ? 'Soldé' : 'Actif') . ' - ' . $plan['nbEcheances'] . ' échéances' . ($plan['enRetard'] ? ' - ' . $plan['enRetard'] . ' en retard' : ''));

        $p->rect(40, 276, SimplePdf::W - 80, 78, self::LIGHT, self::LINE);
        $p->text(60, 296, 'MONTANT INITIAL', 7.5, self::MUTED, true);
        $p->text(60, 320, self::money((string)$plan['montantBase']), 12, self::NAVY, true);
        $p->text(225, 296, 'INTÉRÊTS (' . rtrim(rtrim(number_format((float)$plan['tauxInteret'], 2, '.', ''), '0'), '.') . '%)', 7.5, self::MUTED, true);
        $p->text(225, 320, self::money((string)$plan['montantInterets']), 12, self::ORANGE, true);
        $p->text(390, 296, 'TOTAL À PAYER', 7.5, self::MUTED, true);
        $p->text(390, 320, self::money((string)$plan['montantTotal']), 12, self::NAVY, true);
        $p->text(60, 342, 'Déjà payé : ' . self::money((string)$plan['totalPaye']) . '  |  Solde : ' . self::money((string)$plan['soldeRestant']), 8.5, self::MUTED);
        self::progress($p, 40, 366, SimplePdf::W - 80, (int)$plan['progression']);
        $p->text(SimplePdf::W - 40, 388, $plan['progression'] . ' % payé', 9, self::MUTED, false, 'R');

        // Échéancier
        $y = 414;
        $p->text(40, $y, 'Échéancier', 12, self::NAVY, true);
        $y += 12;
        $cols = [['N°', 40, 'L'], ['Date prévue', 70, 'L'], ['Montant', 215, 'R'], ['Statut', 235, 'L'], ['Payée le', 330, 'L'], ['N° de reçu', 415, 'L']];
        $head = static function (SimplePdf $p, float $y, array $cols): void {
            $p->rect(40, $y, SimplePdf::W - 80, 20, self::NAVY);
            foreach ($cols as [$t, $x, $a]) $p->text($x + ($a === 'R' ? 0 : 4), $y + 14, $t, 8.5, '#ffffff', true, $a);
        };
        $head($p, $y, $cols); $y += 20;
        $label = ['payee' => ['Payée', self::GREEN], 'a_payer' => ['À payer', self::NAVY], 'en_retard' => ['EN RETARD', self::RED]];
        foreach ($plan['echeances'] as $e) {
            [$lab, $col] = $label[$e['statutAffiche']];
            $p->text(44, $y + 15, (string)$e['numero'], 9.5);
            $p->text(74, $y + 15, self::dt($e['dateEcheance']), 9.5);
            $p->text(215, $y + 15, self::money((string)$e['montant']), 9.5, self::NAVY, false, 'R');
            $p->text(239, $y + 15, $lab, 9.5, $col, true);
            $p->text(334, $y + 15, self::dt($e['datePaiement']), 9.5);
            $p->text(419, $y + 15, $e['numeroRecu'] ?? '—', 8.5);
            $y += 22; $p->line(40, $y, SimplePdf::W - 40, $y);
        }

        // Historique des paiements
        $y += 28;
        if ($y > 640) { $p->addPage(); $page++; self::header($p, 'RELEVÉ DE PAIEMENT', 'Facture ' . $plan['referenceFacture']); $y = 140; }
        $p->text(40, $y, 'Historique des paiements', 12, self::NAVY, true);
        $y += 12;
        $cols2 = [['Date', 40, 'L'], ['Échéance', 128, 'L'], ['Mode', 188, 'L'], ['Montant', 400, 'R'], ['Solde restant', 535, 'R']];
        $head($p, $y, $cols2); $y += 20;
        if (!$plan['paiements']) { $p->text(44, $y + 16, 'Aucun paiement enregistré pour le moment.', 9.5, self::MUTED); $y += 24; }
        foreach ($plan['paiements'] as $e) {
            if ($y > 740) { self::footer($p, $page); $p->addPage(); $page++; self::header($p, 'RELEVÉ DE PAIEMENT', 'Facture ' . $plan['referenceFacture']); $y = 130; $head($p, $y, $cols2); $y += 20; }
            $p->text(44, $y + 15, self::dt($e['datePaiement'], true), 9);
            $p->text(132, $y + 15, $e['numero'] . '/' . $plan['nbEcheances'], 9);
            $p->text(192, $y + 15, ($e['mode'] ?? '') . ' (simulation)', 9);
            $p->text(400, $y + 15, self::money((string)$e['montantPaye']), 9, self::NAVY, false, 'R');
            $sold = BillingGuardian::fromMillimes(BillingGuardian::toMillimes((string)$plan['montantTotal']) - self::cumulative($plan, (int)$e['numero']));
            $p->text(535, $y + 15, self::money($sold), 9, self::NAVY, false, 'R');
            $y += 22; $p->line(40, $y, SimplePdf::W - 40, $y);
        }
        self::footer($p, $page);
        return $p->output();
    }

    /** Somme payée jusqu'à l'échéance n incluse (les échéances sont payées dans l'ordre). */
    private static function cumulative(array $plan, int $n): int
    {
        $s = 0;
        foreach ($plan['echeances'] as $e) if ((int)$e['numero'] <= $n && $e['statut'] === 'payee') $s += BillingGuardian::toMillimes((string)$e['montantPaye']);
        return $s;
    }
}
