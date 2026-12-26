<?php
/**
 * Models/PaymentPlan.php — paiement échelonné (2 ou 3 échéances, intérêts inclus).
 * Montants calculés en millimes (entiers) puis stockés en DECIMAL(12,3) : aucun float, aucune dépendance bcmath.
 * Les paiements sont SIMULÉS (aucune passerelle bancaire) et clairement identifiés comme tels sur les reçus.
 */
require_once __DIR__ . '/BillingGuardian.php';

final class PaymentPlanException extends RuntimeException
{
    public function __construct(string $m, public int $httpCode = 422) { parent::__construct($m); }
}

final class PaymentPlan
{
    /** Modes autorisés (clé du formulaire => libellé mode_paiement existant). */
    public const MODES = ['carte' => 'Carte bancaire', 'virement' => 'Virement bancaire', 'especes' => 'Espèces (bureau)'];

    private static function m(string $d): int { return BillingGuardian::toMillimes($d); }
    private static function d(int $m): string { return BillingGuardian::fromMillimes($m); }

    /** Calcule les intérêts une seule fois sur le montant initial, sans calcul flottant. */
    public static function calculateAmounts(string $baseAmount, int $n): array
    {
        $rates = BillingGuardian::config()['plan']['interestRates'];
        if (!isset($rates[$n])) throw new PaymentPlanException("Nombre d’échéances invalide : choisissez 2 ou 3.", 400);
        $base = self::m($baseAmount);
        $rate = (int)$rates[$n];
        // Arrondi au millime le plus proche.
        $interest = intdiv(($base * $rate) + 50, 100);
        $total = $base + $interest;
        return [
            'montantBase' => self::d($base),
            'tauxInteret' => $rate,
            'montantInterets' => self::d($interest),
            'montantTotal' => self::d($total),
        ];
    }

    // ------------------------------------------------------------------ calendrier
    private static function addMonths(DateTimeImmutable $d, int $k): DateTimeImmutable
    {
        $first = $d->modify('first day of this month')->modify("+$k month");
        return $first->setDate((int)$first->format('Y'), (int)$first->format('n'), min((int)$d->format('j'), (int)$first->format('t')));
    }

    /** @return array<int,array{numero:int,date:string,montant:string}> la dernière échéance absorbe l'arrondi. */
    public static function schedule(string $total, int $n, DateTimeImmutable $start): array
    {
        $t = self::m($total);
        $base = intdiv($t, $n);
        $rows = [];
        for ($i = 1; $i <= $n; $i++) {
            $rows[] = ['numero' => $i, 'date' => self::addMonths($start, $i - 1)->format('Y-m-d'),
                       'montant' => self::d($i === $n ? $t - $base * ($n - 1) : $base)];
        }
        return $rows;
    }

    private static function startDate(string $invoiceDue): DateTimeImmutable
    {
        $due = new DateTimeImmutable($invoiceDue); $today = new DateTimeImmutable('today');
        return $due > $today ? $due : $today;
    }

    // ------------------------------------------------------------------ éligibilité
    /** @return array{eligible:bool,reason:?string,options:array} */
    public static function eligibility(PDO $db, int $uid, int $idFacture): array
    {
        $q = $db->prepare('SELECT * FROM facture WHERE idFacture=? AND idUtilisateur=?');
        $q->execute([$idFacture, $uid]);
        $f = $q->fetch(PDO::FETCH_ASSOC);
        return self::check($db, $uid, $f ?: null);
    }

