<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Dates;
use App\Validation;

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

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();   // R1 : nécessaire pour vérifier le menu
    $donnees = Flight::request()->data->getData();

    $saisie = [
        'client' => (string) ($donnees['client'] ?? ''),
        'menu' => (string) ($donnees['menu'] ?? ''),
        'couverts' => (string) ($donnees['couverts'] ?? ''),
        'date_debut' => (string) ($donnees['date_debut'] ?? ''),
        'date_fin' => (string) ($donnees['date_fin'] ?? ''),
    ];
    $dateJour = trim((string) ($donnees['date_jour'] ?? ''));

    $client = trim($saisie['client']);
    $menu = $saisie['menu'];
    $couverts = trim($saisie['couverts']);
    $debut = trim($saisie['date_debut']);
    $fin = trim($saisie['date_fin']);

    // R1 : nom (1 à 40 caractères), couverts (entier de 1 à 50), menu existant
    $erreur = Validation::verifierR1($pdo, $client, $couverts, $menu);
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    // R2 : la date du jour, puis les dates de la réservation
    if (!Dates::estValide($dateJour)) {
        afficher('R2 : la date du jour doit être au format AAAA-MM-JJ et exister vraiment.', 'erreur', $saisie, $dateJour);
        return;
    }
    $erreur = Validation::verifierR2($debut, $fin);
    if ($erreur !== null) {
        afficher($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    // R3, R4 et l'enregistrement 
    afficher(
        'Formulaire reçu : ' . $client . ', ' . $menu . ', '
            . $couverts . ' couverts, du ' . $debut . ' au ' . $fin,
        'succes',
        $saisie,
        $dateJour
    );
});


Flight::start();