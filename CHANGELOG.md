# Journal des changements

Toutes les évolutions significatives du projet sont consignées ici.

## 0.6.0 — 30 juillet 2026

### Ajouté

- budget mensuel complet séparant les paiements réguliers de la réserve à
  mettre de côté pour les échéances trimestrielles, annuelles ou autrement
  espacées ;
- détail de chaque échéance à provisionner avec son montant mensuel, son
  montant à payer et sa prochaine date ;
- catégories Appartement, Mutuelle, Enfants, Sport, Loisirs et Indépendant
  complémentaire dans les installations nouvelles ou migrées ;
- gestion locale des catégories par l’administrateur : ajout, renommage,
  couleur et suppression ;
- ventilation des dépenses actives par catégorie sur leur moyenne mensuelle ;
- barres mensuelles de prévision empilées selon les couleurs des catégories,
  avec détail contextuel à la souris, au toucher et au clavier ;
- signalement rouge et gras des dépenses dont la catégorie a été retirée.

### Sécurité et compatibilité

- image multiarchitecture conservant obligatoirement `linux/amd64` pour les NAS
  et serveurs x86-64, avec `linux/arm64` en complément ;
- guide Docker Hub complet, volume persistant, sauvegarde et mise à jour sans
  perte de données documentés ;
- mutations de catégories réservées à l’administrateur et protégées par
  origine identique, jeton CSRF, validation serveur et requêtes préparées ;
- migration SQLite additive ; supprimer une catégorie ne supprime aucune
  dépense et les anciennes bases restent lisibles.

### Corrigé

- les confirmations vertes disparaissent automatiquement après cinq secondes
  et peuvent toujours être fermées immédiatement ;
- la fenêtre d’encodage d’une dépense reste ouverte lors d’un clic sur
  l’arrière-plan ; seules les actions explicites et la touche Échap la ferment.
- les montants du mois standard restent toujours positionnés au-dessus de leur
  point sur la ligne du temps.

### Validation

- tests des réserves annuelle et trimestrielle, exclusion des paiements
  mensuels et des dépenses inactives ;
- vérifications PHP, JavaScript, SQLite, responsive et image Docker
  `linux/amd64`.

## 0.5.3 — 29 juillet 2026

### Amélioré

- réécriture du code de première installation dans le journal courant à
  chaque ouverture de l’onboarding ;
- bouton multilingue permettant de réafficher le code à la demande lorsque
  l’interface du NAS masque les premières lignes du journal ;
- commande de secours documentée pour lire le code depuis le terminal du
  conteneur sans modifier les données.

### Sécurité et compatibilité

- le code d’installation n’est jamais transmis au navigateur par le bouton ;
- action de réaffichage protégée par origine identique et jeton CSRF ;
- absence volontaire du code dans les journaux lorsqu’il provient de
  `CLAIR_SETUP_TOKEN` ;
- publication Docker Hub multiarchitecture pour `linux/amd64` et
  `linux/arm64` ;
- aucune modification du schéma SQLite ni des données existantes.

### Validation

- tests du réaffichage du code généré et de la confidentialité du code fourni ;
- onboarding et suppression du code vérifiés dans l’image de production ;
- construction des images Docker `linux/amd64` et `linux/arm64`.

## 0.5.2 — 29 juillet 2026

### Corrigé

- génération automatique d’un code de première installation lorsqu’un
  conteneur est créé sans `CLAIR_SETUP_TOKEN` ;
- affichage du code dans les journaux Docker pour les déploiements directs
  depuis l’interface UGREEN ;
- suppression du code généré après la création du premier administrateur.

### Sécurité et compatibilité

- code aléatoire de 256 bits conservé dans le volume avec des droits `600` ;
- priorité conservée pour un `CLAIR_SETUP_TOKEN` fourni explicitement ;
- aucune modification du schéma SQLite et conservation des volumes existants ;
- documentation de l’installation Docker Hub et de l’onboarding mise à jour
  dans les six langues.

### Validation

- tests unitaires du cycle génération, lecture, priorité et suppression du
  code d’installation ;
- premier démarrage sans variable d’environnement testé dans l’image
  `linux/amd64`.

## 0.5.1 — 29 juillet 2026

### Corrigé

- normalisation des permissions en lecture dans l’image Docker afin
  qu’Apache, exécuté sans privilèges avec l’utilisateur `clair`, puisse charger
  sa configuration et les fichiers de l’application.

### Validation

