# Installation sur UGREEN DXP4800 Pro

L’image cible `linux/amd64` convient au DXP4800 Pro. Clair utilise un seul
conteneur et un volume Docker nommé `clair-depenses-data`.

## Construction sur le NAS

La construction initiale nécessite Internet pour télécharger l’image PHP.
L’exécution qui suit est entièrement hors-ligne.

```bash
docker build --platform linux/amd64 -t clair-depenses:0.6.0 .
docker compose up -d --no-build
```

Vérifier :

```bash
docker compose ps
docker compose logs --tail=100 clair
```

Ouvrir `http://ADRESSE_IP_DU_NAS:3410`. Au premier affichage :

1. choisir la langue dans la liste en haut à droite ;
2. ouvrir les journaux du conteneur et copier la valeur affichée après
   `Code d’installation` ;
   si le journal masque les premières lignes, revenir dans Clair et utiliser
   « Réafficher le code dans le journal », puis actualiser le journal ;
3. saisir ce code dans Clair ;
4. choisir le nom, l’identifiant et un mot de passe d’au moins 12 caractères
   pour le premier administrateur ;
5. après la création, le code généré est automatiquement supprimé du volume et
   devient inutilisable.

Après cette étape, la page de connexion demande l’identifiant et le mot de
passe. L’administrateur peut ajouter les autres personnes avec le bouton
« Gérer les comptes ».

## Installation hors-ligne

Sur un PC ou Mac disposant de Docker :

```bash
./scripts/build-offline-bundle.sh
```

Copier l’archive `offline/clair-depenses-0.6.0-linux-amd64.tar`, son fichier
`.sha256` et `compose.yaml` sur le NAS. Copier aussi `.env` uniquement si des
réglages personnalisés sont nécessaires, puis :

```bash
sha256sum -c clair-depenses-0.6.0-linux-amd64.tar.sha256
docker load -i clair-depenses-0.6.0-linux-amd64.tar
docker compose up -d --no-build
```

## Installation depuis Docker Hub

Après publication de l’image, définir son nom complet dans `.env` :

```dotenv
CLAIR_IMAGE=docker.io/oliday5/clair-depenses:0.6.0
```

Pour une première installation sans construction locale :

```bash
docker pull docker.io/oliday5/clair-depenses:0.6.0
docker run -d \
  --name clair-depenses \
  --restart unless-stopped \
  -p 3410:8080 \
  -v clair-depenses-data:/app/data \
  docker.io/oliday5/clair-depenses:0.6.0
docker logs clair-depenses
```

Dans l’interface Docker d’UGREEN, les réglages équivalents sont :

- image `oliday5/clair-depenses:0.6.0` ;
- port hôte `3410` vers le port conteneur `8080` ;
- volume persistant `clair-depenses-data` vers `/app/data` ;
- politique de redémarrage `unless-stopped`.

Il n’est plus nécessaire de définir `CLAIR_SETUP_TOKEN` manuellement. Au
premier démarrage sans compte, l’image génère le code dans le volume et
l’affiche dans les journaux. La page de première installation le réécrit au
chargement et propose un bouton pour le réafficher à la demande. Si l’interface
UGREEN masque encore le journal, ouvrir le terminal du conteneur et exécuter :

```bash
cat /app/data/.clair-setup-token
```

Une valeur explicite reste acceptée pour les installations automatisées. La
valeur `CLAIR_IMAGE` permet au même `compose.yaml` d’utiliser l’image locale ou
celle publiée sur Docker Hub.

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

## Mise à jour depuis 0.4 ou 0.5

La base et les données restent dans le volume nommé `clair-depenses-data`,
indépendamment du conteneur. Avant la mise à jour, créer une sauvegarde
cohérente et en copier un exemplaire hors du volume :

```bash
docker compose stop clair
docker compose start clair
docker exec clair-depenses php /opt/clair/backup-database.php \
  /app/data/depenses.sqlite /app/data/avant-0.6.0.sqlite
docker cp clair-depenses:/app/data/avant-0.6.0.sqlite \
  ./avant-0.6.0.sqlite
```

Mettre ensuite `CLAIR_IMAGE=docker.io/oliday5/clair-depenses:0.6.0` dans
`.env`, puis recréer uniquement le conteneur :

```bash
docker compose pull
docker compose up -d --no-build
docker compose ps
```

Ne jamais exécuter `docker compose down -v` et ne jamais cocher l’option UGOS
qui supprime le volume lors du remplacement du conteneur. La version 0.6.0
ajoute seulement la table des catégories si elle manque ; cette migration est
additive et conserve les dépenses, comptes et sessions. Vérifier le nombre de
dépenses et les totaux après le redémarrage.
