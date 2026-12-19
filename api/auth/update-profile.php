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
$email = trim($body['email'] ?? '');
$displayName = trim($body['display_name'] ?? '');

if ($email === '' || $displayName === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Email and name are required']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Email is not valid']);
    exit();
}

$db = gr_db();

// Uniqueness check excludes the current user's own row, since re-saving your own
// unchanged email must not look like a collision.
$stmt = $db->prepare('SELECT id FROM gr_users WHERE email = :email AND id != :id');
$stmt->execute(['email' => $email, 'id' => $claims['sub']]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'That email is already in use']);
    exit();
}

$stmt = $db->prepare('UPDATE gr_users SET email = :email, display_name = :display_name WHERE id = :id');
$stmt->execute(['email' => $email, 'display_name' => $displayName, 'id' => $claims['sub']]);

$stmt = $db->prepare('SELECT id, email, display_name FROM gr_users WHERE id = :id');
$stmt->execute(['id' => $claims['sub']]);
$user = $stmt->fetch();

// The existing JWT's claims (email, display_name) are now stale - issue a fresh
// one so the frontend can update localStorage/header without forcing a re-login.
echo json_encode(['token' => gr_issue_jwt($user)]);
