<?php
/**
 * Shared single-use token helper for email verification and password resets
 * (gr_user_tokens). The raw token only ever exists in the emailed link -
 * what's stored is its SHA-256 hash, so a DB leak alone can't be used to
 * verify an email or reset a password.
 */

const GR_TOKEN_TTL_SECONDS = [
    'verify_email' => 60 * 60 * 24,  // 24 hours
    'reset_password' => 60 * 60,     // 1 hour
];

/**
 * Creates a token for the given user/purpose and returns the raw (unhashed)
 * token to embed in the email link.
 */
function gr_create_user_token(int $userId, string $purpose): string
{
    $rawToken = bin2hex(random_bytes(32));
    $expiresAt = (new DateTime('now', new DateTimeZone('UTC')))
        ->modify('+' . GR_TOKEN_TTL_SECONDS[$purpose] . ' seconds');

    $stmt = gr_db()->prepare(
        'INSERT INTO gr_user_tokens (user_id, purpose, token_hash, expires_at)
         VALUES (:user_id, :purpose, :token_hash, :expires_at)',
    );
    $stmt->execute([
        'user_id' => $userId,
        'purpose' => $purpose,
        'token_hash' => hash('sha256', $rawToken),
        'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
    ]);

    return $rawToken;
}

/**
 * Validates and consumes a raw token: must exist, match the purpose, be
 * unused, and not be expired. Marks it used on success so it can't be
 * replayed. Returns the associated user_id, or null if invalid.
 */
function gr_consume_user_token(string $rawToken, string $purpose): ?int
{
    $db = gr_db();
    $stmt = $db->prepare(
        'SELECT id, user_id FROM gr_user_tokens
         WHERE token_hash = :token_hash AND purpose = :purpose
           AND used_at IS NULL AND expires_at >= UTC_TIMESTAMP()',
    );
    $stmt->execute(['token_hash' => hash('sha256', $rawToken), 'purpose' => $purpose]);
    $token = $stmt->fetch();

    if (!$token) {
        return null;
    }

    $db->prepare('UPDATE gr_user_tokens SET used_at = UTC_TIMESTAMP() WHERE id = :id')
        ->execute(['id' => $token['id']]);

    return (int) $token['user_id'];
}
