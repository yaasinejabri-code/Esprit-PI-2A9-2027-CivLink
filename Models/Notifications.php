<?php
declare(strict_types=1);

/** Notifications internes CivLink : aucun service externe ni API payante. */
final class Notifications
{
    public static function ensureSchema(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS notification_citoyen (
            idNotification INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            idUtilisateur INT NOT NULL,
            idAdmin INT NOT NULL,
            titre VARCHAR(120) NOT NULL,
            message TEXT NOT NULL,
            dateCreation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            lu TINYINT(1) NOT NULL DEFAULT 0,
            INDEX idx_notification_citoyen (idUtilisateur, lu, dateCreation),
            CONSTRAINT fk_notification_citoyen_user FOREIGN KEY (idUtilisateur)
                REFERENCES utilisateur(idUtilisateur) ON DELETE CASCADE,
            CONSTRAINT fk_notification_citoyen_admin FOREIGN KEY (idAdmin)
                REFERENCES utilisateur(idUtilisateur) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}
