<?php
/** Models/SignalementAdminModel.php : accès base de données (PDO) pour le back office des signalements. */
require_once __DIR__ . '/SignalementModel.php';
require_once __DIR__ . '/CategorieSignalementModel.php';

class SignalementAdminModel
{
    public function __construct(private PDO $db)
    {
    }

    // ================= LECTURE =================

    /** @return CategorieSignalementModel[] (avec le nombre de signalements par catégorie) */
    public function categories(): array
    {
        $rows = $this->db->query(
            'SELECT c.idCategorie, c.nom, COUNT(s.idSignalement) AS total
             FROM categorie_signalement c
             LEFT JOIN signalement s ON s.idCategorie = c.idCategorie
             GROUP BY c.idCategorie, c.nom ORDER BY c.nom'
        )->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn(array $r) => CategorieSignalementModel::fromArray($r), $rows);
    }

    /** @return SignalementModel[] (jointure signalement + catégorie + utilisateur) */
    public function signalements(): array
    {
        $rows = $this->db->query(
            'SELECT s.idSignalement, s.idUtilisateur, s.idCategorie, s.titre, s.description, s.adresse,
                    s.latitude, s.longitude, s.statut, s.dateSignalement,
                    (s.photo IS NOT NULL) AS hasPhoto, c.nom AS categorie,
                    u.nom AS nomCitoyen, u.prenom, u.email
             FROM signalement s
             JOIN categorie_signalement c ON c.idCategorie = s.idCategorie
             JOIN utilisateur u ON u.idUtilisateur = s.idUtilisateur
             ORDER BY s.idSignalement DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn(array $r) => SignalementModel::fromArray($r), $rows);
    }

    public function photo(int $id): ?array
    {
        $q = $this->db->prepare('SELECT photo, photoMime FROM signalement WHERE idSignalement = ?');
        $q->execute([$id]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        return ($r && $r['photo']) ? $r : null;
    }

    public function statutDe(int $id): ?string
    {
        $q = $this->db->prepare('SELECT statut FROM signalement WHERE idSignalement = ?');
        $q->execute([$id]);
        $s = $q->fetchColumn();
        return $s === false ? null : (string) $s;
    }

    public function nombreParCategorie(int $idCategorie): int
    {
        $q = $this->db->prepare('SELECT COUNT(*) FROM signalement WHERE idCategorie = ?');
        $q->execute([$idCategorie]);
        return (int) $q->fetchColumn();
    }

    // ================= ÉCRITURE =================

    public function ajouterCategorie(string $nom): void
    {
        $q = $this->db->prepare('INSERT INTO categorie_signalement(nom) VALUES(?)');
        $q->execute([$nom]);
    }

    public function modifierCategorie(int $id, string $nom): void
    {
        $q = $this->db->prepare('UPDATE categorie_signalement SET nom = ? WHERE idCategorie = ?');
        $q->execute([$nom, $id]);
    }

    public function supprimerCategorie(int $id): void
    {
        $q = $this->db->prepare('DELETE FROM categorie_signalement WHERE idCategorie = ?');
        $q->execute([$id]);
    }

    /** Ne change le statut que s'il n'a pas été modifié entre-temps (protection contre deux admins simultanés). */
    public function changerStatut(int $id, string $ancien, string $nouveau): void
    {
        $q = $this->db->prepare('UPDATE signalement SET statut = ? WHERE idSignalement = ? AND statut = ?');
        $q->execute([$nouveau, $id, $ancien]);
    }

    public function supprimerSignalement(int $id): void
    {
        $q = $this->db->prepare('DELETE FROM signalement WHERE idSignalement = ?');
        $q->execute([$id]);
    }
}