
<?php

require_once __DIR__ . '/Controller.php';

/**
 * CRUD des deux entités du module :
 * 1. Demarche
 * 2. DocumentRequis
 *
 * Validation côté serveur, contrôle des identifiants,
 * requêtes préparées et gestion des erreurs.
 */

class DemarchesController extends Controller
{
    public function index(): void
    {
        /* =====================================================
           1. INITIALISATION ET AUTORISATIONS
        ====================================================== */

        $this->requireAdmin();

        $db = authDb();

        $error = '';

        $demarches = [];
        $documents = [];
        $admins = [];

        $editDemarche = null;
        $editDocument = null;

        /* =====================================================
           2. FONCTIONS DE VALIDATION
        ====================================================== */
        // Récupérer une valeur POST sous forme de texte.
        $getText = static function (string $key): string {

            $value = authPost($key);

            if (!is_string($value) && !is_numeric($value)) {
                return '';
            }

            return trim((string) $value);
        };

        // Vérifier un identifiant entier strictement positif.
        $getPositiveId = static function (string $key) use ($getText): int {

            $value = $getText($key);

            if ($value === '' || !ctype_digit($value)) {
                return 0;
            }

            $id = filter_var($value, FILTER_VALIDATE_INT);

            return ($id !== false && $id > 0) ? $id : 0;
        };

        // Vérifier la longueur maximale d'un texte.
        $checkLength = static function (
            string $value,
            int $max,
            string $label
        ): void {

            if (mb_strlen($value, 'UTF-8') > $max) {
                throw new RuntimeException(
                    $label . ' ne doit pas dépasser ' . $max . ' caractères.'
                );
            }
        };

        // Vérifier les caractères de contrôle interdits.
        $checkCharacters = static function (
            string $value,
            string $label
        ): void {

            if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
                throw new RuntimeException(
                    $label . ' contient des caractères non autorisés.'
                );
            }
        };
        /* =====================================================
           3. TRAITEMENT DES FORMULAIRES POST
        ====================================================== */
        try {

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {

                // Vérification de la session et du jeton CSRF.
                if (!authCheck()) {
                    throw new RuntimeException(
                        'Session expirée ou formulaire invalide. Rechargez la page.'
                    );
                }

                $action = $getText('action');

                $id = $getPositiveId('id');


                /* =================================================
                   3.1 AJOUT ET MODIFICATION D'UNE DEMARCHE
                ================================================== */

                if (in_array($action, ['dem_add', 'dem_edit'], true)) {

                    $adminId = $getPositiveId('idAdministration');

                    $titre = $getText('titre');
                    $description = $getText('description');
                    $categorie = $getText('categorie');
                    $delai = $getText('delai');
                    $cout = $getText('cout');
                    $etapes = $getText('etapes');

                    $actifValue = $getText('actif');


                    // Vérification des champs obligatoires.
                    if (
                        $adminId < 1 ||
                        $titre === '' ||
                        $description === '' ||
                        $categorie === '' ||
                        $delai === '' ||
                        $cout === '' ||
                        $etapes === ''
                    ) {
                        throw new RuntimeException(
                            'Tous les champs obligatoires doivent être remplis.'
                        );
                    }


                    // Vérification du statut.
                    if (!in_array($actifValue, ['0', '1'], true)) {
                        throw new RuntimeException(
                            'Le statut de publication est invalide.'
                        );
                    }

                    $actif = (int) $actifValue;


                    // Vérification de la catégorie.
                    $categoriesAutorisees = [
                        'commune',
                        'identite',
                        'eau-energie',
                        'sante',
                        'finances'
                    ];

                    if (!in_array($categorie, $categoriesAutorisees, true)) {
                        throw new RuntimeException(
                            'La catégorie sélectionnée est invalide.'
                        );
                    }


                    // Vérification des longueurs.
                    $checkLength($titre, 180, 'Le titre');
                    $checkLength($description, 5000, 'La description');
                    $checkLength($categorie, 100, 'La catégorie');
                    $checkLength($delai, 120, 'Le délai');
                    $checkLength($cout, 160, 'Le coût');
                    $checkLength($etapes, 10000, 'Les étapes');


                    // Vérification des caractères.
                    $checkCharacters($titre, 'Le titre');
                    $checkCharacters($description, 'La description');
                    $checkCharacters($delai, 'Le délai');
                    $checkCharacters($cout, 'Le coût');
                    $checkCharacters($etapes, 'Les étapes');


                    // Vérifier que l'administration existe et est active.
                    $checkAdmin = $db->prepare(
                        'SELECT COUNT(*)
                         FROM administration
                         WHERE idAdministration = ?
                         AND actif = 1'
                    );

                    $checkAdmin->execute([$adminId]);

                    if (!(int) $checkAdmin->fetchColumn()) {
                        throw new RuntimeException(
                            'Veuillez choisir une administration existante et active.'
                        );
                    }


                    // AJOUT.
                    if ($action === 'dem_add') {

                        $stmt = $db->prepare(
                            'INSERT INTO demarche
                            (
                                idAdministration,
                                titre,
                                description,
                                categorie,
                                delai,
                                cout,
                                etapes,
                                actif
                            )
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                        );

                        $stmt->execute([
                            $adminId,
                            $titre,
                            $description,
                            $categorie,
                            $delai,
                            $cout,
                            $etapes,
                            $actif
                        ]);

                    }

                    // MODIFICATION.
                    else {

                        if ($id < 1) {
                            throw new RuntimeException(
                                'Identifiant de démarche invalide.'
                            );
                        }

                        // Vérifier que la démarche existe.
                        $checkDemarche = $db->prepare(
                            'SELECT COUNT(*)
                             FROM demarche
                             WHERE idDemarche = ?'
                        );

                        $checkDemarche->execute([$id]);

                        if (!(int) $checkDemarche->fetchColumn()) {
                            throw new RuntimeException(
                                'La démarche à modifier est introuvable.'
                            );
                        }

                        $stmt = $db->prepare(
                            'UPDATE demarche
                             SET idAdministration = ?,
                                 titre = ?,
                                 description = ?,
                                 categorie = ?,
                                 delai = ?,
                                 cout = ?,
                                 etapes = ?,
                                 actif = ?
                             WHERE idDemarche = ?'
                        );

                        $stmt->execute([
                            $adminId,
                            $titre,
                            $description,
                            $categorie,
                            $delai,
                            $cout,
                            $etapes,
                            $actif,
                            $id
                        ]);
                    }
                }


                /* =================================================
                   3.2 AJOUT ET MODIFICATION D'UN DOCUMENT REQUIS
                ================================================== */

                elseif (in_array($action, ['doc_add', 'doc_edit'], true)) {

                    $demarcheId = $getPositiveId('idDemarche');

                    $nom = $getText('nom');
                    $description = $getText('description');
                    $fichier = $getText('fichier');

                    $actifValue = $getText('actif');


                    // Vérification des champs obligatoires.
                    if ($demarcheId < 1 || $nom === '') {
                        throw new RuntimeException(
                            'Choisissez une démarche et saisissez le nom du document.'
                        );
                    }


                    // Vérification du statut.
                    if (!in_array($actifValue, ['0', '1'], true)) {
                        throw new RuntimeException(
                            'Le statut du document est invalide.'
                        );
                    }

                    $actif = (int) $actifValue;


                    // Vérification des longueurs.
                    $checkLength($nom, 180, 'Le nom du document');
                    $checkLength($description, 5000, 'La description');
                    $checkLength($fichier, 255, 'Le chemin du fichier');


                    // Vérification des caractères.
                    $checkCharacters($nom, 'Le nom du document');
                    $checkCharacters($description, 'La description');
                    $checkCharacters($fichier, 'Le chemin du fichier');


                    // Vérification du chemin du fichier.
                    if (
                        $fichier !== '' &&
                        (
                            str_contains($fichier, '..') ||
                            str_starts_with($fichier, '/') ||
                            str_contains($fichier, '\\') ||
                            str_contains($fichier, ':')
                        )
                    ) {
                        throw new RuntimeException(
                            'Le chemin du fichier est invalide.'
                        );
                    }


                    // Vérifier que la démarche associée existe.
                    $checkDemarche = $db->prepare(
                        'SELECT COUNT(*)
                         FROM demarche
                         WHERE idDemarche = ?'
                    );

                    $checkDemarche->execute([$demarcheId]);

                    if (!(int) $checkDemarche->fetchColumn()) {
                        throw new RuntimeException(
                            'La démarche sélectionnée n’existe pas.'
                        );
                    }


                    // AJOUT.
                    if ($action === 'doc_add') {

                        $stmt = $db->prepare(
                            'INSERT INTO document_requis
                            (
                                idDemarche,
                                nom,
                                description,
                                fichier,
                                actif
                            )
                            VALUES (?, ?, ?, ?, ?)'
                        );

                        $stmt->execute([
                            $demarcheId,
                            $nom,
                            $description,
                            $fichier !== '' ? $fichier : null,
                            $actif
                        ]);
                    }

                    // MODIFICATION.
                    else {

                        if ($id < 1) {
                            throw new RuntimeException(
                                'Identifiant du document invalide.'
                            );
                        }

                        // Vérifier que le document existe.
                        $checkDocument = $db->prepare(
                            'SELECT COUNT(*)
                             FROM document_requis
                             WHERE idDocument = ?'
                        );

                        $checkDocument->execute([$id]);

                        if (!(int) $checkDocument->fetchColumn()) {
                            throw new RuntimeException(
                                'Le document à modifier est introuvable.'
                            );
                        }

                        $stmt = $db->prepare(
                            'UPDATE document_requis
                             SET idDemarche = ?,
                                 nom = ?,
                                 description = ?,
                                 fichier = ?,
                                 actif = ?
                             WHERE idDocument = ?'
                        );

                        $stmt->execute([
                            $demarcheId,
                            $nom,
                            $description,
                            $fichier !== '' ? $fichier : null,
                            $actif,
                            $id
                        ]);
                    }
                }


                /* =================================================
                   3.3 SUPPRESSION D'UNE DEMARCHE
                ================================================== */

                elseif ($action === 'dem_delete') {

                    if ($id < 1) {
                        throw new RuntimeException(
                            'Identifiant de démarche invalide.'
                        );
                    }

                    // Vérifier l'existence de la démarche.
                    $check = $db->prepare(
                        'SELECT COUNT(*)
                         FROM demarche
                         WHERE idDemarche = ?'
                    );

                    $check->execute([$id]);

                    if (!(int) $check->fetchColumn()) {
                        throw new RuntimeException(
                            'La démarche à supprimer est introuvable.'
                        );
                    }

                    /*
                     * Suppression des documents associés,
                     * puis de la démarche.
                     *
                     * La transaction évite une suppression partielle.
                     */

                    $db->beginTransaction();

                    try {

                        $deleteDocuments = $db->prepare(
                            'DELETE FROM document_requis
                             WHERE idDemarche = ?'
                        );

                        $deleteDocuments->execute([$id]);


                        $deleteDemarche = $db->prepare(
                            'DELETE FROM demarche
                             WHERE idDemarche = ?'
                        );

                        $deleteDemarche->execute([$id]);

                        $db->commit();

                    } catch (Throwable $exception) {

                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }

                        throw $exception;
                    }
                }


                /* =================================================
                   3.4 SUPPRESSION D'UN DOCUMENT
                ================================================== */

                elseif ($action === 'doc_delete') {

                    if ($id < 1) {
                        throw new RuntimeException(
                            'Identifiant de document invalide.'
                        );
                    }

                    $check = $db->prepare(
                        'SELECT COUNT(*)
                         FROM document_requis
                         WHERE idDocument = ?'
                    );

                    $check->execute([$id]);

                    if (!(int) $check->fetchColumn()) {
                        throw new RuntimeException(
                            'Le document à supprimer est introuvable.'
                        );
                    }

                    $stmt = $db->prepare(
                        'DELETE FROM document_requis
                         WHERE idDocument = ?'
                    );

                    $stmt->execute([$id]);
                }


                /* =================================================
                   3.5 ACTION INCONNUE
                ================================================== */

                else {

                    throw new RuntimeException(
                        'Action non reconnue.'
                    );
                }


                /* =================================================
                   3.6 REDIRECTION APRES SUCCES
                ================================================== */

                header(
                    'Location: index.php?page=demarches&ok=1',
                    true,
                    303
                );

                exit;
            }


