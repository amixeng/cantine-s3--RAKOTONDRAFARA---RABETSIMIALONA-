# NOTES du binôme

## Le binôme

|            | Nom et prénom                       | Numéro d'étudiant | Identifiant GitHub ou GitLab |
| ---------- | ----------------------------------- | ----------------- | ---------------------------- |
| Étudiant A | RABETSIMIALONA Anjaraniaina         | ETU004740         | GitHub:anjararabetsi-alt     |
| Étudiant B | RAKOTONDRAFARA Fanirisoa Fandresena | ETU004660         | GitHub:amixeng               |

Adresse du dépôt public : https://github.com/amixeng/cantine-s3--RAKOTONDRAFARA---RABETSIMIALONA-

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

 ---On ne sait pas du tout travailler ensemble

- **Une classe par sujet**, un fichier par tâche, pour limiter les conflits Git : `src/Dates.php` (dates valides, écart en jours, liste des jours), `src/Validation.php` (R1 et R2), `src/Disponibilite.php` (R3 et R4).
- **`public/index.php`** ne contient que les routes et la fonction `afficher()`, qui réaffiche la page avec `$message` et `$type`. L'ordre des contrôles est écrit à un seul endroit : une chaîne `Validation::verifierR1(...) ?? Validation::verifierR2(...) ?? ...`. Chaque contrôle renvoie `null` (tout va bien) ou le message d'erreur qui commence par « R1 : », « R2 : »... Le premier refus arrête la chaîne : R3 et R4 ne s'exécutent donc que si les dates sont valides.
- **La date du jour** est lue dans le champ `date_jour` du formulaire et vérifiée (format et existence). Aucun appel à `date()`, `time()` ou `new DateTime()` sans argument.
- **R4** : pour chaque jour de la période, une requête préparée `SUM(couverts)` sur les réservations `confirmee` dont la période contient ce jour.
- **Prix** (`src/Tarif.php`) : une fonction `calculerMontant()` qui ne fait que des entiers et suit l'ordre de l'énoncé : base, majoration (écart de 2 à 4 jours), remise (repas ≥ 100), arrondi. L'arrondi à la centaine supérieure est `intdiv($montant + 99, 100) * 100` : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
- **Annulation** (`src/Annulation.php`) : `pourcentage($ecart)` donne 100, 50, 0 ou `null` (refus) ; `annuler()` fait un `UPDATE` (statut, date d'annulation, remboursement) et ne supprime jamais la ligne. Le montant d'origine reste enregistré.
- **Tests** : `tests/jeux-essai.php` rejoue tous les jeux d'essai de l'énoncé contre le site qui tourne (`composer start`, puis `php tests/jeux-essai.php`). Il recrée la base avant chaque cas.

## Réponses aux questions de réflexion

### Niveau 1

1.  Les contrôles du navigateur (champ « nombre », champ « date ») ne protègent rien côté serveur : on peut les contourner en modifiant la page dans les outils du navigateur, ou en envoyant la requête directement (avec `curl` par exemple). Un client malveillant, ou simplement un ancien navigateur, enverrait alors « abc » ou `2026-02-30` au serveur. Les règles doivent donc être vérifiées dans le code PHP, qui est le seul endroit sûr. Ici les champs sont en plus de simples champs texte, pour qu'on puisse tester les mauvaises valeurs.
2. Cette règle est appliquée dans `Disponibilite::couvertsReserves()`, dans la requête SQL, par la condition `statut = 'confirmee'`. Si on l'oubliait, Mme Hanta verrait des jours « complets » alors qu'il reste de la place : le 2026-03-10, le Collège Andohalo (80 couverts) et la réservation annulée de Rasoa Hanta (50) feraient 130 couverts, et toute nouvelle demande serait refusée à tort avec R4 (le cas N1-22 échouerait).
3. Un ordre fixe rend le message prévisible et évite les erreurs en cascade : R3 et R4 calculent avec les dates et les couverts, ce qui n'a aucun sens tant que R1 et R2 n'ont pas confirmé qu'ils sont valides. Exemple : un client écrit 51 couverts et commence demain (2026-03-03). Cette saisie viole R1 et R3 ; seule la règle **R1** s'affiche, parce qu'elle est contrôlée en premier. Le client corrige, puis voit R3.

### Niveau 2


1. L'argent est en entiers (Ariary) parce que les nombres à virgule ne sont pas exacts : l'ordinateur les écrit en binaire et beaucoup de décimaux n'ont pas d'écriture exacte. En PHP, `0.1 + 0.2 == 0.3` donne `false`, car `0.1 + 0.2` vaut `0.30000000000000004`. Avec des flottants, un montant pourrait être décalé de quelques fractions d'Ariary et un arrondi ou une comparaison deviendrait faux. Avec des entiers et `intdiv`, tous les calculs sont exacts.
2. Si on supprimait la ligne, on perdrait par exemple le montant d'origine et la date d'annulation (donc le montant remboursé et le moment où le client a annulé). On perdrait aussi la trace de la demande elle-même : Mme Hanta ne pourrait plus savoir qui avait réservé, ni vérifier un litige ou faire sa comptabilité. Avec `statut = 'annulee'`, tout reste consultable, et les places sont quand même libérées pour R4.
3. Avec la date du jour en paramètre, les tests sont **reproductibles** : le même jeu d'essai donne le même résultat aujourd'hui, demain ou un autre jour, alors que l'horloge du serveur ferait changer les écarts et les remboursements chaque jour. Et on peut **tester les limites** (écart de 2, 3, 7 jours...) tout de suite, sans attendre et sans changer la date de l'ordinateur.
