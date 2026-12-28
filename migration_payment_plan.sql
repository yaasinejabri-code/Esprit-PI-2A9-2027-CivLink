-- FEATURE 2 : Paiement échelonné. Migration non destructive (aucune table existante supprimée ou modifiée).
-- Montants en DECIMAL(12,3) (dinar tunisien, 3 décimales).

-- Colonne de détail du paiement de la facture (déjà créée automatiquement par le module existant) : ajout conditionnel
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='facture' AND COLUMN_NAME='detailPaiement');
SET @s = IF(@c=0, 'ALTER TABLE facture ADD COLUMN detailPaiement VARCHAR(255) NULL AFTER datePaiement', 'DO 0');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

CREATE TABLE IF NOT EXISTS plan_paiement (
    idPlan INT AUTO_INCREMENT PRIMARY KEY,
    idFacture INT NOT NULL,
    idUtilisateur INT NOT NULL,
    nbEcheances TINYINT NOT NULL,
    montantTotal DECIMAL(12,3) NOT NULL,
    statut ENUM('actif','solde') NOT NULL DEFAULT 'actif',
    dateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_plan_facture (idFacture),
    INDEX idx_plan_user (idUtilisateur),
    CONSTRAINT fk_plan_facture FOREIGN KEY (idFacture) REFERENCES facture(idFacture) ON DELETE RESTRICT,
    CONSTRAINT fk_plan_user FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(idUtilisateur),
    CONSTRAINT chk_plan_nb CHECK (nbEcheances IN (2,3)),
    CONSTRAINT chk_plan_total CHECK (montantTotal > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Détail des intérêts. Les plans déjà présents sont conservés sans intérêts rétroactifs.
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='plan_paiement' AND COLUMN_NAME='montantBase');
SET @s = IF(@c=0, 'ALTER TABLE plan_paiement ADD COLUMN montantBase DECIMAL(12,3) NOT NULL DEFAULT 0.000 AFTER montantTotal', 'DO 0');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
UPDATE plan_paiement SET montantBase=montantTotal WHERE montantBase=0.000;
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='plan_paiement' AND COLUMN_NAME='tauxInteret');
SET @s = IF(@c=0, 'ALTER TABLE plan_paiement ADD COLUMN tauxInteret DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER montantBase', 'DO 0');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='plan_paiement' AND COLUMN_NAME='montantInterets');
SET @s = IF(@c=0, 'ALTER TABLE plan_paiement ADD COLUMN montantInterets DECIMAL(12,3) NOT NULL DEFAULT 0.000 AFTER tauxInteret', 'DO 0');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

CREATE TABLE IF NOT EXISTS echeance (
    idEcheance INT AUTO_INCREMENT PRIMARY KEY,
    idPlan INT NOT NULL,
    numero TINYINT NOT NULL,
    dateEcheance DATE NOT NULL,
    montant DECIMAL(12,3) NOT NULL,
    montantPaye DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    statut ENUM('a_payer','payee') NOT NULL DEFAULT 'a_payer',
    datePaiement DATETIME NULL,
    UNIQUE KEY uq_echeance_numero (idPlan, numero),
    CONSTRAINT fk_echeance_plan FOREIGN KEY (idPlan) REFERENCES plan_paiement(idPlan) ON DELETE CASCADE,
    CONSTRAINT chk_echeance_montant CHECK (montant > 0 AND montantPaye >= 0 AND montantPaye <= montant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS paiement_echeance (
    idPaiement INT AUTO_INCREMENT PRIMARY KEY,
    idEcheance INT NOT NULL,
    idPlan INT NOT NULL,
    idFacture INT NOT NULL,
    idUtilisateur INT NOT NULL,
    numeroRecu VARCHAR(30) NOT NULL UNIQUE,
    referencePaiement VARCHAR(65) NOT NULL UNIQUE,
    cleIdempotence VARCHAR(64) NULL,
    montant DECIMAL(12,3) NOT NULL,
    soldeRestant DECIMAL(12,3) NOT NULL,
    idMode INT NOT NULL,
    detailPaiement VARCHAR(255) NULL,
    datePaiement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_paiement_echeance (idEcheance),
    UNIQUE KEY uq_paiement_cle (idUtilisateur, cleIdempotence),
    INDEX idx_paiement_user (idUtilisateur, datePaiement),
    CONSTRAINT fk_pe_echeance FOREIGN KEY (idEcheance) REFERENCES echeance(idEcheance),
    CONSTRAINT fk_pe_plan FOREIGN KEY (idPlan) REFERENCES plan_paiement(idPlan),
    CONSTRAINT fk_pe_facture FOREIGN KEY (idFacture) REFERENCES facture(idFacture),
    CONSTRAINT fk_pe_user FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(idUtilisateur),
    CONSTRAINT fk_pe_mode FOREIGN KEY (idMode) REFERENCES mode_paiement(idMode),
    CONSTRAINT chk_pe_montant CHECK (montant > 0 AND soldeRestant >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO mode_paiement (libelle, description) VALUES
 ('Carte bancaire', 'Paiement par carte (simulation)'),
 ('Virement bancaire', 'Paiement par virement (simulation)'),
 ('Espèces (bureau)', 'Paiement en espèces au bureau');
