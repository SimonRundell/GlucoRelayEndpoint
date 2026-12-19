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
$deviceId = (int) ($body['id'] ?? 0);

// Ownership check via the WHERE clause, not just the PK - never trust a bare id
// from the client without confirming it belongs to the authenticated user.
$stmt = gr_db()->prepare('DELETE FROM gr_devices WHERE id = :id AND user_id = :user_id');
$stmt->execute(['id' => $deviceId, 'user_id' => $claims['sub']]);

if ($stmt->rowCount() === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Device not found']);
    exit();
}

echo json_encode(['status' => 'deleted']);
