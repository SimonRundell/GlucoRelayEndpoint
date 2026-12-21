<?php
/**
 * Chart/table data source for the dashboard. Three modes, chosen by which query
 * params are present:
 *  - `hours`: time-window mode for GlucoseChart. Longer windows are downsampled
 *    into averaged time buckets rather than sent as raw points - a 3-month
 *    window of 5-minute readings would be ~26,000 points, too much to transfer
 *    and unreadable as a trend line. Bucket size scales with the window so the
 *    chart stays to a few hundred points regardless of range.
 *  - `day` (YYYY-MM-DD, UTC): one calendar day of raw readings, for
 *    ReadingsTable's day-at-a-time paging - the table would otherwise grow
 *    unbounded as readings accumulate over weeks/months.
 *  - `limit` (default, unchanged): count-based raw listing, kept for backward
 *    compatibility - nothing in this app calls it any more.
 */
require_once __DIR__ . '/../cors.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../jwt.php';

$claims = gr_require_jwt();

/**
 * Buckets rows (ascending by captured_at) into fixed-size time windows, averaging
 * value within each bucket. Mirrors gr_compute_reading_stats' unit-consistency
 * rule: uses whichever unit the most recent reading is in, filtering out any
 * rows in a different unit, since stats/charts shouldn't mix mmol/L and mg/dL.
 */
function gr_bucket_readings(array $rows, int $bucketSeconds): array
{
    if (empty($rows)) {
        return [];
    }

    $unit = end($rows)['unit']; // $rows is ascending by captured_at, so the last row is most recent
    $buckets = [];
    foreach ($rows as $row) {
        if ($row['unit'] !== $unit) {
            continue;
        }
        $timestamp = strtotime($row['captured_at'] . ' UTC');
        $bucketStart = $timestamp - ($timestamp % $bucketSeconds);
        $buckets[$bucketStart]['sum'] = ($buckets[$bucketStart]['sum'] ?? 0) + (float) $row['value'];
        $buckets[$bucketStart]['count'] = ($buckets[$bucketStart]['count'] ?? 0) + 1;
    }

    ksort($buckets);
    $result = [];
    foreach ($buckets as $bucketStart => $bucket) {
        $result[] = [
            'captured_at' => gmdate('Y-m-d H:i:s', $bucketStart),
            'value' => round($bucket['sum'] / $bucket['count'], 2),
            'unit' => $unit,
            'trend' => null,
            'device_label' => null,
        ];
    }
    return $result;
}

if (isset($_GET['hours'])) {
    $hours = max(1, min((float) $_GET['hours'], 24 * 95));
    $since = (new DateTime('now', new DateTimeZone('UTC')))->modify('-' . $hours . ' hours');

    $stmt = gr_db()->prepare(
        'SELECT r.captured_at, r.value, r.unit, r.trend, d.label AS device_label
         FROM gr_readings r
         JOIN gr_devices d ON d.id = r.device_id
         WHERE d.user_id = :user_id AND r.captured_at >= :since
         ORDER BY r.captured_at ASC',
    );
    $stmt->bindValue(':user_id', $claims['sub'], PDO::PARAM_INT);
    $stmt->bindValue(':since', $since->format('Y-m-d H:i:s'));
    $stmt->execute();
    $rows = $stmt->fetchAll();

    // Thresholds match the dashboard's own 24h/7d/1 month/3 month presets.
    $bucketSeconds = match (true) {
        $hours <= 24 => 0,          // raw, no bucketing
        $hours <= 24 * 7 => 900,    // 15 min
        $hours <= 24 * 31 => 7200,  // 2 hours
        default => 21600,           // 6 hours
    };

    echo json_encode(['readings' => $bucketSeconds > 0 ? gr_bucket_readings($rows, $bucketSeconds) : $rows]);
    exit();
}

if (isset($_GET['day'])) {
    $day = DateTime::createFromFormat('!Y-m-d', $_GET['day'], new DateTimeZone('UTC'));
    if (!$day) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid day, expected YYYY-MM-DD']);
        exit();
    }
    $start = $day->format('Y-m-d H:i:s');
    $end = (clone $day)->modify('+1 day')->format('Y-m-d H:i:s');

    $stmt = gr_db()->prepare(
        'SELECT r.id, r.captured_at, r.value, r.unit, r.trend, r.source, d.label AS device_label
         FROM gr_readings r
         JOIN gr_devices d ON d.id = r.device_id
         WHERE d.user_id = :user_id AND r.captured_at >= :start AND r.captured_at < :end
         ORDER BY r.captured_at ASC',
    );
    $stmt->bindValue(':user_id', $claims['sub'], PDO::PARAM_INT);
    $stmt->bindValue(':start', $start);
    $stmt->bindValue(':end', $end);
    $stmt->execute();

    echo json_encode(['readings' => $stmt->fetchAll()]);
    exit();
}

$limit = (int) ($_GET['limit'] ?? 200);
$limit = max(1, min($limit, 2000));

// Most recent $limit rows across all of this user's devices, returned oldest-first
// (ascending by captured_at) since that's the order a time-series chart wants.
$stmt = gr_db()->prepare(
    'SELECT r.id, r.captured_at, r.value, r.unit, r.trend, r.source, d.label AS device_label
     FROM gr_readings r
     JOIN gr_devices d ON d.id = r.device_id
     WHERE d.user_id = :user_id
     ORDER BY r.captured_at DESC
     LIMIT :limit',
);
$stmt->bindValue(':user_id', $claims['sub'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();

$readings = array_reverse($stmt->fetchAll());

echo json_encode(['readings' => $readings]);
