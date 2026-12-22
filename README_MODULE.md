# CIVLINK — Gestion des Administrations et Services

**Responsable :** Sarra Ben Hattab  
**Projet :** CIVLINK — Équipe INNOVIA  
**Établissement :** ESPRIT School of Engineering  
**Année universitaire :** 2026–2027

## 1. Présentation du module

Le module Gestion des Administrations et Services permet de centraliser les informations sur les administrations publiques tunisiennes et les services proposés aux citoyens.

Il comporte deux espaces :

- **Front Office :** recherche, consultation et localisation des administrations.
- **Back Office :** gestion des administrations, des services et des fermetures exceptionnelles.

## 2. Entités et relation

### Administration

Attributs principaux : `idAdministration`, `siteRef`, `typeAdministration`, `nom`, `adresse`, `horaires`, `telephone`, `latitude`, `longitude`, `actif`.

### Service

Attributs : `idService`, `idAdministration`, `nom`, `description`, `actif`.

**Relation 1 à N :** une administration peut proposer plusieurs services. Chaque service appartient à une seule administration.

La clé étrangère `idAdministration` permet de relier les deux tables.

## 3. CRUD — Back Office

### Gestion des administrations

- Ajouter une administration.
- Consulter la liste des administrations.
- Modifier les informations.
- Supprimer une administration si les contraintes le permettent.
- Activer ou désactiver une administration.

### Gestion des services

- Ajouter un service associé à une administration.
- Afficher les services.
- Modifier un service.
- Supprimer un service.
- Vérifier que l'administration associée existe.

Les opérations sont réalisées avec PHP, PDO et MySQL.

## 4. Front Office

Le citoyen peut :

- Consulter les administrations et leurs services.
- Rechercher par nom ou service.
- Filtrer par catégorie.
- Afficher les administrations sur une carte Leaflet.
- Utiliser sa géolocalisation.
- Choisir un rayon de recherche.
- Trier les résultats selon la distance.
- Accéder aux démarches associées.

## 5. Architecture MVC et POO

L'application utilise une organisation MVC.

**Controllers :**

- `AdministrationsController.php` : coordination des opérations CRUD, contrôles de saisie, règles métiers et préparation de l'interface Back Office.
- `AdministrationsFrontController.php` : préparation des données utilisées par le Front Office.

**Models :**

- `CivData.php` : données utilisées par le module.
- `FermetureExceptionnelle.php` : classe métier représentant une fermeture temporaire.

**Views :**

- `Views/BackOffice/pages/administrations.php` : interface d'administration.
- `Views/FrontOffice/pages/administrations.php` : interface citoyenne.

Les contrôleurs sont organisés en classes PHP, avec des méthodes publiques et privées. L'accès à la base de données utilise PDO.

Certaines requêtes SQL restent dans les contrôleurs : la séparation MVC est fonctionnelle mais peut encore être améliorée.

## 6. Jointure SQL

La relation entre Administration et Service est exploitée à travers une jointure SQL.

```sql
SELECT s.*, a.nom AS administrationNom
FROM service s
INNER JOIN administration a
    ON a.idAdministration = s.idAdministration
ORDER BY a.nom, s.nom;
```

Cette requête permet de récupérer les informations des services et le nom des administrations correspondantes.

## 7. Contrôle de saisie PHP

La validation côté serveur est réalisée avant les opérations d'enregistrement.

**Administration :**
- Nom obligatoire, maximum 160 caractères.
- Adresse obligatoire, maximum 220 caractères.
- Type d'administration valide.
- Horaires : maximum 120 caractères.
- Téléphone : maximum 40 caractères.
- Latitude entre -90 et 90.
- Longitude entre -180 et 180.

**Service :**
- Nom obligatoire, maximum 120 caractères.
- Description : maximum 2 000 caractères.
- Administration associée existante.

En cas de données invalides, une exception est déclenchée et un message d'erreur est affiché.

Les formulaires utilisent également HTML5. Le JavaScript gère notamment des interactions côté navigateur ; ses validations de champs doivent être distinguées des contrôles PHP confirmés.

## 8. Règles métiers

- Une administration possédant des services ne peut pas être supprimée.
- Un service doit appartenir à une administration existante.
- Les coordonnées géographiques doivent être valides.
- Une administration peut être désactivée sans supprimer ses données.
- Les périodes de fermeture exceptionnelles ne doivent pas se chevaucher pour une même administration.

La relation Administration–Service est protégée par une contrainte de clé étrangère avec `ON DELETE RESTRICT`.

