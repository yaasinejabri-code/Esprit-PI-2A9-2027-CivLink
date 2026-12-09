# CivLink

Plateforme web qui centralise les services publics tunisiens : administrations, démarches, signalements, factures, rendez-vous et actualités.

Projet réalisé à **Esprit School of Engineering – Tunisie** (projet intégré, équipe **Innovia**), année universitaire 2026–2027.

## Technologies

- PHP (architecture MVC : `Controllers`, `Models`, `Views`)
- MySQL (accès via PDO)
- HTML, CSS, JavaScript
- XAMPP (Apache + MySQL) pour l'exécution en local

## Fonctionnalités

Deux espaces : **Front Office** (citoyen) et **Back Office** (administrateur).

| Gestion | Contenu | Responsable |
|---|---|---|
| Administrations | Administration + Service | Sarra Ben Hattab |
| Démarches | Démarche + Documents requis | Nour El Houda Ben Naceur |
| Signalements | Catégories de signalement + Signalement | Yassine Jabri |
| Factures | Facture + Mode de paiement (paiement simulé) | Nour Nouri |
| Rendez-vous | Créneaux horaires + Rendez-vous | Emna Benguiza |
| Actualités | Catégories d'actualité + Actualité | Adam Abdeljawed |

Fonctionnalités communes : authentification, gestion des utilisateurs et des rôles.

## Structure du projet

```
Controllers/   logique et routes
Models/        accès aux données (Auth.php, CivData.php)
Views/
  FrontOffice/ pages citoyen
  BackOffice/  pages administrateur
database_*.sql scripts de création des tables
index.php      point d'entrée
```

## Installation en local (nouvelle base)

1. Installer XAMPP et démarrer **Apache** et **MySQL**.
2. Copier le dossier **CivLink** directement dans `C:\\xampp\\htdocs\\CivLink` (éviter le dossier CivLink imbriqué).
3. Ouvrir `http://localhost/phpmyadmin/`, créer la base `civlink_auth` si nécessaire.
4. Importer **dans cet ordre** :
   - `database_auth.sql`
   - `database_administrations.sql`
   - `database_demarches.sql`
   - `database_signalements.sql`
   - `database_factures.sql`
   - `database_rendezvous.sql`
   - `database_actualites.sql`
5. Dans `Models/Auth.php`, vérifier la configuration locale PDO (actuellement MySQL sur `127.0.0.1:3306`, utilisateur `root`, mot de passe vide, **local uniquement**).
6. Ouvrir `http://localhost/CivLink2/`. Créer un premier compte depuis le Front Office puis, pour l'installation locale, lui attribuer le rôle `administrateur` dans phpMyAdmin afin d'accéder à l'administration. Ne pas exposer cette procédure en production.

**Attention pour une base déjà utilisée :** ces scripts sont destinés à une installation neuve. Ne pas les importer aveuglément dans une base contenant des données. Exporter d'abord la base depuis phpMyAdmin. Les migrations Démarches et Factures doivent être appliquées séparément à une ancienne structure.

Schéma cible : **14 tables** (12 pour les six gestions + `utilisateur` + `role`). La table `demarche_document` et l'ancienne table `paiement` n'appartiennent plus au nouveau schéma.

### Vérification locale avant la soutenance

- Ajouter et modifier un utilisateur ; vérifier le refus d'un email déjà utilisé.
- Vérifier les rôles citoyen / administrateur, la déconnexion et la protection CSRF.
- Tester l'activation/désactivation et les suppressions refusées lorsqu'un compte possède des données liées.
- Créer une démarche, puis lui affecter un document, et vérifier son affichage en Front Office.
- Créer une facture, simuler son paiement une seule fois, vérifier son historique en Back Office.
- Tester tous les autres CRUD et formulaires avec données valides et invalides.
- Vérifier le GitHub Project Board, les branches, commits et merges sur le vrai dépôt : une archive ZIP ne contient pas la preuve de ces opérations.

## Équipe

- Sarra Ben Hattab
- Nour El Houda Ben Naceur
- Yassine Jabri
- Nour Nouri
- Emna Benguiza
- Adam Abdeljawed

## Remarque

Les données de factures (STEG / SONEDE) sont des données de démonstration ; aucun paiement bancaire réel n'est effectué.

## Facturation avancée (Billing Guardian + paiement échelonné)
- Migrations : `migration_billing_guardian.sql`, `migration_payment_plan.sql` (idempotentes, non destructives ; appliquées aussi automatiquement au premier accès).
- Relances planifiées : `php cli/billing_guardian.php` (cron). Les relances sont aussi déclenchées à l'ouverture de la page Factures du citoyen.
- SMS / appel / e-mail : SIMULÉS par défaut (statut « simule »). Brancher un fournisseur via `Models/billing_config.php`.
- Documents PDF : `Views/FrontOffice/pages/factures_document.php` (propriétaire ou administrateur uniquement).
