<?php

declare(strict_types=1);

namespace App;

use DateTime;

final class Dates
{
    public static function estValide(string $texte): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);

        return $d !== false && $d->format('Y-m-d') === $texte;
    }

    public static function ecart(string $a, string $b): int
    {
        return (int) (new DateTime($a))->diff(new DateTime($b))->format('%r%a');
    }

    public static function duree(string $debut, string $fin): int
    {
        return self::ecart($debut, $fin) + 1;
    }

    public static function jours(string $debut, string $fin): array
    {
        $jours = [];
        $jour = new DateTime($debut);
        $dernier = new DateTime($fin);
        while ($jour <= $dernier) {
            $jours[] = $jour->format('Y-m-d');
            $jour->modify('+1 day');
        }

        return $jours;
    }
}
