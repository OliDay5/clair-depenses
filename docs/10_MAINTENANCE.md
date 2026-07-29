# Maintenance du répertoire

Le dépôt de Clair contient uniquement l’application PHP actuelle, sa
documentation et les outils nécessaires à sa livraison Docker.

## Arborescence de référence

```text
.
├── public/       contrôleur HTTP et ressources servies au navigateur
├── src/          logique PHP, sécurité, SQLite, calculs et langues
├── templates/    pages PHP
├── docker/       configuration Apache et PHP
├── scripts/      configuration, sauvegarde et paquet hors-ligne
├── tests/        tests autonomes
├── docs/         documentation du projet
├── Lang.ini      catalogue des langues
├── Dockerfile
├── compose.yaml
└── README.md
```

Les anciens répertoires Next.js, React, Drizzle et Cloudflare ne font plus
partie du projet. Une réapparition de `.next`, `app`, `components`, `drizzle`,
`examples`, `lib` ou `worker` doit être considérée comme un résidu à examiner,
pas comme une nouvelle partie de l’architecture.

## Répertoires locaux conservés

`data/` contient la base SQLite et les sessions du serveur local. `backups/`
contient les sauvegardes physiques. Ils sont ignorés par Git, mais ne doivent
jamais être supprimés lors d’un nettoyage ordinaire.

`offline/` est créé par `scripts/build-offline-bundle.sh`. Il contient l’image
Docker exportée et son empreinte SHA-256 ; son contenu est généré et ignoré par
Git.

## Avant de supprimer

1. rechercher les références avec `rg` dans le code, Docker, les scripts, les
   tests et la documentation ;
2. distinguer un cache généré d’une donnée locale ou d’une sauvegarde ;
3. sauvegarder SQLite avant toute intervention sur `data/` ;
4. ne jamais supprimer `.git`, `.env`, `Lang.ini`, `data/` ou `backups/` dans
   une opération de nettoyage générique ;
5. terminer par les vérifications du projet.

## Vérifications

```bash
find src public templates scripts tests -name '*.php' -print0 |
  xargs -0 -n1 php -l
php tests/run.php
docker build --platform linux/amd64 -t clair-depenses:dev .
```

La suite de tests vérifie notamment qu’aucune arborescence de l’ancienne
application Node.js ne réapparaît.
