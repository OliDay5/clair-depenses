# Migration de Clair 0.2 vers 0.3

La version 0.3 ajoute le jour habituel de prélèvement et la chronologie d’un
mois standard. Aucun montant, identifiant ou historique n’est modifié.

## Avant la mise à jour

1. construire ou charger l’image 0.3 sans encore démarrer l’application ;
2. créer une sauvegarde SQLite cohérente dans le volume :

   ```bash
   docker run --rm \
     -v clair-depenses-data:/app/data \
     --entrypoint php \
     clair-depenses:0.3.0 \
     /opt/clair/backup-database.php \
     /app/data/depenses.sqlite \
     /app/data/backups/pre-0.3.sqlite
   ```

3. conserver l’image `clair-depenses:0.2.0`.

## Migration automatique

Au premier démarrage de 0.3 :

1. la colonne nullable `payment_day` est ajoutée à `expenses` ;
2. les dépenses mensuelles et annuelles existantes reprennent le jour de leur
   prochaine échéance ;
3. les dépenses quotidiennes et hebdomadaires gardent une valeur nulle.

La chronologie affiche seulement les dépenses actives dont la fréquence est
« chaque mois ». Une dépense trimestrielle n’est donc pas présentée comme si
elle était débitée tous les mois.

## Retour arrière

Clair 0.2 sélectionne les colonnes existantes sans dépendre de `payment_day` et
peut donc relire la base 0.3. Pour un retour totalement identique à l’état
initial, arrêter le conteneur et restaurer la sauvegarde créée avant la mise à
jour.
