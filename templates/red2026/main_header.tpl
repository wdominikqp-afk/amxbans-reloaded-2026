{if !isset($ajaxlist)}
<!DOCTYPE html>
{assign var="lang" value=1|getlanguage}
{assign var="select_lang" value=$smarty.session.lang|default:''}
{assign var="default_lang" value=1|selectlang:"config"}
<html xmlns="http://www.w3.org/1999/xhtml" dir="ltr">
<head>

  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta http-equiv="pragma" content="no-cache" /> 
  <meta http-equiv="cache-control" content="no-cache" />
  
  <link rel="stylesheet" href="templates/{$design}/css/style_red2026.css?v={$smarty.now}" />
  <link rel="stylesheet" href="templates/{$design}/css/facebox.css" />
  <link rel="stylesheet" href="templates/{$design}/css/paginator.css?v={$smarty.now}" />

  <script src="templates/{$design}/js/jquery.js"></script>
  <script src="templates/{$design}/js/amxbans.js.php"></script>
  <!-- <script src="templates/{$design}/js/tooltip.js"></script> -->

  <script src="templates/{$design}/js/facebox.js"></script>
  <script src="templates/{$design}/js/facebox_ext.js"></script>
  <script src="include/layer.js"></script>
  <script src="include/steamprofile/steamprofile.js"></script>
  <script src="templates/{$design}/js/paginator3000.js"></script>

  <title>AMXBans 2026 Premium - {$title|lang}{if $title2} - {$title2|lang}{/if}</title>
</head>

<body id="top" {if $smarty.session.loginfailed|default:0}onLoad="javascript: countdown({$smarty.session.loginfailed});"{/if}>
<div id="top-header">
  <div class="center-wrapper header-flex">
    <div class="logo-container">
      <a href="index.php"><img src="images/banner/amxbans.png" alt="AMXBans" /></a>
    </div>
    <div class="login-container">
      {if $smarty.session.loggedin|default:"" == "true"}
        <div class="logged-in-panel">
          <a href="admin.php" class="button">{"_ADMINAREA"|lang}</a>
          <a href="logout.php" class="button" style="background:transparent; border: 1px solid #e74c3c;">{"_LOGOUT"|lang} {$smarty.session.uname}</a>
        </div>
      {else}
        <form name="loginform" action="login.php" method="post" class="login-grid">
           <div class="login-inputs">
             <input type="text" name="user" placeholder="{"_USERNAME"|lang}" />
             <input type="password" name="pass" placeholder="{"_PASSWORD"|lang}" />
           </div>
           <button type="submit" name="action" id="action" value="Login" class="btn-login">{"_LOGIN"|lang}</button>
           <input type='hidden' name='remember' value="yes" />
        </form>
      {/if}
    </div>
  </div>
</div>

<div id="main-nav-bar">
  <div class="center-wrapper">
    <div class="nav-card">
      <ul class="main-menu-centered">
        {foreach from=$menu item=menus}
          {if $smarty.session.loggedin|default:"" == "true"}
            {if $menus.lang_key2}<li><a href="{$menus.url2}">{$menus.lang_key2|lang}</a></li>{/if}
          {else}
            {if $menus.lang_key}<li><a href="{$menus.url}">{$menus.lang_key|lang}</a></li>{/if}
          {/if}
        {/foreach}
      </ul>
    </div>
    <div class="social-trap">
       <span class="social-icon">🏠</span>
       <span class="social-icon">📘</span>
       <span class="social-icon">🎮</span>
       <span class="social-icon">▶️</span>
       <span class="social-icon">👾</span>
       <span class="social-icon">🎵</span>
    </div>
  </div>
</div>
<br />
<div id="site">
  <div class="center-wrapper">
{/if}