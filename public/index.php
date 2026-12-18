<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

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

    $id = Reservations::ajouter($pdo, $saisie, 0, $dateJour);

    Page::afficher($pdo, $dateJour, "Réservation n° $id enregistrée (montant : 0 Ar).");
});
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
Flight::start();
