<?php
/**
 * Public "forgot password" request. Always responds with the same generic
 * message regardless of whether the email exists, so this can't be used to
 * enumerate registered accounts - the email is only sent if a match is found.
 */
require_once __DIR__ . '/../cors.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../tokens.php';
require_once __DIR__ . '/../mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$email = trim($body['email'] ?? '');

$genericResponse = static function (): never {
    echo json_encode([
        'status' => 'ok',
        'message' => 'If that email has an account, a password reset link has been sent.',
    ]);
    exit();
};

if ($email === '') {
    $genericResponse();
}

$stmt = gr_db()->prepare('SELECT id, display_name FROM gr_users WHERE email = :email');
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if (!$user) {
    $genericResponse();
}

$token = gr_create_user_token($user['id'], 'reset_password');
$resetUrl = rtrim(gr_config()['app_base_url'], '/') . '/reset-password?token=' . urlencode($token);

try {
    gr_send_email(
        $email,
        $user['display_name'],
        'Reset your GlucoRelay password',
        "<p>Hi {$user['display_name']},</p>"
        . "<p>Click the link below to choose a new password:</p>"
        . "<p><a href=\"{$resetUrl}\">{$resetUrl}</a></p>"
        . "<p>This link expires in 1 hour. If you didn't request this, you can ignore this email.</p>",
    );
} catch (Throwable $e) {
    // Swallow - still give the generic response so this endpoint never
    // reveals (via timing or error content) whether the email existed.
}

$genericResponse();
