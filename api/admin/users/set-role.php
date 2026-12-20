<?php
/**
 * Admin-only: promote/demote a user's role. Refuses to demote the last
 * remaining admin, so the system can never end up with zero admins.
 */
require_once __DIR__ . '/../../cors.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../jwt.php';

gr_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$body = json_decode(file_get_contents('php://input'), true) ?? [];
$userId = (int) ($body['user_id'] ?? 0);
$role = $body['role'] ?? '';

if ($userId === 0 || !in_array($role, ['admin', 'user'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'user_id and a valid role (admin or user) are required']);
    exit();
}

$db = gr_db();

$stmt = $db->prepare('SELECT role FROM gr_users WHERE id = :id');
$stmt->execute(['id' => $userId]);
$currentRole = $stmt->fetchColumn();

if ($currentRole === false) {
    http_response_code(404);
    echo json_encode(['error' => 'User not found']);
    exit();
}

if ($currentRole === 'admin' && $role === 'user') {
    $adminCount = (int) $db->query("SELECT COUNT(*) FROM gr_users WHERE role = 'admin'")->fetchColumn();
    if ($adminCount <= 1) {
        http_response_code(400);
        echo json_encode(['error' => 'Cannot demote the only remaining admin']);
        exit();
    }
}

$db->prepare('UPDATE gr_users SET role = :role WHERE id = :id')->execute(['role' => $role, 'id' => $userId]);

echo json_encode(['status' => 'ok']);
