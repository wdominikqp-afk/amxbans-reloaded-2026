<?php
session_start();

include("include/config.inc.php");

try {
    // Use existing PDO singleton
    $pdo = getPDO();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Unset the session cookie
if (isset($_COOKIE[$config->cookie])) {
    setcookie($config->cookie, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'],
        'secure' => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// Clear logcode from the database for the logged-in user
if (isset($_SESSION["uid"]) && $_SESSION['loggedin'] === true) {
    $stmt = $pdo->prepare("UPDATE `" . $config->db_prefix . "_webadmins` SET `logcode` = NULL WHERE `id` = :uid");
    $stmt->execute(['uid' => (int) $_SESSION["uid"]]);
}

// Preserve language preference BEFORE clearing session
$lang_temp = $_SESSION["lang"] ?? null;

// Clear all session variables
session_unset();

// Destroy the session
session_destroy();

// Start a new session to maintain the language preference
session_start();
if ($lang_temp) {
    $_SESSION["lang"] = $lang_temp;
}

// Redirect to the homepage
header("Location:index.php");
exit;
?>