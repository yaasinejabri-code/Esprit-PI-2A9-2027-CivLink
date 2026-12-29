<?php
/**
 * Models/BillingGuardian.php — Smart Billing Guardian (relances, alertes, détection de doublons).
 * Aucun envoi réel SMS/appel n'est fait sans fournisseur configuré (voir billing_config.php) :
 * les envois sont enregistrés avec le statut « simule ».
 */

interface BillingSmsProvider  { /** @return array{status:string,detail:string} */ public function send(string $phone, string $text): array; }
interface BillingCallProvider { /** @return array{status:string,detail:string} */ public function call(string $phone, string $text): array; }

final class SimulatedSmsProvider implements BillingSmsProvider
{
    public function send(string $phone, string $text): array
    {
        return ['status' => 'simule', 'detail' => 'SMS SIMULÉ (aucun fournisseur SMS configuré) vers ' . $phone];
    }
}
final class SimulatedCallProvider implements BillingCallProvider
{
    public function call(string $phone, string $text): array
    {
        return ['status' => 'simule', 'detail' => 'APPEL AUTOMATISÉ SIMULÉ (aucun fournisseur configuré) vers ' . $phone];
    }
}

final class TwilioBillingSmsProvider implements BillingSmsProvider
{
    public function send(string $phone, string $text): array
    {
        require_once __DIR__ . '/BillingTransports.php';
        return TwilioSmsTransport::send(BillingGuardian::config()['sms'] ?? [], $phone, $text);
    }
}

final class BillingGuardian
{
    private const COOLDOWN = ['preventif' => 3650, 'urgent' => 3, 'avertissement' => 3]; // jours entre deux rappels d'un même niveau
    private const CHANNELS = [
        'preventif'     => ['interne'],
        'urgent'        => ['interne'],
        'avertissement' => ['interne'],
        'doublon'       => ['interne'],
    ];
    private static ?array $config = null;
    private static bool $schemaOk = false;

    public static function config(): array
    {
        return self::$config ??= require __DIR__ . '/billing_config.php';
    }

