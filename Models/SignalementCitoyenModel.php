<?php
/** Models/SignalementCitoyenModel.php : accès base de données (PDO) pour les signalements du citoyen connecté. */
class SignalementCitoyenModel
{
    public const STATUT_INITIAL = 'En attente';
    public const STATUTS = ['En attente', 'En cours', 'Résolu', 'Annulé'];

    public function __construct(private PDO $db)
    {
    }

    /** Règle métier : un citoyen ne peut modifier ou annuler que s'il est encore « En attente ». */
    public static function estModifiable(string $statut): bool
    {
        return $statut === self::STATUT_INITIAL;
    }

    public function categories(): array
    {
        return $this->db
            ->query('SELECT idCategorie, nom FROM categorie_signalement ORDER BY nom')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Jointure signalement + catégorie : uniquement les signalements du citoyen. */
    public function parUtilisateur(int $uid): array
    {
        $q = $this->db->prepare(
            'SELECT s.idSignalement, s.idCategorie, s.titre, s.description, s.adresse,
                    s.latitude, s.longitude, s.statut, s.dateSignalement,
                    (s.photo IS NOT NULL) AS hasPhoto, c.nom AS categorie
             FROM signalement s
             JOIN categorie_signalement c ON c.idCategorie = s.idCategorie
             WHERE s.idUtilisateur = ?
             ORDER BY s.idSignalement DESC'
        );
        $q->execute([$uid]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function trouver(int $uid, int $id): ?array
    {
        $q = $this->db->prepare(
            'SELECT idSignalement, statut FROM signalement WHERE idSignalement = ? AND idUtilisateur = ?'
        );
        $q->execute([$id, $uid]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** Photo privée : uniquement celle d'un signalement du citoyen. */
    public function photo(int $uid, int $id): ?array
    {
        $q = $this->db->prepare(
            'SELECT photo, photoMime FROM signalement WHERE idSignalement = ? AND idUtilisateur = ?'
        );
        $q->execute([$id, $uid]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        return ($r && $r['photo']) ? $r : null;
    }

    public function creer(int $uid, array $d, ?string $photo, ?string $mime): void
    {
        $q = $this->db->prepare(
            'INSERT INTO signalement
                (idUtilisateur, idCategorie, titre, description, adresse, latitude, longitude, photo, photoMime)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $q->execute([
            $uid, $d['idCategorie'], $d['titre'], $d['description'],
            $d['adresse'], $d['latitude'], $d['longitude'], $photo, $mime,
        ]);
    }

    /** @return bool false si introuvable, pas à lui, ou plus modifiable */
    public function modifier(int $uid, int $id, array $d, ?string $photo, ?string $mime): bool
    {
        $s = $this->trouver($uid, $id);
        if (!$s || !self::estModifiable($s['statut'])) {
            return false;
        }
        $q = $this->db->prepare(
            "UPDATE signalement
             SET idCategorie = ?, titre = ?, description = ?, adresse = ?,
                 latitude = ?, longitude = ?,
                 photo = COALESCE(?, photo), photoMime = COALESCE(?, photoMime)
             WHERE idSignalement = ? AND idUtilisateur = ? AND statut = 'En attente'"
        );
        $q->execute([
            $d['idCategorie'], $d['titre'], $d['description'], $d['adresse'],
            $d['latitude'], $d['longitude'], $photo, $mime, $id, $uid,
        ]);
        return true;
    }

    public function annuler(int $uid, int $id): bool
    {
        $q = $this->db->prepare(
            "UPDATE signalement SET statut = 'Annulé'
             WHERE idSignalement = ? AND idUtilisateur = ? AND statut = 'En attente'"
        );
        $q->execute([$id, $uid]);
        return $q->rowCount() > 0;
    }
}