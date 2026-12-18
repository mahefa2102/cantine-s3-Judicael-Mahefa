<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Règles R5 (base et majoration express), R6 (remise grand groupe) et R7 (arrondi).
 * Tout est en entiers (Ariary) : aucune virgule.
 */
final class Tarif
{
    public const PERCENT_EXPRESS = 10;       // majoration si l'écart est de 2 à 4 jours
    public const ECART_EXPRESS_MIN = 2;
    public const ECART_EXPRESS_MAX = 4;
    public const REPAS_GRAND_GROUPE = 100;   // remise à partir de 100 repas
    public const PERCENT_REMISE = 10;

    /**
     * Ordre du calcul : base, majoration, remise, arrondi.
     */
    public static function calculer(int $prixCouvert, int $couverts, int $jours, int $ecart): int
    {
        $repas = $couverts * $jours;
        $montant = $repas * $prixCouvert;                                   // R5 : base

        if ($ecart >= self::ECART_EXPRESS_MIN && $ecart <= self::ECART_EXPRESS_MAX) {   // R5 : majoration express
            $montant += intdiv($montant * self::PERCENT_EXPRESS, 100);
        }

        if ($repas >= self::REPAS_GRAND_GROUPE) {                           // R6 : remise
            $montant -= intdiv($montant * self::PERCENT_REMISE, 100);
        }

        return self::arrondirCentaine($montant);                            // R7 : arrondi
    }

    /**
     * Centaine d'Ariary supérieure : 4950 donne 5000, 5000 reste 5000, 5001 donne 5100.
     */
    public static function arrondirCentaine(int $montant): int
    {
        return intdiv($montant + 99, 100) * 100;
    }

    public static function prixCouvert(PDO $pdo, string $menu): int
    {
        $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Montant d'une réservation déjà validée par R1 à R4.
     */
    public static function montantReservation(PDO $pdo, array $donnees, string $dateJour): int
    {
        $jour = Dates::valide($dateJour);
        $debut = Dates::valide(Saisie::texte($donnees, 'date_debut'));
        $fin = Dates::valide(Saisie::texte($donnees, 'date_fin'));

        return self::calculer(
            self::prixCouvert($pdo, Saisie::texte($donnees, 'menu')),
            (int) Saisie::texte($donnees, 'couverts'),
            Dates::nombreJours($debut, $fin),
            Dates::ecart($jour, $debut)
        );
    }
}
