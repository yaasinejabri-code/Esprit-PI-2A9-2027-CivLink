# CIVLINK — README du module Actualités

## Présentation
Le module Actualités permet aux citoyens de consulter les publications et aux administrateurs de rechercher et gérer les actualités depuis le Back Office.

## Fonctionnalités Front Office

- **Recherche multicritère** par mot-clé dans le titre, le résumé, le contenu et la catégorie.
- **Filtres combinés** par catégorie et période de publication (date « Du » et date « Au »).
- **Réinitialisation** des critères de recherche.
- **Contrôle des dates** : les périodes incohérentes affichent un message.
- **Export PDF** depuis une actualité ouverte avec « Lire la suite ». Le fichier téléchargé suit le format `civlink_actualite_ID.pdf`. Seules les actualités publiées et dont la date de publication n'est pas future peuvent être exportées. Le PDF est au format A4 multipage et est généré en PHP sans dépendance externe.

## Fonctionnalités Back Office

- Recherche avancée par mot-clé, catégorie, statut et dates.
- Validation des critères côté PHP.
- Requêtes PDO préparées pour les recherches.
- Export CSV compatible avec Excel des actualités filtrées, via le bouton « Exporter Excel / CSV ».
- Protection contre l'interprétation des cellules CSV comme des formules.

## Fichiers concernés

- `Views/FrontOffice/pages/actualites.php`
- `Views/FrontOffice/pages/actualites_export_pdf.php`
- `Views/FrontOffice/assets/css/actualites.css`
- `Models/ActualitePdf.php`
- `Controllers/ActualitesController.php`
- `Views/BackOffice/pages/actualites.php`

## Installation et tests

1. Placer le dossier `CivLink` dans `C:\xampp\htdocs\`.
2. Conserver la base de données `civlink_auth` : aucune nouvelle table n'est nécessaire pour ces fonctionnalités.
3. Démarrer Apache et MySQL dans XAMPP.
4. Ouvrir `http://localhost/CivLink/Views/FrontOffice/pages/actualites.php`.
5. Tester la recherche en combinant un mot-clé, une catégorie et une période de dates.
6. Ouvrir une actualité avec « Lire la suite », puis tester « Exporter en PDF ». Vérifier le téléchargement et le contenu du document.
7. Ouvrir la section Actualités du Back Office, tester les filtres et le bouton « Exporter Excel / CSV ».

> Les contrôles de syntaxe ne remplacent pas les tests fonctionnels dans l'environnement XAMPP.
