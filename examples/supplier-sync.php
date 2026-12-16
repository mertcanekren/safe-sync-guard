<?php

declare(strict_types=1);

/*
 * Example: mirror a supplier's product list into a local MySQL table safely.
 * Adjust the DSN, table and API URL to your project.
 */

require __DIR__ . '/../src/SyncDecision.php';
require __DIR__ . '/../src/SyncGuard.php';

use SafeSyncGuard\SyncGuard;

$pdo = new PDO('mysql:host=localhost;dbname=shop;charset=utf8mb4', 'user', 'secret', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$response = json_decode((string) file_get_contents('https://supplier.example/api/stock'), true);
if (!is_array($response) || empty($response['success']) || !isset($response['items']) || !is_array($response['items'])) {
    error_log('supplier sync: invalid response, nothing changed');
    exit(1);
}

$incomingIds = array_column($response['items'], 'sku');
$declaredTotal = isset($response['total_count']) ? (int) $response['total_count'] : null;
$select = $pdo->prepare('SELECT sku FROM products WHERE source = :source');
$select->execute(['source' => 'supplier']);
$currentIds = $select->fetchAll(PDO::FETCH_COLUMN);

$decision = (new SyncGuard(10, 0.2, 0.5))->evaluate($currentIds, $incomingIds, $declaredTotal);

// Inserts and updates are always safe; only deletes are guarded.
// ... upsert $response['items'] here ...

if (!$decision->isSafe()) {
    error_log('supplier sync: deletes skipped. ' . implode(' ', $decision->reasons()));
    exit(0);
}

$pdo->beginTransaction();
$delete = $pdo->prepare('DELETE FROM products WHERE source = :source AND sku = :sku');
foreach ($decision->toDelete() as $sku) {
    $delete->execute(['source' => 'supplier', 'sku' => (string) $sku]);
}
$pdo->commit();
