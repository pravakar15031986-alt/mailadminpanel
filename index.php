<?php
session_start();
$error_message = "";
$success_message = "";
include_once(__DIR__ . "/common/include.php");
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $login_time = (isset($_SESSION['login_time']) && !empty($_SESSION['login_time'])) ? $_SESSION['login_time'] : time();
  $username = trim(isset($_POST['username']) ? $_POST['username'] : '');
  $password = isset($_POST['password']) ? $_POST['password'] : '';

  if (empty($username) || empty($password)) {
    set_flash("error", "Please fill in all fields.");
  } else {
    $filename = __DIR__ . '/assets/data/credentials.inc';

    if (!file_exists($filename)) {
      set_flash("error", "Credentials file missing. Please contact the administrator.");
    } else {
      $encryptedBase64 = file_get_contents($filename);
      $encrypted = base64_decode($encryptedBase64);

      $decryptedJson = openssl_decrypt(
        $encrypted,
        'AES-256-CBC',
        ENCRYPTION_KEY,
        OPENSSL_RAW_DATA,
        ENCRYPTION_IV
      );

      if ($decryptedJson === false) {
        set_flash("error", "Failed to decrypt credential data. Contact administrator.");

      } else {
        $data = json_decode($decryptedJson, true);

        if (!is_array($data)) {
          set_flash("error", "Corrupted credential file.");
        } else {
          $key = md5("$username:$password");
          if (isset($data[$key])) {
            $user = $data[$key];

            $_SESSION['status'] = true;
            $_SESSION['username'] = $username;
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['gender'] = $user['gender'];
            $_SESSION['login_time'] = time();

            // Redirect or continue
            set_flash("success", "Login successful! Welcome to Email Admin Dashboard.");
            header("Location: ./dashboard.php");
            exit;
          } else {
            $error_message = "Invalid username or password.";
            set_flash("error", "Invalid username or password.");
          }
        }
      }
    }
  }
}

// Check if already logged in
if (isset($_SESSION['status']) && (bool) $_SESSION['status']) {
  set_flash("success", "You are already logged in as: " . $_SESSION['username']);
  header("Location: ./dashboard.php");
  die();
}

$host = $_SERVER['HTTP_HOST'];
// $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
// $siteName =  $protocol . $host;
$siteName = $host;
?>
<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | <?=$siteName;?> | Login</title>
  <link rel="shortcut icon" href="assets/img/icons/icon-48x48.png" />
  <link href="assets/css/login.css" rel="stylesheet">
  <link href="assets/css/app.css" rel="stylesheet">
</head>

<body>

  <div class="container-fluid ps-md-0">
    <div class="row g-0">
      <div class="d-none d-md-flex col-md-6 mx-auto bg-image"></div>

      <div class="col-md-4">
        <div class="login d-flex align-items-center py-5">
          <div class="container">
            <div class="row">
              <div class="col-md-9  mx-auto">
                <div class="login-logo mb-4 text-center">
                  <h2><?=$siteName;?></h2>
                </div>

                <?php echo display_flash(); ?>

                <h3 class="login-heading text-center mb-4">Login</h3>

                <!-- Sign In Form -->
                <form method="post">
                  <div class="form-floating mb-3">
                    <input type="text" class="form-control" id="floatingInput" name="username" placeholder="Administrator">
                    <label for="floatingInput">Username</label>
                  </div>
                  <div class="form-floating mb-3">
                    <input type="password" class="form-control" id="floatingPassword" name="password" placeholder="Password">
                    <label for="floatingPassword">Password</label>
                  </div>

                  <div class="d-grid">
                    <button class="btn btn-lg btn-primary btn-login text-uppercase fw-bold mb-2" type="submit">Sign
                      in</button>
                  </div>

                </form>


              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>




</body>

</html>