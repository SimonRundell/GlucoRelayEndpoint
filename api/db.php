<?php
/**
 * PDO connection, configured from api/.config.json (gitignored - see
 * api/.config.example.json for the template). Include after cors.php.
 *
 * @return PDO
 */
function gr_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $config = json_decode(file_get_contents(__DIR__ . '/.config.json'), true);
    $db = $config['db'];

    $dsn = "mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4";
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

/**
 * @return array The decoded contents of api/.config.json.
 */
function gr_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = json_decode(file_get_contents(__DIR__ . '/.config.json'), true);
    }
    return $config;
}

/**
 * Reads the raw Authorization header. $_SERVER['HTTP_AUTHORIZATION'] is backed
 * by the .htaccess rewrite rule (needed because Apache/mod_php doesn't pass this
 * header through by default); getallheaders() is a fallback for environments
 * where that rewrite isn't in effect (e.g. the .htaccess hasn't deployed yet).
 *
 * @return string|null The raw header value (including the "Bearer " prefix), or null.
 */
function gr_authorization_header(): ?string
{
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        return $_SERVER['HTTP_AUTHORIZATION'];
    }
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    foreach ($headers as $name => $value) {
        if (strcasecmp($name, 'Authorization') === 0) {
            return $value;
        }
    }
    return null;
}
