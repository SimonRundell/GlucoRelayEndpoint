<?php
/**
 * One-off CLI script: brings an existing database (created before multi-user
 * support existed) up to the current db/schema.sql shape - adds gr_users.role
 * and gr_users.email_verified_at, creates gr_user_tokens, and promotes the
 * earliest-created user to admin if no admin exists yet.
 *
 * Checks information_schema before altering anything, so it's safe to re-run
 * and portable across MySQL and MariaDB (unlike `ADD COLUMN IF NOT EXISTS`,
 * which isn't supported on every MySQL version DreamHost might be running).
 * Run with: php db/migrate-multiuser.php
 */
require_once __DIR__ . '/../api/db.php';

$db = gr_db();
$dbName = gr_config()['db']['name'];

function gr_column_exists(PDO $db, string $dbName, string $table, string $column): bool
{
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table AND COLUMN_NAME = :column',
    );
    $stmt->execute(['db' => $dbName, 'table' => $table, 'column' => $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function gr_table_exists(PDO $db, string $dbName, string $table): bool
{
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table',
    );
    $stmt->execute(['db' => $dbName, 'table' => $table]);
    return (int) $stmt->fetchColumn() > 0;
}

if (!gr_column_exists($db, $dbName, 'gr_users', 'role')) {
    $db->exec("ALTER TABLE gr_users ADD COLUMN role ENUM('admin', 'user') NOT NULL DEFAULT 'user' AFTER display_name");
    echo "Added gr_users.role\n";
} else {
    echo "gr_users.role already exists, skipping\n";
}

if (!gr_column_exists($db, $dbName, 'gr_users', 'email_verified_at')) {
    $db->exec('ALTER TABLE gr_users ADD COLUMN email_verified_at DATETIME DEFAULT NULL AFTER role');
    echo "Added gr_users.email_verified_at\n";
} else {
    echo "gr_users.email_verified_at already exists, skipping\n";
}

if (!gr_table_exists($db, $dbName, 'gr_user_tokens')) {
    $db->exec(
        "CREATE TABLE gr_user_tokens (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            purpose ENUM('verify_email', 'reset_password') NOT NULL,
            token_hash CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_gr_user_tokens_hash (token_hash),
            KEY idx_gr_user_tokens_user_purpose (user_id, purpose),
            CONSTRAINT fk_gr_user_tokens_user_id FOREIGN KEY (user_id) REFERENCES gr_users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    );
    echo "Created gr_user_tokens\n";
} else {
    echo "gr_user_tokens already exists, skipping\n";
}

// Existing accounts predate email verification - treat them as already verified
// rather than locking out whoever is already using this install.
$verifiedCount = $db->exec("UPDATE gr_users SET email_verified_at = created_at WHERE email_verified_at IS NULL");
echo "Backfilled email_verified_at on {$verifiedCount} existing user(s)\n";

$adminCount = (int) $db->query("SELECT COUNT(*) FROM gr_users WHERE role = 'admin'")->fetchColumn();
if ($adminCount === 0) {
    $earliestUser = $db->query('SELECT id, email FROM gr_users ORDER BY id ASC LIMIT 1')->fetch();
    if ($earliestUser) {
        $db->prepare("UPDATE gr_users SET role = 'admin' WHERE id = :id")->execute(['id' => $earliestUser['id']]);
        echo "Promoted {$earliestUser['email']} (id={$earliestUser['id']}) to admin\n";
    }
} else {
    echo "{$adminCount} admin(s) already exist, skipping promotion\n";
}

echo "Done.\n";
