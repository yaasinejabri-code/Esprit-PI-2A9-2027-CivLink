-- Migration (base existante) : modes de paiement administrateur.
-- Optionnel : le contrôleur crée aussi la colonne et les modes automatiquement.
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='facture' AND COLUMN_NAME='detailPaiement');
SET @s = IF(@c=0, 'ALTER TABLE facture ADD COLUMN detailPaiement VARCHAR(255) NULL AFTER datePaiement', 'DO 0');
PREPARE st FROM @s;
EXECUTE st;
DEALLOCATE PREPARE st;
INSERT IGNORE INTO mode_paiement (libelle, description) VALUES
 ('Espèces (bureau)', 'Paiement en espèces au bureau'),
 ('Carte bancaire', 'Paiement par carte (simulation)'),
 ('Virement bancaire', 'Paiement par virement (simulation)');
