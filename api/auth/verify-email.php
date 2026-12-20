<?php
/**
 * Consumes a verify_email token (sent by register.php or re-sent by an admin)
 * and marks the account's email as verified so it can log in.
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

if ($token === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Token is required']);
    exit();
}

$userId = gr_consume_user_token($token, 'verify_email');
if ($userId === null) {
    http_response_code(400);
    echo json_encode(['error' => 'This verification link is invalid or has expired']);
    exit();
}

gr_db()->prepare('UPDATE gr_users SET email_verified_at = UTC_TIMESTAMP() WHERE id = :id')
    ->execute(['id' => $userId]);

echo json_encode(['status' => 'ok', 'message' => 'Email verified - you can now sign in.']);
