<?php
/**
 * Summary statistics (average, min, max, time-in-range %) across all of the
 * signed-in user's devices - the dashboard's equivalent of api/mcp.php's
 * reading_stats tool, but JWT-scoped to the whole user rather than one device.
 */
require_once __DIR__ . '/../cors.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../jwt.php';
require_once __DIR__ . '/../stats.php';

$claims = gr_require_jwt();

// Cap covers the dashboard's longest preset (3 months, ~93 days) with headroom.
$hours = max(1, min((float) ($_GET['hours'] ?? 24), 24 * 95));
$rangeLow = (float) ($_GET['range_low'] ?? 4.0);
$rangeHigh = (float) ($_GET['range_high'] ?? 10.0);
$since = (new DateTime('now', new DateTimeZone('UTC')))->modify('-' . $hours . ' hours');

$stmt = gr_db()->prepare(
    'SELECT r.value, r.unit
     FROM gr_readings r
     JOIN gr_devices d ON d.id = r.device_id
     WHERE d.user_id = :user_id AND r.captured_at >= :since
     ORDER BY r.captured_at DESC',
);
$stmt->bindValue(':user_id', $claims['sub'], PDO::PARAM_INT);
$stmt->bindValue(':since', $since->format('Y-m-d H:i:s'));
$stmt->execute();

echo json_encode(gr_compute_reading_stats($stmt->fetchAll(), $rangeLow, $rangeHigh));