    /** Applique les migrations (idempotentes) si les tables sont absentes. */
    public static function ensureSchema(PDO $db): void
    {
        if (self::$schemaOk) return;
        $q = $db->query("SELECT (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('regle_coupure','facture_notification','facture_anomalie','plan_paiement','echeance','paiement_echeance','facture_sms_manuel'))
                              + (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND ((TABLE_NAME='utilisateur' AND COLUMN_NAME='telephone') OR (TABLE_NAME='facture' AND COLUMN_NAME='detailPaiement') OR (TABLE_NAME='plan_paiement' AND COLUMN_NAME IN ('montantBase','tauxInteret','montantInterets'))))");
        if ((int)$q->fetchColumn() < 12) {
            foreach (['migration_billing_guardian.sql', 'migration_payment_plan.sql'] as $file) {
                $path = __DIR__ . '/../' . $file;
                if (!is_file($path)) continue;
                $buf = '';
                foreach (preg_split('/\R/', (string)file_get_contents($path)) as $line) {
                    if (preg_match('/^\s*--/', $line)) continue;
                    $buf .= $line . "\n";
                    if (preg_match('/;\s*$/', $line)) { $db->exec($buf); $buf = ''; }
                }
            }
        }
        self::$schemaOk = true;
    }

    // ------------------------------------------------------------------ utilitaires
    /** Montant décimal « 12.345 » → entier en millimes (calcul exact, sans float ni bcmath). */
    public static function toMillimes(string $dec): int
    {
        if (!preg_match('/^(-?)(\d+)(?:\.(\d{1,3}))?$/D', trim($dec), $m)) throw new InvalidArgumentException('Montant invalide.');
        return (int)($m[1] . ((int)$m[2] * 1000 + (int)str_pad($m[3] ?? '', 3, '0')));
    }
    public static function fromMillimes(int $m): string { return ($m < 0 ? '-' : '') . intdiv(abs($m), 1000) . '.' . str_pad((string)(abs($m) % 1000), 3, '0', STR_PAD_LEFT); }

    public static function money($dec): string { return number_format((float)$dec, 3, ',', ' ') . ' DT'; }
    private static function today(): DateTimeImmutable { return new DateTimeImmutable('today'); }
    public static function normalizeRef(string $s): string { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s)); }
    private static function normalizeText(string $s): string
    {
        $s = mb_strtolower(trim(preg_replace('/[\s\-–—]+/u', ' ', $s)));
        $t = class_exists('Normalizer') ? Normalizer::normalize($s, Normalizer::FORM_D) : false;     // « août » = « aout »
        return $t !== false && $t !== null ? preg_replace('/\p{Mn}+/u', '', $t) : strtr($s, ['é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','à'=>'a','â'=>'a','î'=>'i','ï'=>'i','ô'=>'o','ù'=>'u','û'=>'u','ç'=>'c']);
    }

    public static function rules(PDO $db): array
    {
        $out = [];
        foreach ($db->query('SELECT * FROM regle_coupure') as $r) $out[$r['fournisseur']] = array_map('intval', array_diff_key($r, ['fournisseur' => 1]));
        return $out + ['STEG' => ['joursPreventif' => 7, 'joursUrgent' => 2, 'joursAvertissement' => 15, 'joursCoupure' => 30],
                       'SONEDE' => ['joursPreventif' => 7, 'joursUrgent' => 2, 'joursAvertissement' => 15, 'joursCoupure' => 45]];
    }

    /**
     * Niveau de relance d'une échéance selon les règles administratives.
     * @return array{niveau:?string,joursRetard:int,joursAvantEcheance:int,risqueCoupure:bool,dateCoupure:string}
     */
    public static function evaluate(string $dueDate, array $rule, ?DateTimeImmutable $today = null): array
    {
        $today ??= self::today();
        $due = new DateTimeImmutable($dueDate);
        $diff = (int)$today->diff($due)->format('%r%a');            // >0 : à venir, <0 : en retard
        $late = max(0, -$diff);
        $niveau = null;
        if ($late > 0)                                    $niveau = $late >= $rule['joursAvertissement'] ? 'avertissement' : 'urgent';
        elseif ($diff <= $rule['joursUrgent'])            $niveau = 'urgent';
        elseif ($diff <= $rule['joursPreventif'])         $niveau = 'preventif';
        return ['niveau' => $niveau, 'joursRetard' => $late, 'joursAvantEcheance' => $diff,
                'risqueCoupure' => $late >= $rule['joursCoupure'],
                'dateCoupure' => $due->modify('+' . $rule['joursCoupure'] . ' days')->format('Y-m-d')];
    }

    /** Factures impayées d'un citoyen (ou de tous) avec échéance effective (prochaine échéance d'un plan actif le cas échéant). */
    private static function openInvoices(PDO $db, ?int $uid): array
    {
        $sql = "SELECT f.idFacture,f.idUtilisateur,f.referenceFacture,f.fournisseur,f.libelle,f.periode,f.dateEcheance,f.montant,
                       u.email,u.nom,u.prenom,u.telephone,
                       (SELECT e.dateEcheance FROM echeance e JOIN plan_paiement p ON p.idPlan=e.idPlan WHERE p.idFacture=f.idFacture AND p.statut='actif' AND e.statut='a_payer' ORDER BY e.numero LIMIT 1) AS echDate,
                       (SELECT e.montant-e.montantPaye FROM echeance e JOIN plan_paiement p ON p.idPlan=e.idPlan WHERE p.idFacture=f.idFacture AND p.statut='actif' AND e.statut='a_payer' ORDER BY e.numero LIMIT 1) AS echMontant
                FROM facture f JOIN utilisateur u ON u.idUtilisateur=f.idUtilisateur
                WHERE f.statut='impayee' AND u.actif=1" . ($uid ? ' AND f.idUtilisateur=?' : '');
        $q = $db->prepare($sql);
        $q->execute($uid ? [$uid] : []);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    // ------------------------------------------------------------------ relances
    /** Analyse et envoie les relances dues. @return int nombre de nouvelles relances (niveau) créées */
    public static function scan(PDO $db, ?int $uid = null): int
    {
        self::ensureSchema($db);
        $rules = self::rules($db);
        $count = 0;
        foreach (self::openInvoices($db, $uid) as $f) {
            $due = $f['echDate'] ?? $f['dateEcheance'];
            $amount = $f['echMontant'] ?? $f['montant'];
            $ev = self::evaluate($due, $rules[$f['fournisseur']]);
            if (!$ev['niveau']) continue;
            if (self::isBlocked($db, (int)$f['idFacture'])) continue;      // facture suspecte : seul le message « doublon » s'applique
            if (self::recentlyNotified($db, (int)$f['idFacture'], (int)$f['idUtilisateur'], $ev['niveau'])) continue;
            [$subject, $message] = self::compose($ev['niveau'], $f, $amount, $due, $ev);
            if (self::dispatch($db, $f, (int)$f['idUtilisateur'], $ev['niveau'], $subject, $message, self::CHANNELS[$ev['niveau']])) $count++;
        }
        return $count;
    }

    private static function recentlyNotified(PDO $db, int $idF, int $uid, string $niveau): bool
    {
        $days = self::COOLDOWN[$niveau] ?? 1;
        $q = $db->prepare("SELECT 1 FROM facture_notification WHERE idFacture=? AND idUtilisateur=? AND niveau=? AND canal='interne' AND dateJour > DATE_SUB(CURDATE(), INTERVAL ? DAY) LIMIT 1");
        $q->execute([$idF, $uid, $niveau, $days]);
        return (bool)$q->fetchColumn();
    }

    private static function compose(string $niveau, array $f, string $amount, string $due, array $ev): array
    {
        $ref = $f['referenceFacture'];
        $m = self::money($amount);
        $d = (new DateTimeImmutable($due))->format('d/m/Y');
        switch ($niveau) {
            case 'preventif':
                return ["Rappel : facture $ref à régler avant le $d",
                    "Bonjour {$f['prenom']}, votre facture {$f['fournisseur']} $ref ($m) arrive à échéance le $d. Pensez à la régler à temps ou à demander un paiement échelonné."];
            case 'urgent':
                $when = $ev['joursRetard'] > 0 ? "est en retard de {$ev['joursRetard']} jour(s)" : 'arrive à échéance le ' . $d;
                return ["URGENT : facture $ref $when",
                    "Bonjour {$f['prenom']}, votre facture {$f['fournisseur']} $ref ($m) $when. Merci de régler rapidement pour éviter des pénalités."];
            default:
                $cut = (new DateTimeImmutable($ev['dateCoupure']))->format('d/m/Y');
                $tail = $ev['risqueCoupure']
                    ? "Selon la réglementation {$f['fournisseur']}, le risque de coupure du service est CONFIRMÉ (délai dépassé depuis le $cut). Régularisez immédiatement."
                    : "Sans régularisation, une coupure du service pourra être appliquée à partir du $cut.";
                return ["AVERTISSEMENT FORMEL : facture $ref impayée",
                    "Avertissement formel : la facture {$f['fournisseur']} $ref ($m) est impayée depuis {$ev['joursRetard']} jour(s) (échéance $d). $tail"];
        }
    }

    // ------------------------------------------------------------------ envoi multi-canal
    /** Insère (une seule fois par jour/canal) puis envoie. @return bool true si au moins un envoi a été créé */
    public static function dispatch(PDO $db, array $user, int $recipientId, string $niveau, string $subject, string $message, array $channels, ?int $idFacture = null): bool
    {
        $idFacture ??= (int)$user['idFacture'];
        $created = false;
        $ins = $db->prepare("INSERT IGNORE INTO facture_notification(idFacture,idUtilisateur,niveau,canal,statut,sujet,message,dateJour) VALUES(?,?,?,?,'en_attente',?,?,CURDATE())");
        $upd = $db->prepare('UPDATE facture_notification SET statut=?,detailEnvoi=? WHERE idNotification=?');
        foreach ($channels as $canal) {
            $ins->execute([$idFacture, $recipientId, $niveau, $canal, mb_substr($subject, 0, 190), $message]);
            if ($ins->rowCount() !== 1) continue;                 // déjà envoyé aujourd'hui : aucun doublon
            $id = (int)$db->lastInsertId();
            $created = true;
            [$status, $detail] = self::send($canal, $user, $subject, $message);
            $upd->execute([$status, mb_substr($detail, 0, 255), $id]);
        }
        return $created;
    }

    /** @return array{0:string,1:string} [statut, détail] */
    private static function send(string $canal, array $user, string $subject, string $message): array
    {
        $cfg = self::config();
        try {
            if ($canal === 'interne') return ['envoye', 'Notification interne'];
            if ($canal === 'email') {
                if (empty($user['email'])) return ['echec', 'Aucune adresse e-mail'];
                if (empty($cfg['email']['enabled'])) return ['simule', 'E-MAIL NON ENVOYÉ : configuration SMTP absente pour ' . $user['email']];
                require_once __DIR__ . '/BillingTransports.php';
                $result = BillingSmtpTransport::send($cfg['email'], (string)$user['email'], $subject, $message);
                return [$result['status'], $result['detail']];
            }
            if (empty($user['telephone'])) return ['echec', 'Aucun numéro de téléphone enregistré'];
            $class = $cfg[$canal]['provider'] ?? '';
            $provider = class_exists($class) ? new $class() : null;
            if ($canal === 'sms' && $provider instanceof BillingSmsProvider)   $r = $provider->send($user['telephone'], $message);
            elseif ($canal === 'appel' && $provider instanceof BillingCallProvider) $r = $provider->call($user['telephone'], $message);
            else return ['echec', 'Fournisseur ' . $canal . ' invalide'];
            return [in_array($r['status'], ['envoye', 'simule'], true) ? $r['status'] : 'echec', $r['detail']];
        } catch (Throwable $e) {
            return ['echec', 'Erreur : ' . $e->getMessage()];
        }
    }

    // ------------------------------------------------------------------ doublons
    /** Détecte les doublons potentiels impliquant la facture. @return int nombre de nouvelles anomalies */
    public static function detectDuplicates(PDO $db, int $idFacture): int
    {
        self::ensureSchema($db);
        $q = $db->prepare('SELECT * FROM facture WHERE idFacture=?');
        $q->execute([$idFacture]);
        $f = $q->fetch(PDO::FETCH_ASSOC);
        if (!$f) return 0;
        // La référence est normalisée en PHP : une référence identique peut être écrite
        // avec des espaces/tirets différents et ne doit pas être filtrée par SQL.
        $c = $db->prepare('SELECT * FROM facture WHERE idFacture<>? AND fournisseur=?');
        $c->execute([$idFacture, $f['fournisseur']]);
        $new = 0;
        foreach ($c->fetchAll(PDO::FETCH_ASSOC) as $o) {
            $nr = self::normalizeRef($f['referenceFacture']);
            $refEq = $nr !== '' && self::normalizeRef($o['referenceFacture']) === $nr;      // une référence sans caractère alphanumérique ne prouve rien
            $same = (int)$o['idUtilisateur'] === (int)$f['idUtilisateur'];
            $period = self::normalizeText($o['periode']) === self::normalizeText($f['periode']);
            $amount = self::toMillimes((string)$o['montant']) === self::toMillimes((string)$f['montant']);
            if (!($refEq || ($same && $period && $amount))) continue;
            $crit = ['fournisseur identique'];
            if ($refEq) $crit[] = 'référence identique (normalisée)';
            if ($same) $crit[] = 'même citoyen';
            if ($period) $crit[] = 'même période';
            if ($amount) $crit[] = 'même montant';
            [$suspect, $orig] = (int)$o['idFacture'] > (int)$f['idFacture'] ? [$o, $f] : [$f, $o];
            $ins = $db->prepare('INSERT IGNORE INTO facture_anomalie(idFacture,idFactureOriginale,criteres) VALUES(?,?,?)');
            $ins->execute([$suspect['idFacture'], $orig['idFacture'], implode(', ', $crit)]);
            if ($ins->rowCount() === 1) { $new++; self::notifyDuplicate($db, $suspect, $orig, implode(', ', $crit)); }
        }
        return $new;
    }

    private static function notifyDuplicate(PDO $db, array $suspect, array $orig, string $criteres): void
    {
        $u = $db->prepare('SELECT idUtilisateur,nom,prenom,email,telephone FROM utilisateur WHERE idUtilisateur=?');
        $u->execute([$suspect['idUtilisateur']]);
        $user = $u->fetch(PDO::FETCH_ASSOC);
        $ref = $suspect['referenceFacture'];
        if ($user && $suspect['statut'] === 'impayee') {
            $user['idFacture'] = $suspect['idFacture'];
            $msg = "CivLink : la facture {$suspect['fournisseur']} $ref ({$suspect['periode']}, " . self::money($suspect['montant']) . ") semble être un doublon. Merci de contacter l'administration AVANT tout paiement.";
            self::dispatch($db, $user, (int)$user['idUtilisateur'], 'doublon', "Facture $ref : doublon possible, ne payez pas avant vérification", $msg, self::CHANNELS['doublon']);
        }
        $admins = $db->query("SELECT u.idUtilisateur,u.nom,u.prenom,u.email,u.telephone FROM utilisateur u JOIN role r ON r.idRole=u.idRole WHERE r.nomRole='administrateur' AND u.actif=1")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($admins as $a) {
            $a['idFacture'] = $suspect['idFacture'];
            self::dispatch($db, $a, (int)$a['idUtilisateur'], 'anomalie_admin', "Anomalie : doublon possible de la facture $ref",
                "Doublon potentiel détecté : facture $ref (id {$suspect['idFacture']}) vs {$orig['referenceFacture']} (id {$orig['idFacture']}). Critères : $criteres. À confirmer ou rejeter dans Factures et paiements.",
                ['interne']);
        }
    }

    /** Blocage du paiement d'une facture en attente de vérification (ou doublon confirmé). */
    public static function isBlocked(PDO $db, int $idFacture): bool
    {
        $q = $db->prepare("SELECT 1 FROM facture_anomalie WHERE idFacture=? AND statut IN ('a_verifier','confirmee') LIMIT 1");
        $q->execute([$idFacture]);
        return (bool)$q->fetchColumn();
    }

    public static function resolveAnomaly(PDO $db, int $id, int $adminId, string $decision, string $comment): void
    {
        if (!in_array($decision, ['confirmee', 'rejetee'], true)) throw new RuntimeException('Décision invalide.');
        $q = $db->prepare("UPDATE facture_anomalie SET statut=?,idAdmin=?,dateDecision=NOW(),commentaire=? WHERE idAnomalie=? AND statut='a_verifier'");
        $q->execute([$decision, $adminId, mb_substr(trim($comment), 0, 255) ?: null, $id]);
        if ($q->rowCount() !== 1) throw new RuntimeException('Anomalie déjà traitée ou inexistante.');
        if ($decision === 'rejetee') {   // fausse alerte : le message « doublon » n'a plus lieu d'être affiché
            $db->prepare("UPDATE facture_notification n JOIN facture_anomalie a ON a.idFacture=n.idFacture SET n.lu=1 WHERE a.idAnomalie=? AND n.niveau='doublon'")->execute([$id]);
        }
    }

    // ------------------------------------------------------------------ arrêt des relances
    /** À appeler quand une facture est totalement réglée : les rappels ne sont plus affichés/envoyés. */
    public static function stopForInvoice(PDO $db, int $idFacture): void
    {
        $db->prepare("UPDATE facture_notification SET lu=1 WHERE idFacture=? AND niveau<>'anomalie_admin'")->execute([$idFacture]);
    }

    // ------------------------------------------------------------------ alertes tableau de bord
    /** Alertes prioritaires calculées en temps réel pour le citoyen. */
    public static function alertsFor(PDO $db, int $uid): array
    {
        self::ensureSchema($db);
        $rules = self::rules($db);
        $alerts = [];
        foreach (self::openInvoices($db, $uid) as $f) {
            $due = $f['echDate'] ?? $f['dateEcheance'];
            $amount = $f['echMontant'] ?? $f['montant'];
            $ev = self::evaluate($due, $rules[$f['fournisseur']]);
            $ref = $f['referenceFacture'];
            $base = ['idFacture' => (int)$f['idFacture'], 'reference' => $ref, 'montant' => (float)$amount];
            if (self::isBlocked($db, (int)$f['idFacture'])) {
                $alerts[] = $base + ['type' => 'doublon', 'priorite' => 1, 'titre' => "Doublon possible : facture $ref",
                    'message' => "Cette facture est en cours de vérification par l'administration. Ne la payez pas avant d'avoir contacté l'administration."];
                continue;
            }
            if ($ev['risqueCoupure']) {
                $alerts[] = $base + ['type' => 'coupure', 'priorite' => 1, 'titre' => "Risque de coupure confirmé : {$f['fournisseur']} $ref",
                    'message' => "Retard de {$ev['joursRetard']} jours : le délai réglementaire {$f['fournisseur']} avant coupure est dépassé (depuis le " . (new DateTimeImmutable($ev['dateCoupure']))->format('d/m/Y') . '). Régularisez sans attendre.'];
            } elseif ($ev['niveau'] === 'avertissement') {
                $alerts[] = $base + ['type' => 'avertissement', 'priorite' => 2, 'titre' => "Avertissement formel : {$f['fournisseur']} $ref",
                    'message' => "Impayée depuis {$ev['joursRetard']} jours. Coupure possible à partir du " . (new DateTimeImmutable($ev['dateCoupure']))->format('d/m/Y') . '.'];
            } elseif ($ev['niveau'] === 'urgent') {
                $alerts[] = $base + ['type' => 'urgent', 'priorite' => 3, 'titre' => ($ev['joursRetard'] > 0 ? "En retard de {$ev['joursRetard']} j" : 'Échéance imminente') . " : {$f['fournisseur']} $ref",
                    'message' => 'Échéance : ' . (new DateTimeImmutable($due))->format('d/m/Y') . ' — ' . self::money($amount) . '.'];
            } elseif ($ev['niveau'] === 'preventif') {
                $alerts[] = $base + ['type' => 'preventif', 'priorite' => 4, 'titre' => "Échéance dans {$ev['joursAvantEcheance']} jour(s) : {$f['fournisseur']} $ref",
                    'message' => 'À régler avant le ' . (new DateTimeImmutable($due))->format('d/m/Y') . ' — ' . self::money($amount) . '.'];
            }
        }
        usort($alerts, static fn($a, $b) => $a['priorite'] <=> $b['priorite']);
        return $alerts;
    }

    /** Historique des notifications internes/sms du citoyen (factures encore impayées uniquement pour les rappels). */
    public static function notificationsFor(PDO $db, int $uid, int $limit = 15): array
    {
        $q = $db->prepare("SELECT n.idNotification,n.niveau,n.canal,n.statut,n.sujet,n.message,n.detailEnvoi,n.dateCreation,n.lu,f.referenceFacture
                           FROM facture_notification n JOIN facture f ON f.idFacture=n.idFacture
                           WHERE n.idUtilisateur=? AND n.lu=0 AND n.canal='interne' ORDER BY n.idNotification DESC LIMIT " . (int)$limit);
        $q->execute([$uid]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }
}
