# Notifications internes CivLink

Le module WhatsApp Click-to-Chat a été remplacé par un centre de notifications interne.

## Fonctionnement
1. L'administrateur ouvre BackOffice > Factures et paiements.
2. Il choisit un citoyen, saisit un titre et un message, puis clique sur « Envoyer la notification CivLink ».
3. Le message est enregistré dans `notification_citoyen` de la base `civlink_auth`.
4. Le citoyen retrouve le message dans FrontOffice > Mon compte > Mes notifications.
5. Le citoyen peut marquer chaque notification comme lue. Le BackOffice affiche l'historique et le statut lu/non lu.

## Installation
Aucune clé API, aucun numéro de téléphone, aucun abonnement et aucun service externe ne sont nécessaires.
La table est créée automatiquement par `Models/Notifications.php` lors de l'ouverture des pages concernées. Le script `migration_notifications_citoyens.sql` est fourni si vous préférez créer la table manuellement dans phpMyAdmin.

## Limite fonctionnelle
Il s'agit d'une notification interne à CivLink : elle est visible lorsque le citoyen se connecte à son espace personnel. Elle ne déclenche pas de SMS, WhatsApp ou e-mail externe.
