<?php

declare(strict_types=1);

namespace App;

use PDO;


final class Validation
{
    public const COUVERTS_MAX = 50;
    public const NOM_MAX = 40;
    public const DUREE_MAX = 5;

    public static function verifierR1(PDO $pdo, string $client, string $couverts, string $menu): ?string
    {
        $client = trim($client);
        $longueur = mb_strlen($client, 'UTF-8');
        if ($longueur < 1 || $longueur > self::NOM_MAX) {
            return 'R1 : le nom du client doit compter de 1 à ' . self::NOM_MAX . ' caractères.';
        }

        $couverts = trim($couverts);
        if (!preg_match('/^[0-9]{1,6}$/', $couverts)
            || (int) $couverts < 1
            || (int) $couverts > self::COUVERTS_MAX) {
            return 'R1 : le nombre de couverts par jour doit être un entier de 1 à ' . self::COUVERTS_MAX . '.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    public static function verifierR2(string $debut, string $fin): ?string
    {
        if (!Dates::estValide($debut) || !Dates::estValide($fin)) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister vraiment.';
        }
        if ($fin < $debut) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }
        if (Dates::duree($debut, $fin) > self::DUREE_MAX) {
            return 'R2 : la durée est de ' . self::DUREE_MAX . ' jours au plus.';
        }

        return null;
    }
}
