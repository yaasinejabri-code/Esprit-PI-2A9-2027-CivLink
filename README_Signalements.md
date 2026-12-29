# CivLink — Gestion des signalements

**Responsable :** Yassine Jabri — Équipe Innovia, ESPRIT, 2026–2027

## Présentation
Le citoyen signale un problème dans sa ville et suit son traitement. L'administrateur gère les signalements et leurs catégories.

## Entités
- `categorie_signalement` et `signalement` : une catégorie regroupe plusieurs signalements (1 à N).

## Front Office
- Créer un signalement (photo et position facultatives).
- Consulter, modifier ou annuler ses signalements « En attente ».

## Back Office
- Gérer les catégories (une catégorie utilisée ne peut pas être supprimée).
- Consulter et supprimer les signalements.
- Changer le statut : En attente → En cours → Résolu.

## Fonctionnalités avancées
Statistiques, recherche, filtre par statut, notification, export CSV et export PDF (impression du navigateur).

## Contrôle de saisie
- Titre : 5 à 120 caractères.
- Description : 10 à 3000 caractères.
- Adresse obligatoire et catégorie existante.
- Photo JPG, PNG ou WebP, 2 Mo maximum.

## Architecture MVC
- `Controllers/SignalementFrontController.php`, `Controllers/SignalementsController.php`
- `Models/Signalement*.php`, `Models/CategorieSignalementModel.php`
- `Views/FrontOffice/pages/signalements.php`, `Views/BackOffice/pages/signalements.php`

## Utilisation de l'IA
Voir `docs/IA_TRANSPARENCE.md`.
