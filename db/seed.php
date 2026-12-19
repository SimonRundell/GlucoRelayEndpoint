<?php
/**
 * One-off CLI script: creates the single initial user account.
 * Run with: php db/seed.php
 *
 * Not part of any HTTP-reachable endpoint - there's no public signup yet
 * (by design, see README.md). Re-run after editing the constants below to
 * create a different account; it will fail with a duplicate-key error if the
 * email already exists rather than silently overwriting it.
 */
require_once __DIR__ . '/../api/db.php';

const SEED_EMAIL = 'simon@rundell.org.uk';
const SEED_DISPLAY_NAME = 'Simon';

$password = bin2hex(random_bytes(9)); // 18-char random password, shown once below.
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmt = gr_db()->prepare(
    'INSERT INTO gr_users (email, password_hash, display_name) VALUES (:email, :password_hash, :display_name)',
);
$stmt->execute([
    'email' => SEED_EMAIL,
    'password_hash' => $passwordHash,
    'display_name' => SEED_DISPLAY_NAME,
]);

echo "Created user " . SEED_EMAIL . "\n";
echo "Password: $password\n";
echo "(This is the only time the plaintext password is shown - there's no password-reset flow yet.)\n";
