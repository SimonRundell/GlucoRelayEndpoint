<?php
require_once __DIR__ . '/../cors.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../jwt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$email = trim($body['email'] ?? '');
$password = $body['password'] ?? '';

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Email and password are required']);
    exit();
}

$stmt = gr_db()->prepare(
    'SELECT id, email, password_hash, display_name, role, email_verified_at FROM gr_users WHERE email = :email',
);
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Incorrect email or password']);
    exit();
}

if ($user['email_verified_at'] === null) {
    http_response_code(403);
    echo json_encode(['error' => 'Please verify your email before signing in - check your inbox for the link.']);
    exit();
}

echo json_encode(['token' => gr_issue_jwt($user)]);
