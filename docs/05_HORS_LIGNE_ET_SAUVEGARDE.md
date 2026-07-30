# Fonctionnement hors-ligne et sauvegarde

## Garantie hors-ligne

L’image contient Apache, PHP, SQLite et toutes les ressources de l’interface.
Après son chargement sur le NAS, aucune connexion Internet n’est nécessaire.
Le générateur de configuration et les six catalogues de `Lang.ini` sont
également inclus dans l’image.

À conserver ensemble :

- l’archive `.tar` de l’image et son `.sha256` ;
- `compose.yaml` ;
- une copie protégée de `.env` ;
- une sauvegarde récente du volume.

## Export logique

Le bouton d’export produit un JSON lisible de toutes les dépenses et des
catégories. Cet export est recommandé avant une mise à jour, mais ne remplace
pas encore une sauvegarde SQLite car l’import n’est pas disponible.

## Sauvegarde physique cohérente

SQLite utilise `depenses.sqlite` et peut créer des fichiers `-wal` et `-shm`.
Arrêter brièvement Clair avant de copier le volume :

```bash
docker compose stop clair
# sauvegarder clair-depenses-data avec UGOS Pro
docker compose start clair
```

Pour créer une copie cohérente depuis le dossier du projet avec PHP :

```bash
php scripts/backup-database.php \
  data/depenses.sqlite backups/clair-$(date +%Y%m%d-%H%M%S).sqlite
```

Un RAID ne remplace pas une sauvegarde. Conserver une copie quotidienne, une
copie hebdomadaire sur un second support et tester la restauration chaque
trimestre.

## Restauration

1. arrêter Clair ;
2. restaurer le volume et `.env` de la même sauvegarde ;
3. charger l’image correspondant à la sauvegarde ;
4. relancer le service ;
5. vérifier `/api/health`, le nombre de dépenses et les totaux.
