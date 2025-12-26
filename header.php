<?php
session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['status']) || $_SESSION['status'] !== true) {
    header('location: ./index.php');
    exit;
}
include_once(__DIR__ . "/common/include.php");
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['method'], $_POST['csrf_token'])
    && $_POST['method'] === 'logout'
    && isset($_SESSION['csrf_token'])
    && hash_equals((string) $_SESSION['csrf_token'], (string) $_POST['csrf_token'])
) {

    session_destroy();
    session_start();
    set_flash("success", "User, Logged out Successfully.");
    header('Location: ./index.php');
    exit;
}
$admin_username = (isset($_SESSION['username']) && !empty($_SESSION['username'])) ? $_SESSION['username'] : 'Admin';
$login_time = (isset($_SESSION['login_time']) && !empty($_SESSION['login_time'])) ? $_SESSION['login_time'] : time();
$currentPage = isset($_SESSION['currentPage']) && !empty($_SESSION['currentPage'])?$_SESSION['currentPage']:"Dashboard";

$host = $_SERVER['HTTP_HOST'];
// $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
// $siteName =  $protocol . $host;
$siteName = $host;
?>
<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="utf-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
   <meta name="description" content="Admin Email-SecuodSoft">
   <meta name="author" content="Admin Email-SecuodSoft">
   <meta name="keywords" content="Admin Email-SecuodSoft, SecuodSoft, Admin Email">
   <link rel="shortcut icon" href="assets/img/icons/icon-48x48.png" />
   <title>Admin | <?=$siteName;?> | <?php echo $currentPage; ?></title>
   <link href="assets/css/app.css" rel="stylesheet">
   <link href="assets/css/style.css" rel="stylesheet">
   <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
   <link rel="stylesheet" href="assets/css/font-awesome/css/font-awesome.min.css">
   <script src="assets/js/jquery/jquery.min.js"></script>
   <!-- DataTables -->
   <link rel="stylesheet" href="assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
   <link rel="stylesheet" href="assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
   <!-- SweetAlert2 -->
   <link rel="stylesheet" href="assets/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">
   <!-- Toastr -->
   <link rel="stylesheet" href="assets/plugins/toastr/toastr.min.css">
   <!-- date picker -->
   <link rel="stylesheet" href="assets/plugins/datepicker/css/bootstrap-datepicker.min.css">
   <!-- Select2 -->
   <link rel="stylesheet" href="assets/plugins/select2/css/select2.min.css">
   <link rel="stylesheet" href="assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
   <!-- datatablebuttons -->
   <link rel="stylesheet" href="assets/plugins/datable-buttons/datatables-buttons/css/buttons.bootstrap4.min.css">
  <script>
    const csrfToken = "<?php echo isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : ''; ?>";
    const BASE_PATH = "<?=$BASE_PATH;?>";
   </script>

    <?php if (!check_action_access()) { ?>
        <style>
            .adminonly{
                display: none !important;
            }
        </style>
    <?php } ?>
    <style>
      input[readonly]{
         background-color: #efefef;
         cursor: none;
      }
    </style>
</head>

<body>
   <div class="loader"></div>
   <div class="wrapper">
      <nav id="sidebar" class="sidebar js-sidebar">
         <div class="sidebar-content js-simplebar">
            <a class="sidebar-brand" href="index.php">
               <?=$siteName;?>
            </a>
            <ul class="sidebar-nav">
               <li class="sidebar-item" data-target="#dashboard">
                  <a class="sidebar-link"   href="javascript:void(0);" >
                     <i class="align-middle" data-feather="sliders"></i> <span class="align-middle">Dashboard</span>
                  </a>
               </li>
               <li class="sidebar-item" data-target="#users">
                  <a class="sidebar-link" href="javascript:void(0);">
                     <i class="align-middle" data-feather="user"></i> <span class="align-middle">Users</span>
                  </a>
               </li>
               <li class="sidebar-item" data-target="#groups">
                  <a class="sidebar-link" href="javascript:void(0);">
                     <i class="align-middle" data-feather="users"></i> <span class="align-middle">Groups</span>
                  </a>
               </li>
               <li class="sidebar-item" data-target="#logs">
                  <a class="sidebar-link" href="javascript:void(0);">
                     <i class="align-middle" data-feather="user"></i> <span class="align-middle">Logs</span>
                  </a>
               </li>
					<li class="sidebar-item"  data-target="#requestlist">
						<a class="sidebar-link" href="javascript:void(0);">
							<i class="align-middle" data-feather="users"></i> <span class="align-middle">Request List</span>
						</a>
					</li>
					<li class="sidebar-item"  data-target="#managedepartment">
						<a class="sidebar-link" href="javascript:void(0);">
							<i class="align-middle" data-feather="users"></i> <span class="align-middle">Manage Department</span>
						</a>
					</li>
                <?php if (check_action_access()) { ?>
                  <li class="sidebar-item" data-target="#settings">
                     <a class="sidebar-link" href="javascript:void(0);">
                        <i class="align-middle" data-feather="settings"></i> <span class="align-middle">Settings</span>
                     </a>
                  </li>
               <?php } ?>

            </ul>
         </div>
      </nav>

      <div class="main">
         <nav class="navbar navbar-expand navbar-light navbar-bg posrelative">
            <a class="sidebar-toggle js-sidebar-toggle">
               <i class="hamburger align-self-center"></i>
            </a>
            <div class="breadcrumbs" id="breadcrumbContainer"><?php echo $currentPage; ?></div>
            <div class="pannelIndicator"><?=getEnvValue('ENV_TYPE');?></div>
            
            <div class="navbar-collapse collapse">
               <ul class="navbar-nav navbar-align">
                  <li class="nav-item">
                     <a class="nav-link d-none d-sm-inline-block" href="#">
                       <i class="align-middle" data-feather="user"></i> <span class="text-dark"><?=$admin_username;?></span>
                     </a>
                  </li>
                  <li class="nav-item dropdown">
                     <a class="nav-icon cursor-pointer" id="logoutbtn">
                        <div class="position-relative">
                           <i class="align-middle" data-feather="power"></i>
                        </div>
                     </a>
                  </li>
               </ul>
            </div>
         </nav>
         <main class="content">
            <div class="container-fluid p-0" id="mainContainerAjaxContent">
               