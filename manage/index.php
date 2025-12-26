<?php
session_start();
if($_SESSION['status'] != true){
    header('location: ./../index.php');
    exit;
}
include_once(__DIR__."/../common.php");
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST["method"]) && ($_POST["method"] == 'logout') ) {
    session_destroy();
    session_start();
    set_flash("success", "User, Logged out Successfully.");
    header('location: ./../index.php');
    exit;
}

$admin_username = (isset($_SESSION['username']) && !empty($_SESSION['username'])) ?$_SESSION['username'] : 'Admin';
$login_time = (isset($_SESSION['login_time']) && !empty($_SESSION['login_time'])) ?$_SESSION['login_time'] : time();
?>