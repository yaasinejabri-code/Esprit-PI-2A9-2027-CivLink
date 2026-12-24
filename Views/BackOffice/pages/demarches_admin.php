
<?php

if (!defined('CIVLINK_BACKOFFICE_RENDER')) {
    http_response_code(403);
    exit;
}

/* =========================================================
   1. INITIALISATION
========================================================= */

$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$demEdit = $editDemarche ?? null;
$docEdit = $editDocument ?? null;

?>

<style>
.dm-wrap {
    color: #243346;
}

.dark .dm-wrap {
    color: #e5e7eb;
}

.dm-wrap h1 {
    font-size: 26px;
    font-weight: 750;
    margin-bottom: 8px;
}

.dm-wrap h2 {
    font-size: 19px;
    font-weight: 700;
    margin-bottom: 16px;
}

.dm-wrap .lead {
    color: #64748b;
    margin-bottom: 18px;
}

.dm-wrap .panel {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 15px;
    padding: 22px;
    margin: 18px 0;
}

.dark .dm-wrap .panel {
    background: #1f2937;
    border-color: #374151;
}

.dm-wrap .fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

.dm-wrap label {
    display: block;
    font-size: 13px;
    font-weight: 650;
}

.dm-wrap input:not([type=checkbox]),
.dm-wrap textarea,
.dm-wrap select {
    display: block;
    width: 100%;
    margin-top: 6px;
    padding: 10px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #fff;
    color: #17253b;
}

.dark .dm-wrap input:not([type=checkbox]),
.dark .dm-wrap textarea,
.dark .dm-wrap select {
    background: #111827;
    color: #fff;
    border-color: #475569;
}

.dm-wrap .wide {
    grid-column: 1 / -1;
}

.dm-wrap .btn {
    display: inline-block;
    padding: 9px 14px;
    border: 0;
    border-radius: 8px;
    background: #f7941d;
    color: white;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    margin: 5px 4px 0 0;
}

.dm-wrap .muted {
    background: #eef1f5;
    color: #263449;
}

.dm-wrap .danger {
    background: #b91c1c;
}

.dm-wrap .table-scroll {
    overflow: auto;
}

.dm-wrap table {
    width: 100%;
    min-width: 720px;
    border-collapse: collapse;
}

.dm-wrap th,
.dm-wrap td {
    padding: 11px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
    vertical-align: top;
}

.dark .dm-wrap th,
.dark .dm-wrap td {
    border-color: #374151;
}

.dm-wrap th {
    font-size: 12px;
    color: #64748b;
}

.dm-wrap .notice {
    padding: 12px 15px;
    border-radius: 8px;
    background: #fff7ed;
    color: #9a3412;
    margin: 12px 0;
}

.dm-wrap .success {
    background: #ecfdf5;
    color: #047857;
}

