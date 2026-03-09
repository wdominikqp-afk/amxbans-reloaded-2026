<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
$_SESSION['loggedin'] = true;
$_SESSION['amxadmins_view'] = 'yes';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['site'] = 'wm_wa';

require('admin.php');
