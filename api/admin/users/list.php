<?php
/** Admin-only: list every user account. */
require_once __DIR__ . '/../../cors.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../jwt.php';

gr_require_admin();

$users = gr_db()->query(
    'SELECT id, email, display_name, role, email_verified_at, created_at FROM gr_users ORDER BY id ASC',
)->fetchAll();

echo json_encode(['users' => $users]);