    private static function check(PDO $db, int $uid, ?array $f): array
    {
        $cfg = BillingGuardian::config()['plan'];
        $no = static fn(string $r) => ['eligible' => false, 'reason' => $r, 'options' => []];
        if (!$f) return $no('Facture introuvable.');
        if ($f['statut'] !== 'impayee') return $no('Cette facture est déjà réglée.');
        $q = $db->prepare('SELECT COUNT(*) FROM plan_paiement WHERE idFacture=?'); $q->execute([$f['idFacture']]);
        if ((int)$q->fetchColumn()) return $no('Un plan de paiement existe déjà pour cette facture.');
        if (BillingGuardian::isBlocked($db, (int)$f['idFacture'])) return $no('Facture en cours de vérification (doublon possible) : contactez l\'administration.');
        $total = self::m((string)$f['montant']);
        if ($total < self::m($cfg['montantMinFacture'])) return $no('Montant minimum pour un paiement échelonné : ' . BillingGuardian::money($cfg['montantMinFacture']) . '.');
        $q = $db->prepare("SELECT COUNT(*) FROM echeance e JOIN plan_paiement p ON p.idPlan=e.idPlan WHERE p.idUtilisateur=? AND e.statut='a_payer' AND e.dateEcheance < CURDATE()");
        $q->execute([$uid]);
        if ((int)$q->fetchColumn()) return $no('Vous avez une échéance en retard sur un autre plan : régularisez-la avant d\'en créer un nouveau.');
        $start = self::startDate($f['dateEcheance']);
        $options = [];
        foreach ($cfg['options'] as $n) {
            $amounts = self::calculateAmounts((string)$f['montant'], (int)$n);
            if (intdiv(self::m($amounts['montantTotal']), $n) >= self::m($cfg['montantMinEcheance'])) {
                $options[] = ['n' => (int)$n] + $amounts + ['echeances' => self::schedule($amounts['montantTotal'], (int)$n, $start)];
            }
        }
        return $options ? ['eligible' => true, 'reason' => null, 'options' => $options] : $no('Montant trop faible pour être fractionné.');
    }

