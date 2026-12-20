<?php
/**
 * One-off CLI script: computes trend for every existing reading that doesn't
 * have one, using the same logic as api/glucose-readings.php's live writes
 * (see api/trend.php). Safe to re-run - it only touches rows where trend
 * is currently NULL.
 * Run with: php db/backfill-trend.php
 */
require_once __DIR__ . '/../api/db.php';
require_once __DIR__ . '/../api/trend.php';

$db = gr_db();

$readings = $db->query(
    'SELECT id, device_id, captured_at, value, unit, trend
     FROM gr_readings
     ORDER BY device_id ASC, captured_at ASC',
)->fetchAll();

$updateStmt = $db->prepare('UPDATE gr_readings SET trend = :trend WHERE id = :id');

$previousByDevice = [];
$updated = 0;
$skipped = 0;

foreach ($readings as $reading) {
    $deviceId = $reading['device_id'];
    $previous = $previousByDevice[$deviceId] ?? null;

    if ($reading['trend'] === null) {
        $capturedAt = new DateTime($reading['captured_at'], new DateTimeZone('UTC'));
        $trend = gr_calculate_trend($previous, (float) $reading['value'], $reading['unit'], $capturedAt);
        if ($trend !== null) {
            $updateStmt->execute(['trend' => $trend, 'id' => $reading['id']]);
            $updated++;
        } else {
            $skipped++;
        }
    }

    $previousByDevice[$deviceId] = [
        'value' => $reading['value'],
        'unit' => $reading['unit'],
        'captured_at' => $reading['captured_at'],
    ];
}

echo "Backfilled {$updated} reading(s); left {$skipped} as NULL (first-of-device or gap too large).\n";
