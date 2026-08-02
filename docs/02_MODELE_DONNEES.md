# Modèle de données

## Table `expenses`

| Champ | Type | Rôle |
| --- | --- | --- |
| `id` | texte UUID | identifiant stable |
| `name` | texte | nom affiché |
| `category` | texte | catégorie fonctionnelle |
| `amount_cents` | entier | montant d’une échéance en centimes |
| `frequency_count` | entier | multiplicateur de fréquence |
| `frequency_unit` | texte | `day`, `week`, `month` ou `year` |
| `next_due_date` | date ISO | prochaine échéance connue |
| `payment_day` | entier nullable | jour habituel, de 1 à 31 |
| `end_date` | date ISO nullable | dernière date éventuelle |
| `active` | booléen | inclusion dans les projections |
| `notes` | texte | information libre |
| `created_at` | date-heure ISO | création |
| `updated_at` | date-heure ISO | dernière modification |

La version 0.3 ajoute `payment_day`. Au premier démarrage, la valeur des anciennes
dépenses mensuelles et annuelles est reprise depuis `next_due_date`. Cette
migration est additive et ne change aucun montant.

## Table `categories`

| Champ | Type | Rôle |
| --- | --- | --- |
| `id` | texte UUID | identifiant stable |
| `name` | texte unique | nom choisi par l’administrateur |
| `color` | texte `#RRGGBB` | couleur locale de l’interface |
| `position` | entier | ordre stable d’affichage |
| `created_at` | date-heure ISO | création |
| `updated_at` | date-heure ISO | dernière modification |

La table est créée et remplie avec les catégories initiales au premier
démarrage de cette évolution. Renommer une catégorie met à jour les dépenses
qui l’utilisent dans la même transaction. La supprimer ne supprime ni ne
modifie ces dépenses : leur valeur historique reste visible comme catégorie
manquante. Recréer le même nom les rattache de nouveau.

## Table `login_attempts`

| Champ | Type | Rôle |
| --- | --- | --- |
| `client_key` | texte | adresse source |
| `attempt_count` | entier | échecs dans la fenêtre courante |
| `reset_at` | entier | fin de la fenêtre, temps Unix |

La table est créée automatiquement au premier démarrage de la version 0.2.
Cette migration est strictement additive ; l’ancienne version ignore la table
si un retour arrière est nécessaire.

## Table `users`

| Champ | Type | Rôle |
| --- | --- | --- |
| `id` | texte UUID | identifiant stable |
| `username` | texte unique | identifiant de connexion insensible à la casse |
| `display_name` | texte | nom affiché dans l’interface |
| `password_hash` | texte | hash Argon2id ou bcrypt |
| `role` | texte | `admin`, `member` ou `viewer` |
| `active` | booléen | autorisation de connexion |
| `session_version` | entier | révocation de toutes les anciennes sessions |
| `created_at` | date-heure ISO | création |
| `updated_at` | date-heure ISO | dernière modification |

La table est ajoutée automatiquement en version 0.4. Une installation déjà
protégée par `APP_PASSWORD_HASH_B64` reçoit un compte `admin` utilisant le même
mot de passe. Aucun hash n’est renvoyé par l’API de gestion des comptes.

## Contraintes

Les montants restent des centimes entiers et les dates métier utilisent
`YYYY-MM-DD`. La base refuse les montants nuls, fréquences hors limites, unités
inconnues et booléens invalides. L’API vérifie aussi les catégories, longueurs
et la cohérence de la date de fin. Pour une fréquence mensuelle ou annuelle, le
jour habituel doit être compris entre 1 et 31.

Un nom de catégorie contient de 1 à 80 caractères, est unique sans tenir compte
de la casse et sa couleur respecte le format `#RRGGBB`. Une dépense nouvelle
ou modifiée doit référencer une catégorie existante. Au moins une catégorie
doit toujours rester disponible.

Le nom d’utilisateur contient 3 à 40 caractères limités aux lettres sans
accent, chiffres, point, tiret et soulignement. Le mot de passe saisi doit
contenir au moins 12 caractères. La base et l’API empêchent de retirer ou de
supprimer le dernier administrateur actif.

Avant toute future modification du schéma, une sauvegarde du volume devra être
testée et une procédure de migration/retour arrière ajoutée à la documentation.