    // ------------------------------------------------------------------ création
    public static function create(PDO $db, int $uid, int $idFacture, int $n): int
    {
        if (!in_array($n, BillingGuardian::config()['plan']['options'], true)) throw new PaymentPlanException('Nombre d\'échéances invalide (2 ou 3).', 400);
        $db->beginTransaction();
        try {
            $q = $db->prepare('SELECT * FROM facture WHERE idFacture=? AND idUtilisateur=? FOR UPDATE');
            $q->execute([$idFacture, $uid]);
            $f = $q->fetch(PDO::FETCH_ASSOC);
            if (!$f) throw new PaymentPlanException('Facture introuvable.', 404);
            $el = self::check($db, $uid, $f);
            if (!$el['eligible'] || !in_array($n, array_column($el['options'], 'n'), true)) throw new PaymentPlanException($el['reason'] ?? 'Ce nombre d\'échéances n\'est pas disponible pour cette facture.', 409);
            $amounts = self::calculateAmounts((string)$f['montant'], $n);
            $db->prepare('INSERT INTO plan_paiement(idFacture,idUtilisateur,nbEcheances,montantTotal,montantBase,tauxInteret,montantInterets) VALUES(?,?,?,?,?,?,?)')
                ->execute([$idFacture, $uid, $n, $amounts['montantTotal'], $amounts['montantBase'], $amounts['tauxInteret'], $amounts['montantInterets']]);
            $idPlan = (int)$db->lastInsertId();
            $ins = $db->prepare('INSERT INTO echeance(idPlan,numero,dateEcheance,montant) VALUES(?,?,?,?)');
            foreach (self::schedule($amounts['montantTotal'], $n, self::startDate($f['dateEcheance'])) as $e) $ins->execute([$idPlan, $e['numero'], $e['date'], $e['montant']]);
            $db->commit();
            return $idPlan;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e instanceof PDOException && $e->getCode() === '23000') throw new PaymentPlanException('Un plan de paiement existe déjà pour cette facture.', 409);
            throw $e;
        }
    }

    // ------------------------------------------------------------------ lecture
    public static function planIdForInvoice(PDO $db, int $uid, int $idFacture): ?int
    {
        $q = $db->prepare('SELECT idPlan FROM plan_paiement WHERE idFacture=? AND idUtilisateur=?');
        $q->execute([$idFacture, $uid]);
        $id = $q->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    /** Plan complet. $uid = null pour l'administration. Retourne null si le plan n'appartient pas au citoyen. */
    public static function get(PDO $db, int $idPlan, ?int $uid): ?array
    {
        $q = $db->prepare("SELECT p.*,f.referenceFacture,f.fournisseur,f.libelle,f.periode,f.dateEcheance AS dateEcheanceFacture,f.statut AS factureStatut,u.nom,u.prenom,u.email
                           FROM plan_paiement p JOIN facture f ON f.idFacture=p.idFacture JOIN utilisateur u ON u.idUtilisateur=p.idUtilisateur
                           WHERE p.idPlan=?" . ($uid !== null ? ' AND p.idUtilisateur=?' : ''));
        $q->execute($uid !== null ? [$idPlan, $uid] : [$idPlan]);
        $p = $q->fetch(PDO::FETCH_ASSOC);
        if (!$p) return null;
        $q = $db->prepare("SELECT e.*,pe.idPaiement,pe.numeroRecu,pe.referencePaiement,m.libelle AS mode
                           FROM echeance e LEFT JOIN paiement_echeance pe ON pe.idEcheance=e.idEcheance LEFT JOIN mode_paiement m ON m.idMode=pe.idMode
                           WHERE e.idPlan=? ORDER BY e.numero");
        $q->execute([$idPlan]);
        $today = date('Y-m-d');
        $paid = 0; $total = self::m((string)$p['montantTotal']); $late = 0; $nextFound = false;
        $rows = [];
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $e) {
            $paid += self::m((string)$e['montantPaye']);
            $e['statutAffiche'] = $e['statut'] === 'payee' ? 'payee' : ($e['dateEcheance'] < $today ? 'en_retard' : 'a_payer');
            if ($e['statutAffiche'] === 'en_retard') $late++;
            $e['payable'] = $e['statut'] === 'a_payer' && !$nextFound && $p['statut'] === 'actif';
            if ($e['statut'] === 'a_payer') $nextFound = true;
            $rows[] = $e;
        }
        $p['echeances'] = $rows;
        $p['totalPaye'] = self::d($paid);
        $p['soldeRestant'] = self::d($total - $paid);
        $p['progression'] = $total > 0 ? (int)floor($paid * 100 / $total) : 0;
        $p['enRetard'] = $late;
        $p['paiements'] = array_values(array_filter($rows, static fn($e) => $e['idPaiement'] !== null));
        return $p;
    }

    public static function adminList(PDO $db): array
    {
        return $db->query("SELECT p.*,f.referenceFacture,f.fournisseur,u.nom,u.prenom,
                (SELECT COALESCE(SUM(e.montantPaye),0) FROM echeance e WHERE e.idPlan=p.idPlan) AS totalPaye,
                (SELECT COUNT(*) FROM echeance e WHERE e.idPlan=p.idPlan AND e.statut='a_payer' AND e.dateEcheance<CURDATE()) AS enRetard
            FROM plan_paiement p JOIN facture f ON f.idFacture=p.idFacture JOIN utilisateur u ON u.idUtilisateur=p.idUtilisateur
            ORDER BY p.idPlan DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Résumé léger pour la liste des factures. */
    public static function summaryFor(PDO $db, int $uid, int $idFacture): ?array
    {
        $id = self::planIdForInvoice($db, $uid, $idFacture);
        if (!$id) return null;
        $p = self::get($db, $id, $uid);
        return ['idPlan' => $id, 'n' => (int)$p['nbEcheances'], 'payees' => count($p['paiements']), 'progression' => $p['progression'],
                'enRetard' => $p['enRetard'], 'statut' => $p['statut'], 'totalPaye' => (float)$p['totalPaye'], 'solde' => (float)$p['soldeRestant']];
    }

    // ------------------------------------------------------------------ paiement d'une échéance
    /** @return array{idPaiement:int,numeroRecu:string,solde:string,factureSoldee:bool,rejoue:bool} */
    public static function pay(PDO $db, int $uid, int $idEcheance, string $modeKey, string $idemKey): array
    {
        if (!isset(self::MODES[$modeKey])) throw new PaymentPlanException('Choisissez un mode de paiement valide.', 400);
        if (!preg_match('/^[A-Za-z0-9\-]{8,64}$/D', $idemKey)) throw new PaymentPlanException('Requête invalide.', 400);
        // Rejeu d'une même requête (double clic / rechargement) : renvoie le reçu existant sans repayer.
        $q = $db->prepare('SELECT idPaiement,numeroRecu,soldeRestant,idEcheance FROM paiement_echeance WHERE idUtilisateur=? AND cleIdempotence=?');
        $replay = static function () use ($q, $uid, $idemKey, $idEcheance) {
            $q->execute([$uid, $idemKey]); $r = $q->fetch(PDO::FETCH_ASSOC);
            if (!$r) return null;
            if ((int)$r['idEcheance'] !== $idEcheance) throw new PaymentPlanException('Requête invalide.', 400);
            return ['idPaiement' => (int)$r['idPaiement'], 'numeroRecu' => $r['numeroRecu'], 'solde' => $r['soldeRestant'], 'factureSoldee' => self::m((string)$r['soldeRestant']) === 0, 'rejoue' => true];
        };
        if ($r = $replay()) return $r;

        $q0 = $db->prepare('SELECT p.idFacture,p.idPlan FROM echeance e JOIN plan_paiement p ON p.idPlan=e.idPlan WHERE e.idEcheance=? AND p.idUtilisateur=?');
        $q0->execute([$idEcheance, $uid]);
        $ref = $q0->fetch(PDO::FETCH_ASSOC);
        if (!$ref) throw new PaymentPlanException('Échéance introuvable.', 404);   // même réponse pour « inexistante » et « à un autre citoyen »

        $db->beginTransaction();
        try {
            $f = $db->prepare('SELECT idFacture,statut FROM facture WHERE idFacture=? AND idUtilisateur=? FOR UPDATE');   // verrou : sérialise les paiements d'une même facture
            $f->execute([$ref['idFacture'], $uid]);
            $fac = $f->fetch(PDO::FETCH_ASSOC);
            if (!$fac || $fac['statut'] !== 'impayee') throw new PaymentPlanException('Cette facture est déjà réglée.', 409);
            if (BillingGuardian::isBlocked($db, (int)$ref['idFacture'])) throw new PaymentPlanException('Facture en cours de vérification : contactez l\'administration avant de payer.', 409);
            $e = $db->prepare('SELECT * FROM echeance WHERE idEcheance=? FOR UPDATE');
            $e->execute([$idEcheance]);
            $ech = $e->fetch(PDO::FETCH_ASSOC);
            if (!$ech || $ech['statut'] !== 'a_payer') throw new PaymentPlanException('Cette échéance est déjà payée.', 409);
            $o = $db->prepare("SELECT COUNT(*) FROM echeance WHERE idPlan=? AND numero<? AND statut='a_payer'");
            $o->execute([$ref['idPlan'], $ech['numero']]);
            if ((int)$o->fetchColumn()) throw new PaymentPlanException('Réglez d\'abord les échéances précédentes.', 409);

            $amount = self::m((string)$ech['montant']) - self::m((string)$ech['montantPaye']);
            if ($amount <= 0) throw new PaymentPlanException('Montant à payer invalide.', 409);
            $u = $db->prepare("UPDATE echeance SET montantPaye=montant,statut='payee',datePaiement=NOW() WHERE idEcheance=? AND statut='a_payer'");
            $u->execute([$idEcheance]);
            if ($u->rowCount() !== 1) throw new PaymentPlanException('Cette échéance est déjà payée.', 409);

            $s = $db->prepare('SELECT COALESCE(SUM(montant-montantPaye),0) FROM echeance WHERE idPlan=?');
            $s->execute([$ref['idPlan']]);
            $remaining = self::m((string)$s->fetchColumn());

            $mode = $db->prepare('SELECT idMode FROM mode_paiement WHERE libelle=?');
            $mode->execute([self::MODES[$modeKey]]);
            $idMode = $mode->fetchColumn();
            if (!$idMode) { $db->prepare('INSERT INTO mode_paiement(libelle,description) VALUES(?,?)')->execute([self::MODES[$modeKey], 'Paiement simulé']); $idMode = $db->lastInsertId(); }

            $n = (int)$db->query('SELECT nbEcheances FROM plan_paiement WHERE idPlan=' . (int)$ref['idPlan'])->fetchColumn();
            $paymentRef = 'SIM-' . bin2hex(random_bytes(12));
            $db->prepare('INSERT INTO paiement_echeance(idEcheance,idPlan,idFacture,idUtilisateur,numeroRecu,referencePaiement,cleIdempotence,montant,soldeRestant,idMode,detailPaiement)
                          VALUES(?,?,?,?,?,?,?,?,?,?,?)')
               ->execute([$idEcheance, $ref['idPlan'], $ref['idFacture'], $uid, 'TMP-' . bin2hex(random_bytes(8)), $paymentRef, $idemKey, self::d($amount), self::d($remaining), $idMode,
                          'Paiement simulé — échéance ' . $ech['numero'] . '/' . $n]);
            $idPaiement = (int)$db->lastInsertId();
            $numeroRecu = sprintf('REC-%s-%06d', date('Y'), $idPaiement);
            $db->prepare('UPDATE paiement_echeance SET numeroRecu=? WHERE idPaiement=?')->execute([$numeroRecu, $idPaiement]);

            $closed = $remaining === 0;
            if ($closed) {
                $db->prepare("UPDATE plan_paiement SET statut='solde' WHERE idPlan=?")->execute([$ref['idPlan']]);
                $fu = $db->prepare("UPDATE facture SET statut='payee',idMode=?,datePaiement=NOW(),referencePaiement=?,detailPaiement=? WHERE idFacture=? AND idUtilisateur=? AND statut='impayee'");
                $fu->execute([$idMode, $paymentRef, "Paiement échelonné en $n échéances (simulation)", $ref['idFacture'], $uid]);
                if ($fu->rowCount() !== 1) throw new PaymentPlanException('Facture déjà réglée.', 409);
            }
            $db->commit();
            if ($closed) { try { BillingGuardian::stopForInvoice($db, (int)$ref['idFacture']); } catch (Throwable $x) { error_log($x->getMessage()); } }
            return ['idPaiement' => $idPaiement, 'numeroRecu' => $numeroRecu, 'solde' => self::d($remaining), 'factureSoldee' => $closed, 'rejoue' => false];
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e instanceof PaymentPlanException && $e->httpCode === 409 && ($r = $replay())) return $r;   // même requête rejouée en parallèle
            if ($e instanceof PDOException && $e->getCode() === '23000') {
                if ($r = $replay()) return $r;
                throw new PaymentPlanException('Cette échéance est déjà payée.', 409);
            }
            throw $e;
        }
    }

    // ------------------------------------------------------------------ documents
    /** Données d'un reçu. $uid = null pour l'administration ; null si le reçu n'appartient pas au citoyen. */
    public static function receipt(PDO $db, int $idPaiement, ?int $uid): ?array
    {
        $q = $db->prepare("SELECT pe.*,e.numero,e.dateEcheance AS dateEcheanceEch,p.nbEcheances,p.montantTotal,p.montantBase,p.tauxInteret,p.montantInterets,f.referenceFacture,f.fournisseur,f.libelle,f.periode,
                                  u.nom,u.prenom,u.email,m.libelle AS mode
                           FROM paiement_echeance pe JOIN echeance e ON e.idEcheance=pe.idEcheance JOIN plan_paiement p ON p.idPlan=pe.idPlan
                           JOIN facture f ON f.idFacture=pe.idFacture JOIN utilisateur u ON u.idUtilisateur=pe.idUtilisateur JOIN mode_paiement m ON m.idMode=pe.idMode
                           WHERE pe.idPaiement=?" . ($uid !== null ? ' AND pe.idUtilisateur=?' : ''));
        $q->execute($uid !== null ? [$idPaiement, $uid] : [$idPaiement]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }
}
