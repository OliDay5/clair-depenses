# Architecture

## Vue d’ensemble

Clair 0.6 reste monolithique et utilise un seul conteneur.

```text
Navigateur du foyer
        │ réseau local / HTTPS
        ▼
Conteneur Clair (Apache + PHP natif)
        │ PDO, transactions SQLite
        ▼
Volume Docker /app/data
        ├── depenses.sqlite
        └── sessions/
```

Apache sert les fichiers statiques locaux et envoie toutes les autres requêtes
au contrôleur `public/index.php`. Celui-ci assure l’authentification, les routes
JSON et le rendu initial. Le navigateur ajoute ensuite les interactions avec un
unique fichier JavaScript natif, sans bibliothèque d’exécution.

## Organisation

```text
public/index.php        contrôleur HTTP et API
public/assets/          JavaScript, CSS et icône locaux
templates/              pages PHP accessibles
src/Auth.php            sessions, comptes, mots de passe, rôles et jetons CSRF
src/Categories.php      catégories initiales et couleurs locales
src/Database.php        schéma SQLite et requêtes paramétrées
src/Finance.php         récurrences, moyennes et projections
src/I18n.php            lecture de Lang.ini, langue active et traductions
src/Validation.php      validation stricte des entrées
Lang.ini                six catalogues de traduction locaux
docker/                 configuration Apache
scripts/                configuration et paquet hors-ligne
tests/run.php           tests PHP autonomes
```

## Empreinte

Node.js, Next.js, React et leurs dépendances ne sont ni compilés ni copiés dans
l’image 0.6. Le conteneur ne contient que PHP/Apache, l’extension SQLite et le
code de Clair. Compose limite l’application à 192 Mo de mémoire et un processeur.

Le volume conserve le chemin `/app/data` et l’utilisateur du conteneur garde
l’UID/GID `1000`, ce qui permet de remonter le volume de la version 0.1.

## Calculs

Les montants sont des centimes entiers. La moyenne mensuelle normalise la
fréquence ; la projection déroule chaque date d’échéance réelle. Les calculs
restent indépendants de l’interface et de la base. Le jour habituel reste
ancré : le 31 devient le dernier jour de février, puis redevient le 31 en mars.

Chaque mois projeté conserve aussi son total par catégorie. L’interface empile
ces montants dans la barre mensuelle, avec la couleur locale de la catégorie,
et expose chaque segment à la souris, au toucher et au clavier.

Le budget mensuel complet additionne la moyenne mensuelle de toutes les
dépenses actives. La réserve mensuelle est le sous-total des échéances dont
l’intervalle dépasse un mois : le montant de chaque échéance est divisé par son
intervalle normalisé. Une dépense annuelle de 1 200 € demande ainsi une réserve
de 100 € par mois. Ces calculs sont partagés entre le rendu initial PHP et
l’interface JavaScript.

La chronologie du mois standard ne montre que les dépenses actives qui reviennent
chaque mois. Les autres fréquences restent dans les projections datées.

La ventilation par catégorie additionne la moyenne mensuelle des dépenses
actives. Les catégories sont conservées dans SQLite. Une suppression ne modifie
pas les dépenses historiques : leur ancienne valeur devient une catégorie
manquante, signalée explicitement dans l’interface.

## Réseau

L’exécution ne déclenche aucun appel sortant. Aucune police, image, feuille de
style, API ou télémétrie distante n’est nécessaire.

## Authentification

Au premier démarrage, le navigateur crée le premier administrateur après
vérification d’un secret local. L’image utilise `CLAIR_SETUP_TOKEN` lorsqu’il
est fourni ; sinon elle génère un code aléatoire dans le volume, le protège avec
des droits `600` et l’affiche dans les journaux du conteneur. L’onboarding peut
réécrire ce code dans le journal courant, à l’ouverture de la page ou à la
demande, sans jamais le renvoyer dans une réponse HTTP. Le fichier généré est
supprimé dès la création du premier compte. Les comptes sont ensuite conservés
dans SQLite. Une session contient uniquement l’identifiant du compte, sa
version de session, son expiration et le jeton CSRF.

Chaque requête authentifiée recharge le compte depuis SQLite. La désactivation,
le changement de rôle ou de mot de passe et l’action « fermer les sessions »
incrémentent la version : les anciens cookies deviennent immédiatement
inutilisables. Les rôles sont contrôlés par le serveur, indépendamment de
l’affichage des boutons dans le navigateur.

## Langues

Le serveur lit `Lang.ini` et rend directement la langue conservée dans le
cookie local `clair_language`. Le même catalogue est transmis à la page afin
que le JavaScript natif puisse changer tous les libellés sans rechargement.
Les erreurs de validation et les calculs formatés utilisent également la
langue active côté serveur. Le français de Belgique est la langue de repli.
