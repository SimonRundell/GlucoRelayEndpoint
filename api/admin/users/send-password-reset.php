<?php
/**
 * Admin-only: send a password reset email to a specific user, without
 * needing their current password. Reuses the same token/email mechanism as
 * the self-service forgot-password.php flow.
 */
require_once __DIR__ . '/../../cors.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../jwt.php';
require_once __DIR__ . '/../../tokens.php';
require_once __DIR__ . '/../../mailer.php';

gr_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$userId = (int) ($body['user_id'] ?? 0);

if ($userId === 0) {
    http_response_code(400);
    echo json_encode(['error' => 'user_id is required']);
    exit();
}

$stmt = gr_db()->prepare('SELECT email, display_name FROM gr_users WHERE id = :id');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(['error' => 'User not found']);
    exit();
}

$token = gr_create_user_token($userId, 'reset_password');
$resetUrl = rtrim(gr_config()['app_base_url'], '/') . '/reset-password?token=' . urlencode($token);

try {
    gr_send_email(
        $user['email'],
        $user['display_name'],
        'Reset your GlucoRelay password',
        "<p>Hi {$user['display_name']},</p>"
        . "<p>An admin has requested a password reset for your GlucoRelay account. "
        . "Click the link below to choose a new password:</p>"
        . "<p><a href=\"{$resetUrl}\">{$resetUrl}</a></p>"
        . "<p>This link expires in 1 hour. If you weren't expecting this, contact your admin.</p>",
    );
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not send the reset email']);
    exit();
}

echo json_encode(['status' => 'ok', 'message' => "Reset email sent to {$user['email']}"]);