- construction réussie de l’image `linux/amd64` destinée au DXP4800 Pro ;
- 20 tests PHP/SQLite réussis dans l’image de production ;
- démarrage Apache vérifié avec l’utilisateur `clair` et réponse positive de
  l’endpoint `/api/health`.

## 0.5.0 — 29 juillet 2026

### Ajouté

- interface complète en français de Belgique, anglais britannique, espagnol,
  portugais, italien et néerlandais ;
- sélecteur compact par drapeaux et changement instantané sur l’onboarding, la
  connexion et le tableau de bord ;
- catalogue local unique `Lang.ini` et documentation pour ajouter une langue ;
- traduction des erreurs serveur, confirmations, catégories, récurrences,
  dates et montants ;
- mention « conçu en Belgique francophone, et fier de l’être » dans
  l’interface et la documentation.

### Sécurité et compatibilité

- préférence enregistrée uniquement dans un cookie de langue non sensible,
  `SameSite=Strict` et `Secure` sous HTTPS ;
- aucun service de traduction ni ressource distante ajouté ;
- aucune modification du schéma SQLite.

### Maintenance

- suppression des caches Next.js et des arborescences vides héritées de
  l’ancienne implémentation ;
- suppression des fichiers macOS `.DS_Store` hors métadonnées Git protégées ;
- clarification des fichiers générés dans `.gitignore` ;
- ajout d’un guide décrivant l’arborescence utile et les règles de nettoyage ;
- purge des objets Git orphelins et création d’un historique local propre ;
- nom d’image Compose configurable, métadonnées OCI et script sécurisé de
  publication Docker Hub pour `linux/amd64`.

## 0.4.0 — 29 juillet 2026

### Ajouté

- assistant de première installation protégé par `CLAIR_SETUP_TOKEN` ;
- comptes individuels et connexion par identifiant ;
- rôles administrateur, membre et lecture seule contrôlés côté serveur ;
- gestion des comptes, désactivation et révocation globale des sessions ;
- table additive `users` et migration automatique du mot de passe partagé ;
- tests de protection du dernier administrateur et des sessions révocables.

### Modifié

- le générateur de configuration crée désormais le code de première
  installation sans demander le mot de passe ;
- les sessions sont rattachées à un compte et vérifiées dans SQLite à chaque
  requête ;
- l’interface affiche la personne connectée et adapte les actions à son rôle.

### Corrigé

- les boutons d’export, de gestion des comptes et de déconnexion restent
  accessibles sur mobile ;
- l’en-tête `X-Powered-By` n’expose plus la version de PHP.

## 0.3.0 — 29 juillet 2026

### Modifié

- réécriture de l’exécution en PHP natif, Apache et SQLite ;
- suppression de Node.js, Next.js et React de l’image de production ;
- réduction de la limite mémoire Docker de 768 à 192 Mo ;
- conservation du schéma `expenses`, du volume `/app/data` et de l’UID/GID
  `1000` pour une migration directe depuis 0.1.

### Ajouté

- jour habituel de prélèvement, de 1 à 31, pour les fréquences mensuelles et
  annuelles ;
- chronologie d’un mois standard avec total à conserver après le 20 ;
- migration additive `payment_day` et reprise automatique du jour des anciennes
  dépenses ;
- outil PHP de sauvegarde SQLite cohérente ;
- sessions PHP côté serveur et jeton CSRF pour toutes les mutations ;
- limitation des connexions persistée dans la table additive `login_attempts` ;
- générateur PHP de hash Argon2id encodé en Base64 ;
- suite autonome de tests PHP ;
- procédure documentée de migration et de retour arrière.

### Corrigé

- conservation du jour 29, 30 ou 31 après le passage par un mois plus court.
- restauration des noms attendus pour `compose.yaml`, `CHANGELOG.md` et les
  documents de sauvegarde et de feuille de route après la réécriture PHP.

## 0.1.0 — 28 juillet 2026

### Ajouté

- première interface Clair, responsive et en français ;
- inventaire CRUD des dépenses récurrentes ;
- fréquences quotidiennes, hebdomadaires, mensuelles et annuelles ;
- normalisation mensuelle et annuelle ;
- projections par échéance sur 3, 6, 12 et 24 mois ;
- prochaines échéances sur 30 jours ;
- simulateur temporaire et export JSON ;
- stockage SQLite local et authentification ;
- première image Docker autonome.

### Décisions

- architecture monolithique sur NAS ;
- aucune dépendance réseau à l’exécution ;
- euro et foyer unique pour la première version.
