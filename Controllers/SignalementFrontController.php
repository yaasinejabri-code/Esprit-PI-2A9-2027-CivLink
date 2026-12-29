<?php
/**
 * Controllers/SignalementFrontController.php
 * Signalements côté citoyen (front office) : photo privée, création, modification, annulation.
 * La page Views/FrontOffice/pages/signalements.php ne contient plus que l'affichage (HTML).
 */
require_once __DIR__ . '/../Models/Auth.php';
require_once __DIR__ . '/../Models/SignalementCitoyenModel.php';

class SignalementFrontController
{
    private const PHOTO_MAX = 2 * 1024 * 1024;   // 2 Mo
    private const PHOTO_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Traite la requête et renvoie les variables utilisées par la vue :
     * uid, categories, reports, edit, error, ready.
     */
    public function handle(): array
    {
        authStart();
        header('Cache-Control: private, no-store');

        $uid = (int) ($_SESSION['user']['id'] ?? 0);
        $categories = [];
        $reports = [];
        $edit = null;
        $error = '';
        $ready = false;

        try {
            $model = new SignalementCitoyenModel(authDb());
            $categories = $model->categories();
            $ready = true;

            if (isset($_GET['photo'])) {
                $this->envoyerPhoto($model, $uid);          // envoie l'image puis exit
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->traiterFormulaire($model, $uid, $categories);   // succès : redirection + exit
            }

            if ($uid) {
                $reports = $model->parUtilisateur($uid);
                $editId = (int) ($_GET['edit'] ?? 0);
                foreach ($reports as $r) {
                    if ($editId === (int) $r['idSignalement'] && SignalementCitoyenModel::estModifiable($r['statut'])) {
                        $edit = $r;
                        break;
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'Base de données indisponible. Importez database_signalements.sql dans phpMyAdmin.';
            $ready = false;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
            // la liste doit rester affichée après une erreur de formulaire
            if ($ready && $uid && !$reports) {
                try { $reports = $model->parUtilisateur($uid); } catch (PDOException $e2) { $ready = false; }
            }
        }

        return compact('uid', 'categories', 'reports', 'edit', 'error', 'ready');
    }

    // ================= PHOTO PRIVÉE =================

    private function envoyerPhoto(SignalementCitoyenModel $model, int $uid): void
    {
        $id = (int) $_GET['photo'];
        $p = $uid && $id > 0 ? $model->photo($uid, $id) : null;

        if (!$p || !in_array($p['photoMime'], self::PHOTO_MIMES, true)) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . $p['photoMime']);
        header('X-Content-Type-Options: nosniff');
        echo $p['photo'];
        exit;
    }

    // ================= FORMULAIRES =================

    private function traiterFormulaire(SignalementCitoyenModel $model, int $uid, array $categories): void
    {
        if (!$uid || !authCheck()) {
            throw new RuntimeException('Session invalide. Reconnectez-vous.');
        }

        $action = authPost('action');
        $id = (int) authPost('id');

        switch ($action) {
            case 'cancel':
                if (!$model->annuler($uid, $id)) {
                    throw new RuntimeException('Ce signalement ne peut plus être annulé.');
                }
                break;

            case 'create':
                [$data, $photo, $mime] = $this->lireEtValider($categories);
                $model->creer($uid, $data, $photo, $mime);
                break;

            case 'edit':
                [$data, $photo, $mime] = $this->lireEtValider($categories);
                if (!$model->modifier($uid, $id, $data, $photo, $mime)) {
                    throw new RuntimeException('Ce signalement ne peut plus être modifié.');
                }
                break;

            default:
                throw new RuntimeException('Action inconnue.');
        }

        authRedirect('signalements.php?ok=1#mes-signalements');
    }

    // ================= VALIDATION PHP =================

    /** @return array{0:array,1:?string,2:?string} [données, contenu photo, mime photo] */
    private function lireEtValider(array $categories): array
    {
        $titre       = trim((string) authPost('titre'));
        $description = trim((string) authPost('description'));
        $adresse     = trim((string) authPost('adresse'));
        $idCategorie = (int) authPost('categorie');
        $lat         = trim((string) authPost('latitude'));
        $lng         = trim((string) authPost('longitude'));
        $errs = [];

        $len = mb_strlen($titre);
        if ($len < 5 || $len > 120) {
            $errs[] = 'Le titre doit contenir entre 5 et 120 caractères.';
        }
        $len = mb_strlen($description);
        if ($len < 10 || $len > 3000) {
            $errs[] = 'La description doit contenir entre 10 et 3000 caractères.';
        }
        if ($adresse === '' || mb_strlen($adresse) > 255) {
            $errs[] = "L'adresse est obligatoire (255 caractères maximum).";
        }

        // La catégorie doit exister (cohérence de la jointure)
        $ids = array_map('intval', array_column($categories, 'idCategorie'));
        if (!in_array($idCategorie, $ids, true)) {
            $errs[] = 'Choisissez une catégorie valide.';
        }

        // Coordonnées : soit les deux, soit aucune
        if ($lat === '' && $lng === '') {
            $lat = $lng = null;
        } elseif (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            $errs[] = 'Coordonnées invalides.';
        }

        // Photo (facultative) : le type réel est vérifié côté serveur
        $photo = null;
        $mime = null;
        $f = $_FILES['photo'] ?? null;
        if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > self::PHOTO_MAX || !is_uploaded_file($f['tmp_name'])) {
                $errs[] = 'Photo invalide ou supérieure à 2 Mo.';
            } else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                if (!in_array($mime, self::PHOTO_MIMES, true) || !getimagesize($f['tmp_name'])) {
                    $errs[] = 'Utilisez une image JPG, PNG ou WebP.';
                    $mime = null;
                } else {
                    $photo = file_get_contents($f['tmp_name']);
                }
            }
        }

        if ($errs) {
            throw new RuntimeException(implode(' ', $errs));
        }

        return [
            [
                'idCategorie' => $idCategorie,
                'titre'       => $titre,
                'description' => $description,
                'adresse'     => $adresse,
                'latitude'    => $lat,
                'longitude'   => $lng,
            ],
            $photo,
            $mime,
        ];
    }
}