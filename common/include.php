<?php
// ini_set('memory_limit', '256M');
// ini_set('max_execution_time', '300');
@session_start();
// Encryption Key
define('ENCRYPTION_KEY', 'MySecretEncryptionKey1234567890123456'); // 32 bytes
define('ENCRYPTION_IV',  'My16ByteInitVect');                       // 16 bytes

// Flash Message Set
function set_flash($type, $message) {
    $_SESSION['flash'][$type] = $message;
}
// Allow API scripts to bypass session check // important
// if (!defined("NO_SESSION_CHECK")) {
 
//     if (!isset($_SESSION['status'])) {
//         header("Location: ../index.php");
//         exit();
//     }
// }

// Flash Message Display
function display_flash($wrap = false) {
    if (!empty($_SESSION['flash'])) {
        echo "<style>.close_action_flash{ position: absolute; right: 10px; }</style>";
        foreach ($_SESSION['flash'] as $type => $msg) {
            if($wrap){ echo '<div class="flashcontainer row mb-4 p2"> <div class="col-12">'; }
                $class = ($type === 'success') ? 'alert alert-success' : 'alert alert-error';
                echo "<div class=\" flashmsg $class\">$msg  <span class='close_action_flash'>&times</span> </div>";
            if($wrap){ echo '</div> </div>'; }
        }
        echo <<< EOT
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                setTimeout(function () {
                    const flashContainers = document.querySelectorAll(".flashcontainer");
                    const flashMsgs = document.querySelectorAll(".flashmsg");

                    flashContainers.forEach(function (el) {
                        el.style.transition = "opacity 0.4s ease";
                        el.style.opacity = "0";
                        setTimeout(() => el.style.display = "none", 400);
                    });

                    flashMsgs.forEach(function (el) {
                        el.style.transition = "opacity 0.4s ease";
                        el.style.opacity = "0";
                        setTimeout(() => el.style.display = "none", 400);
                    });
                }, 5000);
            });
        </script>
EOT;
        unset($_SESSION['flash']);

    }
}

function readEnvFile($path=__DIR__."/.env")
{
    $envData = [];

    if (!file_exists($path)) {
        return $envData; // Return empty array if not found
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) {
            continue;
        }

        list($key, $value) = explode('=', $line, 2);
        $value = trim($value, "\"' "); // Remove quotes and whitespace
        $envData[trim($key)] = $value;
    }
    return $envData;
}
$env = readEnvFile();
function getEnvValue($key, $default = '') {
    global $env;
    return isset($env[$key]) ? htmlspecialchars($env[$key]) : $default;
}

// LDAP Configuration
$domain = getEnvValue('DOMAIN', "@tcubemail.com");
$ldaphost = getEnvValue('LDAPHOST', "mail.tcubemail.com");
$ldapadmin_username = getEnvValue('LDAPADMIN_USERNAME', "cn=Directory Manager");
$ldapadmin_password = getEnvValue('LDAPADMIN_PASSWORD', "cntx@123");
$base_dn = getEnvValue('BASE_DN', "dc=tcubemail,dc=com");
$user_dn = getEnvValue('USER_DN', "ou=People,dc=tcubemail,dc=com");
$group_dn = getEnvValue('GROUP_DN', "ou=Groups,dc=tcubemail,dc=com");

//IMAP Configuration Details:
$imaphost = getEnvValue('IMAPHOST', "mail.tcubemail.com");
$imapport = getEnvValue('IMAPPORT', "143");
$cyrusadmin_username = getEnvValue('CYRUSADMIN_USERNAME', "cyrusadm");
$cyrusadmin_password = getEnvValue('CYRUSADMIN_PASSWORD', "cntx@123");
$disableArchive      = (bool)getEnvValue("CREATE_ARCHIVE", "0");
$BASE_PATH      = getEnvValue("APPLICATION_PATH", "/");
$ROUNDCUBE_HOST      = getEnvValue("ROUNDCUBE_HOST", null);


function kbtomb($kb) {
    if ($kb <= 0) return "0 MB";
    return round($kb / 1024, 2) . " MB";
}
function getMailboxQuota($userId, $kbtomb= 3) {
    // Access global variables
    global $imaphost, $imapport, $cyrusadmin_username, $cyrusadmin_password, $domain;

    // Open IMAP connection
    $mbox = imap_open("{" . $imaphost . ":". $imapport ."}", $cyrusadmin_username, $cyrusadmin_password, OP_HALFOPEN);

    if (!$mbox) {
        error_log("IMAP connection failed: " . imap_last_error());
        return 0;
    }

    $mailbox = "user/" . $userId . $domain;
    $quota = imap_get_quota($mbox, $mailbox);

    imap_close($mbox);

    if (!$quota || !is_array($quota)) {
        error_log("Could not retrieve quota for $userId: " . implode(", ", imap_errors() ?: []));
        return 0;
    }

    $usedKB = $quota['usage'];
    $limitKB = $quota['limit'];
    if($kbtomb == 1){
        return $quota;
    }
    if($kbtomb == 2){
        return kbtomb($usedKB) . " / " . kbtomb($limitKB);
    }
    return formatSize($usedKB * 1024) . " / " . formatSize($limitKB * 1024);
}


function formatSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;

    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }

    return round($bytes, 2) . ' ' . $units[$i];
}

