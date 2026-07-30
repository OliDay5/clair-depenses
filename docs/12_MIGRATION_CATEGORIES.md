# Migration vers les catégories personnalisables

## Portée

Cette évolution ajoute la table SQLite `categories`. La migration est
automatique au premier démarrage et ne modifie ni le montant, ni la fréquence,
ni les dates des dépenses existantes.

La table reçoit les catégories historiques ainsi que Appartement, Mutuelle,
Enfants, Sport, Loisirs et Indépendant complémentaire. Une installation déjà
en service conserve donc immédiatement toutes les catégories attendues.

## Avant la mise à jour

1. arrêter Clair ;
2. sauvegarder le volume contenant `depenses.sqlite`, y compris ses éventuels
   fichiers `-wal` et `-shm` ;
3. conserver l’image Docker actuellement utilisée ;
4. tester la copie avec `php scripts/backup-database.php` lorsque PHP est
   disponible sur la machine d’administration.

## Migration

Au démarrage, Clair vérifie si `categories` existe. Si elle est absente, la
table et ses catégories initiales sont créées dans une transaction. Si elle
existe déjà, elle n’est jamais remplie de nouveau : une catégorie supprimée
volontairement ne réapparaît donc pas.

Renommer une catégorie met à jour les dépenses associées dans la même
transaction. Supprimer une catégorie ne change pas ces dépenses. Elles
affichent « Sans catégorie » en rouge et en gras jusqu’à leur modification ou
jusqu’à la recréation d’une catégorie portant exactement le même nom.

## Vérification

Après mise à jour :

1. ouvrir « Gérer les catégories » avec un compte administrateur ;
2. vérifier la présence des six nouvelles catégories ;
3. créer puis renommer une catégorie de test ;
4. vérifier la ventilation mensuelle par catégorie ;
5. supprimer la catégorie de test et confirmer que sa dépense éventuelle est
   signalée sans perdre ses autres données ;
6. exécuter `php tests/run.php`.

## Retour arrière

L’ancienne application ignore la table additionnelle `categories` et peut
encore lire les dépenses. Elle ne sait toutefois pas administrer cette table
et retrouve sa liste statique de catégories. Pour un retour arrière strict,
arrêter Clair puis restaurer ensemble l’ancienne image et la sauvegarde du
volume réalisée avant la migration.
