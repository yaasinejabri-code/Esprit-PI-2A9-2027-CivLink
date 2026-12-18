
<?php

class FermetureExceptionnelle
{
    private ?int $idFermeture;
    private int $idAdministration;
    private string $motif;
    private string $dateDebut;
    private string $dateFin;

    public function __construct(
        int $idAdministration,
        string $motif,
        string $dateDebut,
        string $dateFin,
        ?int $idFermeture = null
    ) {
        $this->idAdministration = $idAdministration;
        $this->motif = trim($motif);
        $this->dateDebut = $dateDebut;
        $this->dateFin = $dateFin;
        $this->idFermeture = $idFermeture;
    }

    public function getIdFermeture(): ?int {
        return $this->idFermeture;
    }

    public function getIdAdministration(): int {
        return $this->idAdministration;
    }

    public function getMotif(): string {
        return $this->motif;
    }

    public function getDateDebut(): string {
        return $this->dateDebut;
    }

    public function getDateFin(): string {
        return $this->dateFin;
    }

    public function estActive(string $date): bool {
        return $date >= $this->dateDebut
            && $date <= $this->dateFin;
    }
}
