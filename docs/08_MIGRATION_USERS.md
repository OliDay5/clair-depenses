# Migration de Clair 0.3 vers 0.4

La version 0.4 remplace le mot de passe partagé par des comptes individuels.
La migration est additive : les dépenses et leurs montants ne sont pas
modifiés.

## Avant la mise à jour

1. conserver une copie de l’ancien fichier `.env` ;
2. arrêter Clair ;
3. sauvegarder la base avec l’image encore installée :

```bash
docker compose stop clair
docker run --rm \
  -v clair-depenses-data:/app/data \
  --entrypoint php \
  clair-depenses:0.3.0 \
  /opt/clair/backup-database.php \
  /app/data/depenses.sqlite \
  /app/data/backups/pre-0.4.sqlite
```

Vérifier que le fichier de sauvegarde existe avant de continuer.

## Mise à jour

Construire ou charger l’image `clair-depenses:0.4.0`, remplacer `compose.yaml`,
puis démarrer :

```bash
docker compose up -d --no-build
docker compose logs --tail=100 clair
```

Au premier accès, Clair détecte `APP_PASSWORD_HASH_B64` dans l’ancien `.env` et
crée automatiquement :

- l’identifiant `admin` ;
- le nom affiché « Administrateur » ;
- le rôle administrateur ;
- le même mot de passe que dans la version précédente.

Se connecter avec `admin` et l’ancien mot de passe, puis ouvrir « Gérer les
comptes » pour personnaliser le nom, l’identifiant ou le mot de passe et ajouter
les autres personnes.

Les anciennes sessions sont volontairement invalidées : chaque personne doit
se reconnecter.

## Après vérification

Quand la connexion, les dépenses et les projections ont été vérifiées :

1. conserver l’ancien `.env` avec la sauvegarde pendant la période de retour
   arrière ;
2. générer un nouveau fichier d’exemple si nécessaire :

```bash
docker run --rm --entrypoint php \
  clair-depenses:0.4.0 /opt/clair/generate-config.php
```

`CLAIR_SETUP_TOKEN` n’est utilisé que sur une base sans aucun compte.
`APP_PASSWORD_HASH_B64` peut être laissé vide après validation définitive de la
migration.

## Retour arrière

La version 0.3 ignore la nouvelle table `users` et peut relire les dépenses.
Elle exige toutefois l’ancien `APP_PASSWORD_HASH_B64`.

Pour retrouver exactement l’état antérieur :

1. arrêter 0.4 ;
2. restaurer l’ancien `.env` ;
3. restaurer `pre-0.4.sqlite` selon
   [la procédure de sauvegarde](05_HORS_LIGNE_ET_SAUVEGARDE.md) ;
4. relancer l’image 0.3.

Ne jamais supprimer le volume Docker pendant cette procédure.
