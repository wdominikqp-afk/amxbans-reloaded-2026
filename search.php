<?php
session_start();
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
require_once("include/config.inc.php");
require_once("include/access.inc.php");
require_once("include/menu.inc.php");
require_once("include/steam.inc.php");
require_once("include/sql.inc.php");
require_once("include/logfunc.inc.php");
require_once("include/functions.inc.php");

// Template generieren
$title = "_TITLESEARCH";
$smarty = new dynamicPage;
// Template dir already set in dynamicPage constructor with fallback

//get all admins ever
//$admins=sql_get_search_amxadmins();
sql_get_search_amxadmins($amxadmins, $admins);

//get all servers ever
$servers = sql_get_search_servers();
//get all reasons ever
//removed in 6.0beta4, made problems with big dbs
//$reasons=sql_get_search_reasons();

$msg = "";

if ((isset($_POST['nick'])) || (isset($_POST['steamid'])) || (isset($_POST['ip'])) || (isset($_POST['reason'])) || (isset($_POST['date'])) || (isset($_POST['timesbanned'])) || (isset($_POST['admin'])) || (isset($_POST['server']))) {

  $search_params = [];
  if (isset($_POST["nick"])) {
    $nick = trim($_POST["nick"]);
    if (validate_value($nick, "name", $msg, 2, 31, "USERNAME")) {
      $search_query = "`player_nick` LIKE :search";
      $search_params['search'] = '%' . $nick . '%';
    }
  }

  if (isset($_POST["steamid"])) {
    $steamid = trim($_POST["steamid"]);
    if (validate_value($steamid, "name", $msg, 2, 35, "STEAM")) { //validate only for length
      $search_query = "`player_id` LIKE :search";
      $search_params['search'] = '%' . $steamid . '%';
    } 
  }

  if (isset($_POST["ip"])) {
    $ip = trim($_POST["ip"]);
    if (validate_value($ip, "name", $msg, 2, 15, "IP")) { //validate only for length
      $search_query = "`player_ip` LIKE :search";
      $search_params['search'] = '%' . $ip . '%';
    } 
  }
  if (isset($_POST["reason"])) {
    $reason = trim($_POST["reason"]);
    if (validate_value($reason, "name", $msg, 2, 15, "REASON")) { //validate only for length
      $search_query = "`ban_reason` LIKE :search";
      $search_params['search'] = '%' . $reason . '%';
    } 
  }

  if (isset($_POST["date"]) && $_POST["date"] <> "") {
    $date = substr_replace($_POST['date'], '', 2, 1);
    $date = substr_replace($date, '', 4, 1);
    $search_query = "FROM_UNIXTIME(ban_created,'%d%m%Y') LIKE :search";
    $search_params['search'] = $date;
  }

  if (isset($_POST["admin"]) && $_POST["admin"] <> "") {
    $search_query = "`admin_id` = :search";
    $search_params['search'] = $_POST["admin"];
  }

  if (isset($_POST["server"]) && $_POST["server"] <> "") {
    if ($_POST["server"] == "website") {
      $search_query = "`server_name` = :search";
      $search_params['search'] = $_POST["server"];
    } else {
      $search_query = "`server_ip` = :search";
      $search_params['search'] = $_POST["server"];
    }
  }
  $count_aktiv = 0;
  $count_exp = 0;
  $ban_list_aktiv = [];
  $ban_list_exp = [];
  if (!empty($search_query)) {
    $ban_list_aktiv = sql_get_search_bans($search_query, $search_params, true, $count_aktiv);
    $ban_list_exp = sql_get_search_bans($search_query, $search_params, false, $count_exp);
    $count_aktiv = count($ban_list_aktiv);
    $count_exp = count($ban_list_exp);
  }

  if (isset($_POST["timesbanned"]) && is_numeric($_POST["timesbanned"])) {
    $pdo = getPDO();
    $query = $pdo->prepare("SELECT b1.*, b2.bancount FROM " . $config->db_prefix . "_bans b1 INNER JOIN (SELECT player_id, COUNT(*) as bancount, MAX(bid) as max_bid FROM " . $config->db_prefix . "_bans GROUP BY player_id HAVING COUNT(*) >= :timesbanned) b2 ON b1.bid = b2.max_bid ORDER BY b1.ban_created DESC, b1.player_id");
    $query->execute([
      'timesbanned' => (int) $_POST['timesbanned']
    ]);

    while ($result = $query->fetch(PDO::FETCH_ASSOC)) {
      $steamcomid = '';
      if (!empty($result['player_id'])) {
        $steamid = html_safe($result['player_id']);
        $steamcomid = GetFriendId($steamid);
      }
      //search for a activ ban and make it as ref
      $query2 = $pdo->prepare("SELECT * FROM {$config->db_prefix}_bans WHERE (`player_id` = :player_id AND `ban_type` = 'S') OR (`player_ip` = :player_ip AND `ban_type` = 'SI') AND `expired`=0 ORDER BY ban_created DESC LIMIT 1");
      $query2->execute([
        'player_id' => $result['player_id'],
        'player_ip' => $result['player_ip']
      ]);
      if ($query2->rowCount()) {
        $result2 = $query2->fetch(PDO::FETCH_ASSOC);
        $result2['bancount'] = $result['bancount'];
        $result = $result2;
      }
      //make array
      $ban_row = [
        "bid" => $result['bid'],
        "player_ip" => $result['player_ip'],
        "player_id" => $result['player_id'],
        "player_comid" => $steamcomid,
        "player_nick" => html_safe($result['player_nick']),
        "admin_ip" => $result['admin_ip'],
        "admin_id" => $result['admin_id'],
        "admin_nick" => html_safe($result['admin_nick']),
        "ban_type" => $result['ban_type'],
        "ban_reason" => html_safe($result['ban_reason']),
        "ban_created" => $result['ban_created'],
        "ban_length" => $result['ban_length'],
        "ban_end" => ($result['ban_created'] + ($result['ban_length'] * 60)),
        "server_ip" => $result['server_ip'],
        "server_name" => html_safe($result['server_name']),
        "bancount" => $result['bancount']
      ];

      $count++;
      if ($result['expired'] == 0) {
        $ban_list_aktiv[] = $ban_row;
        $count_aktiv++;
      } else {
        $ban_list_exp[] = $ban_row;
        $count_exp++;
      }
    }

  }
  //echo "DEBUG: ".$count_aktiv."/".$count_exp.":".$search_query;
  $smarty->assign("ban_list_aktiv", $ban_list_aktiv);
  $smarty->assign("ban_list_aktiv_count", $count_aktiv);
  $smarty->assign("ban_list_exp", $ban_list_exp);
  $smarty->assign("ban_list_exp_count", $count_exp);
  $smarty->assign("search_done", 1);
}

$smarty->assign("amxadmins", $amxadmins);
$smarty->assign("admins", $admins);
$smarty->assign("servers", $servers);
//$smarty->assign("reasons",$reasons);
$smarty->assign("meta", "");
$smarty->assign("title", $title);
$smarty->assign("version_web", $config->v_web);
// amxbans.css available in design? if not, take default one.
if (file_exists("templates/" . $config->design . "/main_header.tpl")) {
  $smarty->assign("design", $config->design);
}
$smarty->assign("dir", $config->document_root);
$smarty->assign("this", $_SERVER['PHP_SELF']);
$smarty->assign("menu", $menu);
$smarty->assign("msg", $msg);
$smarty->assign("banner", $config->banner);
$smarty->assign("banner_url", $config->banner_url);

$smarty->display('main_header.tpl');
$smarty->display('search.tpl');
$smarty->display('main_footer.tpl');
?>