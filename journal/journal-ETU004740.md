# Journal de travail : ETU4660

- **Nom et prénom** : RAKOTONDRAFARA Fanirisoa Fandresena
- **Numéro d'étudiant** : ETU4660
- **Rôle dans le binôme** : A
- **Dépôt** : [github.com/amixeng/cantine-s3--RAKOTONDRAFARA---RABETSIMIALONA-.git](https://github.com/amixeng/cantine-s3--RAKOTONDRAFARA---RABETSIMIALONA-.git)
- **Binôme** : RAKOTONDRAFARA Fanirisoa Fandresena

## Journal des tâches

| Date             | Tâche                                                                                                                | Hash du commit | Jeux d'essai vérifiés (numéros)                                                                          | Relecture croisée (qui a relu, remarque)                                                                              |
| ---------------- | --------------------------------------------------------------------------------------------------------------------- | -------------- | ----------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| 2026-12-18 15:03 | Dépôt public créé, premier commit « Projet de départ »                                                         | 79e24ea        | Page d'accueil affichée (10 réservations)                                                                 | relu par Anjara et Fandresena                                                                                          |
| 2026-12-18 15:48 | T1 : route `POST /reserver`, enregistrement avec montant 0, message de résultat                                    | 4e5dfb8        | N1-09, N1-17 (réussis à la passe de tests faite après T3)                                                | relu par Anjara                                                                                                        |
| 2026-12-18       | T2 : R1 (nom, couverts, menu) et R2 (dates, durée)                                                                   | 831a536        | N1-01 à N1-14 (tous réussis à la passe de tests faite après T3)                                         | relu par Anjara                                                                                                        |
| 2026-12-18       | T2 : R1 (nom, couverts, menu) et R2 (dates, durée)                                                                   | 831a536        | N1-01 à N1-14 (tous réussis à la passe de tests faite après T3)                                         | relu par ANjara                                                                                                        |
| 2026-12-18       | T4 : jeux d'essai du niveau 1 sur le code de Fandresena (R3 et R4), réponses aux questions ; étiquette `niveau-1` | 378612a   | N1-15 à N1-24 ; les 24 cas du niveau 1 réussis avec `php tests/jeux-essai.php http://localhost:8000 N1` | explication des résultats à FAndresena                                                                               |
| 2026-12-18       | T6 : route `POST /annuler/@id` et R8 (trois paliers, statut, refus)                                                 | 1e9435c    | N2-10 à N2-19 (réussis avec `tests/jeux-essai.php`)                                                     | relu par Anjara                                                                                                        |
| 2026-12-18       | T7 : jeux d'essai du niveau 2 sur le code de Fandresena (R5 à R7), réponses aux questions                           | 935f5f1    | N2-01 à N2-09 ; les 43 cas N1 et N2 réussis                                                               | explication des résultats à Fandresena                                                                               |
| 2026-12-18       | B1 (bonus) : pas de chevauchement pour un même client, contrôlé après R4                                          | 10c6d2e    | B1-01 à B1-04 ; les 47 cas réussis avec `tests/jeux-essai.php`                                          | relu par Anjara                                                                                                        |
| 2026-12-18       | T8 : journaux, réponses dans `NOTES.md`, étiquette `niveau-2`                                                   | 74666e8    | Les 43 cas N1 et N2 relus une dernière fois avec `tests/jeux-essai.php`                                  | À compléter : dépôt vérifié en navigation privée avec Fandresena (étiquettes et dossier `journal/` visibles) |

## Difficultés rencontrées

- **`$couverts` utilisé avant d'être défini.** Dans la première version de la route, le nombre de couverts était converti en entier après la chaîne de contrôles, alors que R4 en a besoin. Résultat : `TypeError` et page « 500 Internal Server Error » pour tous les cas qui arrivent jusqu'à R4 (23 cas sur 47 en échec lors de la première passe). Cause trouvée en relançant la route sans le gestionnaire d'erreurs de Flight (`flight.handle_errors` à `false`). Solution : convertir `$couverts` avant la chaîne ; la conversion n'est utilisée qu'une fois R1 passé.
- **Script de test qui ne lançait aucun cas.** Une fonction fléchée `fn` copie le tableau `$tests` au lieu de le modifier : « 0 réussis, 0 échecs sur 0 cas ». Solution : de vraies fonctions avec `global $tests`. Autre piège : le serveur lancé avec `&` s'arrête avec la commande qui l'a lancé ; il faut le démarrer dans la même commande que les tests.
- **Date inexistante.** `DateTime::createFromFormat` transforme `2026-02-30` en 2 mars : on reformate la date obtenue et on la compare au texte saisi.

## Apprentissages

Les jeux d'essai de limite (50 couverts, 5 jours, écart de 2, 3 ou 7 jours) montrent des erreurs qu'un cas normal cache. Garder la ligne annulée avec `statut = 'annulee'` conserve le montant d'origine et la date d'annulation. À compléter avec vos propres mots après relecture du code.
