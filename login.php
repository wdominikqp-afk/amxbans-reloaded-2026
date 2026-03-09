<?php
session_start();

if (!empty($_SESSION["loggedin"])) {
    header("Location:index.php");
    exit;
}

require_once("include/config.inc.php");
require_once("include/functions.inc.php");

$max_trys = 3;  // Max tries before user is blocked
$max_trys_block = 10;  // Minutes to block login after max tries wrong logins

// Connect to the database using PDO
try {
    $pdo = new PDO("mysql:host=" . $config->db_host . ";dbname=" . $config->db_db, $config->db_user, $config->db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

if (isset($_POST["action"])) {
    $uname = htmlspecialchars(strip_tags(trim($_POST["user"] ?? '')), ENT_QUOTES, 'UTF-8');
    $upass = trim($_POST["pass"] ?? '');

    if (!$uname || !$upass) {
        $_SESSION["loginfailed"] = ($_SESSION["loginfailed"] ?? 0) + 1;
        $msg = "_LOGINFAILED";
    } else {
        // Check if the username exists
        $stmt = $pdo->prepare("SELECT id, password, try, last_action, level, email FROM `" . $config->db_prefix . "_webadmins` WHERE username = :uname LIMIT 1");
        $stmt->execute(['uname' => $uname]);

        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $try = $user['try'];
            $last_action = $user['last_action'];

            // Check if the account is blocked
            if ($try >= $max_trys && (time() < ($last_action + $max_trys_block * 60))) {
                $msg = "_LOGINBLOCKED";
                $block_left = $last_action + ($max_trys_block * 60) - time();
                $loginblocked = true;
            } else {
                // Check password
                if (password_verify($upass, $user['password'])) {
                    $_SESSION["loginfailed"] = 0;

                    // Rehash password if algorithm has changed
                    if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                        $newHash = password_hash($upass, PASSWORD_DEFAULT);
                        $rehashStmt = $pdo->prepare("UPDATE `" . $config->db_prefix . "_webadmins` SET `password` = :pass WHERE `id` = :id");
                        $rehashStmt->execute(['pass' => $newHash, 'id' => $user['id']]);
                    }

                    // Set remember me cookie if selected
                    if (isset($_POST["remember"]) && $_POST["remember"] === "yes") {
                        setcookie($config->cookie, session_id() . ":" . $_SESSION["lang"], [
                            'expires' => time() + (60 * 60 * 24 * 7),
                            'path' => '/',
                            'domain' => $_SERVER["HTTP_HOST"],
                            'secure' => !empty($_SERVER['HTTPS']),
                            'httponly' => true,
                            'samesite' => 'Lax'
                        ]);
                    }

                    // Initialize session variables
                    $_SESSION["uid"] = $user['id'];
                    $_SESSION["uname"] = $uname;
                    $_SESSION["email"] = $user['email'];
                    $_SESSION["level"] = $user['level'];
                    $_SESSION["sid"] = session_id();
                    $_SESSION["loggedin"] = "true";

                    // Fetch permissions for the user level
                    $stmt = $pdo->prepare("SELECT * FROM `" . $config->db_prefix . "_levels` WHERE level = :level LIMIT 1");
                    $stmt->execute(['level' => $user['level']]);
                    $permissions = $stmt->fetch(PDO::FETCH_ASSOC);

                    // Assign permissions to session
                    foreach ($permissions as $perm => $value) {
                        $_SESSION[$perm] = $value;
                    }

                    // Update login details in the database
                    $stmt = $pdo->prepare("UPDATE `" . $config->db_prefix . "_webadmins` SET `logcode` = :sid, `last_action` = UNIX_TIMESTAMP(), `try` = 0 WHERE `id` = :id");
                    $stmt->execute(['sid' => session_id(), 'id' => $_SESSION["uid"]]);

                    header("Location:index.php");
                    exit;
                } else {
                    $_SESSION["loginfailed"] = ($_SESSION["loginfailed"] ?? 0) + 1;
                    $try++;

                    // Log failed login
                    require_once("include/logfunc.inc.php");
                    log_to_db("Login failed", ($try == $max_trys) ? "login blocked (" . $max_trys_block . " minutes)" : "login failed (try: " . $try . "/" . $max_trys . ")");

                    $msg = "_LOGINFAILEDPW";
                    $loginfailed = true;

                    // Update the number of failed attempts and possibly block
                    if ($try < $max_trys) {
                        $stmt = $pdo->prepare("UPDATE `" . $config->db_prefix . "_webadmins` SET `try` = :try, `logcode` = NULL WHERE username = :uname LIMIT 1");
                    } else {
                        $stmt = $pdo->prepare("UPDATE `" . $config->db_prefix . "_webadmins` SET `try` = :try, `logcode` = NULL, `last_action` = UNIX_TIMESTAMP() WHERE username = :uname LIMIT 1");
                        $msg = "_LOGINBLOCKED";
                        $block_left = $max_trys_block * 60;
                        $loginblocked = true;
                    }
                    $stmt->execute(['try' => $try, 'uname' => $uname]);
                }
            }
        } else {
            $_SESSION["loginfailed"] = ($_SESSION["loginfailed"] ?? 0) + 1;
            $msg = "_LOGINFAILED";
        }
    }
}

require_once("include/menu.inc.php");

// Template parsing
$title = "_TITLELOGIN";
$section = "login";

$smarty = new dynamicPage;
// Template dir already set in dynamicPage constructor with fallback
$smarty->assign("meta", "");
$smarty->assign("title", $title);
$smarty->assign("section", $section);
$smarty->assign("banner", $config->banner);
$smarty->assign("banner_url", $config->banner_url);
$smarty->assign("version_web", $config->v_web);
$smarty->assign("dir", $config->document_root);
$smarty->assign("this", $_SERVER['PHP_SELF']);
$smarty->assign("menu", $menu);
$smarty->assign("msg", $msg ?? "");

if (!empty($loginblocked)) {
    $smarty->assign("block_left", $block_left ?? 0);
} else if (!empty($loginfailed)) {
    $smarty->assign("try", $try ?? 0);
}

if (file_exists("templates/" . $config->design . "/main_header.tpl")) {
    $smarty->assign("design", $config->design);
}

$smarty->display('main_header.tpl');
$smarty->display('login.tpl');
$smarty->display('main_footer.tpl');
?>