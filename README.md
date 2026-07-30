# Clair — dépenses récurrentes du foyer

Clair inventorie les dépenses récurrentes d’un ménage, les ramène à un coût
mensuel comparable et projette les échéances à 3, 6, 12 ou 24 mois. La version
0.6 est une application monolithique en PHP natif avec SQLite, livrée dans un
seul conteneur. Elle fonctionne sans Internet une fois l’image installée.

Clair est conçu en Belgique francophone, et fier de l’être 🇧🇪

## Fonctions

- ajout, modification, désactivation et suppression d’une dépense ;
- fréquences en jours, semaines, mois ou années ;
- budget mensuel complet et réserve mensuelle pour financer les échéances
  trimestrielles, annuelles ou autrement espacées ;
- coût mensuel moyen et projection annuelle ;
- calendrier de trésorerie à 3, 6, 12 et 24 mois, ventilé par catégorie ;
- jour habituel de prélèvement et chronologie d’un mois standard ;
- prochaines échéances à 30 jours ;
- catégories personnalisables par l’administrateur et ventilation mensuelle ;
- recherche, simulateur temporaire et export JSON ;
- premier démarrage guidé et compte administrateur local ;
- comptes individuels avec rôles administrateur, membre et lecture seule ;
- sessions révocables, protection CSRF et limitation des connexions ;
- interface et onboarding en français, anglais britannique, espagnol,
  portugais, italien et néerlandais ;
- sélecteur compact par drapeaux, changement instantané et ajout simple d’une
  langue dans `Lang.ini` ;
- base SQLite locale compatible avec la version 0.1 ;
- réaffichage à la demande du code d’installation dans les journaux Docker ;
- interface responsive sans CDN, police distante ni API externe.

## Démarrage local

Prérequis : PHP 7.4 ou supérieur avec `pdo_sqlite`.

```bash
DEV_NO_AUTH=true php -S 127.0.0.1:3000 -t public public/router.php
```

Ouvrir ensuite `http://localhost:3000`. Le contournement d’authentification
`DEV_NO_AUTH` ne doit jamais être configuré dans Docker.

## Démarrage Docker

```bash
docker build --platform linux/amd64 -t clair-depenses:0.6.0 .
docker compose up -d --no-build
docker compose logs --tail=100 clair
```

Ouvrir ensuite `http://ADRESSE_DU_NAS:3410`, saisir le code indiqué sous
`CLAIR — PREMIÈRE INSTALLATION` dans les journaux, puis créer le premier compte
administrateur. Si `CLAIR_SETUP_TOKEN` n’est pas fourni, l’image génère ce code
dans le volume avec des droits `600`. Si le journal du NAS masque le démarrage,
le bouton « Réafficher le code dans le journal » l’y écrit de nouveau, sans le
transmettre au navigateur. Il est supprimé après l’onboarding.

Les données sont stockées dans le volume nommé `clair-depenses-data`. Une mise
à jour doit recréer le conteneur en conservant ce volume. Ne jamais utiliser
`docker compose down -v` sans sauvegarde vérifiée.

## Publication

Le dépôt est préparé pour Git et pour une publication manuelle sur Docker Hub.
Après création du compte et connexion avec `docker login` :

```bash
./scripts/publish-dockerhub.sh VOTRE_DOCKER_ID 0.6.0
```

Le script publie les tags `0.6.0` et `latest` pour `linux/amd64` et
`linux/arm64`, sans conserver le mot de passe ou le jeton Docker Hub dans le
projet.

## Vérifications

```bash
php tests/run.php
docker compose config
docker compose logs -f clair
```

## Documentation

- [Vision et périmètre](docs/00_VISION.md)
- [Architecture PHP/SQLite](docs/01_ARCHITECTURE.md)
- [Modèle de données](docs/02_MODELE_DONNEES.md)
- [Sécurité](docs/03_SECURITE.md)
- [Installation UGREEN](docs/04_INSTALLATION_NAS_UGREEN.md)
- [Mode hors-ligne et sauvegarde](docs/05_HORS_LIGNE_ET_SAUVEGARDE.md)
- [Migration depuis la version 0.1](docs/06_MIGRATION_PHP.md)
- [Migration du jour de prélèvement](docs/07_MIGRATION_PAYMENT_DAY.md)
- [Migration vers les comptes individuels](docs/08_MIGRATION_USERS.md)
- [Langues et traduction](docs/09_LANGUES.md)
- [Maintenance du répertoire](docs/10_MAINTENANCE.md)
- [Git et publication Docker Hub](docs/11_GIT_ET_DOCKERHUB.md)
- [Migration des catégories personnalisables](docs/12_MIGRATION_CATEGORIES.md)
- [Mensualisation et réserve](docs/13_MENSUALISATION.md)
- [Présentation prête pour Docker Hub](DOCKERHUB.md)
- [Étapes à venir](docs/ROADMAP.md)

Les décisions et évolutions sont consignées dans [CHANGELOG.md](CHANGELOG.md).
