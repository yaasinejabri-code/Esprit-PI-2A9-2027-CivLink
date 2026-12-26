-- Nouveau schéma CIVLINK Factures : pour installation NEUVE uniquement.
-- Importer après database_auth.sql / création de utilisateur.
CREATE TABLE IF NOT EXISTS mode_paiement (
    idMode INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(40) NOT NULL UNIQUE,
    description VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO mode_paiement (libelle, description)
VALUES ('simulation', 'Paiement simulé citoyen'),
       ('simulation-admin', 'Paiement simulé administrateur'),
       ('Espèces (bureau)', 'Paiement en espèces au bureau'),
       ('Carte bancaire', 'Paiement par carte (simulation)'),
       ('Virement bancaire', 'Paiement par virement (simulation)')
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

CREATE TABLE IF NOT EXISTS facture (
    idFacture INT AUTO_INCREMENT PRIMARY KEY,
    idUtilisateur INT NOT NULL,
    referenceFacture VARCHAR(65) NOT NULL UNIQUE,
    fournisseur ENUM('STEG','SONEDE') NOT NULL,
    libelle VARCHAR(160) NOT NULL,
    periode VARCHAR(120) NOT NULL,
    dateEcheance DATE NOT NULL,
    montant DECIMAL(12,3) NOT NULL,
    dateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('impayee','payee') NOT NULL DEFAULT 'impayee',
    idMode INT NULL,
    referencePaiement VARCHAR(65) NULL UNIQUE,
    datePaiement DATETIME NULL,
    detailPaiement VARCHAR(255) NULL,
    CONSTRAINT fk_facture_utilisateur FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(idUtilisateur),
    CONSTRAINT fk_facture_mode_paiement FOREIGN KEY (idMode) REFERENCES mode_paiement(idMode) ON DELETE RESTRICT,
    CONSTRAINT chk_facture_montant CHECK (montant > 0),
    INDEX idx_facture_citoyen (idUtilisateur, dateEcheance),
    INDEX idx_facture_mode (idMode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
