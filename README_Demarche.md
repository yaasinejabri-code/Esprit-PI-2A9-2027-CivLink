# CivLink â€” Module Gestion des DÃ©marches Administratives

## 1. PrÃ©sentation du module

Le module **Gestion des DÃ©marches Administratives** fait partie du projet CivLink, une plateforme web destinÃ©e Ã  faciliter l'accÃ¨s des citoyens aux services administratifs.

Il permet aux citoyens de consulter les dÃ©marches administratives disponibles, de rechercher les informations nÃ©cessaires et de connaÃ®tre les documents requis pour chaque procÃ©dure.

Il permet Ã©galement aux administrateurs de gÃ©rer les dÃ©marches et les documents requis Ã  travers une interface Back Office sÃ©curisÃ©e.

## 2. ModÃ¨le de donnÃ©es et entitÃ©s

Le module repose sur trois tables principales :

### 2.1. Demarche

ReprÃ©sente une procÃ©dure administrative proposÃ©e aux citoyens.

Principaux attributs :

- `idDemarche` : identifiant unique de la dÃ©marche.
- `idAdministration` : identifiant de l'administration associÃ©e.
- `titre` : titre de la dÃ©marche.
- `description` : description dÃ©taillÃ©e.
- `delai` : dÃ©lai de traitement.
- `cout` : coÃ»t de la procÃ©dure.
- `etapes` : Ã©tapes Ã  suivre.
- `actif` : Ã©tat d'activation de la dÃ©marche.

### 2.2. DocumentRequis

ReprÃ©sente un document nÃ©cessaire Ã  la rÃ©alisation d'une dÃ©marche administrative.

Principaux attributs :

- `idDocument` : identifiant unique du document.
- `nom` : nom du document.
- `description` : description du document.
- `actif` : Ã©tat d'activation du document.

### 2.3. DemarcheDocument

La table intermÃ©diaire `demarche_document` permet d'associer les dÃ©marches aux documents requis.

**Type de relation : Many-to-Many**

- Une dÃ©marche peut Ãªtre associÃ©e Ã  plusieurs documents requis.
- Un mÃªme document peut Ãªtre utilisÃ© dans plusieurs dÃ©marches.

La relation est assurÃ©e par les colonnes `idDemarche` et `idDocument`.

## 3. FonctionnalitÃ©s principales

### 3.1. Front Office â€” Espace citoyen

Le Front Office permet aux citoyens de :

- Consulter les dÃ©marches administratives disponibles.
- Rechercher une dÃ©marche par titre ou mot-clÃ©.
- Filtrer les administrations par catÃ©gorie.
- Consulter les dÃ©tails d'une dÃ©marche.
- Consulter les dÃ©lais et les coÃ»ts.
- Visualiser les Ã©tapes de rÃ©alisation.
- Consulter les documents requis et leurs descriptions.
- SÃ©lectionner les documents utiles.
- Imprimer les informations relatives aux dÃ©marches.

Les dÃ©marches enregistrÃ©es dans la base de donnÃ©es sont affichÃ©es dynamiquement. Des donnÃ©es statiques de dÃ©monstration provenant de `CivData.php` sont Ã©galement disponibles.

### 3.2. Back Office â€” Espace administrateur

Le Back Office permet aux administrateurs d'effectuer les opÃ©rations CRUD sur les dÃ©marches et les documents requis.

**Gestion des dÃ©marches :**

- Ajouter une nouvelle dÃ©marche.
- Consulter les dÃ©marches existantes.
- Modifier les informations d'une dÃ©marche.
- Supprimer une dÃ©marche.
- Associer une administration Ã  une dÃ©marche.
- Associer plusieurs documents requis.
- Activer ou dÃ©sactiver une dÃ©marche.

**Gestion des documents requis :**

- Ajouter un document requis.
- Consulter les documents existants.
- Modifier les informations d'un document.
- Supprimer un document.
- Activer ou dÃ©sactiver un document.

## 4. Architecture technique

Le module respecte l'architecture MVC (Model â€“ View â€“ Controller) utilisÃ©e dans le projet CivLink.

