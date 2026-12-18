<?php

declare(strict_types=1);

namespace App;

use Flight;
use PDO;

/**
 * Affichage de la page unique (formulaire + liste des réservations).
 */
final class Page
{
    public const DATE_JOUR_PAR_DEFAUT = '2026-03-02';

    /**
     * Réaffiche la page avec un message éventuel.
     * $saisie : valeurs à remettre dans le formulaire (après un refus).
     */
    public static function afficher(
        PDO $pdo,
        string $dateJour = self::DATE_JOUR_PAR_DEFAUT,
        ?string $message = null,
        string $type = 'succes',
        array $saisie = []
    ): void {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $message,
            'type' => $type,
            'saisie' => $saisie,
            'dateJour' => $dateJour,
        ]);
    }

    /**
     * Lit le champ « date du jour » du formulaire (jamais l'horloge du serveur).
     */
    public static function dateJour(array $donnees): string
    {
        $valeur = $donnees['date_jour'] ?? null;

        return is_string($valeur) ? trim($valeur) : self::DATE_JOUR_PAR_DEFAUT;
    }

    /**
     * Montant en Ariary : 60000 devient « 60 000 Ar ».
     */
    public static function ariary(int $montant): string
    {
        return number_format($montant, 0, '', ' ') . ' Ar';
    }
}