.dm-wrap .error-list {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.dm-wrap .error-list ul {
    margin: 8px 0 0 20px;
}

.dm-wrap .check {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
}

.dm-wrap .check input {
    width: auto;
}

@media (max-width: 650px) {
    .dm-wrap .fields {
        grid-template-columns: 1fr;
    }

    .dm-wrap .panel {
        padding: 15px;
    }
}
</style>


<div class="dm-wrap">

    <!-- =====================================================
         2. TITRE ET MESSAGES
    ====================================================== -->

    <h1>Gestion des démarches</h1>

    <p class="lead">
        Gérez les deux entités du module : une démarche et ses
        documents requis. L'administration est sélectionnée
        depuis les administrations existantes.
    </p>

    <?php if (!empty($error)): ?>
        <div class="notice" role="alert">
            <?= $e($error) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['ok'])): ?>
        <div class="notice success">
            Opération enregistrée avec succès.
        </div>
    <?php endif; ?>


    <!-- =====================================================
         3. FORMULAIRE DEMARCHE : AJOUT / MODIFICATION
    ====================================================== -->

    <section class="panel" id="form-demarche">

        <h2>
            <?= $demEdit ? 'Modifier la démarche' : 'Ajouter une démarche' ?>
        </h2>

        <form
            novalidate
            method="post"
            action="index.php?page=demarches"
            id="demarcheForm"
        >

            <input
                type="hidden"
                name="csrf"
                value="<?= $e(authToken()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="<?= $demEdit ? 'dem_edit' : 'dem_add' ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int) ($demEdit['idDemarche'] ?? 0) ?>"
            >

            <div class="fields">

                <label>
                    Administration *

                    <select name="idAdministration">
                        <option value="">Choisir une administration</option>

                        <?php foreach (($admins ?? []) as $a): ?>
                            <option
                                value="<?= (int) $a['idAdministration'] ?>"
                                <?= (int) ($demEdit['idAdministration'] ?? 0) === (int) $a['idAdministration'] ? 'selected' : '' ?>
                            >
                                <?= $e($a['nom']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </label>


                <label>
                    Titre *

                    <input
                        type="text"
                        name="titre"
                        value="<?= $e($demEdit['titre'] ?? '') ?>"
                        placeholder="Ex. Demande de carte d'identité"
                    >
                </label>


                <label>
                    Catégorie *

                    <select name="categorie">
                        <option value="">Choisir une catégorie</option>

                        <?php
                        $categories = [
                            'commune' => 'Commune',
                            'identite' => 'Identité et état civil',
                            'eau-energie' => 'Eau et énergie',
                            'sante' => 'Santé et social',
                            'finances' => 'Poste et finances'
                        ];
                        ?>

                        <?php foreach ($categories as $catKey => $catLabel): ?>
                            <option
                                value="<?= $e($catKey) ?>"
                                <?= ($demEdit['categorie'] ?? '') === $catKey ? 'selected' : '' ?>
                            >
                                <?= $e($catLabel) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </label>


                <label>
                    Délai *

                    <input
                        type="text"
                        name="delai"
                        value="<?= $e($demEdit['delai'] ?? '') ?>"
                        placeholder="Ex. 3 jours ouvrables"
                    >
                </label>


                <label>
                    Coût *

                    <input
                        type="text"
                        name="cout"
                        value="<?= $e($demEdit['cout'] ?? 'À vérifier') ?>"
                        placeholder="Ex. Gratuit / 10 DT / Variable"
                    >
                </label>


                <label class="wide">
                    Description *

                    <textarea
                        name="description"
                        rows="3"
                        placeholder="Description de la démarche"
                    ><?= $e($demEdit['description'] ?? '') ?></textarea>
                </label>


                <label class="wide">
                    Étapes *

                    <textarea
                        name="etapes"
                        rows="5"
                        placeholder="Une étape par ligne. Exemple : Déposer le dossier | Présenter les documents nécessaires"
                    ><?= $e($demEdit['etapes'] ?? '') ?></textarea>
                </label>


                <label>
                    Publication

                    <select name="actif">
                        <option
                            value="1"
                            <?= (int) ($demEdit['actif'] ?? 1) === 1 ? 'selected' : '' ?>
                        >
                            Active
                        </option>

                        <option
                            value="0"
                            <?= (int) ($demEdit['actif'] ?? 1) === 0 ? 'selected' : '' ?>
                        >
                            Désactivée
                        </option>
                    </select>
                </label>

            </div>

            <button class="btn" type="submit">
                <?= $demEdit ? 'Enregistrer les modifications' : 'Ajouter la démarche' ?>
            </button>

            <?php if ($demEdit): ?>
                <a
                    class="btn muted"
                    href="index.php?page=demarches#form-demarche"
                >
                    Annuler
                </a>
            <?php endif; ?>

        </form>

    </section>


    <!-- =====================================================
         4. TABLEAU DES DEMARCHES
    ====================================================== -->

    <section class="panel">

        <h2>
            Démarches enregistrées
            (<?= count($demarches ?? []) ?>)
        </h2>

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Catégorie</th>
                        <th>Administration</th>
                        <th>Délai</th>
                        <th>Coût</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach (($demarches ?? []) as $d): ?>

                        <tr>

                            <td>
                                <strong><?= $e($d['titre']) ?></strong>
                                <br>
                                <small><?= $e($d['description']) ?></small>
                            </td>

                            <td><?= $e($d['categorie']) ?></td>

                            <td><?= $e($d['administrationNom']) ?></td>

                            <td><?= $e($d['delai']) ?></td>

                            <td><?= $e($d['cout'] ?? 'À vérifier') ?></td>

                            <td>
                                <?= (int) $d['actif'] ? 'Active' : 'Désactivée' ?>
                            </td>

                            <td>

                                <a
                                    class="btn muted"
                                    href="index.php?page=demarches&amp;editdem=<?= (int) $d['idDemarche'] ?>#form-demarche"
                                >
                                    Modifier
                                </a>

                                <form
                                    novalidate
                                    method="post"
                                    style="display:inline"
                                    onsubmit="return confirm('Supprimer cette démarche et tous ses documents requis ?')"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= $e(authToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="dem_delete"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $d['idDemarche'] ?>"
                                    >

                                    <button class="btn danger" type="submit">
                                        Supprimer
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>


                    <?php if (empty($demarches)): ?>
                        <tr>
                            <td colspan="7">
                                Aucune démarche enregistrée.
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- =====================================================
         5. FORMULAIRE DOCUMENT REQUIS : AJOUT / MODIFICATION
    ====================================================== -->

    <section class="panel" id="form-document">

        <h2>
            <?= $docEdit ? 'Modifier le document requis' : 'Ajouter un document requis' ?>
        </h2>

        <form
            novalidate
            method="post"
            action="index.php?page=demarches"
            id="documentForm"
        >

            <input
                type="hidden"
                name="csrf"
                value="<?= $e(authToken()) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="<?= $docEdit ? 'doc_edit' : 'doc_add' ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int) ($docEdit['idDocument'] ?? 0) ?>"
            >

            <div class="fields">

                <label>
                    Démarche associée *

                    <select name="idDemarche">
                        <option value="">Choisir une démarche</option>

                        <?php foreach (($demarches ?? []) as $d): ?>
                            <option
                                value="<?= (int) $d['idDemarche'] ?>"
                                <?= (int) ($docEdit['idDemarche'] ?? 0) === (int) $d['idDemarche'] ? 'selected' : '' ?>
                            >
                                <?= $e($d['titre']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </label>


                <label>
                    Nom du document *

                    <input
                        type="text"
                        name="nom"
                        value="<?= $e($docEdit['nom'] ?? '') ?>"
                        placeholder="Copie de la CIN"
                    >
                </label>


                <label class="wide">
                    Description

                    <textarea
                        name="description"
                        rows="2"
                        placeholder="Description du document"
                    ><?= $e($docEdit['description'] ?? '') ?></textarea>
                </label>


                <label class="wide">
                    Chemin / nom du fichier (facultatif)

                    <input
                        type="text"
                        name="fichier"
                        value="<?= $e($docEdit['fichier'] ?? '') ?>"
                        placeholder="uploads/formulaire.pdf"
                    >
                </label>


                <label>
                    Statut

                    <select name="actif">

                        <option
                            value="1"
                            <?= (int) ($docEdit['actif'] ?? 1) === 1 ? 'selected' : '' ?>
                        >
                            Actif
                        </option>

                        <option
                            value="0"
                            <?= (int) ($docEdit['actif'] ?? 1) === 0 ? 'selected' : '' ?>
                        >
                            Désactivé
                        </option>

                    </select>
                </label>

            </div>

            <button class="btn" type="submit">
                <?= $docEdit ? 'Enregistrer le document' : 'Ajouter le document' ?>
            </button>

            <?php if ($docEdit): ?>
                <a
                    class="btn muted"
                    href="index.php?page=demarches#form-document"
                >
                    Annuler
                </a>
            <?php endif; ?>

        </form>

    </section>


    <!-- =====================================================
         6. TABLEAU DES DOCUMENTS REQUIS
    ====================================================== -->

    <section class="panel">

        <h2>
            Documents requis
            (<?= count($documents ?? []) ?>)
        </h2>

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Démarche</th>
                        <th>Description</th>
                        <th>Fichier</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach (($documents ?? []) as $doc): ?>

                        <tr>

                            <td>
                                <strong><?= $e($doc['nom']) ?></strong>
                            </td>

                            <td><?= $e($doc['demarcheTitre']) ?></td>

                            <td><?= $e($doc['description']) ?></td>

                            <td><?= $e($doc['fichier']) ?></td>

                            <td>
                                <?= (int) $doc['actif'] ? 'Actif' : 'Désactivé' ?>
                            </td>

                            <td>

                                <a
                                    class="btn muted"
                                    href="index.php?page=demarches&amp;editdoc=<?= (int) $doc['idDocument'] ?>#form-document"
                                >
                                    Modifier
                                </a>

                                <form
                                    novalidate
                                    method="post"
                                    style="display:inline"
                                    onsubmit="return confirm('Supprimer ce document requis ?')"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= $e(authToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="doc_delete"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $doc['idDocument'] ?>"
                                    >

                                    <button class="btn danger" type="submit">
                                        Supprimer
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>


                    <?php if (empty($documents)): ?>
                        <tr>
                            <td colspan="6">
                                Aucun document requis enregistré.
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>


<!-- =========================================================
     7. VALIDATION JAVASCRIPT DES FORMULAIRES
========================================================= -->

<script>
(function () {

    /* -----------------------------------------------------
       Fonction : récupérer la valeur d'un champ
    ----------------------------------------------------- */

    function getValue(form, name) {

        var field = form.elements.namedItem(name);

        if (!field || typeof field.value !== 'string') {
            return '';
        }

        return field.value.trim();
    }


    /* -----------------------------------------------------
       Fonction : afficher les erreurs
    ----------------------------------------------------- */

    function showErrors(form, errors) {

        var errorBox = form.querySelector('.js-validation-errors');

        if (!errorBox) {

            errorBox = document.createElement('div');

            errorBox.className = 'notice error-list js-validation-errors';

            errorBox.setAttribute('role', 'alert');

            form.prepend(errorBox);
        }

        errorBox.replaceChildren();

        var title = document.createElement('strong');

        title.textContent = 'Veuillez corriger les erreurs suivantes :';

        errorBox.appendChild(title);

        var list = document.createElement('ul');

        errors.forEach(function (message) {

            var item = document.createElement('li');

            item.textContent = message;

            list.appendChild(item);
        });

        errorBox.appendChild(list);

        errorBox.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });
    }


    /* -----------------------------------------------------
       Fonction : vérifier les champs
    ----------------------------------------------------- */

    function validateForm(form, rules) {

        var errors = [];

        rules.forEach(function (rule) {

            var value = getValue(form, rule.name);

            if (rule.required && value === '') {

                errors.push(
                    'Le champ "' + rule.label + '" est obligatoire.'
                );

                return;
            }

            if (value !== '' && rule.max && value.length > rule.max) {

                errors.push(
                    'Le champ "' + rule.label +
                    '" ne doit pas dépasser ' + rule.max + ' caractères.'
                );

                return;
            }

            if (value !== '' && rule.pattern && !rule.pattern.test(value)) {

                errors.push(
                    'Le champ "' + rule.label + '" contient une valeur invalide.'
                );
            }

        });

        if (errors.length > 0) {

            showErrors(form, errors);

            return false;
        }

        var errorBox = form.querySelector('.js-validation-errors');

        if (errorBox) {
            errorBox.remove();
        }

        return true;
    }


    /* =====================================================
       8. VALIDATION DU FORMULAIRE DEMARCHE
    ====================================================== */

    var demarcheForm = document.getElementById('demarcheForm');

    if (demarcheForm) {

        demarcheForm.addEventListener('submit', function (event) {

            var rules = [

                {
                    name: 'idAdministration',
                    label: 'Administration',
                    required: true,
                    pattern: /^[1-9][0-9]*$/
                },

                {
                    name: 'titre',
                    label: 'Titre',
                    required: true,
                    max: 180
                },

                {
                    name: 'categorie',
                    label: 'Catégorie',
                    required: true,
                    pattern: /^(commune|identite|eau-energie|sante|finances)$/
                },

                {
                    name: 'delai',
                    label: 'Délai',
                    required: true,
                    max: 120
                },

                {
                    name: 'cout',
                    label: 'Coût',
                    required: true,
                    max: 160
                },

                {
                    name: 'description',
                    label: 'Description',
                    required: true,
                    max: 5000
                },

                {
                    name: 'etapes',
                    label: 'Étapes',
                    required: true,
                    max: 10000
                }

            ];

            if (!validateForm(demarcheForm, rules)) {
                event.preventDefault();
            }

        });
    }


    /* =====================================================
       9. VALIDATION DU FORMULAIRE DOCUMENT REQUIS
    ====================================================== */

    var documentForm = document.getElementById('documentForm');

    if (documentForm) {

        documentForm.addEventListener('submit', function (event) {

            var rules = [

                {
                    name: 'idDemarche',
                    label: 'Démarche associée',
                    required: true,
                    pattern: /^[1-9][0-9]*$/
                },

                {
                    name: 'nom',
                    label: 'Nom du document',
                    required: true,
                    max: 180
                },

                {
                    name: 'description',
                    label: 'Description',
                    required: false,
                    max: 5000
                },

                {
                    name: 'fichier',
                    label: 'Chemin du fichier',
                    required: false,
                    max: 255,
                    pattern: /^(?!.*\.\.)(?!\/)(?!.*\\)[^\x00-\x1F]*$/
                }

            ];

            if (!validateForm(documentForm, rules)) {
                event.preventDefault();
            }

        });
    }

})();
</script>
