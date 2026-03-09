<?php

/*   

  AMXBans v6.0

  Copyright 2009, 2010 by SeToY & |PJ|ShOrTy

  This file is part of AMXBans.

    AMXBans is free software, but it's licensed under the
  Creative Commons - Attribution-NonCommercial-ShareAlike 2.0

    AMXBans is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.

    You should have received a copy of the cc-nC-SA along with AMXBans.  
  If not, see <http://creativecommons.org/licenses/by-nc-sa/2.0/>.

*/

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once("config.inc.php");
require_once("include/functions.inc.php");

function has_access(string $value): bool
{
  if (!empty($_SESSION["loggedin"])) {
    return ($_SESSION[$value] ?? '') === "yes";
  }
  return false;
}

if (isset($_COOKIE[$config->cookie]) && empty($_SESSION["loggedin"])) {
  $cook = explode(":", $_COOKIE[$config->cookie]);

  $sid = $cook[0] ?? '';
  if (empty($_SESSION["lang"]) && isset($cook[1])) {
    $_SESSION["lang"] = $cook[1];
  }
  $pdo = getPDO();

  if (strlen($sid) >= 16) {
    // Query webadmins table (not serverinfo) for cookie-based login
    $stmt = $pdo->prepare("SELECT * FROM `{$config->db_prefix}_webadmins` WHERE `logcode` = :sid LIMIT 1");
    $stmt->execute(['sid' => $sid]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
      $_SESSION["uid"] = $result['id'];
      $_SESSION["uname"] = $result['username'];
      $_SESSION["email"] = $result['email'];
      $_SESSION["level"] = $result['level'];
      $_SESSION["sid"] = session_id();
      $_SESSION["loggedin"] = true;

      // Fetch permissions using prepared statement
      $stmt2 = $pdo->prepare("SELECT * FROM `{$config->db_prefix}_levels` WHERE `level` = :level LIMIT 1");
      $stmt2->execute(['level' => $_SESSION["level"]]);
      $perms = $stmt2->fetch(PDO::FETCH_ASSOC);

      if ($perms) {
        foreach ($perms as $perm => $value) {
          $_SESSION[$perm] = $value;
        }
      }
    }
  }
}

if (isset($_COOKIE[$config->cookie]) && !empty($_SESSION["loggedin"])) {
  $pdo = getPDO();
  $stmt = $pdo->prepare("UPDATE `{$config->db_prefix}_webadmins` SET `last_action` = UNIX_TIMESTAMP() WHERE `id` = :uid");
  $stmt->execute(['uid' => $_SESSION["uid"]]);
}

?>