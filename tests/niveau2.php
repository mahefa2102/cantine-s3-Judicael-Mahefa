<?php

declare(strict_types=1);

// Teste le niveau 2 (prix R5-R7 et annulation R8) : php tests/niveau2.php [adresse]
// Le site doit tourner (composer start). La base est recréée avant chaque cas.

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

$adresse = $argv[1] ?? 'http://localhost:8000';
$dateJour = '2026-03-02';

// Prix : [numéro, libellé, menu, couverts, début, fin, montant attendu]
$prix = [
    ['N2-01', 'R5 · Prix de base, menu classique', 'classique', '20', '2026-04-10', '2026-04-10', 60000],
    ['N2-02', 'R5 · Menu zébu sur 2 jours', 'zebu', '10', '2026-04-13', '2026-04-14', 90000],
    ['N2-03', 'R5 · Début dans 5 jours : pas de majoration', 'classique', '10', '2026-03-07', '2026-03-07', 30000],
    ['N2-04', 'R5 · Début dans 4 jours : majoration', 'classique', '10', '2026-03-06', '2026-03-06', 33000],
    ['N2-05', 'R5 + R7 · Majoration puis arrondi (zébu, 1 couvert)', 'zebu', '1', '2026-03-05', '2026-03-05', 5000],
    ['N2-06', 'R6 · 99 repas : pas de remise', 'classique', '33', '2026-05-05', '2026-05-07', 297000],
    ['N2-07', 'R6 · 100 repas : remise', 'classique', '25', '2026-05-12', '2026-05-15', 270000],
    ['N2-08', 'R6 + R7 · Remise puis arrondi (zébu, 105 repas)', 'zebu', '21', '2026-05-18', '2026-05-22', 425300],
    ['N2-09', 'R5 + R6 + R7 · Majoration, remise et arrondi', 'zebu', '21', '2026-03-04', '2026-03-08', 467800],
];

// Annulations : [numéro, libellé, n° de réservation, date du jour, remboursement attendu (null = refus R8)]
$annulations = [
    ['N2-10', 'R8 · 8 jours avant le début', 1, '2026-03-02', 648000],
    ['N2-11', 'R8 · Limite : 7 jours avant le début', 6, '2026-03-02', 120000],
    ['N2-12', 'R8 · 6 jours avant le début', 7, '2026-03-02', 30000],
    ['N2-13', 'R8 · Limite : 3 jours avant le début', 8, '2026-03-02', 27000],
    ['N2-14', 'R8 · 5 jours avant le début (date du jour 2026-03-06)', 2, '2026-03-06', 202500],
    ['N2-15', 'R8 · Limite : 2 jours avant le début', 3, '2026-03-02', 0],
    ['N2-16', 'R8 · Le jour du début', 9, '2026-03-02', 0],
    ['N2-17', 'R8 · Réservation déjà commencée', 5, '2026-03-02', null],
    ['N2-18', 'R8 · Réservation déjà annulée', 4, '2026-03-02', null],
    ['N2-19', 'R8 · Numéro de réservation inconnu', 99, '2026-03-02', null],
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

function reservation(int $id): array|false
{
    $stmt = Database::connexion()->prepare('SELECT * FROM reservations WHERE id = ?');
    $stmt->execute([$id]);

    return $stmt->fetch();
}

function ariary(int $n): string
{
    return number_format($n, 0, '', ' ') . ' Ar';
}

$reussis = 0;
$echecs = 0;

function rapporter(string $id, string $libelle, array $erreurs): void
{
    global $reussis, $echecs;

    if ($erreurs === []) {
        $reussis++;
        echo "OK     $id  $libelle\n";
        return;
    }

    $echecs++;
    echo "ÉCHEC  $id  $libelle\n";
    foreach ($erreurs as $erreur) {
        echo "         - $erreur\n";
    }
}

// ---------- Prix ----------
foreach ($prix as [$id, $libelle, $menu, $couverts, $debut, $fin, $attendu]) {
    Database::creer();
    $avant = compter();

    $html = poster($adresse . '/reserver', [
        'client' => 'Rakoto',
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
    $erreurs = [];

    if ($type !== 'succes') {
        $erreurs[] = 'attendu : accepté, obtenu : ' . ($type === null ? 'aucun message' : "« $texte »");
    } elseif (compter() !== $avant + 1) {
        $erreurs[] = "la réservation n'est pas enregistrée";
    } else {
        $ligne = Database::connexion()->query('SELECT * FROM reservations ORDER BY id DESC LIMIT 1')->fetch();
        if ((int) $ligne['montant'] !== $attendu) {
            $erreurs[] = "montant enregistré attendu : $attendu, obtenu : {$ligne['montant']}";
        }
        if (!str_contains($texte, ariary($attendu))) {
            $erreurs[] = 'le message de succès doit afficher le montant ' . ariary($attendu) . " (message : « $texte »)";
        }
    }

    rapporter($id, $libelle, $erreurs);
}

// ---------- Annulations ----------
foreach ($annulations as [$id, $libelle, $numero, $jour, $remboursement]) {
    Database::creer();
    $avant = reservation($numero);

    $html = poster($adresse . '/annuler/' . $numero, ['date_jour' => $jour]);

    if ($html === '') {
        echo "Impossible de joindre $adresse : le site est-il lancé (composer start) ?\n";
        exit(2);
    }

    [$type, $texte] = lireMessage($html);
    $apres = reservation($numero);
    $erreurs = [];

    if ($remboursement !== null) {
        if ($type !== 'succes') {
            $erreurs[] = 'attendu : accepté, obtenu : ' . ($type === null ? 'aucun message' : "« $texte »");
        }
        if ($apres === false || $apres['statut'] !== 'annulee') {
            $erreurs[] = "statut attendu : annulee, obtenu : " . ($apres === false ? 'aucune ligne' : $apres['statut']);
        } else {
            if ((int) $apres['remboursement'] !== $remboursement) {
                $erreurs[] = "remboursement attendu : $remboursement, obtenu : {$apres['remboursement']}";
            }
            if ($apres['date_annulation'] !== $jour) {
                $erreurs[] = "date_annulation attendue : $jour, obtenue : " . var_export($apres['date_annulation'], true);
            }
            if ((int) $apres['montant'] !== (int) $avant['montant']) {
                $erreurs[] = "le montant d'origine doit rester enregistré";
            }
        }
    } else {
        if ($type !== 'erreur' || !str_starts_with($texte, 'R8')) {
            $erreurs[] = 'attendu : refus R8, obtenu : ' . ($type === null ? 'aucun message' : "« $texte »");
        }
        if ($apres !== $avant) {
            $erreurs[] = 'un refus ne doit rien modifier';
        }
    }

    rapporter($id, $libelle, $erreurs);
}

echo "\n$reussis cas réussis, $echecs en échec (sur " . (count($prix) + count($annulations)) . ").\n";
exit($echecs > 0 ? 1 : 0);
