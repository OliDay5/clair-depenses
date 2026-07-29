# Consignes de contribution pour les prochaines étapes

## Priorités invariantes

1. Clair doit continuer de fonctionner localement sans Internet après
   installation de l’image Docker.
2. Aucune donnée financière, télémétrie ou ressource d’interface ne doit être
   envoyée ou chargée depuis un service tiers par défaut.
3. Le déploiement principal reste Docker sur UGREEN DXP4800 Pro
   (`linux/amd64`).
4. Toute mutation doit rester protégée par authentification, contrôle d’origine
   et validation serveur.
5. Une évolution ne doit jamais rendre une ancienne base illisible sans
   migration et procédure de sauvegarde.

## Avant de modifier

- lire `README.md`, `docs/01_ARCHITECTURE.md` et le document lié à la fonction ;
- conserver l’architecture monolithique sauf décision explicitement
  documentée ;
- réutiliser `src/Finance.php` pour les calculs de récurrence ;
- ne jamais ajouter une dépendance d’exécution lorsqu’une API standard suffit.

## Définition de terminé

Une fonctionnalité est terminée lorsque :

- l’interface est utilisable au clavier, au toucher et sur mobile ;
- la validation existe côté serveur ;
- les calculs sensibles possèdent des tests ;
- la vérification syntaxique PHP et `php tests/run.php` réussissent ;
- l’image Docker `linux/amd64` se construit lorsque Docker est disponible ;
- les fichiers Markdown concernés et `CHANGELOG.md` sont mis à jour ;
- l’application ne contient aucune nouvelle URL distante indispensable ;
- le déploiement Docker et la restauration restent possibles.

## Conventions

- interface et messages utilisateur en français ;
- montants persistés en centimes entiers ;
- dates métier au format ISO `YYYY-MM-DD` ;
- secrets uniquement dans `.env`, jamais dans le code ou Git ;
- changements petits et regroupés par étape de la feuille de route.

## Commandes

```bash
find src public templates scripts tests -name '*.php' -print0 |
  xargs -0 -n1 php -l
php tests/run.php
docker build --platform linux/amd64 -t clair-depenses:dev .
```

Après une modification du schéma, documenter la migration et tester une copie
de base existante avant toute livraison.
