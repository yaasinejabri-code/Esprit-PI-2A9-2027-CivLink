<?php
/** Controllers/SignalementsController.php : gestion des signalements et catégories (back office, admin). */
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../Models/SignalementModel.php';
require_once __DIR__ . '/../Models/CategorieSignalementModel.php';
require_once __DIR__ . '/../Models/SignalementAdminModel.php';

class SignalementsController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $model = new SignalementAdminModel(authDb());
        $error = '';
        $statuses = SignalementModel::STATUTS;

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->exportCsv($model);           // envoie le CSV puis exit
        }
        if (isset($_GET['photo'])) {
            $this->servePhoto($model);          // envoie l'image puis exit
        }

        // 1) Traitement du formulaire (si succès : redirection + exit)
        try {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->handlePost($model);
            }
        } catch (PDOException $e) {
            $error = $e->getCode() === '23000'
                ? 'Ce nom existe déjà, ou cet élément est encore utilisé.'
                : 'Erreur MySQL : vérifiez que database_signalements.sql a été importé dans civlink_auth.';
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }

        // 2) Chargement des listes (toujours, même après une erreur)
        $categories = [];
        $reports = [];
        $editCategory = null;
        try {
            $cats = $model->categories();
            $categories = array_map(fn(CategorieSignalementModel $c) => $c->toArray(), $cats);
            $reports = array_map(fn(SignalementModel $s) => $s->toArray(), $model->signalements());

            $editId = (int)($_GET['editcat'] ?? 0);
            foreach ($cats as $c) {
                if ($editId && $c->getId() === $editId) { $editCategory = $c->toArray(); break; }
            }
        } catch (PDOException $e) {
            if ($error === '') {
                $error = 'Erreur MySQL : vérifiez que database_signalements.sql a été importé dans civlink_auth.';
            }
        }

        $this->render('signalements', compact('error', 'categories', 'reports', 'editCategory', 'statuses'),
                      'Gestion des signalements', 'signalements');
    }

    // ================= EXPORT CSV (Excel) =================

    /** Export de la liste des signalements (admin uniquement : requireAdmin deja appele dans index). */
    private function exportCsv(SignalementAdminModel $model): void
    {
        // Anti injection de formule Excel : une cellule qui commence par = + - @ est neutralisee
        $nettoyer = static function (string $v): string {
            return preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v;
        };

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="signalements_' . date('Y-m-d') . '.csv"');
        header('Cache-Control: private, no-store');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");   // BOM UTF-8 : Excel affiche correctement les accents
        fputcsv($out, ['Reference', 'Titre', 'Description', 'Adresse', 'Categorie', 'Statut', 'Date', 'Citoyen', 'Email'], ';', '"', '');
        foreach ($model->signalements() as $s) {
            fputcsv($out, [
                $s->getId(),
                $nettoyer($s->getTitre()),
                $nettoyer($s->getDescription()),
                $nettoyer($s->getAdresse()),
                $nettoyer($s->getCategorie()),
                $s->getStatut(),
                $s->getDateSignalement(),
                $nettoyer($s->getPrenomCitoyen() . ' ' . $s->getNomCitoyen()),
                $nettoyer($s->getEmail()),
            ], ';', '"', '');
        }
        fclose($out);
        exit;
    }
    // ================= PHOTO PRIVÉE =================

    /** Jamais accessible sans être administrateur (requireAdmin déjà appelé). */
    private function servePhoto(SignalementAdminModel $model): void
    {
        $photoId = filter_var($_GET['photo'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $photo = $photoId ? $model->photo($photoId) : null;

        if (!$photo || !in_array($photo['photoMime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . $photo['photoMime']);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $photo['photo'];
        exit;
    }

    // ================= ÉCRITURE (POST) =================

    private function handlePost(SignalementAdminModel $model): void
    {
        if (!authCheck()) throw new RuntimeException('Session expirée, actualisez la page.');
        $action = authPost('action');
        $id = (int) authPost('id');

        switch ($action) {
            case 'cat_add':
            case 'cat_edit':      $this->saveCategory($model, $action, $id); break;
            case 'cat_delete':    $this->deleteCategory($model, $id); break;
            case 'report_status': $this->changeStatus($model, $id, (string) authPost('statut')); break;
            case 'report_delete': $this->deleteReport($model, $id); break;
            default: throw new RuntimeException('Action inconnue.');
        }
        header('Location: index.php?page=signalements&ok=1', true, 303);
        exit;
    }

    private function saveCategory(SignalementAdminModel $model, string $action, int $id): void
    {
        $nom = trim((string) authPost('nom'));
        if ($nom === '' || mb_strlen($nom) > 100) {
            throw new RuntimeException('Le nom de la catégorie doit contenir entre 1 et 100 caractères.');
        }
        if ($action === 'cat_add') {
            $model->ajouterCategorie($nom);
        } else {
            if ($id < 1) throw new RuntimeException('Catégorie invalide.');
            $model->modifierCategorie($id, $nom);
        }
    }

    /** Règle métier : une catégorie utilisée par des signalements ne peut pas être supprimée. */
    private function deleteCategory(SignalementAdminModel $model, int $id): void
    {
        if ($id < 1) throw new RuntimeException('Catégorie invalide.');
        if ($model->nombreParCategorie($id) > 0) {
            throw new RuntimeException('Cette catégorie contient des signalements. Modifiez-la au lieu de la supprimer.');
        }
        $model->supprimerCategorie($id);
    }

    /** Règle métier : le workflow est défini dans SignalementModel (En attente → En cours → Résolu). */
    private function changeStatus(SignalementAdminModel $model, int $id, string $new): void
    {
        if ($id < 1 || !in_array($new, SignalementModel::STATUTS, true)) {
            throw new RuntimeException('Statut invalide.');
        }

        $current = $model->statutDe($id);
        if ($current === null) throw new RuntimeException('Signalement introuvable.');
        if ($new === $current) return;   // même statut : rien à faire

        $report = new SignalementModel();
        $report->setStatut($current);
        if (!$report->peutPasserA($new)) {
            throw new RuntimeException("Changement impossible : « $current » → « $new ». Ordre autorisé : En attente → En cours → Résolu.");
        }

        $model->changerStatut($id, $current, $new);
    }

    private function deleteReport(SignalementAdminModel $model, int $id): void
    {
        if ($id < 1) throw new RuntimeException('Signalement invalide.');
        $model->supprimerSignalement($id);
    }
}