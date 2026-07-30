# Feuille de route

## Socle 0.1

Statut : **réalisé**.

- tableau de bord responsive ;
- gestion des dépenses récurrentes ;
- projections 3, 6, 12 et 24 mois ;
- simulateur, authentification, SQLite et Docker.

## Allègement 0.2

Statut : **réalisé**.

- remplacement de Next.js, React et Node.js par PHP natif et JavaScript local ;
- conservation de SQLite et du volume historique ;
- un seul conteneur Apache/PHP, limité à 192 Mo ;
- migration additive, tests PHP et procédure de retour arrière.

## Calendrier mensuel 0.3

Statut : **réalisé**.

- jour habituel de prélèvement de 1 à 31 ;
- ancrage correct après les mois courts ;
- chronologie d’un mois standard ;
- total des paiements qui arrivent après le 20.

## Comptes du foyer 0.4

Statut : **réalisé**.

- assistant sécurisé de première installation ;
- comptes individuels et connexion par identifiant ;
- rôles administrateur, membre et lecture seule ;
- gestion, désactivation et suppression des comptes ;
- révocation des sessions et protection du dernier administrateur ;
- migration automatique du mot de passe partagé historique.

## Langues 0.5

Statut : **réalisé**.

- français de Belgique, anglais britannique, espagnol, portugais, italien et
  néerlandais ;
- changement instantané depuis chaque écran, onboarding inclus ;
- traductions de l’interface, des graphiques et des erreurs serveur ;
- catalogue unique `Lang.ini`, extensible sans dépendance ;
- formats régionaux des dates, montants et libellés de récurrence.

## Budget et catégories 0.6

Statut : **réalisé**.

- catégories initiales étendues pour le foyer et l’activité complémentaire ;
- ajout, renommage, couleur et suppression par l’administrateur ;
- conservation des dépenses lorsqu’une catégorie est supprimée ;
- ventilation des dépenses actives selon leur moyenne mensuelle ;
- prévisions mensuelles empilées selon les couleurs des catégories ;
- budget mensuel complet et réserve à constituer pour chaque échéance espacée ;
- confirmations temporaires qui disparaissent automatiquement.

## Prochaine étape — fiabilisation

- filtres par catégorie et état ;
- tri personnalisable ;
- import de l’export JSON avec aperçu et validation ;
- sauvegarde SQLite automatisée ;
- journal d’audit des modifications.

## Analyse et scénarios

- historique des hausses de prix ;
- comparaisons de scénarios ;
- budgets par catégorie et attribution des dépenses aux membres.

Toute intégration externe restera optionnelle et ne devra jamais empêcher le
fonctionnement local.
