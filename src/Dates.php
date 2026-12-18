<?php

declare(strict_types=1);

namespace App;

use DateTime;

/**
 * Petits outils sur les dates AAAA-MM-JJ.
 */
final class Dates
{
    /**
     * Retourne la date si le texte est au format AAAA-MM-JJ et existe vraiment, sinon null.
     */
    public static function valide(string $texte): ?DateTime
    {
        $date = DateTime::createFromFormat('!Y-m-d', $texte);

        if ($date === false || $date->format('Y-m-d') !== $texte) {
            return null;
        }

        return $date;
    }

    /**
     * Nombre de jours entre deux dates (négatif si la seconde est avant la première).
     */
    public static function ecart(DateTime $de, DateTime $a): int
    {
        return (int) $de->diff($a)->format('%r%a');
    }

    /**
     * Nombre de jours d'une période, premier et dernier jour compris.
     */
    public static function nombreJours(DateTime $debut, DateTime $fin): int
    {
        return self::ecart($debut, $fin) + 1;
    }
}
