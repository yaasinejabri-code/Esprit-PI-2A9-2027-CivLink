<?php
/** Partial back-office : Billing Guardian (anomalies, règles, relances) + plans de paiement. Inclus par factures.php. */
if (!defined('CIVLINK_BACKOFFICE_RENDER')) { http_response_code(403); exit('Accès direct interdit.'); }
if (empty($guardian['loaded'])) return;   // erreur lors de l'action : les listes ne sont pas chargées (comportement existant du module)
$gLevel = ['preventif'=>'Préventif','urgent'=>'Urgent','avertissement'=>'Avertissement formel','doublon'=>'Doublon'];
$gStatus = ['simule'=>'SIMULÉ','envoye'=>'Envoyé','echec'=>'Échec','en_attente'=>'En attente'];
$gAnom = ['a_verifier'=>'À vérifier','confirmee'=>'Doublon confirmé','rejetee'=>'Rejetée'];
?>
<style>
    .civ-fac .gtable-wrap { overflow-x: auto; }
    .civ-fac .pill.warn { background: #fee2e2; color: #991b1b; }
    .civ-fac .pill.sim { background: #e0e7ff; color: #3730a3; }
    .civ-fac .gform { display: inline-flex; gap: 6px; align-items: center; flex-wrap: wrap; }
    .civ-fac .gform input[type=text], .civ-fac .gform input[type=number] { padding: 6px 8px; border: 1px solid #d1d5db; border-radius: 8px; max-width: 150px; }
    .civ-fac .rules-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 14px; }
    .civ-fac .rule-card { border: 1px solid #e5e7eb; border-radius: 12px; padding: 14px; }
    .civ-fac .rule-card label { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; margin-top: 6px; }
    .civ-fac .rule-card input { width: 70px; padding: 4px 6px; border: 1px solid #d1d5db; border-radius: 6px; }
    .civ-fac .bar { height: 8px; background: #e5e7eb; border-radius: 99px; overflow: hidden; min-width: 90px; }
    .civ-fac .bar > i { display: block; height: 100%; background: #16a34a; }
</style>

<?php if (isset($_GET['relances'])): ?>
    <div class="notice good">Analyse terminée : <?= (int)$_GET['relances'] ?> relance(s) créée(s), <?= (int)($_GET['doublons'] ?? 0) ?> nouveau(x) doublon(s) détecté(s).</div>
<?php endif; ?>

<section class="panel" id="guardian">
    <h2>Billing Guardian — anomalies de doublons (<?= count(array_filter($guardian['anomalies'], fn($a) => $a['statut'] === 'a_verifier')) ?> à vérifier)</h2>
    <p class="muted">Comparaison : référence normalisée, citoyen, fournisseur, période et montant. Tant qu'une anomalie n'est pas rejetée, le paiement de la facture suspecte est suspendu côté citoyen.</p>
    <form method="post" class="gform">
        <input type="hidden" name="csrf" value="<?= facBe(authToken()) ?>">
        <input type="hidden" name="action" value="guardian_run">
        <button class="button secondary tiny" type="submit">Lancer l'analyse maintenant (relances + doublons)</button>
    </form>
    <div class="gtable-wrap">
    <table>
        <thead><tr><th>Facture suspecte</th><th>Citoyen</th><th>Doublon de</th><th>Critères</th><th>Statut</th><th>Décision</th></tr></thead>
        <tbody>
        <?php foreach ($guardian['anomalies'] as $a): ?>
            <tr>
                <td><?= facBe($a['referenceFacture']) ?><br><small class="muted"><?= facBe($a['fournisseur'] . ' · ' . $a['periode'] . ' · ' . number_format((float)$a['montant'], 3, ',', ' ')) ?> DT</small></td>
                <td><?= facBe($a['prenom'] . ' ' . $a['nom']) ?></td>
                <td><?= facBe($a['refOriginale']) ?></td>
                <td><small><?= facBe($a['criteres']) ?></small></td>
                <td><span class="pill <?= $a['statut'] === 'rejetee' ? 'paid' : 'warn' ?>"><?= facBe($gAnom[$a['statut']]) ?></span></td>
                <td>
                <?php if ($a['statut'] === 'a_verifier'): ?>
                    <form method="post" class="gform">
                        <input type="hidden" name="csrf" value="<?= facBe(authToken()) ?>">
                        <input type="hidden" name="id" value="<?= (int)$a['idAnomalie'] ?>">
                        <input type="text" name="commentaire" maxlength="255" placeholder="Commentaire (optionnel)">
                        <button class="button danger tiny" name="action" value="anomaly_confirm" type="submit">Confirmer le doublon</button>
                        <button class="button tiny" name="action" value="anomaly_reject" type="submit">Rejeter (pas un doublon)</button>
                    </form>
                <?php else: ?>
                    <small class="muted"><?= facBe($a['commentaire'] ?? '') ?> <?= $a['dateDecision'] ? '(' . facBe($a['dateDecision']) . ')' : '' ?></small>
                <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$guardian['anomalies']): ?><tr><td colspan="6" class="muted">Aucune anomalie détectée.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>

<section class="panel">
    <h2>Règles de relance et de coupure (jours)</h2>
    <p class="muted">Préventif : X jours avant l'échéance · Urgent : Y jours avant ou en retard · Avertissement formel : après Z jours de retard · Risque de coupure confirmé : après W jours de retard.</p>
    <div class="rules-grid">
    <?php foreach ($guardian['rules'] as $prov => $r): ?>
        <form method="post" class="rule-card">
            <strong><?= facBe($prov) ?></strong>
            <input type="hidden" name="csrf" value="<?= facBe(authToken()) ?>">
            <input type="hidden" name="action" value="rule_save">
            <input type="hidden" name="fournisseur" value="<?= facBe($prov) ?>">
            <label>Préventif (avant échéance) <input type="number" min="1" max="365" name="joursPreventif" value="<?= (int)$r['joursPreventif'] ?>"></label>
            <label>Urgent (avant échéance) <input type="number" min="0" max="365" name="joursUrgent" value="<?= (int)$r['joursUrgent'] ?>"></label>
            <label>Avertissement formel (retard) <input type="number" min="1" max="365" name="joursAvertissement" value="<?= (int)$r['joursAvertissement'] ?>"></label>
            <label>Risque de coupure (retard) <input type="number" min="1" max="365" name="joursCoupure" value="<?= (int)$r['joursCoupure'] ?>"></label>
            <button class="button secondary tiny" type="submit">Enregistrer</button>
        </form>
    <?php endforeach; ?>
    </div>
</section>

<section class="panel">
    <h2>Journal des notifications</h2>
    <p class="muted">Les envois SMS / appels / e-mails marqués « SIMULÉ » n'ont pas été réellement transmis (aucun fournisseur configuré dans Models/billing_config.php).</p>
    <div class="gtable-wrap">
    <table>
        <thead><tr><th>Date</th><th>Citoyen</th><th>Facture</th><th>Niveau</th><th>Canal</th><th>Statut</th><th>Message envoyé</th><th>Détail</th></tr></thead>
        <tbody>
        <?php foreach ($guardian['notifications'] as $n): ?>
            <tr>
                <td><small><?= facBe($n['dateCreation']) ?></small></td>
                <td><?= facBe($n['prenom'] . ' ' . $n['nom']) ?></td>
                <td><?= facBe($n['referenceFacture']) ?></td>
                <td><?= facBe($gLevel[$n['niveau']] ?? $n['niveau']) ?></td>
                <td><?= facBe($n['canal']) ?></td>
                <td><span class="pill <?= $n['statut'] === 'simule' ? 'sim' : ($n['statut'] === 'echec' ? 'warn' : 'paid') ?>"><?= facBe($gStatus[$n['statut']] ?? $n['statut']) ?></span></td>
                <td><small><?= facBe($n['message']) ?></small></td>
                <td><small class="muted"><?= facBe($n['detailEnvoi'] ?? '') ?></small></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$guardian['notifications']): ?><tr><td colspan="8" class="muted">Aucune notification pour le moment.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>

<section class="panel">
    <h2>Plans de paiement échelonné (<?= count($guardian['plans']) ?>)</h2>
    <div class="gtable-wrap">
    <table>
        <thead><tr><th>Facture</th><th>Citoyen</th><th>Échéances</th><th>Payé / Total</th><th>Progression</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach ($guardian['plans'] as $p): $pct = (float)$p['montantTotal'] > 0 ? min(100, round((float)$p['totalPaye'] / (float)$p['montantTotal'] * 100)) : 0; ?>
            <tr>
                <td><?= facBe($p['referenceFacture']) ?></td>
                <td><?= facBe($p['prenom'] . ' ' . $p['nom']) ?></td>
                <td><?= (int)$p['nbEcheances'] ?><?= (int)$p['enRetard'] ? ' <span class="pill warn">' . (int)$p['enRetard'] . ' en retard</span>' : '' ?></td>
                <td><?= facBe(number_format((float)$p['totalPaye'], 3, ',', ' ')) ?> / <?= facBe(number_format((float)$p['montantTotal'], 3, ',', ' ')) ?> DT</td>
                <td><div class="bar"><i style="width:<?= (int)$pct ?>%"></i></div><small><?= (int)$pct ?> %</small></td>
                <td><span class="pill <?= $p['statut'] === 'solde' ? 'paid' : '' ?>"><?= $p['statut'] === 'solde' ? 'Soldé' : 'Actif' ?></span></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$guardian['plans']): ?><tr><td colspan="6" class="muted">Aucun plan de paiement.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