            /* =====================================================
               4. CHARGEMENT DES DONNEES
            ====================================================== */

            // Administrations actives.
            $admins = $db->query(
                'SELECT idAdministration, nom
                 FROM administration
                 WHERE actif = 1
                 ORDER BY nom'
            )->fetchAll(PDO::FETCH_ASSOC);


            // Toutes les démarches.
            $demarches = $db->query(
                'SELECT
                    d.*,
                    a.nom AS administrationNom
                 FROM demarche d
                 JOIN administration a
                    ON a.idAdministration = d.idAdministration
                 ORDER BY d.idDemarche DESC'
            )->fetchAll(PDO::FETCH_ASSOC);


            // Tous les documents requis avec leur démarche.
            $documents = $db->query(
                'SELECT
                    dr.*,
                    d.titre AS demarcheTitre
                 FROM document_requis dr
                 JOIN demarche d
                    ON d.idDemarche = dr.idDemarche
                 ORDER BY d.titre, dr.nom'
            )->fetchAll(PDO::FETCH_ASSOC);


            /* =====================================================
               5. RECUPERATION POUR MODIFICATION
            ====================================================== */

            if (isset($_GET['editdem'])) {

                $editId = filter_var(
                    $_GET['editdem'],
                    FILTER_VALIDATE_INT
                );

                if ($editId !== false && $editId > 0) {

                    $stmt = $db->prepare(
                        'SELECT *
                         FROM demarche
                         WHERE idDemarche = ?'
                    );

                    $stmt->execute([$editId]);

                    $editDemarche = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                }
            }


