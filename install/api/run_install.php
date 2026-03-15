<?php
/**
 * AMXBans 2026 Premium — API: Execute Installation
 * 
 * Creates all tables, inserts default data, creates Head Admin,
 * writes config file, and creates install.lock.
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Block if already installed
if (file_exists(dirname(__DIR__, 2) . '/install.lock')) {
    http_response_code(403);
    $isEn = (isset($_GET['lang']) && $_GET['lang'] === 'en');
    $msg = $isEn ? 'System is already installed.' : 'System jest już zainstalowany.';
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed / Metoda niedozwolona.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input data / Nieprawidłowe dane wejściowe.']);
    exit;
}

$lang = trim((string) ($input['lang'] ?? 'pl'));
$isEn = ($lang === 'en');

// ─── Validate all fields ───
$dbHost = trim((string) ($input['db_host'] ?? ''));
$dbName = trim((string) ($input['db_name'] ?? ''));
$dbUser = trim((string) ($input['db_user'] ?? ''));
$dbPass = (string) ($input['db_pass'] ?? '');
$dbPrefix = preg_replace('/[^a-zA-Z0-9_]/', '', trim((string) ($input['db_prefix'] ?? 'amx')));

$adminLogin = trim((string) ($input['admin_login'] ?? ''));
$adminPass = (string) ($input['admin_pass'] ?? '');
$adminSteam = trim((string) ($input['admin_steam'] ?? ''));
$adminEmail = trim((string) ($input['admin_email'] ?? ''));

// Server-side validation (never trust frontend)
$errors = [];
if (empty($dbHost))
    $errors[] = $isEn ? 'Database host is required.' : 'Host bazy danych jest wymagany.';
if (empty($dbName))
    $errors[] = $isEn ? 'Database name is required.' : 'Nazwa bazy danych jest wymagana.';
if (empty($dbUser))
    $errors[] = $isEn ? 'Database user is required.' : 'Użytkownik bazy danych jest wymagany.';
if (empty($dbPrefix))
    $errors[] = $isEn ? 'Table prefix is required.' : 'Prefix tabel jest wymagany.';

if (empty($adminLogin) || strlen($adminLogin) < 3)
    $errors[] = $isEn ? 'Admin login must have min. 3 chars.' : 'Login admina musi mieć min. 3 znaki.';
if (strlen($adminPass) < 8)
    $errors[] = $isEn ? 'Admin password must have min. 8 chars.' : 'Hasło admina musi mieć min. 8 znaków.';
if (!preg_match('/^STEAM_[0-5]:[01]:\d{1,10}$/', $adminSteam))
    $errors[] = $isEn ? 'Invalid SteamID format.' : 'Nieprawidłowy format SteamID (oczekiwano STEAM_X:Y:Z).';
if (!empty($adminEmail) && !filter_var($adminEmail, FILTER_VALIDATE_EMAIL))
    $errors[] = $isEn ? 'Invalid e-mail format.' : 'Nieprawidłowy format e-mail.';

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// ─── Connect to database ───
try {
    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    $msg = $isEn ? 'Failed to connect to the database.' : 'Nie udało się połączyć z bazą danych.';
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// ─── Create tables ───
try {
    // Load table definitions
    $table_create = [];
    $dbprefix = $dbPrefix; // variable name expected by tables.inc
    $_SESSION["dbprefix"] = $dbPrefix;
    include dirname(__DIR__) . '/tables.inc';

    // DDL (CREATE TABLE) causes implicit COMMIT in MySQL — run outside transaction
    foreach ($table_create as $tableName => $structure) {
        $sql = "CREATE TABLE IF NOT EXISTS `{$tableName}` ({$structure}) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $pdo->exec($sql);
    }

    // Now start transaction for data inserts
    $pdo->beginTransaction();

    // ─── Insert default data (IGNORE for idempotent re-runs) ───

    // BBCode
    $pdo->exec("INSERT IGNORE INTO `{$dbPrefix}_bbcode` (`open_tag`, `close_tag`, `url`, `name`) VALUES
        ('[b]', '[/b]', 'bold.png', 'bold'),
        ('[i]', '[/i]', 'italic.png', 'italic'),
        ('[u]', '[/u]', 'underline.png', 'underline'),
        ('[center]', '[/center]', 'center.png', 'center')");

    // Smilies
    $pdo->exec("INSERT IGNORE INTO `{$dbPrefix}_smilies` (`code`, `url`, `name`) VALUES
        (':D', 'big_smile.png', 'Big Grin'), ('8)', 'cool.png', 'Cool'),
        (':/', 'hmm.png', 'Hmm'), ('lol', 'lol.png', 'lol'),
        (':(', 'mad.png', 'Mad'), (':|', 'neutral.png', 'Neutral'),
        (':roll:', 'roll.png', 'RollEyes'), (':*(', 'sad.png', 'Sad'),
        (':)', 'smile.png', 'Smilie'), (':P', 'tongue.png', 'Tongue'),
        (';)', 'wink.png', 'Wink'), (':O', 'yikes.png', 'Yikes')");

    // User menu
    $pdo->exec("INSERT IGNORE INTO `{$dbPrefix}_usermenu` (`pos`, `activ`, `lang_key`, `url`, `lang_key2`, `url2`) VALUES
        (1, 1, '_HOME', 'index.php', '_HOME', 'index.php'),
        (2, 1, '_BANLIST', 'ban_list.php', '_BANLIST', 'ban_list.php'),
        (3, 1, '_ADMLIST', 'admin_list.php', '_ADMLIST', 'admin_list.php'),
        (4, 1, '_SEARCH', 'search.php', '_SEARCH', 'search.php'),
        (5, 1, '_SERVER', 'view.php', '_SERVER', 'view.php'),
        (6, 1, '_LOGIN', 'login.php', '_LOGOUT', 'logout.php')");

    // Web config (use 'premium' design by default)
    $pdo->exec("INSERT IGNORE INTO `{$dbPrefix}_webconfig` (`cookie`, `bans_per_page`, `design`, `banner`, `banner_url`, `default_lang`, `start_page`,
        `show_comment_count`, `show_demo_count`, `show_kick_count`, `demo_all`, `comment_all`, `use_capture`, `max_file_size`,
        `file_type`, `auto_prune`, `use_demo`, `use_comment`) VALUES
        ('amxbans2026', 50, 'red2026', 'amxbans.png', 'https://github.com/wdominikqp-afk', 'english', 'ban_list.php', 1, 1, 1, 0, 0, 1, 2, 'dem,zip,rar,jpg,gif,png', 0, 1, 1)");

    // Head Admin level (full permissions)
    $pdo->exec("INSERT IGNORE INTO `{$dbPrefix}_levels` (`level`, `bans_add`, `bans_edit`, `bans_delete`, `bans_unban`, `bans_import`, `bans_export`,
        `amxadmins_view`, `amxadmins_edit`, `webadmins_view`, `webadmins_edit`, `websettings_view`, `websettings_edit`, `permissions_edit`, `prune_db`,
        `servers_edit`, `ip_view`) VALUES
        (1, 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes')");

    // Head Admin account
    $hashedPass = password_hash($adminPass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO `{$dbPrefix}_webadmins` (`username`, `password`, `level`, `email`) VALUES (:username, :password, 1, :email)");
    $stmt->execute([
        'username' => $adminLogin,
        'password' => $hashedPass,
        'email' => $adminEmail ?: null,
    ]);

    // Install log
    $stmt = $pdo->prepare("INSERT IGNORE INTO `{$dbPrefix}_logs` (`timestamp`, `ip`, `username`, `action`, `remarks`) VALUES (UNIX_TIMESTAMP(), :ip, :username, 'Install', 'AMXBans 2026 Premium installed')");
    $stmt->execute([
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        'username' => $adminLogin,
    ]);

    // iExport module
    $pdo->exec("INSERT IGNORE INTO `{$dbPrefix}_modulconfig` (`menuname`, `name`, `index`, `activ`) VALUES ('_MENUIMPORTEXPORT', 'iexport', '', 1)");

    // Demo ban (can be deleted from admin panel)
    $demoReason = $isEn ? '[DEMO] This ban is an example - you can delete it from the admin panel' : '[DEMO] Ten ban jest przykładowy — możesz go usunąć z panelu admina';
    $pdo->exec("INSERT IGNORE INTO `{$dbPrefix}_bans` (`player_id`, `player_ip`, `player_nick`, `admin_id`, `admin_ip`, `admin_nick`, `ban_type`, `ban_reason`, `ban_created`, `ban_length`, `server_name`, `server_ip`, `expired`, `ban_kicks`) VALUES
        ('STEAM_0:1:12345678', '192.168.1.100', 'Demo Player', 'STEAM_0:0:00000000', '127.0.0.1', 'AMXBans System', 'S', '{$demoReason}', UNIX_TIMESTAMP(), 60, 'Demo Server', '127.0.0.1:27015', 0, 0)");

    // Demo AMX admin entry (for the head admin)
    $stmt = $pdo->prepare("INSERT IGNORE INTO `{$dbPrefix}_amxadmins` (`username`, `password`, `access`, `flags`, `steamid`, `nickname`, `icq`, `aession`, `expired`, `days`, `created`) VALUES (:nick, '', 'abcdefghijklmnopqrstu', 'ce', :steam, :nick2, '', 0, 0, 0, UNIX_TIMESTAMP())");
    $stmt->execute([
        'nick' => $adminLogin,
        'steam' => $adminSteam,
        'nick2' => $adminLogin,
    ]);

    $pdo->commit();

    // ─── Write config file (must match format expected by sql.inc.php) ───
    $escapedHost = addslashes($dbHost);
    $escapedUser = addslashes($dbUser);
    $escapedPass = addslashes($dbPass);
    $escapedName = addslashes($dbName);
    $escapedPrefix = addslashes($dbPrefix);

    $configContent = "<?php\n\n";
    $configContent .= "// AMXBans 2026 Premium — Auto-generated config\n";
    $configContent .= "// Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $configContent .= "\$config->document_root = \"/\";\n";
    $configContent .= "\$config->path_root = getcwd();\n";
    $configContent .= "\$config->db_host = \"{$escapedHost}\";\n";
    $configContent .= "\$config->db_user = \"{$escapedUser}\";\n";
    $configContent .= "\$config->db_pass = \"{$escapedPass}\";\n";
    $configContent .= "\$config->db_db = \"{$escapedName}\";\n";
    $configContent .= "\$config->db_prefix = \"{$escapedPrefix}\";\n";
    $configContent .= "?>";

    $configPath = dirname(__DIR__, 2) . '/include/db.config.inc.php';
    if (file_put_contents($configPath, $configContent) === false) {
        // Non-fatal — we can still continue
        $configWarning = $isEn ? 'Failed to save config file. Create it manually.' : 'Nie udało się zapisać pliku konfiguracyjnego. Utwórz go ręcznie.';
    }

    // ─── Create install.lock ───
    file_put_contents(dirname(__DIR__, 2) . '/install.lock', date('Y-m-d H:i:s') . ' | ' . ($_SERVER['REMOTE_ADDR'] ?? 'CLI'));

    echo json_encode([
        'success' => true,
        'message' => $isEn ? 'AMXBans 2026 Premium has been successfully installed!' : 'AMXBans 2026 Premium został pomyślnie zainstalowany!',
        'warning' => $configWarning ?? null,
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    $msg = $isEn ? 'Error creating tables: ' : 'Błąd podczas tworzenia tabel: ';
    echo json_encode(['success' => false, 'message' => $msg . $e->getMessage()]);
}
