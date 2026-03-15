<?php
/**
 * AMXBans 2026 Premium — API: Test Database Connection
 * 
 * Returns JSON response. No sensitive data exposed.
 * Protected by install.lock check.
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Block if already installed
if (file_exists(dirname(__DIR__, 2) . '/install.lock')) {
    http_response_code(403);
    $isEn = (isset($_GET['lang']) && $_GET['lang'] === 'en');
    $msg = $isEn ? 'System is already installed. Access denied.' : 'System jest już zainstalowany. Dostęp zablokowany.';
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed / Metoda niedozwolona.']);
    exit;
}

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input data / Nieprawidłowe dane wejściowe.']);
    exit;
}

$lang = trim((string) ($input['lang'] ?? 'pl'));
$isEn = ($lang === 'en');

// Validate required fields
$required = ['db_host', 'db_name', 'db_user'];
foreach ($required as $field) {
    if (empty($input[$field]) && $field !== 'db_pass') {
        http_response_code(400);
        $msg = $isEn ? "Field '{$field}' is required." : "Pole '{$field}' jest wymagane.";
        echo json_encode(['success' => false, 'message' => $msg]);
        exit;
    }
}

$host = trim((string) ($input['db_host'] ?? 'localhost'));
$name = trim((string) ($input['db_name'] ?? ''));
$user = trim((string) ($input['db_user'] ?? ''));
$pass = (string) ($input['db_pass'] ?? '');

try {
    $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Quick privilege check
    $stmt = $pdo->query("SHOW GRANTS FOR CURRENT_USER()");
    $grants = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $hasCreate = false;
    $hasInsert = false;
    foreach ($grants as $grant) {
        if (stripos($grant, 'ALL PRIVILEGES') !== false) {
            $hasCreate = true;
            $hasInsert = true;
            break;
        }
        if (stripos($grant, 'CREATE') !== false)
            $hasCreate = true;
        if (stripos($grant, 'INSERT') !== false)
            $hasInsert = true;
    }

    $serverVersion = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);

    $msgOk = $isEn ? 'Successfully connected to database!' : 'Połączono pomyślnie z bazą danych!';
    echo json_encode([
        'success' => true,
        'message' => $msgOk,
        'details' => [
            'server_version' => $serverVersion,
            'has_create' => $hasCreate,
            'has_insert' => $hasInsert,
        ]
    ]);

} catch (PDOException $e) {
    // Never expose internal error details to the client
    $code = (int) $e->getCode();

    if ($isEn) {
        $message = match (true) {
            $code === 1045 => 'Access denied — invalid user or password.',
            $code === 1049 => "Database '{$name}' does not exist.",
            $code === 2002 => "Cannot connect to host '{$host}'.",
            default => 'Failed to connect to the database.',
        };
    } else {
        $message = match (true) {
            $code === 1045 => 'Odmowa dostępu — nieprawidłowy użytkownik lub hasło.',
            $code === 1049 => "Baza danych '{$name}' nie istnieje.",
            $code === 2002 => "Nie można połączyć się z hostem '{$host}'.",
            default => 'Nie udało się nawiązać połączenia z bazą danych.',
        };
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $message]);
}
