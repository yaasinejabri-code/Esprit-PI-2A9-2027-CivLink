<?php
if (!defined('CIVLINK_BACKOFFICE_RENDER')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

if (!function_exists('sigAdminE')) {
    function sigAdminE($v): string {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
}
?>

<style>
    .civ-sig {
        color: #243346;
    }

    .dark .civ-sig {
        color: #e5e7eb;
    }

    .civ-sig h1 {
        font-size: 27px;
        font-weight: 750;
        margin-bottom: 8px;
    }

    .civ-sig h2 {
        font-size: 20px;
        font-weight: 700;
        margin-bottom: 18px;
    }

    .civ-sig .intro {
        color: #64748b;
        margin-bottom: 20px;
    }

    .dark .civ-sig .intro {
        color: #94a3b8;
    }

    .civ-sig .panel {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 24px;
        margin: 20px 0;
        box-shadow: 0 2px 12px #00000007;
    }

    .dark .civ-sig .panel {
        background: #1f2937;
        border-color: #374151;
    }

    .civ-sig .grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 15px;
    }

    .civ-sig label {
        display: block;
        font-weight: 600;
        font-size: 14px;
    }

    .civ-sig input,
    .civ-sig select {
        display: block;
        width: 100%;
        margin-top: 6px;
        padding: 11px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background: white;
        color: #17253b;
        font-weight: 400;
    }

    .dark .civ-sig input,
    .dark .civ-sig select {
        background: #111827;
        color: white;
        border-color: #475569;
    }

    .civ-sig .button {
        display: inline-block;
        background: #f7941d;
        color: #fff;
        border: 0;
        border-radius: 9px;
        padding: 10px 15px;
        font-weight: 700;
        cursor: pointer;
        margin-top: 12px;
        text-decoration: none;
    }

    .civ-sig .secondary {
        background: #eef1f5;
        color: #263449;
    }

    .civ-sig .danger {
        background: #b91c1c;
        color: white;
    }

    .civ-sig .tiny {
        font-size: 12px;
        padding: 7px 10px;
        margin: 0 4px 0 0;
    }

    .civ-sig .scroll {
        overflow-x: auto;
    }

    .civ-sig table {
        width: 100%;
        border-collapse: collapse;
        min-width: 880px;
    }

    .civ-sig th,
    .civ-sig td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #e5e7eb;
        vertical-align: top;
    }

    .dark .civ-sig th,
    .dark .civ-sig td {
        border-color: #374151;
    }

    .civ-sig th {
        font-size: 13px;
        color: #64748b;
    }

    .civ-sig .inline {
        display: inline-block;
    }

    .civ-sig .notice {
        padding: 12px 16px;
        border-radius: 8px;
        background: #fff7ed;
        color: #9a3412;
        margin: 14px 0;
    }

    .civ-sig .good {
        background: #ecfdf5;
        color: #047857;
    }

    .civ-sig .muted {
        color: #64748b;
        font-size: 13px;
    }

    .civ-sig .desc {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        max-width: 300px;
    }

    .civ-sig .photo {
        max-width: 150px;
        max-height: 120px;
        border-radius: 8px;
        margin-top: 8px;
    }

    .civ-sig .filters {
        display: flex;
        align-items: end;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }

    .civ-sig .filters label {
        min-width: 170px;
    }

    .civ-sig .pill {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        background: #fff1e6;
        color: #9a3412;
        font-weight: 600;
    }

    .dark .civ-sig .pill {
        background: #5b371f;
        color: #ffca92;
    }

    @media (max-width: 650px) {
        .civ-sig .grid {
            grid-template-columns: 1fr;
        }

        .civ-sig .panel {
            padding: 16px;
        }
    }
</style>

