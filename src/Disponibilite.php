<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Règles R3 (délai de préparation) et R4 (disponibilité).
 * Chaque méthode retourne le message de refus, ou null si la règle est respectée.
 */
final class Disponibilite
{
    public const DELAI_MIN = 2;      // jours entre la date du jour et le premier jour
    public const CAPACITE = 120;     // couverts par jour

    public static function verifierDelai(array $donnees, string $dateJour): ?string
    {
        $jour = Dates::valide($dateJour);
        if ($jour === null) {
            return 'R3 : la date du jour doit être au format AAAA-MM-JJ et exister.';
        }

        $debut = Dates::valide(Saisie::texte($donnees, 'date_debut'));
        if ($debut !== null && Dates::ecart($jour, $debut) < self::DELAI_MIN) {
            return 'R3 : le premier jour doit tomber au moins ' . self::DELAI_MIN
                . " jours après la date du jour ($dateJour).";
        }

        return null;
    }

    /**
     * Couverts déjà réservés un jour donné : réservations confirmées dont la période contient ce jour.
     * Les réservations annulées ne comptent pas.
     */
    public static function couvertsReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= ? AND date_fin >= ?"
        );
        $stmt->execute([$jour, $jour]);

        return (int) $stmt->fetchColumn();
    }

    public static function verifierPlaces(PDO $pdo, array $donnees): ?string
    {
        $debut = Dates::valide(Saisie::texte($donnees, 'date_debut'));
        $fin = Dates::valide(Saisie::texte($donnees, 'date_fin'));
        if ($debut === null || $fin === null) {
            return null;        // déjà refusé par R2
        }

        $demandes = (int) Saisie::texte($donnees, 'couverts');

        for ($jour = clone $debut; $jour <= $fin; $jour->modify('+1 day')) {
            $texte = $jour->format('Y-m-d');
            $deja = self::couvertsReserves($pdo, $texte);

            if ($deja + $demandes > self::CAPACITE) {
                return "R4 : plus assez de places le $texte (déjà réservés : $deja, demandés : $demandes, maximum : "
                    . self::CAPACITE . ').';
            }
        }

        return null;
    }
}
