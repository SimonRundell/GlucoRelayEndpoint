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
$currentPassword = $body['current_password'] ?? '';
$newPassword = $body['new_password'] ?? '';

if ($currentPassword === '' || $newPassword === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Current and new password are required']);
    exit();
}
if (strlen($newPassword) < 8) {
    http_response_code(400);
    echo json_encode(['error' => 'New password must be at least 8 characters']);
    exit();
}

$db = gr_db();
$stmt = $db->prepare('SELECT password_hash FROM gr_users WHERE id = :id');
$stmt->execute(['id' => $claims['sub']]);
$user = $stmt->fetch();

if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Current password is incorrect']);
    exit();
}

$stmt = $db->prepare('UPDATE gr_users SET password_hash = :hash WHERE id = :id');
$stmt->execute(['hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => $claims['sub']]);

echo json_encode(['status' => 'ok']);