| Composant | ResponsabilitÃ© |
|---|---|
| Controller | Gestion des requÃªtes et des traitements CRUD |
| Model / Data Layer | AccÃ¨s aux donnÃ©es et interactions avec la base de donnÃ©es |
| View | Affichage des interfaces Front Office et Back Office |

**Principaux fichiers concernÃ©s :**

- `Controllers/DemarchesController.php`
- `Controllers/DocumentRequisController.php`
- `Controllers/routes.php`
- `Views/FrontOffice/pages/demarches.php`
- `Views/BackOffice/pages/demarches_admin.php`
- `Models/CivData.php`
- `database_demarches.sql`

**Technologies utilisÃ©es :**

- PHP : logique serveur et traitement des donnÃ©es.
- MySQL : gestion de la base de donnÃ©es.
- PDO : accÃ¨s sÃ©curisÃ© Ã  la base de donnÃ©es.
- HTML5 : structure des pages.
- CSS3 : prÃ©sentation et design.
- JavaScript : interactions cÃ´tÃ© client.

## 5. SÃ©curitÃ© et validation

Le module intÃ¨gre plusieurs mÃ©canismes de sÃ©curitÃ© :

- VÃ©rification des autorisations administrateur.
- VÃ©rification de l'authentification pour les opÃ©rations Back Office.
- Protection CSRF des formulaires.
- Validation des donnÃ©es cÃ´tÃ© serveur avec PHP.
- Utilisation de requÃªtes prÃ©parÃ©es PDO pour limiter les risques d'injection SQL.
- VÃ©rification de l'existence des administrations associÃ©es.
- VÃ©rification des identifiants des documents sÃ©lectionnÃ©s.
- Utilisation de transactions lors de l'enregistrement des dÃ©marches et de leurs associations.
- Gestion des erreurs et des donnÃ©es invalides.

## 6. Base de donnÃ©es et installation

### PrÃ©requis

- PHP.
- MySQL ou MariaDB.
- Apache ou un serveur web Ã©quivalent.
- Un navigateur web.

### Configuration de la base de donnÃ©es

Le module utilise la base de donnÃ©es `civlink_auth`.

Les scripts SQL doivent Ãªtre exÃ©cutÃ©s dans l'ordre suivant :

1. `database_administrations.sql`
2. `database_demarches.sql`

Cet ordre est nÃ©cessaire car la table `demarche` possÃ¨de une clÃ© Ã©trangÃ¨re vers la table `administration`.

### Lancement du module

Le module est accessible Ã  travers le point d'entrÃ©e principal du projet CivLink avec la route suivante :

`index.php?page=demarches`

La configuration de la connexion Ã  la base de donnÃ©es doit correspondre Ã  l'environnement local du projet.

## 7. Gestion des donnÃ©es de dÃ©monstration

Le fichier `Models/CivData.php` contient des donnÃ©es statiques utilisÃ©es notamment pour prÃ©senter des exemples d'administrations, de catÃ©gories et de dÃ©marches.

Ces donnÃ©es facilitent la dÃ©monstration du Front Office lorsque les donnÃ©es dynamiques ne sont pas disponibles.

Les coordonnÃ©es, adresses, numÃ©ros de tÃ©lÃ©phone et informations administratives de dÃ©monstration doivent Ãªtre vÃ©rifiÃ©s auprÃ¨s des sources officielles avant toute utilisation en production.

## 8. Limites de la version actuelle

La version actuelle du module permet la gestion des noms et des descriptions des documents requis.

Elle ne comprend pas de fonctionnalitÃ© d'envoi, de stockage ou de tÃ©lÃ©chargement de fichiers PDF associÃ©s aux documents.

## 9. Objectif final

L'objectif de ce module est de centraliser les informations relatives aux dÃ©marches administratives, de simplifier leur consultation par les citoyens et de faciliter leur gestion par les administrateurs.

Il contribue ainsi Ã  amÃ©liorer l'accessibilitÃ©, l'organisation et la transparence des services administratifs.

---

**Projet :** CivLink
**Ã‰quipe :** Inovia
**Module :** Gestion des DÃ©marches Administratives
**EntitÃ©s :** Demarche, DocumentRequis et DemarcheDocument
**Architecture :** MVC
**Technologies :** PHP / MySQL / PDO / JavaScript