function check_action_access(){
    return $_SESSION['role'] == md5('admin');
}



 
function getUserList($filePath = __DIR__."/../assets/data/credentials.inc")
{
    // Define known roles and their MD5 hashes
    $roleMap = [
        md5('admin')  => 'admin',
        md5('viewer') => 'viewer',
    ];

    if (!file_exists($filePath)) {
        return [];
    }

    $encryptedBase64 = file_get_contents($filePath);
    $encrypted = base64_decode($encryptedBase64);

    $decryptedJson = openssl_decrypt(
        $encrypted,
        'AES-256-CBC',
        ENCRYPTION_KEY,
        OPENSSL_RAW_DATA,
        ENCRYPTION_IV
    );

    if ($decryptedJson === false) {
        return [];
    }

    $data = json_decode($decryptedJson, true);
    if (!is_array($data)) {
        return [];
    }

    $users = [];
    foreach ($data as $key => $user) {
        $roleHash = isset($user['role']) && !empty($user['role']) ? $user['role'] : '';
        $rolePlain = isset($roleMap[$roleHash]) && !empty($roleMap[$roleHash]) ? $roleMap[$roleHash] : 'Unknown';

        $users[] = [
            'key'    => $key,
            'role'   => $rolePlain,
            'name'   => isset($user['name']) && !empty($user['name']) ? $user['name'] : '',
            'gender' => isset($user['gender']) && !empty($user['gender']) ? $user['gender'] : '',
        ];
    }

    return $users;
}

function create_or_update_profile_user($username, $password, $role, $name, $gender)
{
    if (!defined('ENCRYPTION_KEY') || !defined('ENCRYPTION_IV')) {
        return ['status' => 'error', 'message' => 'Encryption constants not defined'];
    }

    $key = md5("$username:$password");
    $roleHash = md5($role);

    $filename = __DIR__ . '/../assets/data/credentials.inc';
    $dir = dirname($filename);

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    if (!file_exists($filename)) {
        $emptyEncrypted = openssl_encrypt(
            json_encode([]),
            'AES-256-CBC',
            ENCRYPTION_KEY,
            OPENSSL_RAW_DATA,
            ENCRYPTION_IV
        );
        file_put_contents($filename, base64_encode($emptyEncrypted));
    }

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
        return ['status' => 'error', 'message' => 'Unable to decrypt credentials file.'];
    }

    $data = json_decode($decryptedJson, true);
    if (!is_array($data)) {
        return ['status' => 'error', 'message' => 'Decrypted data is not valid JSON.'];
    }

    $data[$key] = [
        'role'   => $roleHash,
        'name'   => $name,
        'gender' => $gender
    ];

    $jsonData = json_encode($data, JSON_PRETTY_PRINT);
    $encrypted = openssl_encrypt(
        $jsonData,
        'AES-256-CBC',
        ENCRYPTION_KEY,
        OPENSSL_RAW_DATA,
        ENCRYPTION_IV
    );

    file_put_contents($filename, base64_encode($encrypted));

    return ['status' => 'success', 'message' => 'User added/updated successfully.'];
}

function delete_profile_user($key)
{
    if (!defined('ENCRYPTION_KEY') || !defined('ENCRYPTION_IV')) {
        return ['success' => false, 'message' => 'Encryption constants not defined'];
    }

    // $key = md5("$username:$password");
    $filename = __DIR__ . '/../assets/data/credentials.inc';

    if (!file_exists($filename)) {
        return ['success' => false, 'message' => 'Credentials file not found.'];
    }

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
        return ['success' => false, 'message' => 'Failed to decrypt credentials file.'];
    }

    $data = json_decode($decryptedJson, true);
    if (!is_array($data)) {
        return ['success' => false, 'message' => 'Corrupted data format.'];
    }

    if (!isset($data[$key])) {
        return ['success' => false, 'message' => 'User not found.'];
    }

    unset($data[$key]);

    $jsonData = json_encode($data, JSON_PRETTY_PRINT);
    $encrypted = openssl_encrypt(
        $jsonData,
        'AES-256-CBC',
        ENCRYPTION_KEY,
        OPENSSL_RAW_DATA,
        ENCRYPTION_IV
    );

    file_put_contents($filename, base64_encode($encrypted));

    return ['success' => true, 'message' => 'User deleted successfully.'];
}

function changeUserPasswordCaldav($userToChange, $newPassword) {
    global $ROUNDCUBE_HOST;
    // Dynamically build URL based on current host and path to API
    // Adjust the path if your script location differs
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    if(!empty($ROUNDCUBE_HOST)){
        $host = $ROUNDCUBE_HOST;
    }
    $apiPath = '/plugins/password/api.php';  // adjust if your api.php path changes

    $url = $protocol . $host . $apiPath;

    $postFields = http_build_query([
        'username' => $userToChange,
        'password' => $newPassword,
    ]);

    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

    // Your fixed Basic Auth credentials (adjust if needed)
    curl_setopt($ch, CURLOPT_USERPWD, 'admin_user_change_password:admin_user_change_password');

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    // Uncomment if SSL issues occur on localhost/dev (not for production)
    // curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['success' => false, 'message' => "Curl error: $error"];
    }

    curl_close($ch);

    // Decode JSON response
    $decoded = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['success' => false, 'message' => 'Invalid JSON response', 'raw' => $response];
    }

    return $response;
}

// Initialize logger function
function custom_log_message($message, $level = "INFO") {
    define("LOG_DIR", __DIR__ . "/../logs/");
    if (!file_exists(LOG_DIR)) {
        mkdir(LOG_DIR, 0777, true);
    }
    $LOG_FILE = LOG_DIR."log_" . date("Y-m-d") . ".log";
    $timestamp = date("Y-m-d H:i:s");
    $log_entry = "[{$timestamp}] [{$level}] {$message}\n";
    
    $log_entry;
    file_put_contents($LOG_FILE, $log_entry, FILE_APPEND);
}