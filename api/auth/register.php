<?php
/**
 * Public self-registration. Creates an unverified account and emails a
 * verification link - the account can't log in (see login.php) until that
 * link is clicked (verify-email.php).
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
$password = $body['password'] ?? '';
$displayName = trim($body['display_name'] ?? '');

if ($email === '' || $password === '' || $displayName === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Email, password and display name are required']);
    exit();
}
if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(['error' => 'Password must be at least 8 characters']);
    exit();
}

$db = gr_db();

$stmt = $db->prepare('SELECT id FROM gr_users WHERE email = :email');
$stmt->execute(['email' => $email]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'An account with that email already exists']);
    exit();
}

$stmt = $db->prepare(
    'INSERT INTO gr_users (email, password_hash, display_name) VALUES (:email, :password_hash, :display_name)',
);
$stmt->execute([
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'display_name' => $displayName,
]);
$userId = (int) $db->lastInsertId();

$token = gr_create_user_token($userId, 'verify_email');
$verifyUrl = rtrim(gr_config()['app_base_url'], '/') . '/verify-email?token=' . urlencode($token);

try {
    gr_send_email(
        $email,
        $displayName,
        'Verify your GlucoRelay account',
        "<p>Hi {$displayName},</p>"
        . "<p>Click the link below to verify your email and activate your GlucoRelay account:</p>"
        . "<p><a href=\"{$verifyUrl}\">{$verifyUrl}</a></p>"
        . "<p>This link expires in 24 hours.</p>",
    );
} catch (Throwable $e) {
    // The account still exists - don't leave the user stuck with no way to verify.
    // A real "resend verification" endpoint would be the next step if this proves common.
    http_response_code(500);
    echo json_encode(['error' => 'Account created, but the verification email could not be sent. Contact the admin.']);
    exit();
}

http_response_code(201);
echo json_encode(['status' => 'ok', 'message' => 'Check your email to verify your account before signing in.']);
