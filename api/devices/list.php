<?php
require_once __DIR__ . '/../cors.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../jwt.php';

$claims = gr_require_jwt();

$stmt = gr_db()->prepare(
    'SELECT id, label, api_key, device_uuid, created_at, last_seen_at
     FROM gr_devices WHERE user_id = :user_id ORDER BY created_at DESC',
);
$stmt->execute(['user_id' => $claims['sub']]);

echo json_encode(['devices' => $stmt->fetchAll()]);
