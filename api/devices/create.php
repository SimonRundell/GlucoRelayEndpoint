<?php
require_once __DIR__ . '/../cors.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$claims = gr_require_jwt();

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$label = trim($body['label'] ?? '');

if ($label === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Label is required']);
    exit();
}

$apiKey = bin2hex(random_bytes(24));

$stmt = gr_db()->prepare(
    'INSERT INTO gr_devices (user_id, label, api_key) VALUES (:user_id, :label, :api_key)',
);
$stmt->execute(['user_id' => $claims['sub'], 'label' => $label, 'api_key' => $apiKey]);
$deviceId = gr_db()->lastInsertId();

$stmt = gr_db()->prepare(
    'SELECT id, label, api_key, device_uuid, created_at, last_seen_at FROM gr_devices WHERE id = :id',
);
$stmt->execute(['id' => $deviceId]);

http_response_code(201);
echo json_encode(['device' => $stmt->fetch()]);
