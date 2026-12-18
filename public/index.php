<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Annulation;
use App\Database;
use App\Dates;
use App\Disponibilite;
use App\Tarif;
use App\Validation;

Flight::set('flight.views.path', __DIR__ . '/../views');

function afficher(?string $message, string $type, array $saisie, string $dateJour): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

Flight::route('GET /', function () {
    afficher(null, 'succes', [], '2026-03-02');
});

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    $saisie = [
        'client' => (string) ($donnees['client'] ?? ''),
        'menu' => (string) ($donnees['menu'] ?? ''),
        'couverts' => (string) ($donnees['couverts'] ?? ''),
        'date_debut' => (string) ($donnees['date_debut'] ?? ''),
        'date_fin' => (string) ($donnees['date_fin'] ?? ''),
    ];
    $dateJour = trim((string) ($donnees['date_jour'] ?? ''));

    if (!Dates::estValide($dateJour)) {
        afficher('La date du jour doit être au format AAAA-MM-JJ.', 'erreur', $saisie, $dateJour);
        return;
    }

    $client = trim($saisie['client']);
    $menu = $saisie['menu'];
    $debut = trim($saisie['date_debut']);
    $fin = trim($saisie['date_fin']);
    $couverts = (int) trim($saisie['couverts']);

    $erreur = Validation::verifierR1($pdo, $client, $saisie['couverts'], $menu)
        ?? Validation::verifierR2($debut, $fin)
        ?? Disponibilite::verifierR3($dateJour, $debut)
        ?? Disponibilite::verifierR4($pdo, $debut, $fin, $couverts)
        ?? Disponibilite::verifierB1($pdo, $client, $debut, $fin);
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;
    }


    $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $stmt->execute([':code' => $menu]);
    $prix = (int) $stmt->fetchColumn();
    $jours = Dates::duree($debut, $fin);
    $montant = Tarif::calculerMontant($prix, $couverts, $jours, Dates::ecart($dateJour, $debut));

    $stmt = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour)"
    );
    $stmt->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $couverts,
        ':debut' => $debut,
        ':fin' => $fin,
        ':montant' => $montant,
        ':jour' => $dateJour,
    ]);

    afficher('Réservation n° ' . $pdo->lastInsertId() . ' enregistrée. Montant : ' . number_format($montant, 0, '', ' ') . ' Ar' . '.', 'succes', [], $dateJour);
});

Flight::route('POST /annuler/@id', function (string $id) {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();
    $dateJour = trim((string) ($donnees['date_jour'] ?? ''));

    if (!Dates::estValide($dateJour)) {
        afficher('La date du jour doit être au format AAAA-MM-JJ.', 'erreur', [], $dateJour);
        return;
    }

    [$ok, $message] = Annulation::annuler($pdo, $id, $dateJour);
    afficher($message, $ok ? 'succes' : 'erreur', [], $dateJour);
});

Flight::start();
