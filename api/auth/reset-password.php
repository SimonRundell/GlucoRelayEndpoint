<?php
/**
 * Consumes a reset_password token (from forgot-password.php, or an admin's
 * "send password reset" action) and sets a new password.
 */
require_once __DIR__ . '/../cors.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../tokens.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$token = trim($body['token'] ?? '');
$newPassword = $body['new_password'] ?? '';

if ($token === '' || $newPassword === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Token and new password are required']);
    exit();
}
if (strlen($newPassword) < 8) {
    http_response_code(400);
    echo json_encode(['error' => 'Password must be at least 8 characters']);
    exit();
}

$userId = gr_consume_user_token($token, 'reset_password');
if ($userId === null) {
    http_response_code(400);
    echo json_encode(['error' => 'This reset link is invalid or has expired']);
    exit();
}

gr_db()->prepare('UPDATE gr_users SET password_hash = :password_hash WHERE id = :id')
    ->execute(['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => $userId]);

echo json_encode(['status' => 'ok', 'message' => 'Password updated - you can now sign in.']);
