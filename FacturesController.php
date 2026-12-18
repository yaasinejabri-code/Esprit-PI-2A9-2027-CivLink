<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../Models/BillingGuardian.php';
require_once __DIR__ . '/../Models/PaymentPlan.php';

class FacturesController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $error = '';
        $invoices = $users = $payments = [];
        $guardian = ['loaded' => false];
        $edit = null;
        try {
            $db = authDb();
            BillingGuardian::ensureSchema($db);
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!authCheck()) throw new RuntimeException('Session expirée. Rechargez la page.');
                $action = authPost('action');
                $id = (int)authPost('id');
                if ($action === 'invoice_add' || $action === 'invoice_edit') {
                    $userId = (int)authPost('idUtilisateur');
                    $reference = trim(authPost('referenceFacture'));
                    $provider = authPost('fournisseur');
                    $label = trim(authPost('libelle'));
                    $period = trim(authPost('periode'));
                    $due = authPost('dateEcheance');
                    $amount = trim(authPost('montant'));
                    $dueObj = DateTimeImmutable::createFromFormat('!Y-m-d', $due);
                    if ($userId < 1 || $reference === '' || mb_strlen($reference)>65 ||
                        !in_array($provider, ['STEG','SONEDE'], true) || $label === '' || mb_strlen($label)>160 ||
                        $period === '' || mb_strlen($period)>120 || !$dueObj || $dueObj->format('Y-m-d') !== $due ||
                        !preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D', $amount) || (float)$amount <= 0) {
                        throw new RuntimeException('Vérifiez le citoyen, la référence, le fournisseur, la période, la date et le montant (DT).');
                    }
                    $q = $db->prepare('SELECT COUNT(*) FROM utilisateur WHERE idUtilisateur=? AND actif=1');
                    $q->execute([$userId]);
                    if (!(int)$q->fetchColumn()) throw new RuntimeException('Choisissez un utilisateur actif.');
                    if ($action === 'invoice_add') {
                        $q = $db->prepare('INSERT INTO facture(idUtilisateur,referenceFacture,fournisseur,libelle,periode,dateEcheance,montant) VALUES(?,?,?,?,?,?,?)');
                        $q->execute([$userId,$reference,$provider,$label,$period,$due,$amount]);
                        $this->guardianCheck($db, (int)$db->lastInsertId());
                    } else {
                        if ($id < 1) throw new RuntimeException('Facture inconnue.');
                        $this->assertNoPlan($db, $id, 'modifiée');
                        $q = $db->prepare("UPDATE facture SET idUtilisateur=?,referenceFacture=?,fournisseur=?,libelle=?,periode=?,dateEcheance=?,montant=? WHERE idFacture=? AND statut='impayee'");
                        $q->execute([$userId,$reference,$provider,$label,$period,$due,$amount,$id]);
                        if (!$q->rowCount()) {
                            $s=$db->prepare("SELECT COUNT(*) FROM facture WHERE idFacture=? AND statut='payee'"); $s->execute([$id]);
                            if ($s->fetchColumn()) throw new RuntimeException('Une facture réglée ne peut pas être modifiée.');
                        } else {
                            $this->guardianCheck($db, $id);
                        }
                    }
                } elseif ($action === 'invoice_delete') {
                    if ($id < 1) throw new RuntimeException('Facture inconnue.');
                    $this->assertNoPlan($db, $id, 'supprimée');
                    $q=$db->prepare("DELETE FROM facture WHERE idFacture=? AND statut='impayee'");
                    $q->execute([$id]);
                    if (!$q->rowCount()) throw new RuntimeException('Facture réglée ou inexistante : suppression impossible.');
                } elseif ($action === 'invoice_pay') {
                    if ($id < 1) throw new RuntimeException('Facture inconnue.');
                    $this->assertNoPlan($db, $id, 'encaissée en une fois');
                    if (BillingGuardian::isBlocked($db, $id)) throw new RuntimeException('Facture signalée comme doublon potentiel : traitez d\'abord l\'anomalie (confirmer ou rejeter).');
                    [$modeLabel, $detail] = $this->validatePayment();
                    $this->ensureDetailColumn($db);
                    $db->beginTransaction();
                    $q=$db->prepare('SELECT montant,statut FROM facture WHERE idFacture=? FOR UPDATE');$q->execute([$id]);
                    $invoice = $q->fetch(PDO::FETCH_ASSOC);
                    if (!$invoice) throw new RuntimeException('Facture inexistante.');
                    if ($invoice['statut'] !== 'impayee') throw new RuntimeException('Facture déjà réglée.');
                    $db->prepare('INSERT IGNORE INTO mode_paiement(libelle,description) VALUES(?,?)')->execute([$modeLabel,'Paiement simulé administrateur']);
                    $mode = $db->prepare('SELECT idMode FROM mode_paiement WHERE libelle=?');
                    $mode->execute([$modeLabel]);
                    $modeId = $mode->fetchColumn();
                    if (!$modeId) throw new RuntimeException('Mode de paiement introuvable.');
                    $q = $db->prepare("UPDATE facture SET statut='payee',idMode=?,datePaiement=NOW(),referencePaiement=?,detailPaiement=? WHERE idFacture=? AND statut='impayee'");
                    $q->execute([$modeId,'SIM-'.bin2hex(random_bytes(12)),$detail,$id]);
                    if ($q->rowCount() !== 1) throw new RuntimeException('Facture déjà réglée.');
                    $db->commit();
                    BillingGuardian::stopForInvoice($db, $id);
                } elseif ($action === 'anomaly_confirm' || $action === 'anomaly_reject') {
                    if ($id < 1) throw new RuntimeException('Anomalie inconnue.');
                    BillingGuardian::resolveAnomaly($db, $id, (int)$_SESSION['user']['id'], $action === 'anomaly_confirm' ? 'confirmee' : 'rejetee', authPost('commentaire'));
                } elseif ($action === 'guardian_run') {
                    $n = BillingGuardian::scan($db);
                    $d = 0;
                    foreach ($db->query('SELECT idFacture FROM facture')->fetchAll(PDO::FETCH_COLUMN) as $fid) $d += BillingGuardian::detectDuplicates($db, (int)$fid);
                    header('Location: index.php?page=factures&ok=1&relances=' . $n . '&doublons=' . $d, true, 303);
                    exit;
                } elseif ($action === 'rule_save') {
                    $prov = authPost('fournisseur');
                    $v = array_map(static fn($k) => filter_var(authPost($k), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 365]]), ['joursPreventif','joursUrgent','joursAvertissement','joursCoupure']);
                    if (!in_array($prov, ['STEG','SONEDE'], true) || in_array(false, $v, true) || $v[0] <= $v[1] || $v[2] < 1 || $v[3] < $v[2]) {
                        throw new RuntimeException('Règle invalide : préventif > urgent, avertissement ≥ 1 et coupure ≥ avertissement (jours).');
                    }
                    $db->prepare('UPDATE regle_coupure SET joursPreventif=?,joursUrgent=?,joursAvertissement=?,joursCoupure=? WHERE fournisseur=?')->execute([...$v, $prov]);
                } else {
                    throw new RuntimeException('Action inconnue.');
                }
                header('Location: index.php?page=factures&ok=1',true,303);
                exit;
            }
            $users=$db->query('SELECT idUtilisateur,nom,prenom,email FROM utilisateur WHERE actif=1 ORDER BY nom,prenom')->fetchAll(PDO::FETCH_ASSOC);
            $this->ensureDetailColumn($db);
            $invoices=$db->query("SELECT f.*,u.nom,u.prenom,u.email,m.libelle AS modePaiement, pl.idPlan,pl.nbEcheances AS planN,(SELECT COALESCE(SUM(e.montantPaye),0) FROM echeance e WHERE e.idPlan=pl.idPlan) AS planPaye,(SELECT COUNT(*) FROM echeance e WHERE e.idPlan=pl.idPlan AND e.statut='payee') AS planPayees, CASE WHEN f.statut='payee' THEN f.idFacture ELSE NULL END AS idPaiement FROM facture f JOIN utilisateur u ON u.idUtilisateur=f.idUtilisateur LEFT JOIN mode_paiement m ON m.idMode=f.idMode LEFT JOIN plan_paiement pl ON pl.idFacture=f.idFacture ORDER BY f.idFacture DESC")->fetchAll(PDO::FETCH_ASSOC);
            $payments=array_values(array_filter($invoices,static fn($f)=>$f['idPaiement']!==null));
            $guardian = $this->guardianData($db);
            if (isset($_GET['edit'])) foreach ($invoices as $f) if ((int)$f['idFacture']===(int)$_GET['edit'] && $f['idPaiement']===null) {$edit=$f;break;}
        } catch (PDOException $e) {
            if (isset($db) && $db->inTransaction()) $db->rollBack();
            if ($e->getCode()==='23000' && stripos($e->getMessage(),'plan_paiement')!==false) $error='Cette facture possède un plan de paiement échelonné : action impossible.'; else
            $error=$e->getCode()==='23000' ? 'Référence déjà utilisée ou facture déjà réglée. Impossible de modifier cette opération.' : 'Erreur MySQL : importez database_factures.sql dans civlink_auth.';
        } catch (RuntimeException $e) {
            if (isset($db) && $db->inTransaction()) $db->rollBack();
            $error=$e->getMessage();
        }
        $this->render('factures', compact('error','users','invoices','payments','edit','guardian'), 'Factures et paiements', 'factures');
    }

    /** Détection de doublons après création/modification ; ne doit jamais bloquer l'enregistrement de la facture. */
    private function guardianCheck(PDO $db, int $idFacture): void
    {
        try { BillingGuardian::detectDuplicates($db, $idFacture); } catch (Throwable $e) { error_log('BillingGuardian: ' . $e->getMessage()); }
    }

    private function assertNoPlan(PDO $db, int $idFacture, string $verb): void
    {
        $q = $db->prepare('SELECT COUNT(*) FROM plan_paiement WHERE idFacture=?');
        $q->execute([$idFacture]);
        if ((int)$q->fetchColumn()) throw new RuntimeException("Cette facture possède un plan de paiement échelonné : elle ne peut pas être $verb.");
    }

    private function guardianData(PDO $db): array
    {
        $g = ['loaded' => true];
        $g['rules'] = BillingGuardian::rules($db);
        $g['anomalies'] = $db->query("SELECT a.*,f.referenceFacture,f.fournisseur,f.periode,f.montant,f.statut AS factureStatut,o.referenceFacture AS refOriginale,u.nom,u.prenom FROM facture_anomalie a JOIN facture f ON f.idFacture=a.idFacture JOIN facture o ON o.idFacture=a.idFactureOriginale JOIN utilisateur u ON u.idUtilisateur=f.idUtilisateur ORDER BY (a.statut='a_verifier') DESC,a.idAnomalie DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
        $g['notifications'] = $db->query("SELECT n.*,f.referenceFacture,u.nom,u.prenom FROM facture_notification n JOIN facture f ON f.idFacture=n.idFacture JOIN utilisateur u ON u.idUtilisateur=n.idUtilisateur WHERE n.niveau<>'anomalie_admin' ORDER BY n.idNotification DESC LIMIT 60")->fetchAll(PDO::FETCH_ASSOC);
        $g['plans'] = PaymentPlan::adminList($db);
        return $g;
    }

    /** Colonne de détail du paiement (4 derniers chiffres de carte, infos de virement...). */
    private function ensureDetailColumn(PDO $db): void
    {
        $q = $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='facture' AND COLUMN_NAME='detailPaiement'");
        if (!(int)$q->fetchColumn()) {
            $db->exec('ALTER TABLE facture ADD COLUMN detailPaiement VARCHAR(255) NULL AFTER datePaiement');
        }
    }

    /**
     * Valide la simulation de paiement selon le mode choisi.
     * @return array{0:string,1:?string} [libellé du mode, détail à conserver]
     *         Aucune donnée sensible n'est conservée (jamais le numéro complet ni le CVV).
     */
    private function validatePayment(): array
    {
        $mode = authPost('modePaiement');
        $clean = static fn(string $v): string => trim(preg_replace('/\s+/u', ' ', $v));

        if ($mode === 'especes') {
            // Paiement au bureau : aucune information supplémentaire.
            return ['Espèces (bureau)', 'Encaissé au bureau'];
        }

        if ($mode === 'carte') {
            $holder = $clean(authPost('carteTitulaire'));
            $number = preg_replace('/[\s-]+/', '', authPost('carteNumero'));
            $expiry = trim(authPost('carteExpiration'));
            $cvv    = trim(authPost('carteCvv'));
            if ($holder === '' || mb_strlen($holder) > 80 || !preg_match('/^[\p{L}][\p{L} \'.-]*$/u', $holder)) {
                throw new RuntimeException('Carte : nom du titulaire invalide.');
            }
            if (!preg_match('/^\d{16}$/D', $number)) {
                throw new RuntimeException('Carte : le numéro doit contenir 16 chiffres.');
            }
            if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/D', $expiry, $m)) {
                throw new RuntimeException('Carte : date d\'expiration invalide (format MM/AA).');
            }
            $expEnd = new DateTimeImmutable(sprintf('20%s-%s-01', $m[2], $m[1]));
            if ($expEnd->modify('last day of this month 23:59:59') < new DateTimeImmutable('now')) {
                throw new RuntimeException('Carte : la carte est expirée.');
            }
            if (!preg_match('/^\d{3}$/D', $cvv)) {
                throw new RuntimeException('Carte : le code CVV doit contenir 3 chiffres.');
            }
            return ['Carte bancaire', 'Carte •••• ' . substr($number, -4) . ' — ' . mb_strtoupper($holder) . ' — exp. ' . $expiry];
        }

        if ($mode === 'virement') {
            $holder = $clean(authPost('virTitulaire'));
            $bank   = $clean(authPost('virBanque'));
            $rib    = preg_replace('/[\s-]+/', '', authPost('virRib'));
            $ref    = $clean(authPost('virReference'));
            $date   = authPost('virDate');
            $banks  = ['BIAT','STB','BNA','Amen Bank','Attijari Bank','ATB','UIB','UBCI','BH Bank','BT','Zitouna','Autre'];
            if ($holder === '' || mb_strlen($holder) > 80 || !preg_match('/^[\p{L}][\p{L} \'.-]*$/u', $holder)) {
                throw new RuntimeException('Virement : nom du donneur d\'ordre invalide.');
            }
            if (!in_array($bank, $banks, true)) {
                throw new RuntimeException('Virement : choisissez la banque émettrice.');
            }
            if (!preg_match('/^\d{20}$/D', $rib)) {
                throw new RuntimeException('Virement : le RIB doit contenir 20 chiffres.');
            }
            if (!preg_match('/^[A-Za-z0-9\-]{6,30}$/D', $ref)) {
                throw new RuntimeException('Virement : référence de l\'opération invalide (6 à 30 caractères).');
            }
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date || $d > new DateTimeImmutable('today')) {
                throw new RuntimeException('Virement : date de l\'opération invalide.');
            }
            return ['Virement bancaire', 'Virement ' . $bank . ' — RIB •••• ' . substr($rib, -4) . ' — réf. ' . $ref . ' — du ' . $d->format('d/m/Y')];
        }

        throw new RuntimeException('Choisissez un mode de paiement.');
    }
}
