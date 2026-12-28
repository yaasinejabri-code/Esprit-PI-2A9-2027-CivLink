# CIVLINK — corrections du module Factures et Paiements

## Corrections apportées dans cette version

- Recherche de doublons élargie à toutes les factures du même fournisseur afin de comparer les références après normalisation PHP, même si les montants ou citoyens diffèrent.
- Ajout d'un transport SMTP natif (STARTTLS/TLS) utilisant des variables d'environnement ; `mail()` n'est plus présenté comme une intégration SMTP.
- Ajout d'un adaptateur SMS Twilio via HTTPS, avec validation du format international et retour d'état basé sur la réponse de l'API.
- Les détails de journal distinguent l'acceptation par le serveur/API de la livraison finale, qui n'est pas confirmée par cette intégration.
- Les appels vocaux restent simulés explicitement.
- Options de création d'échéancier limitées à 2 ou 3 échéances, conformément au besoin exprimé.
- Validation des montants en millimes plus stricte : les décimales au-delà de trois chiffres sont désormais rejetées au lieu d'être tronquées implicitement.
- Ajout de `CONFIGURATION_BILLING.md` pour les variables SMTP/Twilio et les étapes de configuration.

## Tests réalisés dans cet environnement

- `php -l` : 63 fichiers PHP contrôlés, aucune erreur de syntaxe.
- Tests autonomes des intérêts : 5 % pour 2 échéances, 7 % pour 3 échéances, total réparti exactement en millimes et refus de 4 échéances.
- `node --check` : fichier JavaScript de l’échéancier syntaxiquement valide.

## Limites à connaître avant mise en production

- Aucun accès à la base MySQL/XAMPP de l'utilisateur : les scénarios SQL, les transactions et l'interface ne peuvent pas être déclarés testés ici.
- Les SMS réels nécessitent un compte Twilio autorisé à envoyer vers la Tunisie, un expéditeur/service validé et des identifiants configurés côté serveur.
- Les e-mails réels nécessitent un serveur SMTP et des identifiants valides.
- Un statut `envoye` indique l'acceptation par le serveur SMTP ou l'API SMS, pas la livraison finale.
- Les paiements bancaires restent simulés : aucune passerelle bancaire ni confirmation de transaction n'est intégrée.
- Les calculs SQL avec MySQL/XAMPP restent à valider dans l’environnement d’exécution, car aucune base de données de ce projet n’est accessible dans cet environnement.


## Règle d'intérêts finalisée

- 2 échéances : 5 % du montant initial, calculés une seule fois.
- 3 échéances : 7 % du montant initial, calculés une seule fois.
- Le montant total avec intérêts est réparti en millimes ; le dernier versement absorbe l'arrondi.
- Les anciens plans sont conservés avec un taux historique de 0 % : aucune dette existante n'est augmentée rétroactivement.
- Le taux, la base, le montant des intérêts et le total sont stockés séparément et affichés dans le récapitulatif / PDF.


## Mise à jour — validation des saisies exclusivement côté serveur (17/12/2026)

Les formulaires de l'application ont été revus pour que le navigateur ne décide plus si une saisie peut être envoyée :

- Ajout de `novalidate` sur les formulaires HTML : ils servent uniquement à présenter les champs et transmettre les données.
- Suppression des attributs de validation HTML natifs (`required`, `pattern`, `min`, `max`, `minlength`, `maxlength`, `step`).
- Remplacement des types `email` et `number` par des champs texte avec `inputmode` adapté, afin d'éviter leur validation native par le navigateur.
- Conservation des champs `date` et `time` lorsqu'ils fournissent un sélecteur pratique ; leurs règles métier (date réelle, échéance, date future, format des heures) sont contrôlées côté PHP.
- Suppression des restrictions `min`/`max` ajoutées dynamiquement en JavaScript sur les dates.
- Suppression des appels JavaScript `checkValidity()` / `reportValidity()` et des contrôles de paiement côté navigateur ; le serveur PHP renvoie désormais les erreurs de saisie.

### Contrôles serveur vérifiés

Les traitements PHP contrôlent notamment les champs obligatoires, les longueurs, les formats d'e-mail, les montants, les dates, les heures, les coordonnées, les identifiants et les valeurs autorisées avant toute écriture en base. Cela couvre l'authentification, les utilisateurs et rôles, les administrations et services, les démarches et documents, les actualités, les signalements, les rendez-vous, les factures, les notifications et les paramètres de suivi des factures. Les API de factures et d'échéanciers conservent également leurs contrôles PHP.

Le champ de question de la FAQ est une recherche locale côté navigateur et n'enregistre aucune donnée métier en base.

### Vérifications après modification

- 64 fichiers PHP vérifiés avec `php -l` : aucune erreur de syntaxe.
- Test autonome `tests/payment_plan_interest_test.php` : réussi.
- Audit des vues : aucun attribut HTML de validation natif restant sur les champs `input`, `select` et `textarea`.
- Les formulaires HTML restent en place pour l'envoi des données ; leur validation métier est réalisée côté PHP.

Les tests fonctionnels avec MySQL/XAMPP et dans le navigateur doivent toujours être exécutés dans l'environnement local du projet.
