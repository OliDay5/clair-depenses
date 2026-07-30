# Sécurité

Clair contient des informations financières privées. Il est prévu pour un
réseau familial, sans supposer que tous les appareils ou sites ouverts sur ces
appareils sont sûrs.

## Protections

- comptes individuels et mots de passe hashés avec Argon2id, ou bcrypt si
  Argon2id est indisponible ;
- rôles contrôlés côté serveur : administrateur, membre et lecture seule ;
- sessions PHP conservées dans le volume, cookie `HttpOnly`,
  `SameSite=Strict`, limité à 14 jours ;
- nouvel identifiant de session après connexion ;
- révocation immédiate des sessions après changement sensible ou action
  administrateur ;
- cinq essais de connexion par fenêtre de dix minutes, persistés dans SQLite ;
- contrôle de l’origine et jeton CSRF sur chaque mutation authentifiée ;
- validation serveur, requêtes SQLite préparées et types financiers stricts ;
- politique de contenu restrictive, refus des iframes et du sniffing MIME ;
- versions PHP et Apache masquées dans les réponses ;
- aucune ressource distante, télémétrie ou API tierce ;
- préférence de langue limitée au cookie non sensible `clair_language`, sans
  identifiant personnel ni donnée financière ;
- conteneur UID/GID 1000, capacités supprimées, lecture seule et limites de
  ressources.

## Configuration

Le code de première installation n’est accepté que tant qu’aucun compte
n’existe. Si `CLAIR_SETUP_TOKEN` n’est pas fourni, le conteneur génère un secret
aléatoire dans `/app/data/.clair-setup-token`, lui applique les droits `600` et
l’affiche dans les journaux Docker accessibles à l’administrateur du NAS. Le
formulaire peut demander au serveur de réécrire le code dans le journal
courant ; l’action exige une origine identique et un jeton CSRF, et la valeur
secrète n’est jamais incluse dans la réponse HTTP. Le fichier est supprimé
immédiatement après la création du premier compte.

Une valeur explicite de `CLAIR_SETUP_TOKEN` reste prioritaire. Lorsqu’un fichier
`.env` est utilisé, il doit rester hors de Git, avoir des droits `600` et être
conservé dans une sauvegarde chiffrée. Une ancienne installation peut aussi
conserver temporairement `APP_PASSWORD_HASH_B64` pour la migration automatique.
Ne jamais activer `DEV_NO_AUTH` en production.

## Droits

| Rôle | Voir et exporter | Modifier les dépenses | Gérer les catégories | Gérer les comptes |
| --- | --- | --- | --- | --- |
| Administrateur | oui | oui | oui | oui |
| Membre | oui | oui | non | non |
| Lecture seule | oui | non | non | non |

Le dernier administrateur actif ne peut être ni supprimé, ni désactivé, ni
rétrogradé. Un administrateur ne peut pas supprimer son propre compte depuis
sa session courante.

La création, le renommage, la recoloration et la suppression d’une catégorie
sont réservés à l’administrateur. Ces mutations utilisent les mêmes contrôles
d’origine, jetons CSRF, validations serveur et requêtes préparées que les autres
écritures.

## HTTP et HTTPS

Sur un réseau local isolé, `APP_SECURE_COOKIE=false` permet le démarrage HTTP.
Pour un proxy inverse HTTPS, utiliser :

```dotenv
APP_SECURE_COOKIE=true
APP_TRUST_PROXY=true
```

Ne pas publier directement le port 3410 sur Internet. Privilégier le proxy
inverse du NAS ou un VPN.

Changer de langue ne contacte aucun service externe. Les six catalogues sont
embarqués dans l’image et le cookie de langue reçoit `SameSite=Strict` ainsi
que l’attribut `Secure` lorsque l’application est ouverte en HTTPS.

## Limites connues

Le chiffrement du volume du NAS, un compte UGOS protégé par MFA et des
sauvegardes chiffrées sont recommandés. L’authentification à deux facteurs,
le journal d’audit et le chiffrement applicatif de la base restent des
améliorations futures.
