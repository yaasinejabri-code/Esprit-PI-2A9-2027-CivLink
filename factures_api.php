<?php
/** Factures fictives du citoyen connecté ; aucune donnée bancaire. */
require_once __DIR__ . '/../../../Models/Auth.php';
require_once __DIR__ . '/../../../Models/PaymentPlan.php';
authStart();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

function facResponse(int $code, array $data): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$uid = (int)($_SESSION['user']['id'] ?? 0);
if (!$uid) facResponse(401, ['error'=>'Connectez-vous pour consulter vos factures.']);
try {
    $db = authDb();
    $u=$db->prepare('SELECT actif FROM utilisateur WHERE idUtilisateur=?');$u->execute([$uid]);
    if (!(int)$u->fetchColumn()) facResponse(403, ['error'=>'Compte désactivé.']);
    BillingGuardian::ensureSchema($db);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        try { BillingGuardian::scan($db, $uid); } catch (Throwable $e) { error_log('BillingGuardian: ' . $e->getMessage()); }
        $q=$db->prepare("SELECT f.idFacture AS internalId,f.referenceFacture AS id,f.fournisseur AS provider,f.libelle AS name,f.periode AS period,f.dateEcheance AS due,f.montant AS amount, (f.statut='payee') AS paid, DATE(f.datePaiement) AS paidOn FROM facture f WHERE f.idUtilisateur=? ORDER BY f.dateEcheance DESC,f.idFacture DESC");
        $q->execute([$uid]);
        $rows=$q->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as &$r){$r['amount']=(float)$r['amount'];$r['paid']=(bool)$r['paid'];$r['blocked']=!$r['paid'] && BillingGuardian::isBlocked($db,(int)$r['internalId']);
            $r['plan']=PaymentPlan::summaryFor($db,$uid,(int)$r['internalId']);
            $r['canPlan']=!$r['paid'] && !$r['plan'] && PaymentPlan::eligibility($db,$uid,(int)$r['internalId'])['eligible'];}
        unset($r);
        $ph=$db->prepare('SELECT telephone FROM utilisateur WHERE idUtilisateur=?');$ph->execute([$uid]);
        facResponse(200,['invoices'=>$rows,'alerts'=>BillingGuardian::alertsFor($db,$uid),'notifications'=>BillingGuardian::notificationsFor($db,$uid),'phone'=>$ph->fetchColumn()?:null]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: GET, POST'); facResponse(405,['error'=>'Méthode non autorisée.']); }
    $data=json_decode(file_get_contents('php://input'),true);
    if (!is_array($data) || !is_string($data['csrf']??null) || !hash_equals(authToken(),$data['csrf'])) facResponse(403,['error'=>'Session expirée. Rechargez la page.']);
    if (($data['action']??'') === 'phone') {
        $raw = preg_replace('/[\s.\-()]+/', '', (string)($data['phone']??''));
        if ($raw === '') { $db->prepare('UPDATE utilisateur SET telephone=NULL WHERE idUtilisateur=?')->execute([$uid]); facResponse(200,['ok'=>true,'phone'=>null]); }
        if (preg_match('/^\d{8}$/D',$raw)) $raw='+216'.$raw;
        if (!preg_match('/^\+\d{8,15}$/D',$raw)) facResponse(400,['error'=>'Numéro invalide (8 chiffres ou format international +216…).']);
        $db->prepare('UPDATE utilisateur SET telephone=? WHERE idUtilisateur=?')->execute([$raw,$uid]);
        facResponse(200,['ok'=>true,'phone'=>$raw]);
    }
    if (($data['action']??'') === 'read_notifications') {
        $db->prepare("UPDATE facture_notification SET lu=1 WHERE idUtilisateur=? AND niveau<>'anomalie_admin'")->execute([$uid]);
        facResponse(200,['ok'=>true]);
    }
    if (($data['action']??'') !== 'pay' || !filter_var($data['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])) facResponse(400,['error'=>'Paiement invalide.']);
    $db->beginTransaction();
    $q=$db->prepare('SELECT montant,statut FROM facture WHERE idFacture=? AND idUtilisateur=? FOR UPDATE');
    $q->execute([(int)$data['id'],$uid]);
    $invoice = $q->fetch(PDO::FETCH_ASSOC);
    if (!$invoice) { $db->rollBack(); facResponse(404,['error'=>'Facture introuvable.']); }
    if ($invoice['statut'] !== 'impayee') { $db->rollBack(); facResponse(409,['error'=>'Cette facture est déjà réglée.']); }
    $pl=$db->prepare('SELECT COUNT(*) FROM plan_paiement WHERE idFacture=?');$pl->execute([(int)$data['id']]);
    if ((int)$pl->fetchColumn()) { $db->rollBack(); facResponse(409,['error'=>'Cette facture est réglée par échéances : payez les échéances depuis l\'échéancier.']); }
    if (BillingGuardian::isBlocked($db,(int)$data['id'])) { $db->rollBack(); facResponse(409,['error'=>'Facture en cours de vérification (doublon possible) : contactez l\'administration avant de payer.']); }
    $mode = $db->prepare('SELECT idMode FROM mode_paiement WHERE libelle=?');
    $mode->execute(['simulation']);
    $modeId = $mode->fetchColumn();
    if (!$modeId) { $db->rollBack(); facResponse(500,['error'=>'Mode de paiement absent.']); }
    $q=$db->prepare("UPDATE facture SET statut='payee',idMode=?,datePaiement=NOW(),referencePaiement=? WHERE idFacture=? AND idUtilisateur=? AND statut='impayee'");
    $q->execute([$modeId,'SIM-'.bin2hex(random_bytes(12)),(int)$data['id'],$uid]);
    if ($q->rowCount() !== 1) { $db->rollBack(); facResponse(409,['error'=>'Cette facture est déjà réglée.']); }
    $db->commit();
    BillingGuardian::stopForInvoice($db,(int)$data['id']);
    facResponse(200,['ok'=>true,'paidOn'=>date('Y-m-d')]);
} catch(PDOException $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    facResponse(500,['error'=>$e->getCode()==='23000'?'Cette facture est déjà réglée.':'Erreur serveur. Vérifiez que database_factures.sql est importé.']);
} catch(Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    facResponse(500,['error'=>'Erreur du serveur.']);
}
