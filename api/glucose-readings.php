<?php
/**
 * Write endpoint the GlucoRelay Android app POSTs to - see its docs/DESIGN.md §7
 * for the payload contract. Auth is a per-device Bearer API key (not a user JWT),
 * generated from the Devices page and issued to exactly one GlucoRelay install.
 */
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/trend.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$authHeader = gr_authorization_header() ?? '';
if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
    http_response_code(401);
    echo json_encode(['error' => 'Missing Authorization header']);
    exit();
}
$apiKey = $matches[1];

$stmt = gr_db()->prepare('SELECT id FROM gr_devices WHERE api_key = :api_key');
$stmt->execute(['api_key' => $apiKey]);
$device = $stmt->fetch();

if (!$device) {
    http_response_code(401);
    echo json_encode(['error' => 'Unknown API key']);
    exit();
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];

$deviceUuid = trim($body['device_id'] ?? '');
$capturedAtRaw = $body['captured_at'] ?? '';
$value = $body['value'] ?? null;
$unit = trim($body['unit'] ?? '');
$source = trim($body['source'] ?? 'notification_listener');
$clientReadingId = trim($body['client_reading_id'] ?? '');

if ($deviceUuid === '' || $capturedAtRaw === '' || $value === null || $unit === '' || $clientReadingId === '') {
    http_response_code(400);
    echo json_encode(['error' => 'device_id, captured_at, value, unit and client_reading_id are required']);
    exit();
}

try {
    $capturedAt = new DateTime($capturedAtRaw, new DateTimeZone('UTC'));
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => 'captured_at is not a valid date']);
    exit();
}

$db = gr_db();

$previousStmt = $db->prepare(
    'SELECT value, unit, captured_at FROM gr_readings
     WHERE device_id = :device_id AND captured_at < :captured_at
     ORDER BY captured_at DESC LIMIT 1',
);
$previousStmt->execute([
    'device_id' => $device['id'],
    'captured_at' => $capturedAt->format('Y-m-d H:i:s'),
]);
$previous = $previousStmt->fetch() ?: null;
$trend = gr_calculate_trend($previous, (float) $value, $unit, $capturedAt);

$stmt = $db->prepare(
    'INSERT INTO gr_readings (device_id, captured_at, value, unit, trend, source, client_reading_id)
     VALUES (:device_id, :captured_at, :value, :unit, :trend, :source, :client_reading_id)
     ON DUPLICATE KEY UPDATE
        captured_at = VALUES(captured_at),
        value = VALUES(value),
        unit = VALUES(unit),
        trend = VALUES(trend)',
);
$stmt->execute([
    'device_id' => $device['id'],
    'captured_at' => $capturedAt->format('Y-m-d H:i:s'),
    'value' => $value,
    'unit' => $unit,
    'trend' => $trend,
    'source' => $source,
    'client_reading_id' => $clientReadingId,
]);

// Upsert the app-generated device uuid rather than rejecting a mismatch - a
// reinstalled GlucoRelay app gets a new uuid, and this key still belongs to the
// same physical device, so just track whatever uuid last authenticated with it.
$stmt = $db->prepare('UPDATE gr_devices SET device_uuid = :device_uuid, last_seen_at = NOW() WHERE id = :id');
$stmt->execute(['device_uuid' => $deviceUuid, 'id' => $device['id']]);

http_response_code(201);
echo json_encode(['status' => 'ok']);
