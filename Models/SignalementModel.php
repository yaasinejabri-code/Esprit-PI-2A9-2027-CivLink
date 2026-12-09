<?php
/** Models/SignalementModel.php : représente UN signalement (attributs + getters/setters + règles métiers simples). */
class SignalementModel
{
    public const STATUTS = ['En attente', 'En cours', 'Résolu', 'Annulé'];

    private int $id = 0;
    private int $idUtilisateur = 0;
    private int $idCategorie = 0;
    private string $titre = '';
    private string $description = '';
    private string $adresse = '';
    private ?string $latitude = null;
    private ?string $longitude = null;
    private string $statut = 'En attente';
    private string $dateSignalement = '';
    private string $categorie = '';
    private bool $hasPhoto = false;
    private string $nomCitoyen = '';
    private string $prenomCitoyen = '';
    private string $email = '';

    public function getId(): int { return $this->id; }
    public function getIdUtilisateur(): int { return $this->idUtilisateur; }
    public function getIdCategorie(): int { return $this->idCategorie; }
    public function getTitre(): string { return $this->titre; }
    public function getDescription(): string { return $this->description; }
    public function getAdresse(): string { return $this->adresse; }
    public function getLatitude(): ?string { return $this->latitude; }
    public function getLongitude(): ?string { return $this->longitude; }
    public function getStatut(): string { return $this->statut; }
    public function getDateSignalement(): string { return $this->dateSignalement; }
    public function getCategorie(): string { return $this->categorie; }
    public function hasPhoto(): bool { return $this->hasPhoto; }
    public function getNomCitoyen(): string { return $this->nomCitoyen; }
    public function getPrenomCitoyen(): string { return $this->prenomCitoyen; }
    public function getEmail(): string { return $this->email; }

    public function setId(int $v): void { $this->id = $v; }
    public function setIdUtilisateur(int $v): void { $this->idUtilisateur = $v; }
    public function setIdCategorie(int $v): void { $this->idCategorie = $v; }
    public function setTitre(string $v): void { $this->titre = $v; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function setAdresse(string $v): void { $this->adresse = $v; }
    public function setLatitude(?string $v): void { $this->latitude = $v; }
    public function setLongitude(?string $v): void { $this->longitude = $v; }
    public function setStatut(string $v): void { $this->statut = $v; }
    public function setDateSignalement(string $v): void { $this->dateSignalement = $v; }
    public function setCategorie(string $v): void { $this->categorie = $v; }
    public function setHasPhoto(bool $v): void { $this->hasPhoto = $v; }
    public function setNomCitoyen(string $v): void { $this->nomCitoyen = $v; }
    public function setPrenomCitoyen(string $v): void { $this->prenomCitoyen = $v; }
    public function setEmail(string $v): void { $this->email = $v; }

    /** Règle métier : le citoyen ne peut modifier/annuler que si le signalement est en attente. */
    public function estModifiableParCitoyen(): bool
    {
        return $this->statut === 'En attente';
    }

    /** Règle métier : workflow du Responsable (En attente → En cours → Résolu). */
    public function transitionsPossibles(): array
    {
        return match ($this->statut) {
            'En attente' => ['En cours'],
            'En cours'   => ['Résolu'],
            default      => [],
        };
    }

    public function peutPasserA(string $nouveau): bool
    {
        return in_array($nouveau, $this->transitionsPossibles(), true);
    }

    /** Transforme une ligne SQL en objet. */
    public static function fromArray(array $row): self
    {
        $s = new self();
        $s->setId((int)($row['idSignalement'] ?? 0));
        $s->setIdUtilisateur((int)($row['idUtilisateur'] ?? 0));
        $s->setIdCategorie((int)($row['idCategorie'] ?? 0));
        $s->setTitre((string)($row['titre'] ?? ''));
        $s->setDescription((string)($row['description'] ?? ''));
        $s->setAdresse((string)($row['adresse'] ?? ''));
        $lat = $row['latitude'] ?? null;
        $lng = $row['longitude'] ?? null;
        $s->setLatitude(($lat === null || $lat === '') ? null : (string)$lat);
        $s->setLongitude(($lng === null || $lng === '') ? null : (string)$lng);
        $s->setStatut((string)($row['statut'] ?? 'En attente'));
        $s->setDateSignalement((string)($row['dateSignalement'] ?? ''));
        $s->setCategorie((string)($row['categorie'] ?? ''));
        $s->setHasPhoto(!empty($row['hasPhoto']));
        $s->setNomCitoyen((string)($row['nomCitoyen'] ?? ''));
        $s->setPrenomCitoyen((string)($row['prenom'] ?? ''));
        $s->setEmail((string)($row['email'] ?? ''));
        return $s;
    }

    /** Pour la vue (le HTML lit $report['titre'], $edit['adresse'], etc.). */
    public function toArray(): array
    {
        return [
            'idSignalement'   => $this->id,
            'idUtilisateur'   => $this->idUtilisateur,
            'idCategorie'     => $this->idCategorie,
            'titre'           => $this->titre,
            'description'     => $this->description,
            'adresse'         => $this->adresse,
            'latitude'        => $this->latitude,
            'longitude'       => $this->longitude,
            'statut'          => $this->statut,
            'dateSignalement' => $this->dateSignalement,
            'categorie'       => $this->categorie,
            'hasPhoto'        => $this->hasPhoto ? 1 : 0,
            'nomCitoyen'      => $this->nomCitoyen,
            'prenom'          => $this->prenomCitoyen,
            'email'           => $this->email,
        ];
    }
}