<?php
if (!defined('CIVLINK_BACKOFFICE_RENDER')) { http_response_code(403); exit; }
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$demEdit = $editDemarche ?? null;
$docEdit = $editDocument ?? null;
?>
<style>
.dm-wrap{color:#243346}.dark .dm-wrap{color:#e5e7eb}.dm-wrap h1{font-size:26px;font-weight:750;margin-bottom:8px}.dm-wrap h2{font-size:19px;font-weight:700;margin-bottom:16px}.dm-wrap .lead{color:#64748b;margin-bottom:18px}.dm-wrap .panel{background:#fff;border:1px solid #e5e7eb;border-radius:15px;padding:22px;margin:18px 0}.dark .dm-wrap .panel{background:#1f2937;border-color:#374151}.dm-wrap .fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.dm-wrap label{display:block;font-size:13px;font-weight:650}.dm-wrap input:not([type=checkbox]),.dm-wrap textarea,.dm-wrap select{display:block;width:100%;margin-top:6px;padding:10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#17253b}.dark .dm-wrap input:not([type=checkbox]),.dark .dm-wrap textarea,.dark .dm-wrap select{background:#111827;color:#fff;border-color:#475569}.dm-wrap .wide{grid-column:1/-1}.dm-wrap .btn{display:inline-block;padding:9px 14px;border:0;border-radius:8px;background:#f7941d;color:white;font-weight:700;text-decoration:none;cursor:pointer;margin:5px 4px 0 0}.dm-wrap .muted{background:#eef1f5;color:#263449}.dm-wrap .danger{background:#b91c1c}.dm-wrap .table-scroll{overflow:auto}.dm-wrap table{width:100%;min-width:720px;border-collapse:collapse}.dm-wrap th,.dm-wrap td{padding:11px;text-align:left;border-bottom:1px solid #e5e7eb;vertical-align:top}.dark .dm-wrap th,.dark .dm-wrap td{border-color:#374151}.dm-wrap th{font-size:12px;color:#64748b}.dm-wrap .notice{padding:12px 15px;border-radius:8px;background:#fff7ed;color:#9a3412;margin:12px 0}.dm-wrap .success{background:#ecfdf5;color:#047857}.dm-wrap .check{display:flex;align-items:center;gap:8px;margin-top:10px}.dm-wrap .check input{width:auto}@media(max-width:650px){.dm-wrap .fields{grid-template-columns:1fr}.dm-wrap .panel{padding:15px}}
</style>
<div class="dm-wrap">
  <h1>Gestion des démarches</h1>
  <p class="lead">Gérez les deux entités du module : une démarche et ses documents requis. L’administration est sélectionnée depuis les administrations existantes.</p>
  <?php if (!empty($error)): ?><div class="notice" role="alert"><?= $e($error) ?></div><?php endif; ?>
  <?php if (isset($_GET['ok'])): ?><div class="notice success">Opération enregistrée avec succès.</div><?php endif; ?>

  <section class="panel" id="form-demarche">
    <h2><?= $demEdit ? 'Modifier la démarche' : 'Ajouter une démarche' ?></h2>
    <form method="post" action="index.php?page=demarches" id="demarcheForm">
      <input type="hidden" name="csrf" value="<?= $e(authToken()) ?>"><input type="hidden" name="action" value="<?= $demEdit ? 'dem_edit' : 'dem_add' ?>"><input type="hidden" name="id" value="<?= (int)($demEdit['idDemarche'] ?? 0) ?>">
      <div class="fields">
        <label>Administration *<select name="idAdministration" required><option value="">Choisir une administration</option><?php foreach (($admins ?? []) as $a): ?><option value="<?= (int)$a['idAdministration'] ?>" <?= (int)($demEdit['idAdministration'] ?? 0)===(int)$a['idAdministration']?'selected':'' ?>><?= $e($a['nom']) ?></option><?php endforeach; ?></select></label>
        <label>Titre *<input name="titre" maxlength="180" required value="<?= $e($demEdit['titre'] ?? '') ?>"></label>
        <label>Catégorie *<select name="categorie" required><option value="">Choisir une catégorie</option><?php foreach (['commune'=>'Commune','identite'=>'Identité et état civil','eau-energie'=>'Eau et énergie','sante'=>'Santé et social','finances'=>'Poste et finances'] as $catKey=>$catLabel): ?><option value="<?= $e($catKey) ?>" <?= ($demEdit['categorie'] ?? '')===$catKey?'selected':'' ?>><?= $e($catLabel) ?></option><?php endforeach; ?></select></label>
        <label>Délai *<input name="delai" maxlength="120" required value="<?= $e($demEdit['delai'] ?? '') ?>" placeholder="Ex. 3 jours ouvrables"></label>
        <label class="wide">Description *<textarea name="description" rows="3" maxlength="5000" required><?= $e($demEdit['description'] ?? '') ?></textarea></label>
        <label class="wide">Étapes *<textarea name="etapes" rows="5" maxlength="10000" required placeholder="Une étape par ligne. Vous pouvez écrire : Titre | Description"><?= $e($demEdit['etapes'] ?? '') ?></textarea></label>
        <label>Publication<select name="actif"><option value="1" <?= (int)($demEdit['actif'] ?? 1)===1?'selected':'' ?>>Active</option><option value="0" <?= (int)($demEdit['actif'] ?? 1)===0?'selected':'' ?>>Désactivée</option></select></label>
      </div>
      <button class="btn" type="submit"><?= $demEdit ? 'Enregistrer les modifications' : 'Ajouter la démarche' ?></button>
      <?php if ($demEdit): ?><a class="btn muted" href="index.php?page=demarches#form-demarche">Annuler</a><?php endif; ?>
    </form>
  </section>

  <section class="panel"><h2>Démarches enregistrées (<?= count($demarches ?? []) ?>)</h2><div class="table-scroll"><table><thead><tr><th>Titre</th><th>Catégorie</th><th>Administration</th><th>Délai</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
  <?php foreach (($demarches ?? []) as $d): ?><tr><td><strong><?= $e($d['titre']) ?></strong><br><small><?= $e($d['description']) ?></small></td><td><?= $e($d['categorie']) ?></td><td><?= $e($d['administrationNom']) ?></td><td><?= $e($d['delai']) ?></td><td><?= (int)$d['actif'] ? 'Active' : 'Désactivée' ?></td><td><a class="btn muted" href="index.php?page=demarches&amp;editdem=<?= (int)$d['idDemarche'] ?>#form-demarche">Modifier</a><form method="post" style="display:inline" onsubmit="return confirm('Supprimer cette démarche et tous ses documents requis ?')"><input type="hidden" name="csrf" value="<?= $e(authToken()) ?>"><input type="hidden" name="action" value="dem_delete"><input type="hidden" name="id" value="<?= (int)$d['idDemarche'] ?>"><button class="btn danger" type="submit">Supprimer</button></form></td></tr><?php endforeach; ?>
  <?php if (empty($demarches)): ?><tr><td colspan="6">Aucune démarche enregistrée.</td></tr><?php endif; ?></tbody></table></div></section>

  <section class="panel" id="form-document"><h2><?= $docEdit ? 'Modifier le document requis' : 'Ajouter un document requis' ?></h2>
    <form method="post" action="index.php?page=demarches" id="documentForm"><input type="hidden" name="csrf" value="<?= $e(authToken()) ?>"><input type="hidden" name="action" value="<?= $docEdit ? 'doc_edit' : 'doc_add' ?>"><input type="hidden" name="id" value="<?= (int)($docEdit['idDocument'] ?? 0) ?>">
      <div class="fields"><label>Démarche associée *<select name="idDemarche" required><option value="">Choisir une démarche</option><?php foreach (($demarches ?? []) as $d): ?><option value="<?= (int)$d['idDemarche'] ?>" <?= (int)($docEdit['idDemarche'] ?? 0)===(int)$d['idDemarche']?'selected':'' ?>><?= $e($d['titre']) ?></option><?php endforeach; ?></select></label>
      <label>Nom du document *<input name="nom" maxlength="180" required value="<?= $e($docEdit['nom'] ?? '') ?>" placeholder="Copie de la CIN"></label>
      <label class="wide">Description<textarea name="description" rows="2" maxlength="5000"><?= $e($docEdit['description'] ?? '') ?></textarea></label>
      <label class="wide">Chemin / nom du fichier (facultatif)<input name="fichier" maxlength="255" value="<?= $e($docEdit['fichier'] ?? '') ?>" placeholder="uploads/formulaire.pdf"></label>
      <label>Statut<select name="actif"><option value="1" <?= (int)($docEdit['actif'] ?? 1)===1?'selected':'' ?>>Actif</option><option value="0" <?= (int)($docEdit['actif'] ?? 1)===0?'selected':'' ?>>Désactivé</option></select></label></div>
      <button class="btn" type="submit"><?= $docEdit ? 'Enregistrer le document' : 'Ajouter le document' ?></button><?php if ($docEdit): ?><a class="btn muted" href="index.php?page=demarches#form-document">Annuler</a><?php endif; ?>
    </form>
  </section>

  <section class="panel"><h2>Documents requis (<?= count($documents ?? []) ?>)</h2><div class="table-scroll"><table><thead><tr><th>Document</th><th>Démarche</th><th>Description</th><th>Fichier</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
  <?php foreach (($documents ?? []) as $doc): ?><tr><td><strong><?= $e($doc['nom']) ?></strong></td><td><?= $e($doc['demarcheTitre']) ?></td><td><?= $e($doc['description']) ?></td><td><?= $e($doc['fichier']) ?></td><td><?= (int)$doc['actif']?'Actif':'Désactivé' ?></td><td><a class="btn muted" href="index.php?page=demarches&amp;editdoc=<?= (int)$doc['idDocument'] ?>#form-document">Modifier</a><form method="post" style="display:inline" onsubmit="return confirm('Supprimer ce document requis ?')"><input type="hidden" name="csrf" value="<?= $e(authToken()) ?>"><input type="hidden" name="action" value="doc_delete"><input type="hidden" name="id" value="<?= (int)$doc['idDocument'] ?>"><button class="btn danger" type="submit">Supprimer</button></form></td></tr><?php endforeach; ?>
  <?php if (empty($documents)): ?><tr><td colspan="6">Aucun document requis enregistré.</td></tr><?php endif; ?></tbody></table></div></section>
</div>
<script>
(function(){['demarcheForm','documentForm'].forEach(function(id){var f=document.getElementById(id);if(f)f.addEventListener('submit',function(e){if(!f.reportValidity()){e.preventDefault();}});});})();
</script>

