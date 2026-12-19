<?php
require_once __DIR__ . '/../cors.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../jwt.php';

$claims = gr_require_jwt();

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
