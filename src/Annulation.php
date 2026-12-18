<?php

declare(strict_types=1);

namespace App;

use DomainException;
use PDO;

/**
 * Règle R8 : annulation avec remboursement.
 * Une annulation change le statut, elle ne supprime rien.
 */
final class Annulation
{
    /**
     * Pourcentage remboursé selon l'écart (en jours) avant le premier jour, ou null si la réservation a commencé.
     */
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

    /**
     * Annule la réservation et retourne ['remboursement' => ..., 'pourcentage' => ...].
     * Lance une DomainException (message commençant par « R8 ») si l'annulation est refusée.
     */
    public static function annuler(PDO $pdo, string $id, string $dateJour): array
    {
        $reservation = null;
        if (ctype_digit($id)) {
            $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
            $stmt->execute([':id' => (int) $id]);
            $reservation = $stmt->fetch() ?: null;
        }

        if ($reservation === null) {
            throw new DomainException('R8 : numéro de réservation inconnu.');
        }

        if ($reservation['statut'] === 'annulee') {
            throw new DomainException('R8 : cette réservation est déjà annulée.');
        }

        $jour = Dates::valide($dateJour);
        if ($jour === null) {
            throw new DomainException('R8 : la date du jour doit être au format AAAA-MM-JJ et exister.');
        }

        $debut = Dates::valide($reservation['date_debut']);
        $pourcentage = self::pourcentage(Dates::ecart($jour, $debut));
        if ($pourcentage === null) {
            throw new DomainException('R8 : la réservation a déjà commencé, annulation impossible.');
        }

        $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);

        $stmt = $pdo->prepare(
            "UPDATE reservations
             SET statut = 'annulee', date_annulation = :jour, remboursement = :remboursement
             WHERE id = :id"
        );
        $stmt->execute([
            ':jour' => $dateJour,
            ':remboursement' => $remboursement,
            ':id' => (int) $id,
        ]);

        return ['remboursement' => $remboursement, 'pourcentage' => $pourcentage];
    }
}
