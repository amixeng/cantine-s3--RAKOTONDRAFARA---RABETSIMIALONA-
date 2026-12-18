<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Disponibilite
{
    public const CAPACITE_PAR_JOUR = 120;
    public const DELAI_MIN = 2;

    public static function verifierR3(string $dateJour, string $debut): ?string
    {
        if (Dates::ecart($dateJour, $debut) < self::DELAI_MIN) {
            return 'R3 : le premier jour doit tomber au moins ' . self::DELAI_MIN . ' jours après la date du jour.';
        }

        return null;
    }

    public static function couvertsReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0) FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour"
        );
        $stmt->execute([':jour' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    public static function verifierR4(PDO $pdo, string $debut, string $fin, int $couverts): ?string
    {
        foreach (Dates::jours($debut, $fin) as $jour) {
            if (self::couvertsReserves($pdo, $jour) + $couverts > self::CAPACITE_PAR_JOUR) {
                return "R4 : plus assez de places le $jour (la cuisine sert au plus "
                    . self::CAPACITE_PAR_JOUR . ' couverts par jour).';
            }
        }

        return null;
    }

    
    public static function verifierB1(PDO $pdo, string $client, string $debut, string $fin): ?string
    {
        $stmt = $pdo->prepare(
            "SELECT client FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :fin AND date_fin >= :debut"
        );
        $stmt->execute([':debut' => $debut, ':fin' => $fin]);

        $nom = mb_strtolower(trim($client), 'UTF-8');
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $autre) {
            if (mb_strtolower(trim((string) $autre), 'UTF-8') === $nom) {
                return 'B1 : ce client a déjà une réservation confirmée qui chevauche cette période.';
            }
        }

        return null;
    }
}
