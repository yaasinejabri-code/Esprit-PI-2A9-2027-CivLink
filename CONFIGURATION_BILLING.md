# Configuration des transports de facturation

Le module n'envoie aucun message réel tant que les identifiants du fournisseur ne sont pas configurés.
Les secrets sont lus dans les variables d'environnement et ne doivent jamais être commités.

## E-mail SMTP

Définir les variables suivantes dans l'environnement du serveur PHP :

- `CIVLINK_SMTP_HOST` : hôte SMTP
- `CIVLINK_SMTP_PORT` : `587` pour STARTTLS ou `465` pour TLS implicite
- `CIVLINK_SMTP_ENCRYPTION` : `tls` ou `ssl`
- `CIVLINK_SMTP_USERNAME` : compte SMTP
- `CIVLINK_SMTP_PASSWORD` : mot de passe ou mot de passe d'application
- `CIVLINK_SMTP_FROM` : adresse expéditeur autorisée

Le statut `envoye` signifie que le serveur SMTP a accepté le message. Il ne prouve pas sa livraison dans la boîte du destinataire.

## SMS Twilio

Définir :

- `CIVLINK_TWILIO_ACCOUNT_SID`
- `CIVLINK_TWILIO_AUTH_TOKEN`
- `CIVLINK_TWILIO_FROM` (numéro Twilio) ou `CIVLINK_TWILIO_MESSAGING_SERVICE_SID`

Le numéro du citoyen doit être au format international, par exemple `+216XXXXXXXX`.
Avant activation, vérifier dans le compte Twilio que l'envoi vers la Tunisie est autorisé, que l'expéditeur est validé et que le compte possède un solde suffisant.

Le statut `envoye` signifie que l'API Twilio a accepté la demande. La livraison finale n'est pas confirmée par cette intégration.

## Vérifications

1. Configurer les variables sur le serveur Apache/PHP puis redémarrer Apache.
2. Déclencher une relance de test sur un compte de test.
3. Vérifier le statut et le détail dans le journal des notifications.
4. Ne pas interpréter `simule`, `en_attente` ou `echec` comme un envoi réel.

Les appels téléphoniques restent explicitement simulés : aucun fournisseur d'appel vocal n'est configuré.

## Intérêts des paiements échelonnés

- 2 échéances : 5 % du montant initial, appliqués une seule fois.
- 3 échéances : 7 % du montant initial, appliqués une seule fois.
- Le total (base + intérêts) est réparti entre les échéances en millimes ; la dernière échéance absorbe l'éventuel écart d'arrondi.
- Les anciens plans sont conservés sans intérêts rétroactifs (taux historique 0 %).
- La migration `migration_payment_plan.sql` ajoute les colonnes de détail de manière non destructive.
