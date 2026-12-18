# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | ANDRIANOMENTSOA Tojo | ETU005108 | À renseigner |
| Étudiant B | RANDRIAMANANTSOA Nampoina Sarobidy | ETU004991 | À renseigner |

Adresse du dépôt public : à renseigner après sa création.
https://github.com/tojo-rgb/cantine-S3.git

## Questions de réflexion — niveau 1

1. Les contrôles du navigateur aident l'utilisateur, mais ils peuvent être contournés ou désactivés. Le serveur doit donc vérifier lui-même les valeurs avant de les enregistrer.
2. La disponibilité additionne seulement les réservations avec `statut = 'confirmee'`, dans `GestionReservations::couvertsDejaReserves()`. Si on oublie ce filtre, les réservations annulées prennent encore des places et la cantine peut refuser des demandes alors qu'elle a de la place.
3. L'ordre fixe permet d'afficher une seule erreur, toujours de la même manière. Par exemple, un client vide avec une date invalide viole R1 et R2 : R1 s'affiche en premier.

## Questions de réflexion — niveau 2

1. L'argent est gardé en nombres entiers parce que l'Ariary n'est pas traité avec des fractions dans ce sujet. Les nombres à virgule peuvent avoir de petites erreurs de représentation : en PHP, `0.1 + 0.2 == 0.3` peut donner `false`. Les calculs du projet utilisent donc des entiers et `intdiv()`.
2. On garde la ligne avec le statut `annulee` pour conserver l'historique. Si on supprimait la ligne, on perdrait par exemple le nom et la période réservée, ainsi que la date d'annulation et le montant remboursé.
3. La date du jour est un paramètre pour que les mêmes essais donnent toujours le même résultat. On peut tester une date passée ou future sans dépendre de l'ordinateur, et reproduire facilement un cas qui a échoué.

## Répartition de travail proposée selon le sujet

- Tojo (A) : T1, T2 et T6.
- Sarobidy (B) : T3 et T5.
- Les deux : T4, T7 et T8, avec relecture croisée.

Les tâches et les essais doivent être confirmés par chaque étudiant. Les hashes des commits et l'adresse du dépôt seront ajoutés après les commits réels.
