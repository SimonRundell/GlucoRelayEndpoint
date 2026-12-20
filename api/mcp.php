<?php
/**
 * Read-only MCP (Model Context Protocol) endpoint for GlucoRelay glucose data.
 *
 * Speaks MCP's Streamable HTTP transport: JSON-RPC 2.0 requests POSTed to this
 * single URL, with a synchronous JSON response per request (no SSE - this is a
 * fast read-only data server, not a long-running one, and Apache/mod_php isn't
 * a good fit for held-open streaming connections anyway).
 *
 * Auth reuses the exact same per-device Bearer API key the GlucoRelay Android
 * app uses to POST readings (api/glucose-readings.php), scoped the same way:
 * every tool call only ever sees the one device that key belongs to. There is
 * no write capability here at all - every tool only ever runs a SELECT.
 */
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/stats.php';

const GR_MCP_PROTOCOL_VERSION = '2025-06-18';

function gr_mcp_result($id, $result): never
{
    echo json_encode(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
    exit();
}

function gr_mcp_error($id, int $code, string $message): never
{
    echo json_encode(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]]);
    exit();
}

function gr_mcp_tool_definitions(): array
{
    return [
        [
            'name' => 'list_readings',
            'description' => "List this device's glucose readings within a time range, most recent first.",
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'limit' => ['type' => 'integer', 'description' => 'Max rows to return (default 100, max 1000)'],
                    'since' => [
                        'type' => 'string',
                        'description' => 'ISO-8601 UTC timestamp; only readings captured at or after this time (default: 24 hours ago)',
                    ],
                ],
                'additionalProperties' => false,
            ],
        ],
        [
            'name' => 'latest_reading',
            'description' => "Get this device's single most recent glucose reading.",
            'inputSchema' => ['type' => 'object', 'properties' => new stdClass(), 'additionalProperties' => false],
        ],
        [
            'name' => 'reading_stats',
            'description' => "Summary statistics (average, min, max, time-in-range %) for this device over a period.",
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'hours' => ['type' => 'number', 'description' => 'Lookback window in hours (default 24)'],
                    'range_low' => ['type' => 'number', 'description' => 'Lower bound of target range, same unit as readings (default 4.0)'],
                    'range_high' => ['type' => 'number', 'description' => 'Upper bound of target range, same unit as readings (default 10.0)'],
                ],
                'additionalProperties' => false,
            ],
        ],
    ];
}

function gr_mcp_tool_list_readings(int $deviceId, array $args): array
{
    $limit = max(1, min((int) ($args['limit'] ?? 100), 1000));
    $since = isset($args['since'])
        ? new DateTime($args['since'], new DateTimeZone('UTC'))
        : (new DateTime('now', new DateTimeZone('UTC')))->modify('-24 hours');

    $stmt = gr_db()->prepare(
        'SELECT captured_at, value, unit, trend FROM gr_readings
         WHERE device_id = :device_id AND captured_at >= :since
         ORDER BY captured_at DESC LIMIT :limit',
    );
    $stmt->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
    $stmt->bindValue(':since', $since->format('Y-m-d H:i:s'));
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return ['readings' => $stmt->fetchAll()];
}

function gr_mcp_tool_latest_reading(int $deviceId): array
{
    $stmt = gr_db()->prepare(
        'SELECT captured_at, value, unit, trend FROM gr_readings
         WHERE device_id = :device_id ORDER BY captured_at DESC LIMIT 1',
    );
    $stmt->execute(['device_id' => $deviceId]);

    return ['reading' => $stmt->fetch() ?: null];
}

function gr_mcp_tool_reading_stats(int $deviceId, array $args): array
{
    $hours = max(1, min((float) ($args['hours'] ?? 24), 24 * 30));
    $rangeLow = (float) ($args['range_low'] ?? 4.0);
    $rangeHigh = (float) ($args['range_high'] ?? 10.0);
    $since = (new DateTime('now', new DateTimeZone('UTC')))->modify('-' . $hours . ' hours');

    $stmt = gr_db()->prepare(
        'SELECT value, unit FROM gr_readings
         WHERE device_id = :device_id AND captured_at >= :since
         ORDER BY captured_at DESC',
    );
    $stmt->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
    $stmt->bindValue(':since', $since->format('Y-m-d H:i:s'));
    $stmt->execute();

    return gr_compute_reading_stats($stmt->fetchAll(), $rangeLow, $rangeHigh);
}

function gr_mcp_handle_tool_call($id, int $deviceId, array $params): never
{
    $toolName = $params['name'] ?? '';
    $arguments = $params['arguments'] ?? [];

    try {
        $data = match ($toolName) {
            'list_readings' => gr_mcp_tool_list_readings($deviceId, $arguments),
            'latest_reading' => gr_mcp_tool_latest_reading($deviceId),
            'reading_stats' => gr_mcp_tool_reading_stats($deviceId, $arguments),
            default => throw new InvalidArgumentException("Unknown tool: {$toolName}"),
        };
    } catch (Throwable $e) {
        // Covers unknown tool names and bad arguments alike (e.g. an unparseable
        // "since" date) - report as an MCP tool error, never a raw PHP fatal.
        gr_mcp_result($id, ['content' => [['type' => 'text', 'text' => $e->getMessage()]], 'isError' => true]);
    }

    gr_mcp_result($id, ['content' => [['type' => 'text', 'text' => json_encode($data)]], 'isError' => false]);
}

// --- Auth: same Bearer device API key as glucose-readings.php, same device scope. ---
$authHeader = gr_authorization_header() ?? '';
if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
    http_response_code(401);
    echo json_encode(['error' => 'Missing Authorization header']);
    exit();
}

$stmt = gr_db()->prepare('SELECT id FROM gr_devices WHERE api_key = :api_key');
$stmt->execute(['api_key' => $matches[1]]);
$device = $stmt->fetch();

if (!$device) {
    http_response_code(401);
    echo json_encode(['error' => 'Unknown API key']);
    exit();
}
$deviceId = (int) $device['id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed - POST only']);
    exit();
}

$request = json_decode(file_get_contents('php://input'), true);
if (!is_array($request) || ($request['jsonrpc'] ?? null) !== '2.0') {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON-RPC 2.0 request']);
    exit();
}

$id = $request['id'] ?? null;
$method = $request['method'] ?? '';
$params = $request['params'] ?? [];

switch ($method) {
    case 'initialize':
        gr_mcp_result($id, [
            'protocolVersion' => GR_MCP_PROTOCOL_VERSION,
            'capabilities' => ['tools' => new stdClass()],
            'serverInfo' => ['name' => 'glucorelay-mcp', 'version' => '1.0.0'],
        ]);
        break;

    case 'notifications/initialized':
    case 'notifications/cancelled':
        // Notifications carry no id and expect no response body.
        http_response_code(202);
        exit();

    case 'tools/list':
        gr_mcp_result($id, ['tools' => gr_mcp_tool_definitions()]);
        break;

    case 'tools/call':
        gr_mcp_handle_tool_call($id, $deviceId, $params);
        break;

    default:
        gr_mcp_error($id, -32601, "Method not found: {$method}");
}
