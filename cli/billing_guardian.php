<?php
/**
 * Exécution planifiée du Billing Guardian (cron / Planificateur de tâches Windows) :
 *   php cli/billing_guardian.php
 * Envoie les relances dues (une seule par niveau/canal/jour) et détecte les doublons.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI uniquement.'); }
require_once __DIR__ . '/../Models/Auth.php';
require_once __DIR__ . '/../Models/BillingGuardian.php';
$db = authDb();
$relances = BillingGuardian::scan($db);
$doublons = 0;
foreach ($db->query('SELECT idFacture FROM facture')->fetchAll(PDO::FETCH_COLUMN) as $id) $doublons += BillingGuardian::detectDuplicates($db, (int)$id);
echo date('c') . " relances créées : $relances ; nouveaux doublons : $doublons\n";
