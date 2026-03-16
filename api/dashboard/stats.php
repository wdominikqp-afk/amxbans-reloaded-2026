<?php
/**
 * AMXBans 2026 Premium — Dashboard Stats API
 * Returns JSON with ban stats, top admins, reason breakdown.
 * CSRF-protected.
 */
declare(strict_types=1);

require_once(dirname(__DIR__, 2) . '/include/config.inc.php');
require_once(dirname(__DIR__, 2) . '/include/access.inc.php');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// CSRF check for POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid CSRF token']);
        exit;
    }
}

try {
    $pdo = getPDO();
    $prefix = $config->db_prefix;

    // Bans this month
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM {$prefix}_bans WHERE ban_created >= UNIX_TIMESTAMP(DATE_FORMAT(NOW(), '%Y-%m-01'))");
    $stmt->execute();
    $bansThisMonth = (int) $stmt->fetchColumn();

    // Bans last month (for trend)
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM {$prefix}_bans WHERE ban_created >= UNIX_TIMESTAMP(DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH), '%Y-%m-01')) AND ban_created < UNIX_TIMESTAMP(DATE_FORMAT(NOW(), '%Y-%m-01'))");
    $stmt->execute();
    $bansLastMonth = (int) $stmt->fetchColumn();

    // Total active bans
    $stmt = $pdo->query("SELECT COUNT(*) FROM {$prefix}_bans WHERE expired = 0");
    $activeBans = (int) $stmt->fetchColumn();

    // Total expired
    $stmt = $pdo->query("SELECT COUNT(*) FROM {$prefix}_bans WHERE expired = 1");
    $expiredBans = (int) $stmt->fetchColumn();

    // Top 5 admins (by ban count this month)
    $stmt = $pdo->query("SELECT admin_nick, COUNT(*) as ban_count FROM {$prefix}_bans WHERE ban_created >= UNIX_TIMESTAMP(DATE_FORMAT(NOW(), '%Y-%m-01')) GROUP BY admin_nick ORDER BY ban_count DESC LIMIT 5");
    $topAdmins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Top 5 ban reasons
    $stmt = $pdo->query("SELECT ban_reason, COUNT(*) as count FROM {$prefix}_bans WHERE ban_reason IS NOT NULL AND ban_reason != '' GROUP BY ban_reason ORDER BY count DESC LIMIT 5");
    $topReasons = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Bans per day (last 14 days)
    $stmt = $pdo->query("SELECT DATE(FROM_UNIXTIME(ban_created)) as day, COUNT(*) as count FROM {$prefix}_bans WHERE ban_created >= UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 14 DAY)) GROUP BY day ORDER BY day ASC");
    $bansPerDay = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Server count
    $stmt = $pdo->query("SELECT COUNT(*) FROM {$prefix}_serverinfo");
    $serverCount = (int) $stmt->fetchColumn();

    echo json_encode([
        'bans_this_month' => $bansThisMonth,
        'bans_last_month' => $bansLastMonth,
        'active_bans' => $activeBans,
        'expired_bans' => $expiredBans,
        'top_admins' => $topAdmins,
        'top_reasons' => $topReasons,
        'bans_per_day' => $bansPerDay,
        'server_count' => $serverCount,
    ]);

} catch (PDOException $e) {
    error_log('Dashboard API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Błąd wewnętrzny serwera.']);
}
