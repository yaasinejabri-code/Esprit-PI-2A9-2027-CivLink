<?php
/** Models/CategorieSignalementModel.php : représente UNE catégorie (attributs + getters/setters). */
class CategorieSignalementModel
{
    private int $id = 0;
    private string $nom = '';
    private int $total = 0;   // nombre de signalements (affiché au back office)

    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getTotal(): int { return $this->total; }

    public function setId(int $id): void { $this->id = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setTotal(int $total): void { $this->total = $total; }

    /** Transforme une ligne SQL en objet. */
    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->setId((int)($row['idCategorie'] ?? 0));
        $c->setNom((string)($row['nom'] ?? ''));
        $c->setTotal((int)($row['total'] ?? 0));
        return $c;
    }

    /** Pour la vue (qui lit $category['idCategorie'], ['nom'], ['total']). */
    public function toArray(): array
    {
        return ['idCategorie' => $this->id, 'nom' => $this->nom, 'total' => $this->total];
    }
}