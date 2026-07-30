# Git et publication Docker Hub

Ce guide sépare les deux dépôts :

- Git conserve le code source et son historique ;
- Docker Hub conserve les images prêtes à être exécutées sur le NAS.

Les données financières, sessions, sauvegardes, fichiers `.env` et archives
Docker sont ignorés par Git.

## Dépôt Git

Le dépôt local utilise la branche `main`. Pour l’envoyer vers un dépôt GitHub
vide nommé `clair-depenses` :

```bash
git remote add origin https://github.com/VOTRE_COMPTE/clair-depenses.git
git push -u origin main
```

Vérifier avant chaque envoi :

```bash
git status
git diff --check
php tests/run.php
```

Ne jamais exécuter `git add data backups .env` et ne jamais placer un mot de
passe, un jeton ou une donnée financière dans un commit.

## Créer le compte et le dépôt Docker Hub

1. créer et vérifier un [Docker ID](https://hub.docker.com/signup) ;
2. dans Docker Hub, créer un dépôt public nommé `clair-depenses` sous votre
   espace personnel ;
3. choisir soigneusement le nom : Docker Hub ne permet pas de renommer un
   dépôt après sa création ;
4. se connecter depuis la machine de construction :

   ```bash
   docker login
   ```

La connexion standard utilise un code à confirmer dans le navigateur. Pour une
automatisation future, utiliser un
[jeton d’accès personnel](https://docs.docker.com/security/access-tokens/)
avec droit d’écriture et une date d’expiration. Le jeton doit rester dans le
gestionnaire d’identifiants de Docker, jamais dans ce dépôt.

Documentation officielle :

- [Créer un dépôt Docker Hub](https://docs.docker.com/docker-hub/repos/create/)
- [Connexion Docker](https://docs.docker.com/reference/cli/docker/login/)
- [Publier une image](https://docs.docker.com/docker-hub/repos/manage/hub-images/push/)

## Construire et publier Clair

Docker doit fonctionner sur la machine. Remplacer `VOTRE_DOCKER_ID` par le nom
de compte en minuscules :

```bash
./scripts/publish-dockerhub.sh VOTRE_DOCKER_ID 0.6.0
```

Le script :

1. valide le nom du compte et la version ;
2. construit `linux/amd64` et `linux/arm64` pour les NAS modernes ;
3. ajoute les métadonnées OCI de version ;
4. publie `docker.io/VOTRE_DOCKER_ID/clair-depenses:0.6.0` ;
5. publie aussi `docker.io/VOTRE_DOCKER_ID/clair-depenses:latest`.

Pendant la construction, les fichiers applicatifs restent détenus par `root`
et leurs permissions de lecture sont normalisées. Apache peut ainsi les servir
avec l’utilisateur non privilégié `clair`, sans donner de droit d’écriture au
code de l’application.

Il est possible de vérifier la commande sans construire ni publier :

```bash
DRY_RUN=true ./scripts/publish-dockerhub.sh VOTRE_DOCKER_ID 0.6.0
```

Le script ne lit et n’enregistre aucun mot de passe ou jeton. L’authentification
est entièrement gérée par `docker login`.

## Présentation du dépôt Docker Hub

Le fichier racine `DOCKERHUB.md` est la source de la présentation Docker Hub.
Il contient la description du projet, un `compose.yaml` autonome, la procédure
de première installation, la mise à jour sans perte de données et les
avertissements de sécurité. Après chaque version :

1. copier son contenu dans « Repository overview » sur Docker Hub ;
2. vérifier que le tag stable cité correspond à la version publiée ;
3. conserver l’avertissement sur `clair-depenses-data` et
   `docker compose down -v` ;
4. vérifier que `linux/amd64` apparaît dans le manifeste, même si
   `linux/arm64` est également publié.

## Utiliser l’image publiée

Dans `.env` :

```dotenv
CLAIR_IMAGE=docker.io/VOTRE_DOCKER_ID/clair-depenses:0.6.0
```

Puis :

```bash
docker compose pull
docker compose up -d --no-build
docker compose ps
```

Pour revenir à une image locale, remettre :

```dotenv
CLAIR_IMAGE=clair-depenses:0.6.0
```

Une image publiée ne doit jamais contenir `data/`, `backups/`, `.env`, les tests,
la documentation ou l’historique `.git`. Ces chemins sont exclus par
`.dockerignore`.
