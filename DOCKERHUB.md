# Clair — dépenses récurrentes privées

Clair est un tableau de bord local pour inventorier les dépenses récurrentes,
mensualiser les échéances annuelles ou trimestrielles et anticiper les sorties
d’argent. Les données restent dans une base SQLite sur votre NAS ou serveur :
aucun compte cloud, aucune télémétrie et aucune ressource distante n’est
nécessaire à l’exécution.

Image : `oliday5/clair-depenses`

- cible principale : `linux/amd64` pour UGREEN DXP4800 Pro et serveurs x86-64 ;
- cible complémentaire : `linux/arm64` ;
- interface : français, anglais britannique, espagnol, portugais, italien et
  néerlandais ;
- port interne : `8080` ;
- données persistantes : `/app/data`.

## Déploiement recommandé avec Docker Compose

Créer un dossier, y enregistrer ce fichier sous `compose.yaml`, puis exécuter
`docker compose up -d`.

```yaml
services:
  clair:
    image: docker.io/oliday5/clair-depenses:0.6.0
    container_name: clair-depenses
    restart: unless-stopped
    init: true
    environment:
      TZ: Europe/Brussels
      APP_SECURE_COOKIE: "false"
      APP_TRUST_PROXY: "false"
      DATA_DIR: /app/data
    ports:
      - "3410:8080"
    volumes:
      - clair-data:/app/data
    read_only: true
    tmpfs:
      - /tmp:size=32m,mode=1777
      - /var/run/apache2:size=4m,mode=1777
      - /var/lock/apache2:size=4m,mode=1777
    cap_drop:
      - ALL
    security_opt:
      - no-new-privileges:true
    pids_limit: 100
    mem_limit: 192m

volumes:
  clair-data:
    name: clair-depenses-data
```

Ouvrir `http://ADRESSE_DU_SERVEUR:3410`. Au premier démarrage, Clair génère un
code d’installation local. Le lire avec :

```bash
docker logs clair-depenses
```

Saisir le code dans l’écran de première installation et créer le compte
administrateur. Si l’interface du NAS masque le début du journal, utiliser le
bouton « Réafficher le code dans le journal », puis actualiser les journaux.

## Attention : conserver les données

Toutes les dépenses, catégories, comptes et sessions sont dans le volume nommé
`clair-depenses-data`. Remplacer ou supprimer le conteneur ne supprime pas ce
volume.

Ne jamais :

- exécuter `docker compose down -v` lors d’une mise à jour ;
- supprimer le volume `clair-depenses-data` ;
- cocher dans l’interface du NAS une option qui supprime les volumes avec le
  conteneur ;
- mettre la base SQLite dans la couche éphémère du conteneur.

Avant chaque mise à jour, créer une sauvegarde et la copier hors du volume :

```bash
docker exec clair-depenses php /opt/clair/backup-database.php \
  /app/data/depenses.sqlite /app/data/sauvegarde-avant-mise-a-jour.sqlite
docker cp clair-depenses:/app/data/sauvegarde-avant-mise-a-jour.sqlite \
  ./sauvegarde-avant-mise-a-jour.sqlite
```

## Mise à jour sans perte de données

Conserver exactement le même bloc `volumes`, remplacer seulement le tag de
l’image, puis :

```bash
docker compose pull
docker compose up -d
docker compose ps
```

Clair applique uniquement des migrations SQLite additives. Pour la version
0.6.0, la table des catégories est créée si elle manque ; les dépenses
existantes ne sont ni supprimées ni réécrites.

## Réglages de sécurité

- Garder Clair sur le réseau local ou le placer derrière un reverse proxy
  HTTPS authentifié.
- Régler `APP_SECURE_COOKIE=true` uniquement lorsque l’accès final utilise
  HTTPS.
- Régler `APP_TRUST_PROXY=true` uniquement derrière un proxy maîtrisé qui
  remplace les en-têtes transmis par le client.
- Choisir un mot de passe administrateur unique d’au moins 12 caractères.
- Sauvegarder régulièrement `clair-depenses-data` sur un second support ; un
  RAID ne remplace pas une sauvegarde.
- Ne jamais publier `.env`, la base SQLite, les sauvegardes ou le code
  d’installation.

## Vérification

```bash
docker compose ps
docker logs --tail=100 clair-depenses
curl http://127.0.0.1:3410/api/health
```

La réponse de santé attendue est `{"status":"ok"}`.

Code source, documentation UGREEN, sauvegarde et procédures de migration :
[github.com/OliDay5/clair-depenses](https://github.com/OliDay5/clair-depenses).
