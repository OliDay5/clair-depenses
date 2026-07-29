# Migration de Clair 0.1 vers 0.2 PHP

La table `expenses`, le volume `/app/data` et l’UID/GID 1000 sont conservés.
Les dépenses ne sont donc ni exportées ni réimportées pendant la migration.

## Avant la migration

1. exporter le JSON depuis Clair 0.1 ;
2. arrêter le conteneur ;
3. sauvegarder le volume `clair-depenses-data` et l’ancien `.env` ;
4. conserver l’image `clair-depenses:0.1.0` jusqu’à validation complète.

## Passage à 0.2

```bash
docker build --platform linux/amd64 -t clair-depenses:0.2.0 .
read -s CLAIR_PASSWORD
export CLAIR_PASSWORD
docker run --rm -e CLAIR_PASSWORD --entrypoint php \
  clair-depenses:0.2.0 /opt/clair/generate-config.php > .env.new
unset CLAIR_PASSWORD
chmod 600 .env.new
mv .env .env.node-backup
mv .env.new .env
docker compose up -d --no-build
```

Au premier accès, Clair crée seulement la table additive `login_attempts`.
Vérifier ensuite la santé, le nombre de dépenses, les montants mensuels et les
projections 12 mois.

## Retour arrière

Si une anomalie est détectée :

```bash
docker compose down
mv .env .env.php-backup
mv .env.node-backup .env
# utiliser le compose 0.1 conservé, puis relancer clair-depenses:0.1.0
```

La version 0.1 ignore `login_attempts` et peut relire `expenses`. Si la base a
été endommagée pour une autre raison, restaurer le volume sauvegardé avant la
migration.
