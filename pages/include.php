<?php
include_once(__DIR__."/../common/include.php");
$admin_username = (isset($_SESSION['username']) && !empty($_SESSION['username'])) ?$_SESSION['username'] : 'Admin';
$login_time = (isset($_SESSION['login_time']) && !empty($_SESSION['login_time'])) ?$_SESSION['login_time'] : time();