<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Disponibilite;
use App\Page;
use App\Reservations;
use App\Saisie;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    Page::afficher(Database::connexion());
});

// Enregistrer une réservation (montant à 0 jusqu'au niveau 2).
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $saisie = Flight::request()->data->getData();
    $dateJour = Page::dateJour($saisie);

    // Ordre imposé : R1, puis R2, puis R3, puis R4. Le premier refus s'affiche seul.
    $refus = Saisie::verifierR1($pdo, $saisie)
        ?? Saisie::verifierR2($saisie)
        ?? Disponibilite::verifierDelai($saisie, $dateJour)
        ?? Disponibilite::verifierPlaces($pdo, $saisie);

    if ($refus !== null) {
        Page::afficher($pdo, $dateJour, $refus, 'erreur', $saisie);
        return;
    }

    $id = Reservations::ajouter($pdo, $saisie, 0, $dateJour);

    Page::afficher($pdo, $dateJour, "Réservation n° $id enregistrée (montant : 0 Ar).");
});

Flight::start();