<div class="civ-sig">

    <!-- HEADER -->

    <h1>Gestion des signalements</h1>

    <p class="intro">
        Gérez les catégories, consultez les problèmes
        signalés par les citoyens et suivez leur traitement.
    </p>

    <!-- MESSAGES -->

    <?php if ($error): ?>
        <div class="notice" role="alert">
            <?= sigAdminE($error) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['ok']) && !$error): ?>
        <div class="notice good">
            Modification enregistrée.
        </div>
    <?php endif; ?>


    <!-- ===================================== -->
    <!-- GESTION DES CATÉGORIES                -->
    <!-- ===================================== -->

    <section class="panel" id="categories">

        <h2>
            <?= $editCategory
                ? 'Modifier une catégorie'
                : 'Ajouter une catégorie de signalement' ?>
        </h2>

        <form novalidate method="post">

            <input
                type="hidden"
                name="csrf"
                value="<?= sigAdminE(authToken()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="<?= $editCategory ? 'cat_edit' : 'cat_add' ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int)($editCategory['idCategorie'] ?? 0) ?>"
            >

            <div class="grid">

                <!-- Nom -->

                <label>
                    Nom de la catégorie *

                    <input
                        name="nom"
                        value="<?= sigAdminE($editCategory['nom'] ?? '') ?>"
                        placeholder="Ex. : Éclairage public"
                    >
                </label>

            </div>

            <button class="button" type="submit">
                <?= $editCategory
                    ? 'Enregistrer les modifications'
                    : 'Ajouter la catégorie' ?>
            </button>

            <?php if ($editCategory): ?>

                <a
                    class="button secondary"
                    href="index.php?page=signalements#categories"
                >
                    Annuler
                </a>

            <?php endif; ?>

        </form>

    </section>


    <!-- ===================================== -->
    <!-- LISTE DES CATÉGORIES                  -->
    <!-- ===================================== -->

    <section class="panel">

        <h2>
            Catégories (<?= count($categories) ?>)
        </h2>

        <div class="scroll">

            <table>

                <thead>
                    <tr>
                        <th>Catégorie</th>
                        <th>Signalements</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($categories as $c): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= sigAdminE($c['nom']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= (int)$c['total'] ?>
                            </td>

                            <td>

                                <a
                                    class="button secondary tiny"
                                    href="index.php?page=signalements&amp;editcat=<?= (int)$c['idCategorie'] ?>#categories"
                                >
                                    Modifier
                                </a>

                                <?php if ((int)$c['total'] === 0): ?>

                                    <form novalidate
                                        method="post"
                                        class="inline"
                                        onsubmit="return confirm('Supprimer cette catégorie ?')"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf"
                                            value="<?= sigAdminE(authToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="cat_delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$c['idCategorie'] ?>"
                                        >

                                        <button
                                            class="button danger tiny"
                                            type="submit"
                                        >
                                            Supprimer
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="muted">
                                        Utilisée : suppression bloquée
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>

        </div>

    </section>


    <!-- ===================================== -->
    <!-- GESTION DES SIGNALEMENTS              -->
    <!-- ===================================== -->

    <section class="panel" id="rapports">

        <h2>
            Signalements (<?= count($reports) ?>)
        </h2>

        <?php $enAttente = count(array_filter($reports, fn($r) => ($r['statut'] ?? '') === 'En attente')); ?>
        <?php if ($enAttente > 0): ?>
            <div role="status" style="margin-bottom:1rem;padding:.75rem 1rem;border-radius:8px;border:1px solid #F07832;background:rgba(240,120,50,.12)">
                Notification : <strong><?= (int) $enAttente ?></strong> signalement(s) en attente de traitement.
            </div>
        <?php endif; ?>

        <?php
        $total = count($reports);
        $stats = [
            'Par statut'    => array_count_values(array_column($reports, 'statut')),
            'Par catégorie' => array_count_values(array_column($reports, 'categorie')),
        ];
        ?>
        <div style="display:flex;flex-wrap:wrap;gap:32px;margin-bottom:24px">
            <?php foreach ($stats as $titreStat => $valeurs): ?>
                <div style="flex:1;min-width:260px">
                    <h3><?= sigAdminE($titreStat) ?></h3>
                    <?php arsort($valeurs); ?>
                    <?php foreach ($valeurs as $nom => $nb): ?>
                        <?php $pct = $total ? round($nb * 100 / $total) : 0; ?>
                        <div><?= sigAdminE($nom) ?> : <?= (int)$nb ?> (<?= $pct ?>%)</div>
                        <div style="background:#e5e7eb;border-radius:6px;margin:4px 0 10px">
                            <div style="width:<?= $pct ?>%;height:10px;background:#f28c28;border-radius:6px"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- FILTRES -->

        <div class="filters">

            <label>
                Filtrer par statut

                <select id="sigAdminStatus">
                    <option value="">
                        Tous les statuts
                    </option>

                    <?php foreach ($statuses as $s): ?>

                        <option value="<?= sigAdminE($s) ?>">
                            <?= sigAdminE($s) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </label>

            <label>
                Rechercher

                <input
                    id="sigAdminSearch"
                    type="search"
                    placeholder="Titre, citoyen, adresse…"
                >
            </label>

            <a href="index.php?page=signalements&amp;export=csv"
               style="display:inline-block;align-self:flex-end;padding:.6rem 1rem;border-radius:8px;background:#F07832;color:#fff;font-weight:600;text-decoration:none">
                Exporter CSV
            </a>
            <button type="button" id="sigPdf" style="align-self:flex-end;padding:.6rem 1rem;border-radius:8px;background:#F07832;color:#fff;font-weight:600;border:0;cursor:pointer">Exporter PDF</button>

        </div>

        <!-- TABLEAU -->

        <div class="scroll">

            <table>

                <thead>
                    <tr>
                        <th>Référence / citoyen</th>
                        <th>Catégorie / signalement</th>
                        <th>Lieu</th>
                        <th>Date</th>
                        <th>Statut et actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($reports as $r): ?>

                        <tr
                            class="sig-admin-row"
                            data-status="<?= sigAdminE($r['statut']) ?>"
                        >

                            <!-- RÉFÉRENCE ET CITOYEN -->

                            <td>
                                <strong>
                                    #<?= (int)$r['idSignalement'] ?>
                                </strong>

                                <br>

                                <?= sigAdminE(
                                    $r['prenom'] . ' ' .
                                    $r['nomCitoyen']
                                ) ?>

                                <br>

                                <small>
                                    <?= sigAdminE($r['email']) ?>
                                </small>
                            </td>

                            <!-- CATÉGORIE ET DESCRIPTION -->

                            <td>

                                <span class="pill">
                                    <?= sigAdminE($r['categorie']) ?>
                                </span>

                                <br>

                                <strong>
                                    <?= sigAdminE($r['titre']) ?>
                                </strong>

                                <p class="desc">
                                    <?= sigAdminE($r['description']) ?>
                                </p>

                                <?php if ($r['hasPhoto']): ?>

                                    <a
                                        href="index.php?page=signalements&amp;photo=<?= (int)$r['idSignalement'] ?>"
                                        target="_blank"
                                        rel="noopener"
                                    >

                                        <img
                                            class="photo"
                                            src="index.php?page=signalements&amp;photo=<?= (int)$r['idSignalement'] ?>"
                                            alt="Photo du signalement #<?= (int)$r['idSignalement'] ?>"
                                        >

                                    </a>

                                <?php endif; ?>

                            </td>

                            <!-- LIEU -->

                            <td>
                                <?= sigAdminE($r['adresse']) ?>

                                <?php if (
                                    $r['latitude'] !== null &&
                                    $r['longitude'] !== null
                                ): ?>

                                    <br>

                                    <a
                                        href="https://www.openstreetmap.org/?mlat=<?= rawurlencode((string)$r['latitude']) ?>&amp;mlon=<?= rawurlencode((string)$r['longitude']) ?>#map=16/<?= rawurlencode((string)$r['latitude']) ?>/<?= rawurlencode((string)$r['longitude']) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Voir sur la carte
                                    </a>

                                <?php endif; ?>

                            </td>

                            <!-- DATE -->

                            <td>
                                <?= sigAdminE($r['dateSignalement']) ?>
                            </td>

                            <!-- STATUT ET ACTIONS -->

                            <td>

                                <strong>
                                    <?= sigAdminE($r['statut']) ?>
                                </strong>

                                <?php if ($r['statut'] !== 'Annulé'): ?>

                                    <form novalidate method="post">

                                        <input
                                            type="hidden"
                                            name="csrf"
                                            value="<?= sigAdminE(authToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="report_status"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$r['idSignalement'] ?>"
                                        >

                                        <label
                                            for="sig-status-<?= (int)$r['idSignalement'] ?>"
                                            class="muted"
                                        >
                                            Changer le statut
                                        </label>

                                        <select
                                            id="sig-status-<?= (int)$r['idSignalement'] ?>"
                                            name="statut"
                                        >

                                            <?php foreach (
                                                ['En attente', 'En cours', 'Résolu']
                                                as $status
                                            ): ?>

                                                <option
                                                    value="<?= sigAdminE($status) ?>"
                                                    <?= $r['statut'] === $status
                                                        ? 'selected'
                                                        : '' ?>
                                                >
                                                    <?= sigAdminE($status) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button
                                            class="button tiny"
                                            type="submit"
                                        >
                                            Mettre à jour
                                        </button>

                                    </form>

                                <?php endif; ?>

                                <!-- SUPPRESSION -->

                                <form novalidate
                                    method="post"
                                    onsubmit="return confirm('Supprimer définitivement ce signalement et sa photo ?')"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= sigAdminE(authToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="report_delete"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$r['idSignalement'] ?>"
                                    >

                                    <button
                                        class="button danger tiny"
                                        type="submit"
                                    >
                                        Supprimer
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <p id="sigAdminNone" class="muted" hidden>
            Aucun signalement ne correspond à la recherche.
        </p>

    </section>

</div>


<!-- ===================================== -->
<!-- FILTRAGE DES SIGNALEMENTS               -->
<!-- ===================================== -->

<script>
(function () {
    const status = document.getElementById('sigAdminStatus');
    const search = document.getElementById('sigAdminSearch');

    const rows = [
        ...document.querySelectorAll('.sig-admin-row')
    ];

    const none = document.getElementById('sigAdminNone');

    if (!status || !search) return;

    function filter() {
        const query = search.value
            .toLocaleLowerCase('fr')
            .trim();

        let count = 0;

        rows.forEach(row => {
            const matchesStatus =
                !status.value ||
                row.dataset.status === status.value;

            const matchesSearch =
                !query ||
                row.textContent
                    .toLocaleLowerCase('fr')
                    .includes(query);

            const visible = matchesStatus && matchesSearch;

            row.hidden = !visible;

            if (visible) {
                count++;
            }
        });

        none.hidden = count > 0;
    }

    status.addEventListener('change', filter);
    search.addEventListener('input', filter);
})();
</script>


<!-- ===================================== -->
<!-- VALIDATION JS DU FORMULAIRE CATÉGORIE   -->
<!-- ===================================== -->

<script>
(function () {
    'use strict';

    const nom = document.querySelector('input[name="nom"]');
    if (!nom) return;
    const form = nom.form;

    // On remplace la bulle native du navigateur par notre message
    form.noValidate = true;

    function validate() {
        const v = nom.value.trim();
        let message = '';
        if (v === '') message = 'Le nom de la catégorie est obligatoire.';
        else if (v.length > 100) message = 'Le nom ne doit pas dépasser 100 caractères.';

        let box = nom.parentNode.querySelector('.cat-js-error');
        if (!message) {
            if (box) box.remove();
            nom.removeAttribute('aria-invalid');
            nom.style.borderColor = '';
            return true;
        }
        if (!box) {
            box = document.createElement('small');
            box.className = 'cat-js-error';
            box.setAttribute('role', 'alert');
            box.style.cssText = 'display:block;margin-top:6px;color:#f87171;font-weight:600;';
            nom.insertAdjacentElement('afterend', box);
        }
        box.textContent = message;
        nom.setAttribute('aria-invalid', 'true');
        nom.style.borderColor = '#f87171';
        return false;
    }

    nom.addEventListener('blur', validate);
    nom.addEventListener('input', function () {
        if (nom.getAttribute('aria-invalid') === 'true') validate();
    });
    form.addEventListener('submit', function (event) {
        if (!validate()) {
            event.preventDefault();
            nom.focus();
        }
    });
})();
</script>

<!-- EXPORT PDF -->
<script>
document.getElementById('sigPdf').addEventListener('click', function () {
    const table = document.querySelector('#rapports table').cloneNode(true);
    table.querySelectorAll('form, img, tr[hidden]').forEach(el => el.remove());
    const w = window.open('', '_blank');
    w.document.write('<meta charset="utf-8"><title>Signalements CivLink</title>'
        + '<style>body{font-family:Arial;font-size:12px}table{width:100%;border-collapse:collapse}'
        + 'th,td{border:1px solid #999;padding:6px;text-align:left;vertical-align:top;overflow-wrap:anywhere}</style>'
        + '<h2>CivLink : liste des signalements</h2>' + table.outerHTML);
    w.document.close();
    w.focus();
    w.print();
});
</script>