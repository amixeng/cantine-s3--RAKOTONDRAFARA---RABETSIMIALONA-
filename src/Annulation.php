<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Annulation
{
    public static function pourcentage(int $ecart): ?int
    {
        if ($ecart < 0) {
            return null;
        }
        if ($ecart >= 7) {
            return 100;
        }
        if ($ecart >= 3) {
            return 50;
        }

        return 0;
    }

    public static function annuler(PDO $pdo, string $id, string $dateJour): array
    {
        $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $reservation = ctype_digit($id) ? $stmt->fetch() : false;

        if ($reservation === false) {
            return [false, "R8 : la réservation n° $id n'existe pas."];
        }
        if ($reservation['statut'] === 'annulee') {
            return [false, "R8 : la réservation n° $id est déjà annulée."];
        }

        $ecart = Dates::ecart($dateJour, $reservation['date_debut']);
        $pct = self::pourcentage($ecart);
        if ($pct === null) {
            return [false, "R8 : la réservation n° $id a déjà commencé, elle ne peut plus être annulée."];
        }

        $remboursement = intdiv((int) $reservation['montant'] * $pct, 100);

        $maj = $pdo->prepare(
            "UPDATE reservations
             SET statut = 'annulee', date_annulation = :jour, remboursement = :remb
             WHERE id = :id"
        );
        $maj->execute([':jour' => $dateJour, ':remb' => $remboursement, ':id' => $reservation['id']]);

        return [true, "Réservation n° $id annulée. Remboursement : " . self::ariary($remboursement) . " ($pct %)."];
    }

    public static function ariary(int $n): string
    {
        return number_format($n, 0, '', ' ') . ' Ar';
    }
}
