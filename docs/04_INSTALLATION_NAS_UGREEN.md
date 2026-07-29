# Installation sur UGREEN DXP4800 Pro

L’image cible `linux/amd64` convient au DXP4800 Pro. Clair utilise un seul
conteneur et un volume Docker nommé `clair-depenses-data`.

## Construction sur le NAS

La construction initiale nécessite Internet pour télécharger l’image PHP.
L’exécution qui suit est entièrement hors-ligne.

```bash
docker build --platform linux/amd64 -t clair-depenses:0.5.1 .
docker run --rm --entrypoint php \
  clair-depenses:0.5.1 /opt/clair/generate-config.php > .env
chmod 600 .env
docker compose up -d --no-build
```

Vérifier :

```bash
docker compose ps
docker compose logs --tail=100 clair
```

Ouvrir `http://ADRESSE_IP_DU_NAS:3410`. Au premier affichage :

1. choisir la langue dans la liste en haut à droite ;
2. ouvrir localement `.env` et copier la valeur de `CLAIR_SETUP_TOKEN` ;
3. saisir ce code dans Clair ;
4. choisir le nom, l’identifiant et un mot de passe d’au moins 12 caractères
   pour le premier administrateur ;
5. conserver `.env` hors de Git et inaccessible aux autres comptes du NAS.

Après cette étape, la page de connexion demande l’identifiant et le mot de
passe. L’administrateur peut ajouter les autres personnes avec le bouton
« Gérer les comptes ».

## Installation hors-ligne

Sur un PC ou Mac disposant de Docker :

```bash
./scripts/build-offline-bundle.sh
```

Copier l’archive `offline/clair-depenses-0.5.1-linux-amd64.tar`, son fichier
`.sha256`, `compose.yaml` et `.env` sur le NAS, puis :

```bash
sha256sum -c clair-depenses-0.5.1-linux-amd64.tar.sha256
docker load -i clair-depenses-0.5.1-linux-amd64.tar
docker compose up -d --no-build
```

## Installation depuis Docker Hub

Après publication de l’image, définir son nom complet dans `.env` :

```dotenv
CLAIR_IMAGE=docker.io/VOTRE_DOCKER_ID/clair-depenses:0.5.1
```

Pour une première installation sans construction locale :

```bash
docker pull docker.io/VOTRE_DOCKER_ID/clair-depenses:0.5.1
docker run --rm --entrypoint php \
  docker.io/VOTRE_DOCKER_ID/clair-depenses:0.5.1 \
  /opt/clair/generate-config.php \
  docker.io/VOTRE_DOCKER_ID/clair-depenses:0.5.1 > .env
chmod 600 .env
docker compose up -d --no-build
```

La valeur `CLAIR_IMAGE` permet au même `compose.yaml` d’utiliser l’image locale
ou celle publiée sur Docker Hub.

## Volume et permissions

Le volume est monté sur `/app/data`. Le processus PHP utilise l’UID/GID 1000,
identique à la version 0.1. Supprimer le conteneur ne supprime pas le volume ;
ne jamais demander à UGOS de supprimer aussi les volumes sans sauvegarde.

## Mise à jour depuis 0.1

Suivre obligatoirement [la procédure de migration](06_MIGRATION_PHP.md). La
base reste compatible, mais `.env` doit être régénéré car le nouveau hash de
mot de passe n’a pas le même format.

## Mise à jour depuis 0.2 ou 0.3

Suivre [la migration vers les comptes individuels](08_MIGRATION_USERS.md).
L’ancien mot de passe est conservé et devient celui du compte `admin`.

## Mise à jour depuis 0.4

Sauvegarder d’abord le volume, construire ou charger l’image 0.5, remplacer le
tag de l’image dans `compose.yaml`, puis relancer le service. La version 0.5 ne
modifie pas le schéma SQLite : les comptes, sessions et dépenses sont conservés.
