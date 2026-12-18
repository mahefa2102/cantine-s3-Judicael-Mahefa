<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Annulation;
use App\Disponibilite;
use App\Page;
use App\Reservations;
use App\Saisie;
use App\Tarif;

Flight::set('flight.views.path', __DIR__ . '/../views');

Flight::route('GET /', function () {
    Page::afficher(Database::connexion());
});
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $saisie = Flight::request()->data->getData();
    $dateJour = Page::dateJour($saisie);
    $refus = Saisie::verifierR1($pdo, $saisie)
        ?? Saisie::verifierR2($saisie)
        ?? Disponibilite::verifierDelai($saisie, $dateJour)
        ?? Disponibilite::verifierPlaces($pdo, $saisie);

    if ($refus !== null) {
        Page::afficher($pdo, $dateJour, $refus, 'erreur', $saisie);
        return;
    }

    $montant = Tarif::montantReservation($pdo, $saisie, $dateJour);
    $id = Reservations::ajouter($pdo, $saisie, $montant, $dateJour);

    Page::afficher($pdo, $dateJour, "Réservation n° $id enregistrée : montant " . Page::ariary($montant) . '.');
});

Flight::route('POST /annuler/@id', function (string $id) {
    $pdo = Database::connexion();
    $dateJour = Page::dateJour(Flight::request()->data->getData());

    try {
        $resultat = Annulation::annuler($pdo, $id, $dateJour);
    } catch (DomainException $e) {
        Page::afficher($pdo, $dateJour, $e->getMessage(), 'erreur');
        return;
    }

    Page::afficher(
        $pdo,
        $dateJour,
        "Réservation n° $id annulée : remboursement de " . Page::ariary($resultat['remboursement'])
        . " ({$resultat['pourcentage']} %)."
    );
});

Flight::start();
