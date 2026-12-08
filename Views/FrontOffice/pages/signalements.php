<?php
require_once __DIR__ . '/../../../Controllers/SignalementFrontController.php';

$pageTitle = 'Signalements - CivLink';
$currentPage = 'signalements';

$base = '/CivLink/Views/FrontOffice';
$assets = $base . '/assets';

// Sécuriser l'affichage des données
function se($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// La logique (SQL, validation, formulaires) est dans le contrôleur et le modèle.
// Variables disponibles pour la vue : $uid, $categories, $reports, $edit, $error, $ready
extract((new SignalementFrontController())->handle());
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <?php require __DIR__ . '/../includes/head.php'; ?>

    <link
        rel="stylesheet"
        href="<?= se($assets) ?>/css/signalements.css"
    >

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >
</head>

<body>

<?php require __DIR__ . '/../includes/navbar.php'; ?>

<main class="sig-page">

    <section class="sig-hero container-xl">

        <div class="sig-crumb">
            <a href="<?= se($base) ?>/index.php">
                Accueil
            </a>
            › Signalements
        </div>

        <div class="sig-intro">

            <div>

                <span class="sig-kicker">
                    PARTICIPATION CITOYENNE
                </span>

                <h1>
                    Votre ville,
                    <span>votre voix.</span>
                </h1>

                <p>
                    Signalez un problème dans votre quartier
                    et suivez son traitement depuis votre espace citoyen.
                </p>

                <a class="sig-primary" href="#nouveau">
                    Nouveau signalement
                    <i class="fas fa-arrow-right"></i>
                </a>

                <a class="sig-link" href="#mes-signalements">
                    Mes signalements
                </a>

            </div>

            <div class="sig-art" aria-hidden="true">
                <i class="fas fa-map-marker-alt"></i>

                <span>
                    <i class="fas fa-bullhorn"></i>
                </span>
            </div>

        </div>

    </section>


    <div class="container-xl sig-content">

        <?php if ($error): ?>

            <p class="sig-error" role="alert">
                <?= se($error) ?>
            </p>

        <?php endif; ?>

        <?php if (isset($_GET['ok']) && !$error): ?>

            <p class="sig-note" role="status">
                Votre demande a été enregistrée.
            </p>

        <?php endif; ?>

        <div class="sig-stats">

            <?php foreach (['En attente', 'En cours', 'Résolu'] as $status): ?>

                <div>

                    <span>
                        <?= se($status) ?>
                    </span>

                    <strong>
                        <?= count(
                            array_filter(
                                $reports,
                                fn($report) => $report['statut'] === $status
                            )
                        ) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

        </div>

        <section id="nouveau" class="sig-panel">

            <span class="sig-kicker">
                AGIR POUR SA VILLE
            </span>

            <h2>
                <?= $edit
                    ? 'Modifier mon signalement'
                    : 'Créer un signalement' ?>
            </h2>

            <?php if (!$uid): ?>

                <p>
                    Connectez-vous pour envoyer un signalement
                    et consulter votre historique.
                </p>

                <a
                    class="sig-primary"
                    href="<?= se($base) ?>/pages/authentification.php"
                >
                    Se connecter
                </a>

            <?php elseif ($ready): ?>

                <form
                    method="post"
                    enctype="multipart/form-data"
                    class="sig-form"
                >

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= se(authToken()) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="<?= $edit ? 'edit' : 'create' ?>"
                    >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= se($edit['idSignalement'] ?? '') ?>"
                    >

                    <div class="sig-fields">

                        <label>
                            Titre *

                            <input
                                name="titre"
                                required
                                maxlength="120"
                                placeholder="Ex. : Lampadaire en panne"
                                value="<?= se($edit['titre'] ?? '') ?>"
                            >
                        </label>

                        <label>
                            Catégorie *

                            <select name="categorie" required>

                                <option value="">
                                    Choisir une catégorie
                                </option>

                                <?php foreach ($categories as $category): ?>

                                    <option
                                        value="<?= (int)$category['idCategorie'] ?>"
                                        <?= ($edit['idCategorie'] ?? null) == $category['idCategorie']
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= se($category['nom']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </label>

                    </div>

                    <label>
                        Description *

                        <textarea
                            name="description"
                            required
                            minlength="10"
                            maxlength="3000"
                            rows="4"
                            placeholder="Décrivez le problème…"
                        ><?= se($edit['description'] ?? '') ?></textarea>
                    </label>

                    <label>
                        Adresse ou quartier *

                        <input
                            id="sigAddress"
                            name="adresse"
                            required
                            maxlength="255"
                            placeholder="Ex. : Avenue Habib Bourguiba, Tunis"
                            value="<?= se($edit['adresse'] ?? '') ?>"
                        >
                    </label>

                    <div class="sig-location">

                        <button
                            type="button"
                            class="sig-outline"
                            id="sigGeo"
                        >
                            <i class="fas fa-crosshairs"></i>
                            Ma position
                        </button>

                        <small id="sigLocation">
                            Cliquez sur la carte pour préciser le lieu (facultatif).
                        </small>

                    </div>

                    <input
                        type="hidden"
                        name="latitude"
                        id="sigLat"
                        value="<?= se($edit['latitude'] ?? '') ?>"
                    >

                    <input
                        type="hidden"
                        name="longitude"
                        id="sigLng"
                        value="<?= se($edit['longitude'] ?? '') ?>"
                    >

                    <div id="sigMap"></div>


                    <label class="sig-upload">

                        <i class="fas fa-camera"></i>

                        Ajouter une photo
                        (facultatif, 2 Mo maximum)

                        <input
                            type="file"
                            name="photo"
                            accept="image/jpeg,image/png,image/webp"
                        >

                    </label>

                    <div>

                        <button class="sig-primary" type="submit">

                            <?= $edit
                                ? 'Enregistrer les modifications'
                                : 'Envoyer le signalement' ?>

                            <i class="fas fa-arrow-right"></i>

                        </button>

                        <?php if ($edit): ?>

                            <a
                                class="sig-link"
                                href="signalements.php#mes-signalements"
                            >
                                Annuler la modification
                            </a>

                        <?php endif; ?>

                    </div>

                </form>

            <?php endif; ?>

        </section>

        <section id="mes-signalements" class="sig-panel">

            <span class="sig-kicker">
                SUIVI DE VOS DEMANDES
            </span>

            <h2>Mes signalements</h2>

            <!-- Filtres -->

            <div class="sig-fields">

                <label>
                    Filtrer par statut

                    <select id="sigFilter">

                        <option value="">
                            Tous les statuts
                        </option>

                        <?php foreach (
                            ['En attente', 'En cours', 'Résolu', 'Annulé']
                            as $status
                        ): ?>

                            <option>
                                <?= se($status) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </label>

                <label>
                    Rechercher

                    <input
                        id="sigSearch"
                        placeholder="Titre ou référence…"
                    >
                </label>

            </div>

            <?php if (!$reports): ?>

                <p class="sig-empty">
                    <?= $uid
                        ? 'Aucun signalement enregistré.'
                        : 'Connectez-vous pour consulter vos signalements.' ?>
                </p>

            <?php endif; ?>


            <!-- Liste des signalements -->

            <?php foreach ($reports as $report): ?>

                <article
                    class="sig-report"
                    data-status="<?= se($report['statut']) ?>"
                >

                    <div class="sig-report-icon">
                        <i class="fas fa-bullhorn"></i>
                    </div>

                    <div class="sig-report-body">

                        <!-- Statut -->

                        <span class="sig-badge">
                            <?= se($report['statut']) ?>
                        </span>

                        <!-- Titre -->

                        <h3>
                            <?= se($report['titre']) ?>
                        </h3>

                        <!-- Informations -->

                        <small>
                            #<?= (int)$report['idSignalement'] ?>
                            · <?= se($report['categorie']) ?>
                            · <?= se($report['dateSignalement']) ?>
                        </small>

                        <!-- Description -->

                        <p>
                            <?= nl2br(se($report['description'])) ?>
                        </p>

                        <!-- Adresse -->

                        <p>
                            <i class="fas fa-map-marker-alt"></i>
                            <?= se($report['adresse']) ?>
                        </p>


                        <!-- Photo -->

                        <?php if ($report['hasPhoto']): ?>

                            <a
                                href="?photo=<?= (int)$report['idSignalement'] ?>"
                                target="_blank"
                                rel="noopener"
                            >

                                <img
                                    class="sig-photo"
                                    src="?photo=<?= (int)$report['idSignalement'] ?>"
                                    alt="Photo du signalement"
                                >

                            </a>

                        <?php endif; ?>


                        <!-- Actions -->

                        <?php if ($report['statut'] === 'En attente'): ?>

                            <div class="sig-actions">

                                <a
                                    class="sig-outline"
                                    href="?edit=<?= (int)$report['idSignalement'] ?>#nouveau"
                                >
                                    Modifier
                                </a>

                                <form
                                    method="post"
                                    onsubmit="return confirm('Annuler ce signalement ?')"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= se(authToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="cancel"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$report['idSignalement'] ?>"
                                    >

                                    <button
                                        class="sig-outline"
                                        type="submit"
                                    >
                                        Annuler
                                    </button>

                                </form>

                            </div>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>


            <p
                class="sig-empty"
                id="sigNoMatch"
                hidden
            >
                Aucun résultat pour ces filtres.
            </p>

        </section>

    </div>

</main>

<?php
require __DIR__ . '/../includes/footer.php';
require __DIR__ . '/../includes/scripts.php';
?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script src="<?= se($assets) ?>/js/signalements.js"></script>
<script src="<?= se($assets) ?>/js/signalement-validation.js"></script>

</body>
</html>