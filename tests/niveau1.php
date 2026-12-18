<?php

declare(strict_types=1);

// Teste le niveau 1 : php tests/niveau1.php [adresse]
// Le site doit tourner (composer start). La base est recréée avant chaque cas.

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

$adresse = $argv[1] ?? 'http://localhost:8000';
$dateJour = '2026-03-02';

// [numéro, libellé, client, menu, couverts, début, fin, attendu ('OK' ou 'R1'...)]
$cas = [
    ['N1-01', 'R1 · Nom absent', '', 'classique', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-02', 'R1 · Nom fait d\'espaces', '   ', 'classique', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-03', 'R1 · Nom de 41 lettres', str_repeat('a', 41), 'classique', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-04', 'R1 · Couverts à zéro', 'Rakoto', 'classique', '0', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-05', 'R1 · Trop de couverts', 'Rakoto', 'classique', '51', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-06', 'R1 · Couverts non numérique', 'Rakoto', 'classique', 'abc', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-07', 'R1 · Couverts avec virgule', 'Rakoto', 'classique', '12,5', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-08', 'R1 · Menu inconnu', 'Rakoto', 'poulet', '20', '2026-04-10', '2026-04-10', 'R1'],
    ['N1-09', 'R1 · Limite haute : 50 couverts', 'Rakoto', 'classique', '50', '2026-04-20', '2026-04-20', 'OK'],
    ['N1-10', 'R2 · Fin avant le début', 'Rakoto', 'classique', '20', '2026-04-12', '2026-04-11', 'R2'],
    ['N1-11', 'R2 · Date qui n\'existe pas', 'Rakoto', 'classique', '20', '2026-02-30', '2026-02-30', 'R2'],
    ['N1-12', 'R2 · Mauvais format de date', 'Rakoto', 'classique', '20', '10/04/2026', '10/04/2026', 'R2'],
    ['N1-13', 'R2 · Six jours de suite', 'Rakoto', 'classique', '20', '2026-04-10', '2026-04-15', 'R2'],
    ['N1-14', 'R2 · Limite : cinq jours de suite', 'Rakoto', 'classique', '20', '2026-04-27', '2026-05-01', 'OK'],
    ['N1-15', 'R3 · Début le jour même', 'Rakoto', 'classique', '20', '2026-03-02', '2026-03-02', 'R3'],
    ['N1-16', 'R3 · Début demain', 'Rakoto', 'classique', '20', '2026-03-03', '2026-03-03', 'R3'],
    ['N1-17', 'R3 · Limite : début dans 2 jours', 'Rakoto', 'classique', '20', '2026-03-04', '2026-03-04', 'OK'],
    ['N1-18', 'R4 · Dernier couvert disponible (110 + 10)', 'Rakoto', 'classique', '10', '2026-03-11', '2026-03-11', 'OK'],
    ['N1-19', 'R4 · Un couvert de trop (110 + 11)', 'Rakoto', 'classique', '11', '2026-03-11', '2026-03-11', 'R4'],
    ['N1-20', 'R4 · 3 jours, un jour juste complet', 'Rakoto', 'classique', '10', '2026-03-12', '2026-03-14', 'OK'],
    ['N1-21', 'R4 · 3 jours, un jour dépassé', 'Rakoto', 'classique', '11', '2026-03-12', '2026-03-14', 'R4'],
    ['N1-22', 'R4 · Réservation annulée non comptée (80 + 40)', 'Rakoto', 'classique', '40', '2026-03-10', '2026-03-10', 'OK'],
    ['N1-23', 'R4 · Période recouvrant plusieurs réservations', 'Rakoto', 'classique', '11', '2026-03-08', '2026-03-12', 'R4'],
    ['N1-24', 'R4 · Période sans autre réservation', 'Rakoto', 'classique', '50', '2026-03-20', '2026-03-22', 'OK'],
];

function poster(string $url, array $champs): string
{
    $contexte = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query($champs),
        'ignore_errors' => true,
    ]]);

    return (string) @file_get_contents($url, false, $contexte);
}

// Retourne [type, texte] du message affiché en haut de la page
function lireMessage(string $html): array
{
    if (!preg_match('#<div class="message (succes|erreur)">(.*?)</div>#s', $html, $m)) {
        return [null, ''];
    }

    return [$m[1], trim(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'))];
}

function compter(): int
{
    return (int) Database::connexion()->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
}

$reussis = 0;
$echecs = 0;

foreach ($cas as [$id, $libelle, $client, $menu, $couverts, $debut, $fin, $attendu]) {
    Database::creer();              // base propre avec les données de démonstration
    $avant = compter();

    $html = poster($adresse . '/reserver', [
        'client' => $client,
        'menu' => $menu,
        'couverts' => $couverts,
        'date_debut' => $debut,
        'date_fin' => $fin,
        'date_jour' => $dateJour,
    ]);

    if ($html === '') {
        echo "Impossible de joindre $adresse : le site est-il lancé (composer start) ?\n";
        exit(2);
    }

    [$type, $texte] = lireMessage($html);
    $apres = compter();
    $erreurs = [];

    if ($attendu === 'OK') {
        if ($type !== 'succes') {
            $erreurs[] = 'attendu : accepté, obtenu : ' . ($type === null ? 'aucun message' : "« $texte »");
        }
        if ($apres !== $avant + 1) {
            $erreurs[] = "la réservation n'est pas enregistrée";
        } else {
            $ligne = Database::connexion()->query('SELECT * FROM reservations ORDER BY id DESC LIMIT 1')->fetch();
            if ($ligne['statut'] !== 'confirmee') {
                $erreurs[] = "statut attendu : confirmee, obtenu : {$ligne['statut']}";
            }
            if ($ligne['date_reservation'] !== $dateJour) {
                $erreurs[] = "date_reservation attendue : $dateJour, obtenue : {$ligne['date_reservation']}";
            }
        }
    } else {
        if ($type !== 'erreur' || !str_starts_with($texte, $attendu)) {
            $erreurs[] = "attendu : refus $attendu, obtenu : " . ($type === null ? 'aucun message' : "« $texte »");
        }
        if ($apres !== $avant) {
            $erreurs[] = 'un refus ne doit rien enregistrer';
        }
    }

    if ($erreurs === []) {
        $reussis++;
        echo "OK     $id  $libelle\n";
    } else {
        $echecs++;
        echo "ÉCHEC  $id  $libelle\n";
        foreach ($erreurs as $erreur) {
            echo "         - $erreur\n";
        }
    }
}

echo "\n$reussis cas réussis, $echecs en échec (sur " . count($cas) . ").\n";
exit($echecs > 0 ? 1 : 0);
