<<<<<<< HEAD
# cantine-S3
examen S3 
=======
# Cantine Tsara Sakafo — TP S3

Application de réservation de repas en **PHP Flight** avec une base **SQLite**. Le projet garde une seule page : formulaire de réservation et tableau des réservations.

## Fonctionnalités réalisées dans le code

- R1 : vérification du nom, des couverts et du menu.
- R2 : vérification des dates et limite de cinq jours.
- R3 : délai minimum de deux jours.
- R4 : disponibilité quotidienne de 120 couverts, sans compter les réservations annulées.
- R5 à R7 : prix de base, majoration express, remise grand groupe et arrondi à la centaine supérieure.
- R8 : annulation avec remboursement selon le nombre de jours restants.
- B1 : blocage des périodes qui se chevauchent pour un même client (bonus).

## Installation locale (pour vérifier le projet)

Même si le dépôt et les commits sont gérés en ligne, le projet peut être testé localement si l'enseignant le demande :

```bash
composer install
php bin/init-db.php
composer start
```

Puis ouvrir <http://localhost:8000>.

La base `data/cantine.db` est créée par `bin/init-db.php`. Elle n'est pas envoyée dans Git. Les fichiers `schema.sql` et `seed.sql` sont ceux du sujet et ne doivent pas être modifiés.

## Dépôt et remise

Dépôt public demandé : `cantine-s3-<nom1>-<nom2>`. Les commits doivent être faits sur GitHub ou GitLab conformément aux consignes de la séance. Les journaux individuels sont dans `journal/`. Compléter l'adresse du dépôt, les identifiants des comptes, les hashes de commit et les vérifications réellement effectuées avant la remise.

**Important :** le code doit être relu et expliqué par les deux membres du binôme. Les journaux IA déclarent l'aide reçue et doivent être complétés honnêtement.
>>>>>>> 67e1cca (T1-T2)
