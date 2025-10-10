<?php
include_once(__DIR__ . "/../pages/include.php");


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) && !empty($_POST['action']) ?$_POST['action']: '';

    switch ($action) {
        case 'UPDATE_ENV':
            updateEnvironmentVariables();
            break;
        case 'ADD_REPLACE_USER':
            addReplaceProfileUser($_POST);
            break;
        case 'DELETE_PROFILE_USER':
            $response = delete_profile_user($_POST['key']);
            echo json_encode($response);
            break;
        default:
            http_response_code(400);
            echo "Invalid action.";
            break;
    }

    exit;
}

$formName = (isset($_GET["form_name"]) && !empty($_GET["form_name"])) ? $_GET["form_name"] : "";
switch ($formName) {
    case "create":
        print_create_profile_form();
        break;
    default:
        http_response_code(400);
        echo "Invalid action.";
        break;
}
function updateEnvironmentVariables(){
    $data = [
        'DOMAIN' => isset($_POST['domain']) && !empty($_POST['domain'])? $_POST['domain'] : '',
        'LDAPHOST' => isset($_POST['ldaphost']) && !empty($_POST['ldaphost']) ? $_POST['ldaphost'] : '',
        'LDAPADMIN_USERNAME' => isset($_POST['ldapadmin_username']) && !empty($_POST['ldapadmin_username']) ? $_POST['ldapadmin_username'] : '',
        'LDAPADMIN_PASSWORD' => isset($_POST['ldapadmin_password']) && !empty($_POST['ldapadmin_password']) ? $_POST['ldapadmin_password'] : '',
        'BASE_DN' => isset($_POST['base_dn']) && !empty($_POST['base_dn']) ? $_POST['base_dn'] : '',
        'USER_DN' => isset($_POST['user_dn']) && !empty($_POST['user_dn']) ? $_POST['user_dn'] : '',
        'GROUP_DN' => isset($_POST['group_dn']) && !empty($_POST['group_dn']) ? $_POST['group_dn'] : '',
        'IMAPHOST' => isset($_POST['imaphost']) && !empty($_POST['imaphost']) ? $_POST['imaphost'] : '',
        'IMAPPORT' => isset($_POST['imapport']) && !empty($_POST['imapport']) ? $_POST['imapport'] : '',
        'CYRUSADMIN_USERNAME' => isset($_POST['cyrusadmin_username']) && !empty($_POST['cyrusadmin_username']) ? $_POST['cyrusadmin_username'] : '', 
        'CYRUSADMIN_PASSWORD' => isset($_POST['cyrusadmin_password']) && !empty($_POST['cyrusadmin_password']) ? $_POST['cyrusadmin_password'] : '',
    ];
    setEnvValues(__DIR__.'/../common/.env', $data);
    // Return simple response
    echo ".env file updated successfully.";
}

function setEnvValues($path, $data) {
    $env = [];

    // Load existing values
    if (file_exists($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false) {
                [$key, $val] = explode('=', $line, 2);
                $env[trim($key)] = trim($val);
            }
        }
    }

    // Merge with new data
    foreach ($data as $key => $value) {
        $env[$key] = $value;
    }

    // Build content
    $output = "";
    foreach ($env as $key => $val) {
        $escapedVal = str_replace('"', '\"', $val);
        $output .= "$key=\"$escapedVal\"\n";
    }

    // Save to file
    file_put_contents($path, $output);
}


function print_create_profile_form(){
    ?>
<form id="createUserForm" onsubmit="return createProfileUserFormSubmit(this);">
        <div class="mb-3">
            <label for="userName" class="form-label">Username</label>
            <input type="text" class="form-control" name="username" id="userName" placeholder="Enter username" required>
        </div>

        <div class="mb-3">
            <label for="userPassword" class="form-label">Password</label>
            <input type="password" class="form-control" name="password" id="userPassword" placeholder="Enter password" required>
        </div>


        <div class="mb-3">
            <label for="userRole" class="form-label">Role</label>
            <select class="form-select" name="role" id="userRole" required>
                <option value="" disabled selected>Select Role</option>
                <option value="admin">Admin</option>
                <option value="viewer">Viewer</option>
            </select>
        </div>

        <div class="mb-3">
            <label for="userNameFull" class="form-label">Full Name</label>
            <input type="text" class="form-control" name="name" id="userNameFull" placeholder="Enter full name" required>
        </div>

        <div class="mb-3">
            <label for="userGender" class="form-label">Gender</label>
            <select class="form-select" name="gender" id="userGender" required>
                <option value="">Select gender</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Save</button>
    </form>
<?php
}


function addReplaceProfileUser($data){
    $required = ['username', 'password', 'role', 'name', 'gender'];

    foreach ($required as $field) {
        if (empty($data[$field])) {
            echo json_encode(['status' => 'error', 'message' => "Missing field: $field"]);
            exit;
        }
    }

    $response = create_or_update_profile_user(
        $_POST['username'],
        $_POST['password'],
        $_POST['role'],
        $_POST['name'],
        $_POST['gender']
    );

    echo json_encode($response);
    exit;
}