            if (isset($_GET['editdoc'])) {

                $editId = filter_var(
                    $_GET['editdoc'],
                    FILTER_VALIDATE_INT
                );

                if ($editId !== false && $editId > 0) {

                    $stmt = $db->prepare(
                        'SELECT *
                         FROM document_requis
                         WHERE idDocument = ?'
                    );

                    $stmt->execute([$editId]);

                    $editDocument = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                }
            }

        }


        /* =====================================================
           6. GESTION DES ERREURS
        ====================================================== */

        catch (PDOException $exception) {

            error_log(
                'Erreur SQL DemarchesController : ' .
                $exception->getMessage()
            );

            $error = 'Une erreur de base de données est survenue. Vérifiez les données et la structure de la base.';
        }

        catch (RuntimeException $exception) {

            $error = $exception->getMessage();
        }

        catch (Throwable $exception) {

            error_log(
                'Erreur DemarchesController : ' .
                $exception->getMessage()
            );

            $error = 'Une erreur inattendue est survenue. Veuillez réessayer.';
        }


        /* =====================================================
           7. AFFICHAGE DE LA PAGE
        ====================================================== */

        $this->render(
            'demarches_admin',
            compact(
                'error',
                'admins',
                'demarches',
                'documents',
                'editDemarche',
                'editDocument'
            ),
            'Démarches',
            'demarches'
        );
    }
}
