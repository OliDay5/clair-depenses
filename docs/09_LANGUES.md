# Langues et traduction

Clair 0.5 propose six langues entièrement locales :

| Code | Drapeau | Langue | Balise HTML | Format régional |
| --- | --- | --- | --- | --- |
| `fr` | 🇫🇷 | français | `fr-BE` | Belgique francophone |
| `uk` | 🇬🇧 | anglais britannique | `en-GB` | Royaume-Uni |
| `es` | 🇪🇸 | espagnol | `es-ES` | Espagne |
| `pt` | 🇵🇹 | portugais | `pt-PT` | Portugal |
| `it` | 🇮🇹 | italien | `it-IT` | Italie |
| `nl` | 🇳🇱 | néerlandais | `nl-BE` | Belgique |

L’onboarding, la connexion, le tableau de bord, les formulaires, les graphiques
et les erreurs serveur utilisent tous le même fichier racine `Lang.ini`.
Aucune traduction n’est téléchargée à l’exécution.

Clair est conçu en Belgique francophone, et fier de l’être 🇧🇪 Cette origine est
affichée dans l’interface dans chacune des langues disponibles.

## Changer la langue

Le sélecteur compact situé en haut à droite affiche les drapeaux et applique la
nouvelle langue immédiatement, sans rechargement et sans perdre les valeurs
d’un formulaire en cours. Le nom complet de chaque langue reste disponible
pour les technologies d’assistance et au survol. Le choix est conservé pendant
un an dans le cookie non sensible
`clair_language`. Ce cookie ne contient que le code de langue.

Le français de Belgique est utilisé si le cookie est absent, inconnu ou si une
clé manque dans une traduction.

## Ajouter une langue

1. Copier toute la section `[fr]` de `Lang.ini` à la fin du fichier.
2. Remplacer le nom de section par un code en minuscules, par exemple `[de]`.
3. Adapter obligatoirement les métadonnées :

   ```ini
   [de]
   language_name = "Deutsch"
   language_flag = "🇩🇪"
   html_lang = "de-DE"
   locale = "de-DE"
   ```

4. Traduire chaque valeur sans modifier le nom des clés.
5. Conserver les variables comme `:count`, `:name` et `:day` à l’endroit
   approprié dans la phrase traduite.
6. Reconstruire l’image Docker afin que le nouveau `Lang.ini` soit copié dans
   l’image.

Le nouvel item apparaît automatiquement dans la liste déroulante : aucun
fichier PHP ou JavaScript n’est à modifier. Le code de section accepte de 2 à
8 lettres minuscules.

## Règles du fichier INI

- une section doit contenir exactement les mêmes clés que `[fr]` ;
- les valeurs restent entre guillemets doubles ;
- un guillemet inclus dans un texte doit être échappé avec `\"` ;
- les clés `language_name`, `language_flag`, `html_lang` et `locale` sont aussi
  transmises au navigateur ;
- les valeurs sont du texte, jamais du HTML ni du JavaScript ;
- les noms initiaux gardent une traduction d’affichage tant qu’ils ne sont pas
  renommés ; un nom personnalisé est affiché tel quel dans toutes les langues.

## Vérifier

```bash
find src public templates scripts tests -name '*.php' -print0 |
  xargs -0 -n1 php -l
php tests/run.php
docker build --platform linux/amd64 -t clair-depenses:0.6.0 .
```

Les tests comparent toutes les clés de chaque section au catalogue français.
Ils vérifient aussi le repli en français, le format des montants, les
fréquences, les catégories, les validations traduites et la présence de
`Lang.ini` dans l’image Docker.
