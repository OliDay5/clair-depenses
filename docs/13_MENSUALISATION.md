# Mensualisation et réserve

## Objectif

La vue « Tout prévoir chaque mois » répond à deux questions distinctes :

- quel budget mensuel moyen couvre l’ensemble des dépenses actives ;
- quelle part doit être mise de côté pour les échéances qui ne reviennent pas
  chaque mois.

Elle ne déplace pas d’argent et ne modifie aucune dépense. Elle fournit un
repère de provisionnement local à partir des fréquences encodées.

## Calcul

Le budget mensuel complet additionne la moyenne mensuelle de chaque dépense
active. Pour une échéance de montant `M` qui revient tous les `N` mois :

```text
montant mensuel = M / N
```

Une dépense annuelle de 1 200 € représente donc 100 € par mois. Une dépense de
300 € tous les trois mois représente également 100 € par mois.

La réserve « À mettre de côté » additionne uniquement les dépenses dont
l’intervalle dépasse un mois. Les prélèvements mensuels, hebdomadaires ou plus
fréquents restent dans « Paiements réguliers ».

```text
budget mensuel complet = paiements réguliers + réserve à mettre de côté
```

Les calculs utilisent des centimes entiers. Pour les jours et semaines,
l’intervalle est normalisé avec la durée moyenne d’un mois, soit
`365,2425 / 12` jours.

## Lecture et limites

Chaque ligne de réserve indique la dépense, sa fréquence, le montant de la
prochaine échéance, sa date et la somme mensuelle à provisionner.

Le calcul suppose que la provision est constituée pendant un cycle complet. Si
une dépense annuelle est encodée peu avant sa toute première échéance, la
réserve normalisée ne rattrape pas automatiquement les mois déjà écoulés. Il
faut alors compléter manuellement la réserve initiale ; les cycles suivants
seront couverts par la mensualisation affichée.

Les dépenses inactives sont exclues. La suppression d’une catégorie ne change
pas le calcul : la dépense reste visible et sa catégorie manquante est signalée
en rouge.

## Vérification

Les fonctions de calcul se trouvent dans `src/Finance.php`. Les tests couvrent
notamment une échéance annuelle, une échéance trimestrielle, une dépense
mensuelle et une dépense inactive.
