<?php
/** API JSON du paiement échelonné (citoyen connecté uniquement). Paiements SIMULÉS. */
require_once __DIR__ . '/../../../Models/Auth.php';
require_once __DIR__ . '/../../../Models/PaymentPlan.php';
authStart();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

function planResponse(int $code, array $data): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function planId($v): ?int { $i = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]); return $i === false ? null : $i; }

$uid = (int)($_SESSION['user']['id'] ?? 0);
if (!$uid) planResponse(401, ['error' => 'Connectez-vous pour gérer vos paiements.']);
try {
    $db = authDb();
    BillingGuardian::ensureSchema($db);
    $u = $db->prepare('SELECT actif FROM utilisateur WHERE idUtilisateur=?'); $u->execute([$uid]);
    if (!(int)$u->fetchColumn()) planResponse(403, ['error' => 'Compte désactivé.']);

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $inv = planId($_GET['invoice'] ?? null);
        if (!$inv) planResponse(400, ['error' => 'Facture invalide.']);
        $idPlan = PaymentPlan::planIdForInvoice($db, $uid, $inv);
        if ($idPlan) planResponse(200, ['plan' => PaymentPlan::get($db, $idPlan, $uid)]);
        planResponse(200, ['plan' => null, 'eligibility' => PaymentPlan::eligibility($db, $uid, $inv)]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: GET, POST'); planResponse(405, ['error' => 'Méthode non autorisée.']); }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data) || !is_string($data['csrf'] ?? null) || !hash_equals(authToken(), $data['csrf'])) planResponse(403, ['error' => 'Session expirée. Rechargez la page.']);

    $action = $data['action'] ?? '';
    if ($action === 'create') {
        $inv = planId($data['invoice'] ?? null); $n = planId($data['n'] ?? null);
        if (!$inv || !$n) planResponse(400, ['error' => 'Demande invalide.']);
        $idPlan = PaymentPlan::create($db, $uid, $inv, $n);
        planResponse(200, ['ok' => true, 'plan' => PaymentPlan::get($db, $idPlan, $uid)]);
    }
    if ($action === 'pay') {
        $ech = planId($data['echeance'] ?? null);
        if (!$ech) planResponse(400, ['error' => 'Échéance invalide.']);
        $res = PaymentPlan::pay($db, $uid, $ech, is_string($data['mode'] ?? null) ? $data['mode'] : '', is_string($data['key'] ?? null) ? $data['key'] : '');
        $row = $db->prepare('SELECT idPlan FROM echeance WHERE idEcheance=?'); $row->execute([$ech]);
        planResponse(200, ['ok' => true, 'receipt' => $res, 'plan' => PaymentPlan::get($db, (int)$row->fetchColumn(), $uid)]);
    }
    planResponse(400, ['error' => 'Action inconnue.']);
} catch (PaymentPlanException $e) {
    planResponse($e->httpCode, ['error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('factures_plan_api: ' . $e->getMessage());
    planResponse(500, ['error' => 'Erreur du serveur.']);
}