## 9. Fonctionnalité avancée — Carte interactive

La carte est développée avec Leaflet et JavaScript.

Elle permet l'affichage des marqueurs, la recherche par adresse, la géolocalisation, le filtrage par catégorie et le classement des administrations selon leur distance.

Certaines fonctionnalités dépendent de services cartographiques externes et nécessitent une connexion Internet.

## 10. Fonctionnalité avancée — Fermetures exceptionnelles

Cette fonctionnalité permet de déclarer une fermeture temporaire d'une administration.

**Back Office :**
- Ajouter une fermeture.
- Modifier une fermeture.
- Supprimer une fermeture.
- Définir un motif et une période.

**Contrôles :**
- Motif obligatoire, maximum 255 caractères.
- Date de fin supérieure ou égale à la date de début.
- Administration associée existante.
- Interdiction des périodes qui se chevauchent.

**Front Office :**

Les fermetures actives sont affichées avec le nom de l'administration, le motif, les dates et l'indication « Fermée ».

## 11. Fichiers principaux

| Fichier | Rôle |
|---|---|
| `Controllers/AdministrationsController.php` | CRUD Back Office |
| `Controllers/AdministrationsFrontController.php` | Préparation des données Front Office |
| `Models/CivData.php` | Données du module |
| `Models/FermetureExceptionnelle.php` | Modèle des fermetures |
| `Views/BackOffice/pages/administrations.php` | Interface de gestion |
| `Views/BackOffice/assets/administrations_admin.css` | Styles Back Office |
| `Views/BackOffice/assets/administrations_admin.js` | Interactions JavaScript |
| `Views/FrontOffice/pages/administrations.php` | Interface citoyenne |
| `Views/FrontOffice/assets/css/administrations.css` | Styles de la carte |
| `Views/FrontOffice/assets/js/administrations.js` | Leaflet, recherche et filtres |
| `database_administrations.sql` | Tables Administration et Service |
| `database_migration_administrations_restrict.sql` | Migration de la règle de suppression |

Le module utilise aussi des fichiers communs d'authentification, de routage et de mise en page, nécessaires au fonctionnement local.

## 12. Technologies utilisées

- PHP et programmation orientée objet
- MySQL
- PDO
- HTML5, CSS3, JavaScript
- Leaflet et OpenStreetMap
- XAMPP
- Git et GitHub

## 13. Installation locale

1. Installer XAMPP.
2. Démarrer Apache et MySQL.
3. Placer le dossier personnel dans `C:\xampp\htdocs\CivLink_Administrations`.
4. Créer ou préparer la base de données `civlink_auth`.
5. Importer les scripts SQL nécessaires à l'authentification et à la gestion des administrations.
6. Vérifier la connexion PDO.
7. Vérifier la présence de la table `fermeture_exceptionnelle` pour activer la fonctionnalité des fermetures.

**Front Office :**

`http://localhost/CivLink_Administrations/Views/FrontOffice/pages/administrations.php`

**Back Office :**

`http://localhost/CivLink_Administrations/Views/BackOffice/index.php?page=administrations`

L'accès au Back Office nécessite un compte autorisé. Aucun identifiant ni mot de passe n'est publié dans cette documentation.

## 14. Tests fonctionnels

Tests réalisés sur le module personnel :

- Affichage des administrations et services.
- Fonctionnement de la carte interactive.
- Affichage des fermetures exceptionnelles actives.
- Contrôle des dates de fermeture.
- Refus des périodes de fermeture qui se chevauchent.

Autres scénarios de validation prévus pour la démonstration :

- Ajouter, modifier et supprimer une administration.
- Ajouter, modifier et supprimer un service.
- Vérifier la jointure SQL.
- Vérifier le refus de suppression d'une administration possédant des services.
- Tester le rejet des données GPS invalides.

## 15. Sécurité

Le module utilise :

- Des requêtes préparées PDO.
- Des validations PHP côté serveur.
- Un contrôle d'accès au Back Office.
- Une vérification CSRF pour les opérations de modification.
- Un échappement HTML pour l'affichage des données utilisateur.

## 16. Conclusion

Ce module permet la gestion des administrations publiques et de leurs services, avec une interface citoyenne basée sur une carte interactive et une interface d'administration proposant des opérations CRUD.

Les règles métiers, les validations PHP et la fonctionnalité de fermetures exceptionnelles contribuent à préserver la cohérence des données et à informer les citoyens.

---

**Gestion des Administrations et Services — CIVLINK — ESPRIT 2026–2027**