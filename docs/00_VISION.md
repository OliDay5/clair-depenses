# Vision et périmètre

## Problème

Les dépenses récurrentes sont dispersées entre relevés bancaires, factures,
contrats et abonnements. Leur coût facial est facile à voir, mais leur impact
mensuel et leur calendrier réel le sont beaucoup moins, surtout lorsqu’une
dépense revient tous les deux mois, chaque trimestre ou une fois par an.

## Objectif

Clair doit devenir le référentiel privé des engagements réguliers du foyer. En
quelques secondes, il doit répondre à quatre questions :

1. Combien mes dépenses récurrentes représentent-elles par mois et par an ?
2. Combien dois-je mettre de côté chaque mois pour les échéances espacées ?
3. Quels paiements vont réellement tomber dans les prochains mois ?
4. Quelles dépenses composent ce total ?
5. Quel serait l’impact d’un nouvel abonnement avant de le souscrire ?

Clair est conçu en Belgique francophone, et fier de l’être 🇧🇪 Il garde cette
identité tout en accueillant les foyers en plusieurs langues.

## Principes produit

- **Compréhensible** : vocabulaire courant, montant mensuel comparable et
  échéances concrètes.
- **Prévisible** : projections à 3, 6, 12, 24 mois, puis davantage à terme.
- **Privé** : pas de compte cloud, pas de télémétrie et aucune donnée financière
  envoyée à un tiers.
- **Local d’abord** : le service continue de fonctionner sans Internet.
- **Évolutif** : les fonctions sont séparées pour pouvoir être ajoutées par
  étapes sans réécrire le cœur.
- **Accessible en plusieurs langues** : interface et première installation
  traduites localement, avec un catalogue simple à compléter.
- **Apaisé** : interface claire, sobre, tactile et responsive inspirée des
  conventions d’interface Apple.

## Périmètre actuel

Clair reste mono-foyer, mais plusieurs personnes peuvent maintenant utiliser
un compte local individuel. Les rôles distinguent l’administration, la
modification des dépenses et la lecture seule. L’application gère une devise
principale en euros et les récurrences exprimées en jours, semaines, mois ou
années. Elle ne se connecte pas aux banques et ne réalise aucun paiement.

## Hors périmètre initial

- synchronisation bancaire automatique ;
- application mobile native ;
- envoi d’e-mails ou de notifications externes ;
- stockage sur un service cloud.

Ces points restent possibles mais feront l’objet d’étapes explicites, notamment
pour préserver la confidentialité et le fonctionnement hors-ligne.
