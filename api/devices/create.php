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

// Short enough to type on a watch: capitals and digits without the look-alikes
// 0/O and 1/I/L. The column's _ci collation means either case is accepted.
$alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

$stmt = gr_db()->prepare(
    'INSERT INTO gr_devices (user_id, label, api_key) VALUES (:user_id, :label, :api_key)',
);

// With keys this short a clash with an existing one is possible, so try again.
for ($attempt = 1; ; $attempt++) {
    $apiKey = '';
    for ($i = 0; $i < 5; $i++) {
        $apiKey .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }

    try {
        $stmt->execute(['user_id' => $claims['sub'], 'label' => $label, 'api_key' => $apiKey]);
        break;
    } catch (PDOException $e) {
        // 1062 = duplicate entry. Anything else is a real failure.
        if (($e->errorInfo[1] ?? null) !== 1062 || $attempt >= 5) {
            throw $e;
        }
    }
}
$deviceId = gr_db()->lastInsertId();

$stmt = gr_db()->prepare(
    'SELECT id, label, api_key, device_uuid, created_at, last_seen_at FROM gr_devices WHERE id = :id',
);
$stmt->execute(['id' => $deviceId]);

http_response_code(201);
echo json_encode(['device' => $stmt->fetch()]);
