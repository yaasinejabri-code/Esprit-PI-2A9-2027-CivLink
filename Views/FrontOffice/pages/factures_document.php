<?php
/**
 * Téléchargement sécurisé des documents PDF :
 *   ?type=recu&id=<idPaiement>      reçu d'une échéance
 *   ?type=releve&plan=<idPlan>      relevé complet du plan
 * Un citoyen ne peut accéder qu'à SES documents ; un administrateur actif peut consulter tous les documents.
 * Les refus renvoient 404 (aucune fuite sur l'existence d'un document d'autrui).
 */
require_once __DIR__ . '/../../../Models/Auth.php';
require_once __DIR__ . '/../../../Models/PaymentDocuments.php';
authStart();

function docFail(int $code, string $msg): never { http_response_code($code); header('Content-Type: text/plain; charset=utf-8'); exit($msg); }

$uid = (int)($_SESSION['user']['id'] ?? 0);
if (!$uid) docFail(401, 'Connectez-vous pour télécharger vos documents.');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { header('Allow: GET'); docFail(405, 'Méthode non autorisée.'); }

try {
    $db = authDb();
    BillingGuardian::ensureSchema($db);
    $q = $db->prepare('SELECT u.actif,r.nomRole FROM utilisateur u JOIN role r ON r.idRole=u.idRole WHERE u.idUtilisateur=?');
    $q->execute([$uid]);
    $me = $q->fetch(PDO::FETCH_ASSOC);
    if (!$me || !(int)$me['actif']) docFail(403, 'Compte désactivé.');
    $owner = $me['nomRole'] === 'administrateur' ? null : $uid;   // null = pas de restriction de propriétaire (administrateur)

    $type = $_GET['type'] ?? '';
    if ($type === 'recu') {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $r = $id ? PaymentPlan::receipt($db, $id, $owner) : null;
        if (!$r) docFail(404, 'Document introuvable.');
        $pdf = PaymentDocuments::receipt($r);
        $name = 'Recu-' . $r['numeroRecu'] . '.pdf';
    } elseif ($type === 'releve') {
        $id = filter_var($_GET['plan'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $plan = $id ? PaymentPlan::get($db, $id, $owner) : null;
        if (!$plan) docFail(404, 'Document introuvable.');
        $pdf = PaymentDocuments::statement($plan);
        $name = 'Releve-' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $plan['referenceFacture']) . '.pdf';
    } else {
        docFail(400, 'Type de document inconnu.');
    }
} catch (Throwable $e) {
    error_log('factures_document: ' . $e->getMessage());
    docFail(500, 'Erreur lors de la génération du document.');
}
header('Content-Type: application/pdf');
header('Content-Disposition: ' . (isset($_GET['inline']) ? 'inline' : 'attachment') . '; filename="' . $name . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo $pdf;
