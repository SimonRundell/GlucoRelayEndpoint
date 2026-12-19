<?php
/**
 * Shared CORS handler. Included first by every endpoint.
 *
 * Reflects back the request Origin when it matches localhost on any port, so
 * Vite's dev server is accepted regardless of which port it lands on, with no
 * Vite proxy required. Also handles the OPTIONS preflight.
 */

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (preg_match('#^https?://localhost(:\d+)?$#', $origin) || preg_match('#^https?://127\.0\.0\.1(:\d+)?$#', $origin)) {
    header("Access-Control-Allow-Origin: $origin");
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
