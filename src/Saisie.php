<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Règles R1 (saisies correctes) et R2 (dates correctes).
 * Chaque méthode retourne le message de refus, ou null si la règle est respectée.
 */
final class Saisie
{
    public const COUVERTS_MAX = 50;
    public const DUREE_MAX = 5;

    /**
     * Lit un champ du formulaire en texte (chaîne vide s'il est absent).
     */
    public static function texte(array $donnees, string $cle): string
    {
        $valeur = $donnees[$cle] ?? '';

        return is_string($valeur) ? trim($valeur) : '';
    }

    public static function verifierR1(PDO $pdo, array $donnees): ?string
    {
        $longueur = mb_strlen(self::texte($donnees, 'client'));
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        $couverts = self::texte($donnees, 'couverts');
        if (!preg_match('/^[0-9]{1,9}$/', $couverts) || (int) $couverts < 1 || (int) $couverts > self::COUVERTS_MAX) {
            return 'R1 : le nombre de couverts par jour doit être un entier de 1 à ' . self::COUVERTS_MAX . '.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => self::texte($donnees, 'menu')]);
        if ((int) $stmt->fetchColumn() === 0) {
            return "R1 : ce menu n'existe pas.";
        }

        return null;
    }

    public static function verifierR2(array $donnees): ?string
    {
        $debut = Dates::valide(self::texte($donnees, 'date_debut'));
        $fin = Dates::valide(self::texte($donnees, 'date_fin'));

        if ($debut === null || $fin === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
        }

        if ($fin < $debut) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }

        if (Dates::nombreJours($debut, $fin) > self::DUREE_MAX) {
            return 'R2 : la durée est limitée à ' . self::DUREE_MAX . ' jours, premier et dernier jour compris.';
        }

        return null;
    }
}
