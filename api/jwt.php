<?php
require_once __DIR__ . '/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

const GR_JWT_TTL_SECONDS = 60 * 60 * 24 * 30; // 30 days - personal single-user app, no refresh flow yet.

/**
 * @param array $user Row from gr_users (id, email, display_name, role).
 * @return string Signed JWT.
 */
function gr_issue_jwt(array $user): string
{
    $now = time();
    $payload = [
        'sub' => $user['id'],
        'email' => $user['email'],
        'display_name' => $user['display_name'],
        'role' => $user['role'],
        'iat' => $now,
        'exp' => $now + GR_JWT_TTL_SECONDS,
    ];
    return JWT::encode($payload, gr_config()['jwt_secret'], 'HS256');
}

/**
 * Reads and verifies the Bearer JWT from the Authorization header.
 *
 * @return array The decoded claims.
 * @throws Exception if missing/invalid - caller should catch and respond 401.
 */
function gr_require_jwt(): array
{
    $header = gr_authorization_header() ?? '';
    if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
        http_response_code(401);
        echo json_encode(['error' => 'Missing Authorization header']);
        exit();
    }

    try {
        $decoded = JWT::decode($matches[1], new Key(gr_config()['jwt_secret'], 'HS256'));
        return (array) $decoded;
    } catch (Exception $e) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or expired token']);
        exit();
    }
}

/**
 * Like gr_require_jwt(), but also requires the caller to be an admin - and
 * re-checks that against the database rather than trusting the JWT's role
 * claim, so a token issued before a demotion can't keep using admin endpoints
 * for up to GR_JWT_TTL_SECONDS afterwards.
 *
 * @return array The decoded claims (role reflects the live DB value).
 */
function gr_require_admin(): array
{
    $claims = gr_require_jwt();

    $stmt = gr_db()->prepare('SELECT role FROM gr_users WHERE id = :id');
    $stmt->execute(['id' => $claims['sub']]);
    $role = $stmt->fetchColumn();

    if ($role !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Admin access required']);
        exit();
    }

    $claims['role'] = $role;
    return $claims;
}
