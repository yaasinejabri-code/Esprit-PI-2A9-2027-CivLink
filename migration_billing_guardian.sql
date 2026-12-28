-- FEATURE 1 : Smart Billing Guardian. Migration non destructive (idempotente), compatible MySQL / MariaDB.
-- Le modèle Models/BillingGuardian.php applique aussi ce fichier automatiquement si les tables sont absentes.

-- Numéro de téléphone du citoyen (SMS / appel automatisé) : ajout conditionnel
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='utilisateur' AND COLUMN_NAME='telephone');
SET @s = IF(@c=0, 'ALTER TABLE utilisateur ADD COLUMN telephone VARCHAR(20) NULL', 'DO 0');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;

-- Règles administratives de relance / coupure par fournisseur (jours)
CREATE TABLE IF NOT EXISTS regle_coupure (
    fournisseur ENUM('STEG','SONEDE') NOT NULL PRIMARY KEY,
    joursPreventif SMALLINT NOT NULL DEFAULT 7,
    joursUrgent SMALLINT NOT NULL DEFAULT 2,
    joursAvertissement SMALLINT NOT NULL DEFAULT 15,
    joursCoupure SMALLINT NOT NULL DEFAULT 30,
    CONSTRAINT chk_regle_coupure CHECK (joursPreventif > joursUrgent AND joursUrgent >= 0 AND joursAvertissement >= 1 AND joursCoupure >= joursAvertissement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO regle_coupure (fournisseur, joursPreventif, joursUrgent, joursAvertissement, joursCoupure) VALUES
 ('STEG', 7, 2, 15, 30),
 ('SONEDE', 7, 2, 15, 45);

-- Notifications (citoyens et administrateurs). L'unicité empêche les doublons quotidiens.
CREATE TABLE IF NOT EXISTS facture_notification (
    idNotification INT AUTO_INCREMENT PRIMARY KEY,
    idFacture INT NOT NULL,
    idUtilisateur INT NOT NULL,
    niveau ENUM('preventif','urgent','avertissement','doublon','anomalie_admin') NOT NULL,
    canal ENUM('interne','email','sms','appel') NOT NULL,
    statut ENUM('en_attente','envoye','simule','echec') NOT NULL DEFAULT 'en_attente',
    sujet VARCHAR(190) NOT NULL,
    message TEXT NOT NULL,
    detailEnvoi VARCHAR(255) NULL,
    dateJour DATE NOT NULL,
    dateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_notif_jour (idFacture, idUtilisateur, niveau, canal, dateJour),
    INDEX idx_notif_user (idUtilisateur, lu, dateCreation),
    CONSTRAINT fk_notif_facture FOREIGN KEY (idFacture) REFERENCES facture(idFacture) ON DELETE CASCADE,
    CONSTRAINT fk_notif_user FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(idUtilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Anomalies : doublons potentiels à confirmer ou rejeter par un administrateur
CREATE TABLE IF NOT EXISTS facture_anomalie (
    idAnomalie INT AUTO_INCREMENT PRIMARY KEY,
    idFacture INT NOT NULL,
    idFactureOriginale INT NOT NULL,
    criteres VARCHAR(255) NOT NULL,
    statut ENUM('a_verifier','confirmee','rejetee') NOT NULL DEFAULT 'a_verifier',
    dateDetection TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    idAdmin INT NULL,
    dateDecision DATETIME NULL,
    commentaire VARCHAR(255) NULL,
    UNIQUE KEY uq_anomalie_paire (idFacture, idFactureOriginale),
    INDEX idx_anomalie_statut (statut),
    CONSTRAINT fk_anomalie_facture FOREIGN KEY (idFacture) REFERENCES facture(idFacture) ON DELETE CASCADE,
    CONSTRAINT fk_anomalie_orig FOREIGN KEY (idFactureOriginale) REFERENCES facture(idFacture) ON DELETE CASCADE,
    CONSTRAINT fk_anomalie_admin FOREIGN KEY (idAdmin) REFERENCES utilisateur(idUtilisateur) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- SMS manuels envoyés par un administrateur à un citoyen (indépendants des factures).
CREATE TABLE IF NOT EXISTS facture_sms_manuel (
    idSms BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idUtilisateur INT NOT NULL,
    idAdmin INT NOT NULL,
    telephoneDestinataire VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    statut ENUM('en_attente','envoye','echec') NOT NULL DEFAULT 'en_attente',
    detailEnvoi VARCHAR(255) NULL,
    dateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sms_manuel_date (dateCreation),
    INDEX idx_sms_manuel_user (idUtilisateur, dateCreation),
    CONSTRAINT fk_sms_manuel_user FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(idUtilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_sms_manuel_admin FOREIGN KEY (idAdmin) REFERENCES utilisateur(idUtilisateur) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
