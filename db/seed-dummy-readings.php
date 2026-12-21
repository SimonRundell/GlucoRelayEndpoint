<?php
/**
 * One-off CLI script: generates several days of synthetic glucose readings for
 * the local dev device, so local testing/dashboard work never has to touch the
 * live DreamHost database. Wipes *all* existing rows in gr_readings first (not
 * just its own previous output) - this is local test data only, never point it
 * at a real database.
 * Run with: php db/seed-dummy-readings.php
 */
require_once __DIR__ . '/../api/db.php';
require_once __DIR__ . '/../api/trend.php';

const DAYS = 8;
const HOURS = DAYS * 24;
const INTERVAL_MINUTES = 5;
const SKIP_PROBABILITY = 0.05; // occasional missed notification, like real life

$db = gr_db();

$device = $db->query("SELECT id FROM gr_devices ORDER BY id LIMIT 1")->fetch();
if (!$device) {
    fwrite(STDERR, "No device found in gr_devices - create one first (e.g. via the Devices page).\n");
    exit(1);
}
$deviceId = $device['id'];

$db->exec("DELETE FROM gr_readings");

$steps = (HOURS * 60) / INTERVAL_MINUTES;
$start = new DateTime('now', new DateTimeZone('UTC'));
$start->modify('-' . HOURS . ' hours');

$insertStmt = $db->prepare(
    'INSERT INTO gr_readings (device_id, captured_at, value, unit, trend, source, client_reading_id)
     VALUES (:device_id, :captured_at, :value, :unit, :trend, :source, :client_reading_id)',
);

$value = 7.0; // mmol/L starting point
$previous = null;
$inserted = 0;

for ($i = 0; $i < $steps; $i++) {
    $capturedAt = (clone $start)->modify('+' . ($i * INTERVAL_MINUTES) . ' minutes');

    // Gentle circadian drift (higher after "meals" ~08:00/13:00/19:00) plus random walk noise.
    $hourOfDay = (int) $capturedAt->format('G');
    $mealBoost = in_array($hourOfDay, [8, 13, 19], true) ? 0.15 : 0.0;
    $value += $mealBoost + (mt_rand(-100, 100) / 100) * 0.3;
    $value = max(3.5, min(16.0, $value));
    $roundedValue = round($value, 1);

    if (mt_rand() / mt_getrandmax() < SKIP_PROBABILITY) {
        continue; // simulate a missed notification - leaves a gap for trend calc to handle
    }

    $unit = 'mmol/L';
    $trend = gr_calculate_trend($previous, $roundedValue, $unit, $capturedAt);

    $insertStmt->execute([
        'device_id' => $deviceId,
        'captured_at' => $capturedAt->format('Y-m-d H:i:s'),
        'value' => $roundedValue,
        'unit' => $unit,
        'trend' => $trend,
        'source' => 'notification_listener',
        'client_reading_id' => "dummy-{$i}",
    ]);
    $inserted++;

    $previous = ['value' => $roundedValue, 'unit' => $unit, 'captured_at' => $capturedAt->format('Y-m-d H:i:s')];
}

echo "Inserted {$inserted} dummy reading(s) for device_id={$deviceId}.\n";
