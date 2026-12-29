# Module Rendez-vous — CivLink

## 1. Présentation

Le module Rendez-vous permet aux citoyens de consulter les créneaux libres proposés par les services administratifs et de réserver une visite. Il fournit également aux administrateurs un espace de suivi et de gestion.

Le module comporte deux interfaces :

- **Front Office (citoyen)** : choix du service, du lieu, de la date et de l'heure ; saisie du motif ; consultation et gestion des rendez-vous personnels.
- **Back Office (administrateur)** : statistiques, répartition des réservations par date, filtres, création/modification/suppression de créneaux et gestion des réservations.

Le design reste cohérent avec CivLink : bleu marine et orange dans le Front Office, cartes et tableaux adaptés aux thèmes clair et sombre dans le Back Office.

## 2. Fichiers concernés

| Fichier | Rôle |
|---|---|
| `Controllers/RendezVousController.php` | Contrôleur Back Office : lecture des données, validation PHP, actions administrateur et statistiques. |
| `Views/FrontOffice/pages/rendezvous.php` | Page citoyen : réservation et « Mes rendez-vous ». |
| `Views/BackOffice/pages/rendezvous.php` | Interface administrateur : statistiques, filtres, créneaux et réservations. |
| `Views/BackOffice/assets/rendezvous.css` | Styles isolés du module Back Office. La barre latérale et sa barre colorée ne sont pas ciblées par cette feuille. |
| `database_rendezvous.sql` | Création des tables du module et créneaux d'exemple. |
| `migration_rendezvous_statut_attente.sql` | Migration pour les installations existantes : ajoute le statut « en_attente ». |

## 3. Installation de la base de données

### Nouvelle installation

1. Ouvrir phpMyAdmin.
2. Vérifier que la base `civlink_auth` et la table `utilisateur` existent. Le module utilise `utilisateur.idUtilisateur` pour rattacher chaque réservation à un citoyen.
3. Importer `database_rendezvous.sql`.
4. Vérifier la présence des tables `creneau_horaire` et `rendez_vous`.

Le script contient quelques créneaux d'exemple dont les dates sont calculées par rapport au jour d'import. Ils servent uniquement aux essais.

### Installation déjà existante

Si les tables Rendez-vous ont déjà été créées avec l'ancien statut ENUM (`confirme`, `annule`) :

1. Faire une sauvegarde de la base.
2. Sélectionner `civlink_auth` dans phpMyAdmin.
3. Exécuter une seule fois `migration_rendezvous_statut_attente.sql`.

Cette migration ajoute `en_attente` et fait en sorte qu'un créneau en attente ou confirmé soit considéré comme réservé. Les réservations déjà présentes conservent leur statut.

## 4. Fonctionnement Front Office

1. Le citoyen ouvre la page Rendez-vous. Une connexion est nécessaire pour envoyer une réservation.
2. Les services proposés proviennent des créneaux actifs, futurs et encore libres.
3. Après le choix du service, seuls les lieux correspondants sont proposés.
4. Après le choix du lieu, le calendrier et la liste des dates disponibles sont actualisés.
5. Après le choix de la date, seules les heures libres de cette date sont proposées.
6. Le citoyen renseigne le motif de sa visite et envoie le formulaire.
7. La réservation apparaît dans « Mes rendez-vous » avec son statut.

Les créneaux passés, désactivés, déjà en attente ou confirmés ne sont pas proposés comme disponibles.

## 5. Fonctionnement Back Office

### Statistiques

- Total des rendez-vous.
- Rendez-vous confirmés.
- Rendez-vous en attente.
- Rendez-vous annulés.
- Répartition du nombre de réservations par date.

Les statistiques globales ne changent pas lorsqu'un filtre est appliqué.

### Recherche et filtres

- **Date précise** : affiche les réservations d'une seule date.
- **Date de début / date de fin** : affiche les réservations comprises dans l'intervalle.
- **Réinitialiser** : revient à la liste complète.

### Gestion des créneaux

L'administrateur peut ajouter un créneau en sélectionnant le service, la date, l'heure de début et l'heure de fin. Le lieu par défaut est conservé dans le champ caché prévu à cet effet. Un créneau peut être modifié ou supprimé selon les contraintes de réservation de la base.

### Gestion des réservations

- Une réservation **en attente** peut être confirmée ou annulée.
- Une réservation **confirmée** peut être annulée.
- Une réservation **annulée** peut être supprimée de l'historique.

## 6. Contrôles et sécurité

Les contrôles de saisie PHP existants du contrôleur ont été conservés : service et lieu obligatoires, date valide et non passée, format des heures, heure de fin postérieure à l'heure de début, protection CSRF et vérification de l'accès administrateur. Les formulaires utilisent également les attributs et le comportement de validation déjà présents côté navigateur/JavaScript ; aucune règle de validation n'a été déplacée ou remplacée par le CSS.

Les requêtes SQL utilisant des valeurs saisies utilisent des requêtes préparées. Les données affichées sont échappées avant insertion dans le HTML.

## 7. Statuts et disponibilité

| Statut | Signification | Le créneau est-il réservable ? |
|---|---|---|
| `en_attente` | La réservation attend une décision de l'administrateur. | Non |
| `confirme` | La réservation est confirmée. | Non |
| `annule` | La réservation a été annulée. | Oui, si le créneau est toujours actif et futur. |

Une contrainte unique sur le créneau actif empêche deux réservations simultanées pour le même créneau.

## 8. Vérifications après installation

- [ ] La page citoyen affiche les services issus des créneaux futurs disponibles.
- [ ] Le choix du service actualise les lieux.
- [ ] Le choix du lieu actualise les dates.
- [ ] Le choix de la date actualise les heures.
- [ ] Une réservation bloque le créneau pour les autres citoyens.
- [ ] La réservation apparaît dans l'espace administrateur.
- [ ] L'administrateur peut confirmer ou annuler une réservation en attente.
- [ ] Les statistiques et la répartition par date correspondent aux données de la base.
- [ ] Les filtres par date précise et par intervalle fonctionnent.
- [ ] L'ajout, la modification et la suppression d'un créneau respectent les contrôles PHP existants.
- [ ] Le thème clair et le thème sombre sont lisibles.
- [ ] La barre latérale du Back Office conserve son apparence d'origine.

