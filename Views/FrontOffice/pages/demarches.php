<?php

require_once __DIR__ . '/../../../Models/CivData.php';

$pageTitle   = "Démarches - CivLink";
$currentPage = "demarches";

$base   = "/CivLink/Views/FrontOffice";
$assets = $base . "/assets";

$categories = CivData::categories();
$types      = CivData::types();

// Démarches ajoutées depuis le Back Office (les exemples existants restent visibles).
try {
    require_once __DIR__ . '/../../../Models/Auth.php';
    $db = authDb();
    $sqlDems = "SELECT d.idDemarche,d.titre,d.description,d.categorie,d.delai,d.cout,d.etapes,
                       a.idAdministration,a.typeAdministration,a.nom AS administrationNom
                FROM demarche d
                JOIN administration a ON a.idAdministration=d.idAdministration
                WHERE d.actif=1 AND a.actif=1
                ORDER BY d.idDemarche";
    try {
        $newDems = $db->query($sqlDems)->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $costColumnMissing) {
        // Compatibilité avec une base antérieure à migration_cout_demarche.sql.
        $sqlWithoutCost = str_replace('d.cout,', '', $sqlDems);
        $newDems = $db->query($sqlWithoutCost)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($newDems as &$oldRow) $oldRow['cout'] = 'À vérifier';
        unset($oldRow);
    }
    $piecesStmt = $db->prepare("
    SELECT nom, description, fichier
    FROM document_requis
    WHERE idDemarche = ? AND actif = 1
    ORDER BY nom
    ");
    foreach ($newDems as $row) {
        $typeKey = (string)$row['typeAdministration'];
        if (!isset($types[$typeKey])) continue;
        $categoryKey = (string)$row['categorie'];
        if (!isset($categories[$categoryKey]) || $categoryKey === 'all') $categoryKey = $types[$typeKey]['cat'];
        // Chaque administration possède sa propre fiche : pas de mélange entre agences.
        $key = 'adm-' . (int)$row['idAdministration'];
        if (!isset($types[$key])) {
            $types[$key] = $types[$typeKey];
            $types[$key]['cat'] = $categoryKey;
            $types[$key]['nom'] = $row['administrationNom'];
            $types[$key]['logoType'] = $typeKey;
            $types[$key]['docs'] = [];
        }
        $piecesStmt->execute([(int)$row['idDemarche']]);
        $pieces = $piecesStmt->fetchAll(PDO::FETCH_ASSOC);
        $etapes = [];
        foreach (preg_split('/\r\n|\r|\n/', (string)$row['etapes']) as $line) {
            if (trim($line)==='') continue;
            $parts = explode('|', $line, 2);
            $titreEtape = trim($parts[0]);
            $descriptionEtape = trim($parts[1] ?? '');
            // Ignore les valeurs de test manifestes enregistrées dans la base.
            if ($titreEtape === '' || preg_match('/^(INFO|TEST\d*|JKJK|TBD|N\\/A|NULL|XXX)$/i', $titreEtape)) continue;
            if (!$descriptionEtape && preg_match('/^[A-Z0-9_-]{2,5}$/', $titreEtape)) continue;
            $etapes[] = [$titreEtape, $descriptionEtape];
        }
        $types[$key]['docs']['dem-' . (int)$row['idDemarche']] = [
            'titre' => $row['titre'], 'icone' => 'fa-file-alt',
            'desc' => $row['description'], 'delai' => $row['delai'],
            'cout' => $row['cout'] ?? 'À vérifier',
            'pieces' => $pieces,
            'etapes' => $etapes
        ];
    }
} catch (PDOException $e) {
    // Les exemples statiques restent accessibles avant importation du SQL.
}
// ===== LOGOS DES ADMINISTRATIONS =====

$logoDir = __DIR__ . '/../assets/img/administrations';
$logoUrl = $assets . '/img/administrations';


$logoByType = [
    'commune'    => 'municipalite.png',
    'etat-civil' => 'etat-civil.png',
    'securite'   => 'police.png',
    'steg'       => 'steg.png',
    'sonede'     => 'sonede.png',
    'cnam'       => 'cnam.png',
    'cnss'       => 'cnss.png',
    'poste'      => 'poste-tunisienne.png',
    'recette'    => 'recette-finances.png',
];

$logoDir = $assets . '/img/administrations';

foreach ($types as $typeKey => &$typeData) {

    $logoType = $typeData['logoType'] ?? $typeKey;

    $logoFile = $logoByType[$logoType] ?? null;

    $logoPath = $logoFile
        ? __DIR__ . '/../assets/img/administrations/' . $logoFile
        : null;

    $typeData['logo'] = (
        $logoPath && is_file($logoPath)
    ) ? $logoDir . '/' . $logoFile : '';

    $typeData['nbDemarches'] = count($typeData['docs']);
    $typeData['nbDocuments'] = 0;

    foreach ($typeData['docs'] as $procedure) {
        $typeData['nbDocuments'] += count($procedure['pieces'] ?? []);
    }
}
unset($typeData);
// ----- Sélection depuis l'URL : ?admin=steg&site=s11&doc=abonnement-elec -----
$adminKey = $_GET['admin'] ?? '';
$admin    = isset($types[$adminKey]) ? $types[$adminKey] : null;
if (!$admin) { $adminKey = ''; }

$docKey = $_GET['doc'] ?? '';
if (!$admin || !isset($admin['docs'][$docKey])) { $docKey = ''; }

$site = null;
foreach (CivData::sites() as $s) {
    if ($s['id'] === ($_GET['site'] ?? '') && $s['type'] === $adminKey) { $site = $s; break; }
}
$siteId = $site ? $site['id'] : null;

// Index de recherche (toutes administrations confondues)
$index = [];
foreach ($types as $tk => $t) {
    foreach ($t['docs'] as $dk => $d) {
        $index[] = ['admin' => $tk, 'adminNom' => $t['nom'], 'doc' => $dk, 'titre' => $d['titre'],
                    'text' => mb_strtolower($d['titre'] . ' ' . $d['desc'] . ' ' . $t['nom'], 'UTF-8')];
    }
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>

<body>

    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <!-- ===== EN-TÊTE ===== -->
    <section class="adm-header">
        <div class="container-xl">
            <nav aria-label="Fil d’Ariane" class="adm-crumbs">
                <a href="<?= $base ?>/index.php">Accueil</a>
                <i class="fas fa-chevron-right"></i>
                <?php if ($admin): ?>
                    <a href="<?= $base ?>/pages/demarches.php">Démarches</a>
                    <i class="fas fa-chevron-right"></i>
                    <span><?= h($admin['nom']) ?></span>
                <?php else: ?>
                    <span>Démarches</span>
                <?php endif; ?>
            </nav>
            <h1 class="adm-title">Démarches administratives</h1>
            <p class="adm-lead">Choisissez une administration, sélectionnez le document dont vous avez besoin et suivez les étapes.</p>

            <form class="civlink-search-bar adm-search" role="search" onsubmit="return false">
                <i class="fas fa-search"></i>
                <input type="text" id="demQuery" placeholder="Rechercher un document ou une démarche…"
                       aria-label="Rechercher une démarche" autocomplete="off">
            </form>
            <ul class="dem-results" id="demResults" hidden></ul>

            <div class="adm-filters" role="group" aria-label="Filtrer les administrations par catégorie">
                <?php foreach ($categories as $key => $label): ?>
                    <button type="button" class="adm-chip<?= $key === 'all' ? ' is-active' : '' ?>"
                            data-cat="<?= h($key) ?>" aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>">
                        <?= h($label) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

   
    <section class="adm-list dem-section">
        <div class="container-xl">
            <h2 class="dem-step-title"><span class="dem-num">1</span>Choisissez une administration</h2>

            <div class="row g-3" id="demAdmins">
                <?php foreach ($types as $tk => $t): ?>
                    <div class="col-6 col-md-4 col-xl-3 dem-admin-item" data-cat="<?= h($t['cat']) ?>">
                        <a class="dem-admin<?= $tk === $adminKey ? ' is-active' : '' ?>"
                           href="<?= h(CivData::demarchesUrl($base, $tk)) ?>#documents"
                           <?= $tk === $adminKey ? 'aria-current="true"' : '' ?>>
                            <span class="dem-admin-logo">
                                <?php if (!empty($t['logo'])): ?>
                                    <img src="<?= h($t['logo']) ?>" alt="Logo officiel de <?= h($t['nom']) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="dem-logo-placeholder" aria-label="Logo officiel non disponible"><i class="fas fa-landmark"></i></span>
                                <?php endif; ?>
                            </span>
                            <span class="dem-admin-txt">
                                <strong><?= h($t['nom']) ?></strong>
                                <small><?= (int)$t['nbDemarches'] ?> démarche<?= $t['nbDemarches'] > 1 ? 's' : '' ?> · <?= (int)$t['nbDocuments'] ?> document<?= $t['nbDocuments'] > 1 ? 's' : '' ?></small>
                            </span>
                            <i class="fas fa-arrow-right dem-admin-arrow"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="adm-empty" id="demAdminEmpty" hidden>
                <i class="far fa-folder-open"></i>
                <h3>Aucune administration dans cette catégorie</h3>
            </div>

            <?php if ($admin): ?>
                
                <div id="documents" class="dem-anchor"></div>

                <?php if ($site): ?>
                    <div class="dem-site">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <strong><?= h($site['nom']) ?></strong>
                            <span><?= h($site['adresse']) ?> · <?= h($site['horaires']) ?> · <?= h($site['tel']) ?></span>
                        </div>
                        <a href="<?= $base ?>/pages/administrations.php" class="dem-site-link">Changer d’agence</a>
                    </div>
                <?php else: ?>
                    <div class="dem-site">
                        <i class="fas fa-map-marker-alt"></i>
                        <div><strong>Où aller ?</strong><span>Trouvez l’agence <?= h($admin['nom']) ?> la plus proche de vous.</span></div>
                        <a href="<?= $base ?>/pages/administrations.php" class="dem-site-link">Voir la carte</a>
                    </div>
                <?php endif; ?>

                <div class="dem-layout">
                    <div>
                        <h2 class="dem-step-title"><span class="dem-num">2</span>Choisissez une démarche</h2>
                        <div class="dem-docs" id="demDocs">
                            <?php foreach ($admin['docs'] as $dk => $d): ?>
                                <a href="<?= h(CivData::demarchesUrl($base, $adminKey, $siteId, $dk)) ?>#etapes"
                                   class="dem-doc<?= $dk === $docKey ? ' is-active' : '' ?>" data-doc="<?= h($dk) ?>">
                                    <span class="dem-doc-top"><i class="fas <?= h($d['icone']) ?>"></i><span>PROCÉDURE ADMINISTRATIVE</span></span>
                                    <strong class="dem-doc-title"><?= h($d['titre']) ?></strong>
                                    <span class="dem-doc-description"><?= h($d['desc']) ?></span>
                                    <span class="dem-doc-meta">
                                        <span><i class="far fa-clock"></i><?= h($d['delai']) ?></span>
                                        <span><i class="fas fa-coins"></i><?= h($d['cout'] ?? 'À vérifier') ?></span>
                                    </span>
                                    <span class="dem-doc-footer">Consulter la démarche <i class="fas fa-arrow-right"></i></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div id="etapes">
                        <h2 class="dem-step-title"><span class="dem-num">3</span>Étapes à suivre</h2>

                        <div class="dem-placeholder" id="demPlaceholder"<?= $docKey ? ' hidden' : '' ?>>
                            <i class="far fa-hand-point-left"></i>
                            <p>Sélectionnez une démarche pour consulter les pièces à fournir, le délai, le coût et les étapes.</p>
                        </div>

                        <?php foreach ($admin['docs'] as $dk => $d): ?>
                            <article class="dem-panel" data-doc="<?= h($dk) ?>"<?= $dk === $docKey ? '' : ' hidden' ?>>
                                <header class="dem-panel-head">
                                    <div class="dem-panel-kicker">DÉMARCHE ADMINISTRATIVE</div>
                                    <h3><?= h($d['titre']) ?></h3>
                                    <p><?= h($d['desc']) ?></p>
                                </header>

                                <div class="dem-facts">
                                    <div><i class="far fa-clock"></i><span>Délai</span><strong><?= h($d['delai']) ?></strong></div>
                                    <div><i class="fas fa-coins"></i><span>Coût</span><strong><?= h($d['cout'] ?? 'À vérifier') ?></strong></div>
                                </div>

                                <h4 class="dem-sub">Pièces à fournir</h4>
                                <ul class="dem-pieces">
                                    <?php foreach ($d['pieces'] as $p): ?>
                                    <li>
                                     <span class="dem-piece-check">
                                    <i class="fas fa-check"></i>
                                     </span>

                                     <span>
                                        <strong>
                                            <?= h(is_array($p) ? ($p['nom'] ?? '') : $p) ?>
                                        </strong>

                                <?php if (is_array($p) && !empty($p['description'])): ?>
                                <small><?= h($p['description']) ?></small>
                                 <?php endif; ?>
                                </span>

                                <?php if (is_array($p) && !empty($p['fichier'])): ?>
                                        <a class="dem-piece-file"
                                         href="<?= h('/CivLink/' . ltrim($p['fichier'], '/')) ?>"
                                        target="_blank"
                                        rel="noopener">
                                        <i class="fas fa-file-pdf"></i> Voir le modèle PDF
                                        </a>
                                <?php endif; ?>
                                </li>
                                <?php endforeach; ?>
                                </ul>
                                <h4 class="dem-sub">Les étapes</h4>
                                <ol class="dem-steps">
                                    <?php foreach ($d['etapes'] as $stepIndex => $e): ?>
                                        <li class="dem-step-item">
                                            <span class="dem-step-index"><?= ((int)$stepIndex + 1) ?></span>
                                            <div><strong><?= h($e[0]) ?></strong>
                                            <p><?= h($e[1] ?: 'Les informations détaillées de cette étape seront précisées par l’administration.') ?></p></div>
                                        </li>
                                    <?php endforeach; ?>
                                    <?php if (empty($d['etapes'])): ?>
                                        <li class="dem-no-steps">Les étapes détaillées ne sont pas encore renseignées pour cette démarche.</li>
                                    <?php endif; ?>
                                </ol>

                                <div class="dem-actions">
                                    <a href="<?= $base ?>/pages/administrations.php" class="btn-civ btn-civ-primary"><i class="fas fa-map-marker-alt"></i> Trouver une agence</a>
                                    <button type="button" class="btn-civ btn-civ-outline" onclick="window.print()"><i class="fas fa-print"></i> Imprimer</button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>

    <script>
    (function () {
        var INDEX = <?= json_encode($index, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        var DEM_URL = <?= json_encode($base . '/pages/demarches.php') ?>;
        var SITE = <?= json_encode($siteId) ?>;

        function esc(s) {
            return String(s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        // --- Filtre des administrations par catégorie ---
        var chips = document.querySelectorAll('.adm-chip');
        var items = document.querySelectorAll('.dem-admin-item');
        var emptyMsg = document.getElementById('demAdminEmpty');
        chips.forEach(function (c) {
            c.addEventListener('click', function () {
                var cat = c.dataset.cat, shown = 0;
                chips.forEach(function (x) {
                    var on = x === c; x.classList.toggle('is-active', on); x.setAttribute('aria-pressed', on);
                });
                items.forEach(function (el) {
                    var ok = cat === 'all' || el.dataset.cat === cat; el.hidden = !ok; if (ok) shown++;
                });
                emptyMsg.hidden = shown !== 0;
            });
        });

        // --- Recherche globale de documents ---
        var q = document.getElementById('demQuery'), res = document.getElementById('demResults');
        q.addEventListener('input', function () {
            var v = q.value.trim().toLowerCase();
            if (v.length < 2) { res.hidden = true; res.innerHTML = ''; return; }
            var hits = INDEX.filter(function (d) { return d.text.indexOf(v) !== -1; });
            res.innerHTML = hits.length ? hits.map(function (d) {
                return '<li><a href="' + DEM_URL + '?admin=' + encodeURIComponent(d.admin) + '&doc=' + encodeURIComponent(d.doc) + '#etapes">' +
                    '<strong>' + esc(d.titre) + '</strong><small>' + esc(d.adminNom) + '</small></a></li>';
            }).join('') : '<li class="dem-results-empty">Aucun document trouvé.</li>';
            res.hidden = false;
        });

        // --- Sélection d'un document sans recharger la page ---
        var links = document.querySelectorAll('.dem-doc');
        var panels = document.querySelectorAll('.dem-panel');
        var placeholder = document.getElementById('demPlaceholder');
        links.forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                var id = a.dataset.doc;
                links.forEach(function (x) { x.classList.toggle('is-active', x === a); });
                panels.forEach(function (p) { p.hidden = p.dataset.doc !== id; });
                if (placeholder) placeholder.hidden = true;
                if (history.replaceState) history.replaceState(null, '', a.getAttribute('href'));
                if (window.matchMedia('(max-width: 991px)').matches) {
                    document.getElementById('etapes').scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    })();
    </script>
</body>

</html>
