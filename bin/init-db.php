<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

$pdo = Database::creer();

$nb = (int) $pdo->query('SELECT COUNT(*) FROM reservations')->fetchColumn();
echo "Base créée : " . Database::cheminParDefaut() . "\n";
echo "Réservations de démonstration : $nb\n";
