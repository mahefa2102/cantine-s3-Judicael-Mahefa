<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Enregistrement d'une réservation.
 */
final class Reservations
{
    /**
     * Insère une réservation confirmée et retourne son numéro.
     * $donnees : le tableau du formulaire (client, menu, couverts, date_debut, date_fin).
     */
    public static function ajouter(PDO $pdo, array $donnees, int $montant, string $dateJour): int
    {
        $stmt = $pdo->prepare(
            "INSERT INTO reservations
                (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
             VALUES
                (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour)"
        );

        $stmt->execute([
            ':client' => trim((string) ($donnees['client'] ?? '')),
            ':menu' => (string) ($donnees['menu'] ?? ''),
            ':couverts' => (int) trim((string) ($donnees['couverts'] ?? '0')),
            ':debut' => trim((string) ($donnees['date_debut'] ?? '')),
            ':fin' => trim((string) ($donnees['date_fin'] ?? '')),
            ':montant' => $montant,
            ':jour' => $dateJour,
        ]);

        return (int) $pdo->lastInsertId();
    }
}
