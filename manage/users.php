<?php
ob_start();
require_once(__DIR__ . "/../common/include/db.php");

$con = new Database();

if (php_sapi_name() !== 'cli') {
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = isset($_POST['action']) && !empty($_POST['action']) ? $_POST['action'] : '';

    switch ($action) {
        case 'export_users':
            exportUsers();
            break;
        case 'export_users_failed':
            exportUsersFailed($_POST);
            break;
        case 'createUser':
            createUser($_POST);
            break;
        case 'updateUser':
            updateUser($_POST);
            break;
        case 'updatePhoto':
            $uid = $_POST['uid'];
            $result = updateUserPhoto($uid, $_FILES['file']);
            echo json_encode($result);
            break;
        case 'addAlias':
            $uid = isset($_POST['uid']) && !empty($_POST['uid']) ? $_POST['uid'] : '';
            $alias = isset($_POST['alias']) && !empty($_POST['alias']) ? $_POST['alias'] : '';
            $result = addAlias($uid, $alias);
            echo json_encode($result);
            break;
        case 'toggleLock':
            $uid = isset($_POST['uid']) && !empty($_POST['uid']) ? $_POST['uid'] : '';
            $lock = isset($_POST['lock']) && !empty($_POST['lock']) ? $_POST['lock'] : '';
            $response = toggleUserLock($uid, $lock);
            echo json_encode($response);
            break;
        case 'removeAlias':
            $uid = isset($_POST['uid']) && !empty($_POST['uid']) ? $_POST['uid'] : '';
            $aliasEmail = isset($_POST['aliasname']) && !empty($_POST['aliasname']) ? $_POST['aliasname'] : '';
            $response = removeUserAliasFullEmail($uid, $aliasEmail);
            if($response["success"]){
                $response["db_action"] = removeUserAliasFullEmailFromDB($uid, $aliasEmail);
            }else{
                $response["db_action"] = "failed";
            }
            echo json_encode($response);
            break;
        case 'updateUserQuota':
            $uid = isset($_POST['uid']) && !empty($_POST['uid']) ? $_POST['uid'] : '';
            $newQuota = isset($_POST['quota']) && !empty($_POST['quota']) ? $_POST['quota'] : '';
            $response = updateUserQuota($uid, $newQuota);
            echo json_encode($response);
            break;
        case 'updateUserPassword':
            $uid = isset($_POST['userid']) && !empty($_POST['userid']) ? $_POST['userid'] : '';
            $password = isset($_POST['password']) && !empty($_POST['password']) ? $_POST['password'] : '';
            $response = updateUserPassword($uid, $password);
            echo json_encode($response);
            break;
        case 'deleteUser':
            $uid = isset($_POST['uid']) && !empty($_POST['uid']) ? $_POST['uid'] : '';
            $response = deleteUser($uid);
            echo json_encode($response);
            break;
        case 'previewCSV':
            echo previewCSV($_FILES['file']);
            break;
        case 'importUsersFromCSV':
            $response = importUsersFromCSV($_FILES['file']);
            echo json_encode($response);
            break;
        case 'check_username_availability':
            $uid = isset($_POST['uid']) ? trim($_POST['uid']) : '';
            $response = checkUsernameAvailability($uid);
            echo json_encode($response);
            break;
        
        // --- NEW CASE ADDED HERE ---
        case 'createFakeUsers':
            // Get the number of users from the POST request, defaulting to 5
            $count = isset($_POST['count']) && is_numeric($_POST['count']) ? (int)$_POST['count'] : 5;
            $response = createFakeUsers($count);
            echo json_encode($response);
            break;

        default:
            http_response_code(400);
            echo "Invalid action.";
            break;
    }

    exit;
}
}
include_once(__DIR__ . "/../pages/include.php");

if (php_sapi_name() !== 'cli') {
$formName = (isset($_GET["form_name"]) && !empty($_GET["form_name"])) ? $_GET["form_name"] : "";
$uid = (isset($_GET["uid"]) && !empty($_GET["uid"])) ? $_GET["uid"] : "";
switch ($formName) {
    case "create":
        print_create_form();
        break;
    case "edit":
        validate_uid($uid);
        print_edit_form($uid);
        break;
    case "quota":
        validate_uid($uid);
        print_quota_form($uid);
        break;
    case "alias":
        validate_uid($uid);
        print_alias_form($uid);
        break;
    case "change_photo":
        validate_uid($uid);
        print_change_photo_form($uid);
        break;
    case "change_password":
        validate_uid($uid);
        print_change_password_form($uid);
        break;
    case "import_form":
        print_import_form();
        break;
    default:
        print_invalid_request_error("Invalid Form Requested.");
}
}
function  print_quota_form($uid)
{
    global $con;

    $quota = getMailboxQuota($uid, 1);

    if(!empty($quota) && is_array($quota)){
        $quotaString = formatSize($quota['usage'] * 1024) . " / " . formatSize($quota['limit'] * 1024);
        $updateData = [ 'assigned_quota'  => $quota['limit'], 'used_quota'  => $quota['usage'] ];
        $updateStatus = $con->update('users', $updateData, "`uid` = '{$uid}'");
    }else{
        $quotaString = formatSize((int)$quota['usage'] * 1024) . " / " . formatSize((int)$quota['limit'] * 1024);
    }
?>
    <h6><b>Existing Qota: </b> <i><?= $quotaString; ?></i></h6>
    <form id="createUserForm" class="p-3" method="post" enctype="multipart/form-data" onsubmit="return updateUserQuota(this);">
        <input type="hidden" name="uid" value="<?= htmlspecialchars($uid); ?>">
        <div class="mb-3">
            <label for="quota" class="form-label">Quota <span class="text-danger">*</span></label>
            <input type="number" min="1" class="form-control" name="quota" id="quota" placeholder="New Quota size in GB" />
        </div>
        <button type="submit" class="btn btn-primary">Update</button>

    </form>

<?php
}
function  print_alias_form($uid)
{
    $aliases = (isset($_GET['aliases']) && !empty($_GET['aliases'])) ? base64_decode($_GET['aliases']) : [];
    $aliases = json_decode($aliases, true);
    $aliases = (!empty($aliases) && is_array($aliases)) ? $aliases : [];
?>
    <form id="createUserForm" class="p-3" method="post" enctype="multipart/form-data" onsubmit="return addAliasSubmit(this);">
        <input type="hidden" name="uid" value="<?= htmlspecialchars($uid) ?>">
        <div class="mb-3">
            <label for="alias" class="form-label">Add New Alias <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="alias" id="alias" placeholder="Add a new Alias Here." />
        </div>
        <button type="submit" class="btn btn-primary">Add</button>

    </form>

    <h6><b>Assigned Aliases : </h6>
    <table id="myTable2" class="table table-bordered table-hover">
        <thead>
            <tr>
                <th>#</th>
                <th>Alias</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            for ($i = 0; $i < count($aliases); $i++) {
            ?>
                <tr>
                    <td><?= $i + 1; ?></td>
                    <td><?= htmlspecialchars($aliases[$i]); ?></td>
                    <td class="text-center">
                        <div class="btn-group" role="group" aria-label="User Actions">
                            <button class="btn btn-danger btn-sm" onclick="confirmAliasDelete('<?= htmlspecialchars($uid) ?>', '<?= htmlspecialchars($aliases[$i]); ?>')" title="Delete this Alias"><i class="fa fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
            <?php
            }
            ?>
        </tbody>
    </table>
<?php
}
function  print_change_photo_form($uid)
{
?>
    <form id="createUserForm" class="p-3" method="post" enctype="multipart/form-data" onsubmit="return submitPhotoForm(this)">
        <div class="mb-3">
            <label for="file" class="form-label">Profile Picture</label>
            <div class="row">
                <div class="col-9"><input type="file" id="inputImage" class="form-control mb-3" accept="image/*"></div>
                <div class="col-2"><button type="button" id="cropBtn" class="btn btn-secondary" style="display: none;">Preview</button></div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div id="crop-container"></div>
                </div>
                <div class="col-md-6">
                    <div id="result"></div>
                </div>
            </div>
            <input type="hidden" name="uid" value="<?= $uid; ?>" />
            <img id="preview" src="#" style="max-height:150px; display:none; margin-top:10px;" />
        </div>
        <button id="changePhotoSubmit" type="submit" class="btn btn-primary" style="display: none;">Update</button>

    </form>
<?php
}
function print_import_form()
{
?>
    <form id="createUserForm" class="p-3" method="post" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="file" class="form-label">File</label>
            <input type="file" class="form-control" name="file" id="file" />
        </div>
        <div class="mb-3">
            <a href="<?=$BASE_PATH;?>assets/data/mail_import_sample.csv" download title="Download Sample CSV">
                <i class="fa fa-download"></i>
            </a>
        </div>
        <button type="button" class="btn btn-primary" onclick="previewCSV()">Preview</button>
        <button type="button" class="btn btn-success" onclick="confirmCSV()">Confirm Import</button>

        <div class="row mt-4">
            <div class="col-12">
                <h6>Preview Area</h6>
                <div id="previewArea"></div>
            </div>
        </div>
    </form>

<?php
}

function validate_uid($uid)
{
    if (empty($uid)) {
        print_invalid_request_error("UID is missing or invalid.");
        exit;
    }
}

function print_invalid_request_error($msg)
{
    echo "<div class='alert alert-danger p-3'>$msg</div>";
    exit;
}
function print_create_form()
{
    ?>
    <form id="createUserForm" onsubmit="return createUserFormSubmit(this);">
        <div class="mb-3">
            <label for="editUsergivenName" class="form-label">First Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="givenName" id="editUsergivenName"
                placeholder="Enter first name" onInput="capitalizeFirst(this);updateUid();" />
        </div>
        <div class="mb-3">
            <label for="editUserSurname" class="form-label">Last Name  <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="surname" id="editUserSurname" placeholder="Enter last name" onInput="capitalizeFirst(this);updateUid();" />
        </div>
        <div class="mb-3">
            <label for="editUserCname" class="form-label">Common Name  <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="cname" id="editUserCname" placeholder="Enter full name" />
        </div>

        <div class="mb-3">
            <label for="editUseruserid" class="form-label">User Id (UID)  <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="userid" id="editUseruserid" placeholder="Enter email" />
        </div>

        <div class="mb-3">
            <label for="editUserdesig" class="form-label">Designation  <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="desig" id="editUserdesig" placeholder="Enter designation" />
        </div>

        <div class="mb-3">
            <label for="editUserDepartment" class="form-label">Department  <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="o" id="editUserDepartment" placeholder="Enter department" />
        </div>

        <div class="mb-3">
            <label for="editUserMobile" class="form-label">Mobile  <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="mnumber" id="editUserMobile" placeholder="Enter mobile number" />
        </div>
        <div class="mb-3">
            <label for="editUserpassword" class="form-label">password  <span class="text-danger">*</span></label>
            <div class="position-relative">
                <input type="password" class="form-control" name="password" id="editUserpassword"
                placeholder="Enter password" />
                <i class="fa fa-eye toggle-password" onclick="togleviewthis(this);"></i>
            </div>
        </div>

        <button type="submit" class="btn btn-primary savecustbtn">Save</button>
        <button type="button" class="btn btn-primary saveingspinnercustbtn" style="display:none;">Saving...<i class="fa fa-spinner fa-spin"></i></button>
    </form>
    <?php
}
function print_edit_form($uid)
{
    // LDAP config - replace with your actual vars or global reference
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn;

    $ds = ldap_connect($ldaphost);
    if ($ds) {
        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
        $r = ldap_bind($ds, $ldapadmin_username, $ldapadmin_password);
        if ($r) {
            $filterUID = "(uid=" . ldap_escape($uid, '', LDAP_ESCAPE_FILTER) . ")";
            $attrib = ['uid', 'mail', 'givenname', 'sn', 'cn', 'o', 'title', 'mobile', 'nsAccountLock'];
            $sr = ldap_search($ds, $user_dn, $filterUID, $attrib);
            $info = ldap_get_entries($ds, $sr);
            if ($info['count'] > 0) {
                $user = $info[0]; // single user result

                // Pre-fill variables
                $givenName = isset($user['givenname'][0]) && !empty($user['givenname'][0]) ? $user['givenname'][0] : '';
                $sn = isset($user['sn'][0]) && !empty($user['sn'][0]) ? $user['sn'][0] : '';
                $cn = isset($user['cn'][0]) && !empty($user['cn'][0]) ? $user['cn'][0] : '';
                $mail = isset($user['mail'][0]) && !empty($user['mail'][0]) ? $user['mail'][0] : '';
                $uid = isset($user['uid'][0]) && !empty($user['uid'][0]) ? $user['uid'][0] : '';
                $title = isset($user['title'][0]) && !empty($user['title'][0]) ? $user['title'][0] : '';
                $dept = isset($user['o'][0]) && !empty($user['o'][0]) ? $user['o'][0] : '';
                $mobile = isset($user['mobile'][0]) && !empty($user['mobile'][0]) ? $user['mobile'][0] : '';

    ?>
                <form id="editUserForm" onsubmit="return updateUserFormSubmit(this);">
                    <input type="hidden" name="uid" value="<?= htmlspecialchars($uid) ?>" />

                    <div class="mb-3">
                        <label class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="givenName" id="updateUsergivenName" value="<?= htmlspecialchars($givenName) ?>" onInput="capitalizeFirst(this);" />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="surname" id="updateUserSurname" value="<?= htmlspecialchars($sn) ?>" onInput="capitalizeFirst(this);" />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Common Name</label>
                        <input type="text" class="form-control" name="cname" id="updateUserCname" value="<?= htmlspecialchars($cn) ?>" />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">User ID (UID) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="userid" id="updateUserUid" value="<?= htmlspecialchars($uid) ?>" readonly />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Designation <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="desig" id="updateUserDesig" value="<?= htmlspecialchars($title) ?>" />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Department <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="o" id="updateUserDept" value="<?= htmlspecialchars($dept) ?>" />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Mobile <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="mnumber" id="updateUserMnumber" value="<?= htmlspecialchars($mobile) ?>" />
                    </div>

                    <button type="submit" class="btn btn-primary savecustbtn">Update</button>
                    <button type="button" class="btn btn-primary saveingspinnercustbtn" style="display:none;">Updating...<i class="fa fa-spinner fa-spin"></i></button>
                </form>
            <?php
            } else {
                echo "<div class='alert alert-warning'>User not found in LDAP.</div>";
            }
        } else {
            echo "<div class='alert alert-danger'>LDAP bind failed.</div>";
        }
        ldap_close($ds);
    } else {
        echo "<div class='alert alert-danger'>Failed to connect to LDAP server.</div>";
    }
}

function print_change_password_form($uid)
{
    // LDAP config - replace with your actual vars or global reference
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn;

    $ds = ldap_connect($ldaphost);
    if ($ds) {
        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
        $r = ldap_bind($ds, $ldapadmin_username, $ldapadmin_password);
        if ($r) {
            $filterUID = "(uid=" . ldap_escape($uid, '', LDAP_ESCAPE_FILTER) . ")";
            $attrib = ['uid', 'mail', 'givenname', 'sn', 'cn', 'o', 'title', 'mobile', 'nsAccountLock'];
            $sr = ldap_search($ds, $user_dn, $filterUID, $attrib);
            $info = ldap_get_entries($ds, $sr);
            if ($info['count'] > 0) {
                $user = $info[0]; // single user result

                // Pre-fill variables
                $givenName = isset($user['givenname'][0]) && !empty($user['givenname'][0]) ? $user['givenname'][0] : ''; //$user['givenname'][0] ?? '';
                $sn = isset($user['sn'][0]) && !empty($user['sn'][0]) ? $user['sn'][0] : ''; //$user['sn'][0] ?? '';
                $cn = isset($user['cn'][0]) && !empty($user['cn'][0]) ? $user['cn'][0] : ''; //$user['cn'][0] ?? '';
                $mail = isset($user['mail'][0]) && !empty($user['mail'][0]) ? $user['mail'][0] : ''; //$user['mail'][0] ?? '';
                $uid = isset($user['uid'][0]) && !empty($user['uid'][0]) ? $user['uid'][0] : ''; //$user['uid'][0] ?? '';
                $title = isset($user['title'][0]) && !empty($user['title'][0]) ? $user['title'][0] : ''; //$user['title'][0] ?? '';
                $dept = isset($user['o'][0]) && !empty($user['o'][0]) ? $user['o'][0] : ''; //$user['o'][0] ?? '';
                $mobile = isset($user['mobile'][0]) && !empty($user['mobile'][0]) ? $user['mobile'][0] : ''; //$user['mobile'][0] ?? '';

            ?>
                <form id="editUserPasswordForm" onsubmit="updateUserPasswordSubmit(this);">
                    <div class="mb-3">
                        <label class="form-label">User ID (UID) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="userid" value="<?= htmlspecialchars($uid); ?>" readonly />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="password" id="new_password" />
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Repeat Password <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <input type="password" class="form-control" name="password_confirmation" id="new_password_confirmation" />
                            <i class="fa fa-eye toggle-password" onclick="togleviewthis(this);"></i>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary savecustbtn">Update</button>
                    <button type="button" class="btn btn-primary saveingspinnercustbtn" style="display:none;">Updating...<i class="fa fa-spinner fa-spin"></i></button>
                </form>
<?php
            } else {
                echo "<div class='alert alert-warning'>User not found in LDAP.</div>";
            }
        } else {
            echo "<div class='alert alert-danger'>LDAP bind failed.</div>";
        }
        ldap_close($ds);
    } else {
        echo "<div class='alert alert-danger'>Failed to connect to LDAP server.</div>";
    }
}

/***************************************no need to store password in database************************************************************* */
function updateUserPassword($uid, $newPassword)
{
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn, $domain;

    if (empty($uid) || empty($newPassword)) {
        return ['success' => false, 'message' => 'UID and new password are required.'];
    }

    // Connect to LDAP
    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        return ['success' => false, 'message' => 'Unable to connect to LDAP server.'];
    }

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

    // Bind as admin
    if (!@ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'LDAP bind failed.'];
    }

    // Target DN
    $dn = "uid={$uid},{$user_dn}";
    $entry = ['userPassword' => $newPassword];

    // Attempt password update
    if (@ldap_mod_replace($ds, $dn, $entry)) {
        ldap_close($ds);
        $userToChange = "$uid$domain";
        $fromCurl = changeUserPasswordCaldav($userToChange, $newPassword);
        return ['success' => true, 'message' => 'Password updated successfully.', 'originalResponse' => $fromCurl];
    } else {
        $error = ldap_error($ds);
        ldap_close($ds);
        return ['success' => false, 'message' => "LDAP error: {$error}"];
    }
}


/*-------------------------------------------------create user -----------------------------------------*/
function createUser(array $data, $ds = null, $mbox = null, $con = null)
{
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn, $domain;
    global $imaphost, $imapport, $cyrusadmin_username, $cyrusadmin_password, $disableArchive;
    global $con; // ensure global DB connection

    // ------------------ VALIDATE DB CONNECTION ------------------
    if (!$con) {
        error_log("DB connection not available in createUser()");
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection not available'
        ]);
        exit;
    }

    // ------------------ Extract user data ------------------
    $cn           = $data['cname'] ?? '';
    $sn           = $data['surname'] ?? '';
    $uid          = $data['userid'] ?? '';
    $givenName    = $data['givenName'] ?? '';
    $title        = $data['desig'] ?? '';
    $o            = $data['o'] ?? '';
    $mobile       = $data['mnumber'] ?? '';
    $userPassword = $data['password'] ?? '';
    $quota        = 1024000;

    // ------------------ LDAP: Reuse or Create Connection ------------------
    $localLdap = false;
    if (!$ds) {
        $ds = ldap_connect($ldaphost);
        if (!$ds) {
            error_log("LDAP: Unable to connect");
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'LDAP connection failed']);
            exit;
        }

        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

        if (!@ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
            error_log("LDAP: Bind failed");
            ldap_close($ds);
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'LDAP bind failed']);
            exit;
        }
        $localLdap = true;
    }

    $dn = "uid=$uid,$user_dn";
    $info = [
        "cn"            => $cn,
        "sn"            => $sn,
        "mail"          => "$uid$domain",
        "uid"           => $uid,
        "givenName"     => $givenName,
        "title"         => $title,
        "o"             => $o,
        "userPassword"  => $userPassword,
        "mobile"        => $mobile,
        "nsaccountlock" => "false",
        "objectclass"   => [
            "top",
            "person",
            "organizationalPerson",
            "inetorgperson",
            "mailrecipient"
        ]
    ];

    if (!@ldap_add($ds, $dn, $info)) {
        error_log("LDAP: Failed to create user $uid : " . ldap_error($ds));
        if ($localLdap) ldap_close($ds);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'LDAP user creation failed']);
        exit;
    }

    error_log("LDAP: $uid created successfully");

    // ------------------ IMAP: Reuse or Create Connection ------------------
    if (!function_exists('imap_open')) {
    error_log("IMAP extension missing on server");
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Mail service not available. Contact administrator.'
    ]);
    exit;
    }

    $localImap = false;
    if (!$mbox) {
        $mbox = @imap_open(
        '{' . $imaphost . ':' . $imapport . '}',
        $cyrusadmin_username,
        $cyrusadmin_password,
        OP_HALFOPEN
    );


        if (!$mbox) {
            error_log("IMAP: Connection failed - " . imap_last_error());
            if ($localLdap) ldap_close($ds);
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'IMAP connection failed']);
            exit;
        }
        $localImap = true;
    }

    // $mailboxBase = "user/$uid$domain";
    // $imapActions = [
    //     imap_createmailbox($mbox, imap_utf7_encode('{' . $imaphost . '}' . $mailboxBase)),
    //     imap_createmailbox($mbox, imap_utf7_encode('{' . $imaphost . '}' . $mailboxBase . '/Drafts')),
    //     imap_createmailbox($mbox, imap_utf7_encode('{' . $imaphost . '}' . $mailboxBase . '/Sent')),
    //     imap_createmailbox($mbox, imap_utf7_encode('{' . $imaphost . '}' . $mailboxBase . '/Junk')),
    //     imap_createmailbox($mbox, imap_utf7_encode('{' . $imaphost . '}' . $mailboxBase . '/Trash')),
    //     imap_createmailbox($mbox, imap_utf7_encode('{' . $imaphost . '}' . $mailboxBase . '/Archive')),
    //     imap_set_quota($mbox, $mailboxBase, $quota)
    // ];
    $imapActions = [
        imap_createmailbox($mbox, imap_utf7_encode("{.$imaphost}user/$uid$domain")),
        imap_createmailbox($mbox, imap_utf7_encode("{.$imaphost}user/$uid/Drafts$domain")),
        imap_createmailbox($mbox, imap_utf7_encode("{.$imaphost}user/$uid/Sent$domain")),
        imap_createmailbox($mbox, imap_utf7_encode("{.$imaphost}user/$uid/Junk$domain")),
        imap_createmailbox($mbox, imap_utf7_encode("{.$imaphost}user/$uid/Trash$domain")),
    ];

    // Only create Archive if enabled in .env
    if (!$disableArchive) {
        $imapActions[] = imap_createmailbox( $mbox, imap_utf7_encode("{.$imaphost}user/$uid/Archive$domain") );
    }

    // Always set quota
    $imapActions[] = imap_set_quota($mbox, "user/$uid$domain", $quota);

    if (in_array(false, $imapActions, true)) {
        error_log("IMAP: Mailbox creation failed for $uid");
        if ($localImap) imap_close($mbox);
        if ($localLdap) ldap_close($ds);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Mailbox creation failed']);
        exit;
    }

    error_log("IMAP: $uid mailbox created successfully");

    // ------------------ DATABASE ENTRY ------------------
    $userData = [
        'first_name'      => $givenName,
        'last_name'       => $sn,
        'common_name'     => $cn,
        'designation'     => $title,
        'department'      => $o,
        'mobile'          => $mobile,
        'assigned_quota'  => $quota,
        'used_quota' => 0,
        'uid'             => $uid,
        'status'          => 'active'
    ];

    $newUserRow = $con->insert('users', $userData);

    if ($newUserRow === 'fail' || !isset($newUserRow['id'])) {
        error_log("DB: Failed to insert user $uid");
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database insert failed']);
        exit;
    }

    error_log("DB: User $uid inserted successfully");

    // ------------------ CLEANUP ------------------
    if ($localImap) imap_close($mbox);
    if ($localLdap) ldap_close($ds);

    // Create Notification
    $createNotification = createAccountNotifications($cn, "$uid$domain", $mobile);

    // ------------------ FINAL RESPONSE ------------------
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'User created successfully',
        'createNotification' => $createNotification
    ]);
    exit;
}
/*
function createUserForImport(array $data, $ds = null, $mbox = null, $con = null)
{
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn, $domain;
    global $imaphost, $imapport, $cyrusadmin_username, $cyrusadmin_password, $disableArchive;
    global $con; // ensure global DB connection

    // ------------------ VALIDATE DB CONNECTION ------------------
    if (!$con) {
        error_log("DB connection not available in createUser()");
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection not available'
        ]);
        return;
    }

    // ------------------ Extract user data ------------------
    $cn           = $data['cname'] ?? '';
    $sn           = $data['surname'] ?? '';
    $uid          = $data['userid'] ?? '';
    $givenName    = $data['givenName'] ?? '';
    $title        = $data['desig'] ?? '';
    $o            = $data['o'] ?? '';
    $mobile       = $data['mnumber'] ?? '';
    $userPassword = $data['password'] ?? '';
    $quota        = 1024000;

    // ------------------ LDAP: Reuse or Create Connection ------------------
    $localLdap = false;
    if (!$ds) {
        $ds = ldap_connect($ldaphost);
        if (!$ds) {
            error_log("LDAP: Unable to connect");
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'LDAP connection failed']);
            return;
        }

        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

        if (!@ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
            error_log("LDAP: Bind failed");
            ldap_close($ds);
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'LDAP bind failed']);
            return;
        }
        $localLdap = true;
    }

    $dn = "uid=$uid,$user_dn";
    $info = [
        "cn"            => $cn,
        "sn"            => $sn,
        "mail"          => "$uid$domain",
        "uid"           => $uid,
        "givenName"     => $givenName,
        "title"         => $title,
        "o"             => $o,
        "userPassword"  => $userPassword,
        "mobile"        => $mobile,
        "nsaccountlock" => "false",
        "objectclass"   => [
            "top",
            "person",
            "organizationalPerson",
            "inetorgperson",
            "mailrecipient"
        ]
    ];

    if (!@ldap_add($ds, $dn, $info)) {
        error_log("LDAP: Failed to create user $uid : " . ldap_error($ds));
        if ($localLdap) ldap_close($ds);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'LDAP user creation failed']);
        return;
    }

    error_log("LDAP: $uid created successfully");

    // ------------------ IMAP: Reuse or Create Connection ------------------
    if (!function_exists('imap_open')) {
    error_log("IMAP extension missing on server");
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Mail service not available. Contact administrator.'
    ]);
    return;
    }

    $localImap = false;
    if (!$mbox) {
        $mbox = @imap_open(
        '{' . $imaphost . ':' . $imapport . '}',
        $cyrusadmin_username,
        $cyrusadmin_password,
        OP_HALFOPEN
    );


        if (!$mbox) {
            error_log("IMAP: Connection failed - " . imap_last_error());
            if ($localLdap) ldap_close($ds);
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'IMAP connection failed']);
            return;
        }
        $localImap = true;
    }
    
    $imapActions = [
        imap_createmailbox($mbox, imap_utf7_encode("{.$imaphost}user/$uid$domain")),
        imap_createmailbox($mbox, imap_utf7_encode("{.$imaphost}user/$uid/Drafts$domain")),
        imap_createmailbox($mbox, imap_utf7_encode("{.$imaphost}user/$uid/Sent$domain")),
        imap_createmailbox($mbox, imap_utf7_encode("{.$imaphost}user/$uid/Junk$domain")),
        imap_createmailbox($mbox, imap_utf7_encode("{.$imaphost}user/$uid/Trash$domain")),
    ];

    // Only create Archive if enabled in .env
    if (!$disableArchive) {
        $imapActions[] = imap_createmailbox( $mbox, imap_utf7_encode("{.$imaphost}user/$uid/Archive$domain") );
    }

    // Always set quota
    $imapActions[] = imap_set_quota($mbox, "user/$uid$domain", $quota);

    if (in_array(false, $imapActions, true)) {
        error_log("IMAP: Mailbox creation failed for $uid");
        if ($localImap) imap_close($mbox);
        if ($localLdap) ldap_close($ds);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Mailbox creation failed']);
        return;
    }

    error_log("IMAP: $uid mailbox created successfully");

    // ------------------ DATABASE ENTRY ------------------
    $userData = [
        'first_name'      => $givenName,
        'last_name'       => $sn,
        'common_name'     => $cn,
        'designation'     => $title,
        'department'      => $o,
        'mobile'          => $mobile,
        'assigned_quota'  => $quota,
        'used_quota' => 0,
        'uid'             => $uid,
        'status'          => 'active'
    ];

    $newUserRow = $con->insert('users', $userData);

    if ($newUserRow === 'fail' || !isset($newUserRow['id'])) {
        error_log("DB: Failed to insert user $uid");
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database insert failed']);
        return;
    }

    error_log("DB: User $uid inserted successfully");

    // ------------------ CLEANUP ------------------
    if ($localImap) imap_close($mbox);
    if ($localLdap) ldap_close($ds);

    // ------------------ FINAL RESPONSE ------------------
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'User created successfully'
    ]);
    return;
}
*/

function createUserV2(array $data)
{
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn, $domain;
    global $imaphost, $imapport, $cyrusadmin_username, $cyrusadmin_password;
    global $con;
    $cn = $data['cname'];
    $sn = $data['surname'];
    $uid = $data['userid'];
    $givenName = $data['givenName'];
    $title = $data['desig'];
    $o = $data['o'];
    $mobile = $data['mnumber'];
    $userPassword = $data['password'];

    // --- LDAP USER CREATION ---
    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        http_response_code(500);
        echo "Unable to connect to LDAP server";
        return;
    }

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    $bind = ldap_bind($ds, $ldapadmin_username, $ldapadmin_password);

    if (!$bind) {
        http_response_code(403);
        echo "LDAP bind failed.";
        ldap_close($ds);
        return;
    }

    $info = [
        "cn" => $cn,
        "sn" => $sn,
        "mail" => "$uid$domain",
        "uid" => $uid,
        "givenName" => $givenName,
        "title" => $title,
        "o" => $o,
        "userPassword" => $userPassword,
        "mobile" => $mobile,
        "nsaccountlock" => "false",
        "objectclass" => [
            "top",
            "person",
            "organizationalPerson",
            "inetorgperson",
            "mailrecipient"
        ]
    ];

    $dn = "uid=$uid,$user_dn";
    $result = ldap_add($ds, $dn, $info);

    ldap_close($ds);

    if (!$result) {
        http_response_code(500);
        echo "LDAP: Failed to create user ID\n";
        return;
    }

    echo "$uid has been created in LDAP successfully\n";

    // --- IMAP MAILBOX CREATION ---
    $mailboxName = "user/$uid$domain";
    $quota = 1024000;

    $mbox = imap_open("{" . $imaphost . ":". $imapport ."}", $cyrusadmin_username, $cyrusadmin_password, OP_HALFOPEN);
    if (!$mbox) {
        http_response_code(500);
        echo "IMAP: Could not connect. " . imap_last_error();
        return;
    }

    /*
        @imap_createmailbox($mbox, imap_utf7_encode("{" . $imaphost . "}user/$uid$domain")) |
        @imap_createmailbox($mbox, imap_utf7_encode("{" . $imaphost . "}user/$uid$domain")) |
        @imap_createmailbox($mbox, imap_utf7_encode("{" . $imaphost . "}user/$uid/#addressbooks$domain")) |
        @imap_createmailbox($mbox, imap_utf7_encode("{" . $imaphost . "}user/$uid/#calendars$domain")) |
        @imap_set_quota($mbox, "user/$uid$domain", $quota);
    
    */

    $success =
        @imap_createmailbox($mbox,imap_utf7_encode("{.$imaphost}user/$uid$domain"))        | 
        @imap_createmailbox($mbox,imap_utf7_encode("{.$imaphost}user/$uid/Drafts$domain")) |
        @imap_createmailbox($mbox,imap_utf7_encode("{.$imaphost}user/$uid/Sent$domain"))   |
        @imap_createmailbox($mbox,imap_utf7_encode("{.$imaphost}user/$uid/Junk$domain"))   |
        @imap_createmailbox($mbox,imap_utf7_encode("{.$imaphost}user/$uid/Trash$domain"))  |
        @imap_createmailbox($mbox,imap_utf7_encode("{.$imaphost}user/$uid/Archive$domain"))|
        @imap_set_quota($mbox,"user/$uid$domain", $quota);
        

    if ($success) {
        echo "$uid has been created in IMAP successfully\n";
    } else {
        echo "IMAP: Could not create mailbox. " . implode("<br>", imap_errors()) . "\n";
    }

    imap_close($mbox);

    $userData = [
        'first_name'      => $givenName,
        'last_name'       => $sn,
        'common_name'     => $cn,
        'designation'     => $title,
        'department'      => $o,
        'mobile'          => $mobile,
        'assigned_quota'  => $quota,
        'used_quota' => 0,
        'uid'             => $uid,
        'status'          => 'active'
    ];

    $newUserRow = $con->insert('users', $userData);

    if ($newUserRow === 'fail' || !isset($newUserRow['id'])) {
        error_log("DB: Failed to insert user $uid");
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database insert failed']);
        return;
    }
     echo "$uid has been created in DB successfully\n";
     $createNotification = createAccountNotifications($cn, "$uid$domain", $mobile);
     if($createNotification){
        echo "Notification Created.";
     }
     return;
}

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////



function updateUserPhoto($uid, $file)
{
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn;
    global $con; // Database connection

    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];

    $file_name = $file['name'];
    $file_size = $file['size'];
    $file_tmp  = $file['tmp_name'];
    $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    if (!in_array($file_ext, $allowed_ext)) {
        return ['success' => false, 'message' => 'Unsupported file extension.'];
    }

    if ($file_size > 2097152) { // 2MB
        return ['success' => false, 'message' => 'File size must be under 2MB.'];
    }

    $data = file_get_contents($file_tmp);
    $base64 = base64_encode($data);

    // --- Update LDAP ---
    $ds = ldap_connect($ldaphost);
    if (!$ds) return ['success' => false, 'message' => 'Unable to connect to LDAP server'];

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    $bind = ldap_bind($ds, $ldapadmin_username, $ldapadmin_password);
    if (!$bind) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'LDAP bind failed'];
    }

    $dn = "uid=$uid,$user_dn";
    $ldapEntry = ["jpegPhoto" => $base64];
    $ldapResult = ldap_modify($ds, $dn, $ldapEntry);
    ldap_close($ds);

    if (!$ldapResult) {
        return ['success' => false, 'message' => 'LDAP photo update failed'];
    }

    // --- Update Database ---
    $user = $con->select_first('users', 'id', 'uid = ?', [$uid], 's');
    if ($user) {
        $userId = $con->result['id'];

        // Check if photo already exists
        $photoExists = $con->select_first('user_photo', 'id', 'user_id = ?', [$userId], 'i');
        if ($photoExists) {
            // Update existing photo
            $con->update('user_photo', ['photo' => $data], 'user_id = ?', [$userId], 'i');
        } else {
            // Insert new photo
            $con->insert('user_photo', ['user_id' => $userId, 'photo' => $data]);
        }
    }

    return ['success' => true, 'message' => 'Photo updated in LDAP and database successfully'];
}

////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
function addAlias($uid, $alias)
{
    global $con;
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn, $domain;

    if (empty($uid) || empty($alias)) {
        return ['success' => false, 'message' => 'UID and alias are required.'];
    }

    $fullAlias = $alias . $domain;

    // 🔹 Connect to LDAP
    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        return ['success' => false, 'message' => 'Unable to connect to LDAP server.'];
    }

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

    if (!@ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'LDAP bind failed.'];
    }

    $safeUid = ldap_escape($uid, '', LDAP_ESCAPE_DN);
    $dn = "uid={$safeUid},{$user_dn}";

    // 🔹 Check if user exists in LDAP
    $search = ldap_read($ds, $dn, "(objectClass=*)", ['objectClass']);
    if (!$search) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'User not found in LDAP.'];
    }

    $entries = ldap_get_entries($ds, $search);
    if ($entries['count'] === 0) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'User does not exist.'];
    }

    $objectClasses = array_map('strtolower', $entries[0]['objectclass']);

    // 🔹 Ensure correct object class exists
    if (!in_array('inetlocalmailrecipient', $objectClasses) && !in_array('mailrecipient', $objectClasses)) {
        $objectUpdate = ['objectClass' => 'mailrecipient'];
        if (!@ldap_mod_add($ds, $dn, $objectUpdate)) {
            $err = ldap_error($ds);
            ldap_close($ds);
            return ['success' => false, 'message' => "LDAP error adding objectClass: $err"];
        }
    }

    // 🔹 Add alias in LDAP
    $newEntry = ["mailAlternateAddress" => $fullAlias];

    if (@ldap_mod_add($ds, $dn, $newEntry)) {
    ldap_close($ds);

    // * Get user_id from users table
    $userFound = $con->select_first(
        'users',
        'id',
        'uid = ?',
        [$uid],
        's'
    );

    if (!$userFound || empty($con->result['id'])) {
        return ['success' => false, 'message' => 'User not found in database.'];
    }

    $userId = $con->result['id'];

    // * Check if uid already exists in uid_aliases
    $aliasFound = $con->select_first(
        'uid_aliases',
        'aliases',
        'uid = ?',
        [$uid],
        's'
    );

    if ($aliasFound) {
        // Decode existing aliases
        $currentAliases = !empty($con->result['aliases']) ? json_decode($con->result['aliases'], true) : [];

        // Add new alias if not exists
        if (!in_array($fullAlias, $currentAliases)) {
            $currentAliases[] = $fullAlias;
            $updateResult = $con->update('uid_aliases', ['aliases' => json_encode($currentAliases)], "uid = '{$uid}'");
            if ($updateResult !== 'fail') {
                return ['success' => true, 'message' => "Alias '{$fullAlias}' added successfully for user '{$uid}'."];
            } else {
                return ['success' => false, 'message' => 'Failed to update aliases in database.'];
            }
        } else {
            return ['success' => true, 'message' => "Alias '{$fullAlias}' already exists for user '{$uid}'."];
        }
    } else {
        // Insert new row if uid does not exist
        $aliasData = [
            'user_id'    => $userId,
            'uid'        => $uid,
            'is_primary' => 0,
            'aliases'    => json_encode([$fullAlias])
        ];

        $insertResult = $con->insert('uid_aliases', $aliasData);

        if ($insertResult !== 'fail') {
            return ['success' => true, 'message' => "Alias '{$fullAlias}' added successfully for user '{$uid}'."];
        } else {
            return ['success' => false, 'message' => 'Failed to insert alias in database.'];
        }
    }
} else {
    $error = ldap_error($ds);
    ldap_close($ds);
    return ['success' => false, 'message' => "LDAP error: $error"];
}

}



////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
function toggleUserLock($uid, $lockInput)
{
    global $con;
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn;

    if (empty($uid)) {
        http_response_code(400);
        echo "UID is required to toggle lock status.";
        return;
    }

    // Determine LDAP lock value and status
    $lock = in_array($lockInput, [true, 1, '1', 'true'], true) ? 'true' : 'false';
    $status = ($lock === 'true') ? 'locked' : 'active';

    // Connect to LDAP
    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        http_response_code(500);
        echo "Unable to connect to LDAP server.";
        return;
    }

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ds, LDAP_OPT_REFERRALS, 0);

    if (!@ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
        ldap_close($ds);
        http_response_code(403);
        echo "LDAP bind failed.";
        return;
    }

    // Modify LDAP entry
    $dn = "uid={$uid},{$user_dn}";
    $newEntry = ['nsAccountLock' => [$lock]];

    if (!@ldap_modify($ds, $dn, $newEntry)) {
        $error = ldap_error($ds);
        ldap_close($ds);
        echo "LDAP: Failed to toggle lock for user {$uid}. Error: {$error}";
        return;
    }
// LDAP update successful — now update DB
$found = $con->select_first(
    'users',       // table
    '*',           // fetch all columns
    'uid = ?',     // where clause
    [$uid],        // parameter
    's'            // parameter type
);

if ($found && !empty($con->result['id'])) {
    $userId = (int)$con->result['id']; // cast to int for safety

    $dbStatus = $con->update(
        'users',
        ['status' => $status],
        "id = {$userId}"  // directly interpolated
    );

    if ($dbStatus === 'success') {
        echo "User {$uid} successfully {$status} in LDAP and database.";
    } else {
        echo "User {$uid} updated in LDAP, but database update failed.";
    }
} else {
    echo "User {$uid} {$status} in LDAP, but not found in database.";
}


    ldap_close($ds);
}

////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
function updateUserQuota($uid, $newQuota)
{
    global $con;
    global $imaphost, $imapport, $cyrusadmin_username, $cyrusadmin_password, $domain;

    if (empty($uid) || $newQuota < 1) {
        return ['success' => false, 'message' => 'Invalid UID or quota value'];
    }

    // $quotaMultiplier = 1024000;
    $quotaMultiplier = 1024 * 1024;
    $finalQuota = $quotaMultiplier * $newQuota;

    // Open IMAP connection
    $mbox = @imap_open("{" . $imaphost . ":" . $imapport . "}", $cyrusadmin_username, $cyrusadmin_password);

    if (!$mbox) {
        return [
            'success' => false,
            'message' => 'IMAP connection failed: ' . imap_last_error()
        ];
    }

    $mailbox = "user/{$uid}{$domain}";

   // Try to update quota on the IMAP server
if (@imap_set_quota($mbox, $mailbox, $finalQuota)) {

    // Fetch user ID directly from users table
    $found = $con->select_first(
        'users',   // table
        'id',      // fetch user ID
        'uid = ?', // where clause
        [$uid],    // parameter
        's'        // parameter type
    );

    if ($found && isset($con->result['id'])) {
        $userId = $con->result['id'];

        // Update assigned_quota in users table
        $updateStatus = true;
        $quota = imap_get_quota($mbox, $mailbox);
        if(!empty($quota) && is_array($quota)){
            $updateData = [
            'assigned_quota'  => $quota['limit'],
            'used_quota'  => $quota['usage'],
            ];
            $updateStatus = $con->update('users', $updateData, "id = {$userId}");
        }

        if (!$updateStatus) {
            return [
                'success' => false,
                'message' => "Quota updated on IMAP, but database update failed for {$uid}."
            ];
        }
    } else {
        return [
            'success' => false,
            'message' => "User {$uid} not found in database."
        ];
    }

    imap_close($mbox);
    return [
        'success' => true,
        'message' => "Quota updated successfully for {$uid} to {$newQuota} GB"
    ];

} else {
    $errors = imap_errors();
    imap_close($mbox);
    return [
        'success' => false,
        'message' => 'Failed to update quota: ' . implode("; ", $errors)
    ];
}


}

////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
function updateUser(array $data)
{
    global $con;

    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn;

    $uid = $data['userid'];
    if (empty($uid)) {
        http_response_code(400);
        echo "UID is required to update user.";
        return;
    }

    // Connect to LDAP
    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        http_response_code(500);
        echo "Unable to connect to LDAP server";
        return;
    }

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    if (!ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
        ldap_close($ds);
        http_response_code(403);
        echo "LDAP bind failed.";
        return;
    }

    // Prepare fields to update
    $updateFields = [];

    if (!empty($data['cname']))        $updateFields['cn'] = $data['cname'];
    if (!empty($data['surname']))      $updateFields['sn'] = $data['surname'];
    if (!empty($data['givenName']))    $updateFields['givenName'] = $data['givenName'];
    if (!empty($data['desig']))        $updateFields['title'] = $data['desig'];
    if (!empty($data['o']))            $updateFields['o'] = $data['o'];
    if (!empty($data['mnumber']))      $updateFields['mobile'] = $data['mnumber'];
    if (!empty($data['password']))     $updateFields['userPassword'] = $data['password'];

    $dn = "uid=$uid,$user_dn";

    if (empty($updateFields)) {
        echo "No fields to update.";
        ldap_close($ds);
        return;
    }

    if (@ldap_modify($ds, $dn, $updateFields)) {

        $dbUpdateFields = [];
        if (!empty($data['givenName'])) $dbUpdateFields['first_name'] = $data['givenName'];
        if (!empty($data['surname']))   $dbUpdateFields['last_name'] = $data['surname'];
        if (!empty($data['cname']))     $dbUpdateFields['common_name'] = $data['cname'];
        if (!empty($data['desig']))     $dbUpdateFields['designation'] = $data['desig'];
        if (!empty($data['o']))         $dbUpdateFields['department'] = $data['o'];
        if (!empty($data['mnumber']))   $dbUpdateFields['mobile'] = $data['mnumber'];

        if (!empty($dbUpdateFields)) {
    // Fetch user from the users table
    $found = $con->select_first(
        'users',   // table
        '*',       // fetch all columns
        'uid = ?', // where clause
        [$uid],    // parameter
        's'        // parameter type
    );

    if ($found && isset($con->result['id'])) {
        $userId = $con->result['id'];

        // Directly pass the ID in the WHERE clause
        $where = "id = {$userId}";

        $updateStatus = $con->update('users', $dbUpdateFields, $where);

        if ($updateStatus === 'success') {
            echo "$uid has been updated successfully in LDAP and database.";
        } else {
            echo "$uid has been updated in LDAP, but database update failed.";
        }
    } else {
        echo "$uid has been updated successfully in LDAP, but was not found in the database.";
    }
} else {
    echo "$uid has been updated successfully in LDAP.";
}

    }

    ldap_close($ds);
}


function removeUserAliasFullEmail($uid, $aliasEmail)
{
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn;

    if (empty($uid) || empty($aliasEmail)) {
        return ['success' => false, 'message' => 'UID and full alias email are required.'];
    }

    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        return ['success' => false, 'message' => 'Unable to connect to LDAP server.'];
    }

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

    if (!@ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'LDAP bind failed.'];
    }

    $dn = "uid={$uid},{$user_dn}";
    $attrs = ['mailAlternateAddress' => $aliasEmail];

    if (@ldap_mod_del($ds, $dn, $attrs)) {
        ldap_close($ds);
        return ['success' => true, 'message' => "Alias '{$aliasEmail}' removed successfully."];
    } else {
        $error = ldap_error($ds);
        ldap_close($ds);
        return ['success' => false, 'message' => "LDAP error: {$error}"];
    }
}
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

function deleteUser($uid)
{
    global $con;

    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn;
    global $imaphost, $imapport, $cyrusadmin_username, $cyrusadmin_password, $domain;

    $response = [
        'success' => false,
        'message' => '',
        'ldap_deleted' => false,
        'imap_deleted' => false
    ];

    // --- Delete from LDAP ---
    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        $response['message'] = "Unable to connect to LDAP server";
        return $response;
    }

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    $r = ldap_bind($ds, $ldapadmin_username, $ldapadmin_password);
    if (!$r) {
        $response['message'] = "LDAP bind failed";
        ldap_close($ds);
        return $response;
    }

    $dn = "uid={$uid},{$user_dn}";
    if (@ldap_delete($ds, $dn)) {
        $response['ldap_deleted'] = true;
    } else {
        $response['message'] = "LDAP user deletion failed";
        ldap_close($ds);
        return $response;
    }

    ldap_close($ds);

    // --- Delete from IMAP ---
    $mbox = imap_open("{" . $imaphost . ":" . $imapport . "}", $cyrusadmin_username, $cyrusadmin_password, OP_HALFOPEN);
    if (!$mbox) {
        $response['message'] = "IMAP: Could not connect - " . imap_last_error();
        return $response;
    }

    $mailbox = "user/{$uid}{$domain}";
    $encodedMailbox = imap_utf7_encode("{" . $imaphost . "}" . $mailbox);

    // Set ACL before delete
    imap_setacl($mbox, $mailbox, $cyrusadmin_username, "lrswipcda");

    if (@imap_deletemailbox($mbox, $encodedMailbox)) {
        $response['imap_deleted'] = true;
    } else {
        $response['message'] .= " IMAP deletion failed: " . implode(", ", imap_errors());
        imap_close($mbox);
        return $response;
    }

    imap_close($mbox);

    if ($response['ldap_deleted'] && $response['imap_deleted']) {
    try {
        // * Look up in users table instead of uid_aliases
        $userFound = $con->select_first(
            'users',
            'id',
            "uid = ?",
            [$uid],
            "s"
        );

        if ($userFound) {
            $userData = $con->result;
            $userId = $userData['id'];

            // Delete user from users table
            $deletedRowCount = $con->delete(
                'users',
                "id = ?",
                [$userId],
                "i"
            );

            if ($deletedRowCount > 0) {
                $response['success'] = true;
                $response['message'] = "User $uid successfully deleted from LDAP, IMAP, and database.";
            } else {
                $response['success'] = false;
                $response['message'] = "User $uid deleted from LDAP/IMAP, but DB deletion failed.";
            }
        } else {
            $response['success'] = true;
            $response['message'] = "User $uid deleted from LDAP/IMAP (user not found in DB).";
        }
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = "Database error: " . $e->getMessage();
    }
}


    return $response;
}


// function previewCSV($file) {
//     if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
//         return "<p>No file uploaded.</p>";
//     }

//     $csv = array_map('str_getcsv', file($file['tmp_name']));
//     if (count($csv) < 2) {
//         return "<p>CSV file is empty or invalid</p>";
//     }

//     $headers = array_map('trim', $csv[0]);
//     $html = "<table class='table table-bordered'><thead><tr>";
//     foreach ($headers as $head) {
//         $html .= "<th>" . htmlspecialchars($head) . "</th>";
//     }
//     $html .= "</tr></thead><tbody>";

//     for ($i = 1; $i < count($csv); $i++) {
//         $html .= "<tr>";
//         foreach ($csv[$i] as $col) {
//             $html .= "<td>" . htmlspecialchars($col) . "</td>";
//         }
//         $html .= "</tr>";
//     }

//     $html .= "</tbody></table>";
//     return $html;
// }

function previewCSV($file)
{
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return "<p>No file uploaded.</p>";
    }

    $csv = array_map('str_getcsv', file($file['tmp_name']));
    if (count($csv) < 2) {
        return "<p>CSV file is empty or invalid</p>";
    }

    $headers = array_map('trim', $csv[0]);
    $requiredHeaders = ['Given_name', 'Surname', 'Common_name', 'Uid', 'Designation', 'Department', 'Mobile', 'Password'];
    foreach ($requiredHeaders as $required) {
        if (!in_array($required, $headers)) {
            return "<p><b>Error:</b> Missing required column '$required' in the CSV.</p>";
        }
    }

    $uidIndex = array_search('Uid', $headers);
    $passIndex = array_search('Password', $headers);
    $html = "<table class='table table-bordered'><thead><tr>";
    foreach ($headers as $head) {
        $html .= "<th>" . htmlspecialchars($head) . "</th>";
    }
    $html .= "</tr></thead><tbody>";

    $seenUIDs = [];

    for ($i = 1; $i < count($csv); $i++) {
        $row = array_map('trim', $csv[$i]);

        // Skip empty rows
        if (implode('', $row) === '') continue;

        $html .= "<tr>";

        foreach ($row as $j => $col) {
            $cellContent = htmlspecialchars($col);
            $error = '';

            // * UID Validation
            if ($j === $uidIndex) {
                $uid = $col;

                if (!preg_match('/^[a-z0-9]+(\.[a-z0-9]+)?$/', $uid)) {
                    $error = "Invalid UID format";
                } elseif (in_array($uid, $seenUIDs)) {
                    $error = "Duplicate UID in file";
                } elseif (ldap_user_exists($uid)) {
                    $error = "UID already exists in LDAP";
                } else {
                    $seenUIDs[] = $uid;
                }
            }

            // * Password Validation
            if ($j === $passIndex) {
                $password = $col;
                if (strlen($password) < 8) {
                    $error = "Too short (min 8 chars)";
                } elseif (!preg_match('/[A-Z]/', $password)) {
                    $error = "Must include uppercase";
                } elseif (!preg_match('/[0-9]/', $password)) {
                    $error = "Must include number";
                } elseif (!preg_match('/[\W_]/', $password)) {
                    $error = "Must include special char";
                }
            }

            // Render cell with or without error
            if ($error) {
                $html .= "<td class='table-danger'>";
                $html .= "<div>$cellContent</div>";
                $html .= "<div class='text-danger small'>$error</div>";
                $html .= "</td>";
            } else {
                $html .= "<td>$cellContent</td>";
            }
        }

        $html .= "</tr>";
    }

    $html .= "</tbody></table>";
    return $html;
}

// function importUsersFromCSV($file) {
//     if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
//         return ['success' => false, 'message' => 'No file uploaded'];
//     }

//     $csv = array_map('str_getcsv', file($file['tmp_name']));
//     if (count($csv) < 2) {
//         return ['success' => false, 'message' => 'CSV file is empty or invalid'];
//     }

//     $headers = array_map('trim', $csv[0]);
//     $results = [];

//     for ($i = 1; $i < count($csv); $i++) {
//         if (count($csv[$i]) !== count($headers)) continue;

//         $row = array_combine($headers, $csv[$i]);

//         // Map CSV row to expected keys in createUser()
//         $userData = [
//             'givenName' => $row['Given_name'],
//             'surname'   => $row['Surname'],
//             'cname'     => $row['Common_name'],
//             'userid'    => $row['Uid'],
//             'desig'     => $row['Designation'],
//             'o'         => $row['Department'],
//             'mnumber'   => $row['Mobile'],
//             'password'  => $row['Password'],
//         ];

//         ob_start();
//         createUser($userData); // your existing function
//         $output = ob_get_clean();

//         $results[] = [
//             'uid' => $userData['userid'],
//             'result' => $output,
//         ];
//     }

//     return ['success' => true, 'details' => $results];
// }


/**
 * Checks if a user's UID already exists in the database.
 */
function db_user_exists($uid)
{
    global $con;
    // returns true if a record is found, false otherwise
    return $con->select_first(
        'uid_aliases',
        'user_id',
        'uid = ?',
        [$uid],
        's'
    );
}


function importUsersFromCSV($file)
{
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }

    $csv = array_map('str_getcsv', file($file['tmp_name']));
    if (count($csv) < 2) {
        return ['success' => false, 'message' => 'CSV file is empty or invalid'];
    }

    $headers = array_map('trim', $csv[0]);
    $results = [];
    $failed = [];
    $seenUIDs = [];

    for ($i = 1; $i < count($csv); $i++) {
        if (count($csv[$i]) !== count($headers)) continue;

        $row = array_combine($headers, array_map('trim', $csv[$i]));

        $userData = [
            'givenName' => $row['Given_name'],
            'surname'   => $row['Surname'],
            'cname'     => $row['Common_name'],
            'userid'    => $row['Uid'],
            'desig'     => $row['Designation'],
            'o'         => $row['Department'],
            'mnumber'   => $row['Mobile'],
            'password'  => $row['Password'],
        ];

        $uid = $userData['userid'];
        $pass = $userData['password'];
        $errors = [];

        // UID format validation
        if (!preg_match('/^[a-z0-9]+(\.[a-z0-9]+)?$/', $uid)) {
            $errors[] = "Invalid UID format";
        } elseif (in_array($uid, $seenUIDs)) {
            $errors[] = "Duplicate UID in CSV";
        } elseif (ldap_user_exists($uid)) {
            $errors[] = "UID already exists in LDAP";
        } elseif (db_user_exists($uid)) { // <<< ------
            $errors[] = "UID already exists in Database";
        }

        // Password validation
        if (strlen($pass) < 8) {
            $errors[] = "Password too short";
        } elseif (!preg_match('/[A-Z]/', $pass)) {
            $errors[] = "Password must contain an uppercase letter";
        } elseif (!preg_match('/[0-9]/', $pass)) {
            $errors[] = "Password must contain a number";
        } elseif (!preg_match('/[\W_]/', $pass)) {
            $errors[] = "Password must contain a special character";
        }

        if (!empty($errors)) {
            $failed[] = array_merge($row, ['errors' => $errors]);
            continue;
        }

        // Safe to create user
        $seenUIDs[] = $uid;

        ob_start();
        createUserV2($userData);
        $output = ob_get_clean();

        $results[] = [
            'uid' => $uid,
            'result' => $output,
        ];
    }

    return [
        'success' => true,
        'details' => $results,
        'failed'  => $failed
    ];
}

function exportUsers()
{
    $users = fetchallUsersBatched();
    // Set headers to download file as CSV
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="users_export.csv"');

    $output = fopen('php://output', 'w');

    // Write CSV headers (modify fields as needed)
    fputcsv($output, ['#', 'UID', 'Email', 'Common Name', 'Organization', 'Designation', 'Mobile', 'Account active']);

    // Loop through the users and write each row
    $i = 0;
    foreach ($users as $user) {
        fputcsv($output, [++$i, $user['uid'], $user['mail'], $user['cn'], $user['o'], $user['title'], $user['mobile'], $user['locked']]);
    }
    fclose($output);
    exit;
}
function exportUsersFailed($input)
{
    $users = json_decode($input['data'], true);
    // Set headers to download file as CSV
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename="users_export_failed.csv"');

    $output = fopen('php://output', 'w');

    // Write CSV headers (modify fields as needed)
    fputcsv($output, ['#', 'Given_name', 'Surname', 'Common_name', 'Uid', 'Designation', 'Department', 'Mobile', 'Password', 'errors']);

    // Loop through the users and write each row
    $i = 0;
    foreach ($users as $user) {
        $errors = implode(' # ', $user['errors']);
        fputcsv($output, [
            ++$i,
            isset($user['Given_name']) && !empty($user['Given_name']) ? $user['Given_name'] : '',
            isset($user['Surname']) && !empty($user['Surname']) ? $user['Surname'] : '',
            isset($user['Common_name']) && !empty($user['Common_name']) ? $user['Common_name'] : '',
            isset($user['Uid']) && !empty($user['Uid']) ? $user['Uid'] : '',
            isset($user['Designation']) && !empty($user['Designation']) ? $user['Designation'] : '',
            isset($user['Department']) & !empty($user['Department']) ? $user['Department'] : '',
            isset($user['Mobile']) && !empty($user['Mobile']) ? $user['Mobile'] : '',
            isset($user['Password']) && !empty($user['Password']) ? $user['Password'] : '',
            isset($errors) && !empty($errors) ? $errors : ''
        ]);
    }

    fclose($output);
    exit;
}

function checkUsernameAvailability($uid)
{
    global $con;
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn;

    if (!$uid || !preg_match('/^[a-z0-9]+(\.[a-z0-9]+)?$/', $uid)) {
        return ['available' => false, 'message' => 'Invalid username format'];
    }

    $ds = ldap_connect($ldaphost);
    if (!$ds) return ['available' => false, 'message' => 'LDAP connect error'];

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    if (!ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
        ldap_close($ds);
        return ['available' => false, 'message' => 'LDAP bind failed'];
    }

    $filter = "(uid=" . ldap_escape($uid, '', LDAP_ESCAPE_FILTER) . ")";
    $search = ldap_search($ds, $user_dn, $filter);
    $entries = ldap_get_entries($ds, $search);
    ldap_close($ds);

    if ($entries['count'] > 0) {
        return ['available' => false, 'message' => 'Username already exists in LDAP'];
    }

    $userExistsInDb = $con->select_first(
    'uid_aliases',        // table
    'user_id',            // columns
    'uid = ?',            // where clause with placeholder
    [$uid],               // params
    's'                   // param type (string)
    );


    if ($userExistsInDb) {
        return ['available' => false, 'message' => 'Username already exists in the database'];
    }

    return ['available' => true];
}
function ldap_user_exists($uid)
{
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn;

    $ds = ldap_connect($ldaphost);
    if (!$ds) return false;

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    if (!ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
        ldap_close($ds);
        return false;
    }

    $filter = "(uid=" . ldap_escape($uid, '', LDAP_ESCAPE_FILTER) . ")";
    $sr = ldap_search($ds, $user_dn, $filter, ['uid']);
    $entries = ldap_get_entries($ds, $sr);
    ldap_close($ds);

    return ($entries['count'] > 0);
}

/*---------------------------------- fetch user data from db insted of ldap server ---------------------------------------------*/
function fetchAllUsers()
{
    global $con, $domain;

    $sql = "
        SELECT 
            ua.uid         AS uid,
            u.common_name  AS cn,
            u.department   AS department,
            u.designation  AS title,
            u.mobile       AS mobile,
            u.status       AS status
        FROM users u
        INNER JOIN uid_aliases ua
            ON ua.user_id = u.id
           AND ua.is_primary = 1
        ORDER BY u.id
    ";

    $result = $con->get_query($sql);

    if ($result === false || $result->num_rows === 0) {
        return [];
    }

    $rows = $result->fetch_all(MYSQLI_ASSOC);

    return array_map(static function ($row) use ($domain) {
        return [
            'uid'    => $row['uid'],
            'mail'   => $row['uid'] . $domain,
            'cn'     => $row['cn'],
            'o'      => $row['department'],
            'title'  => $row['title'],
            'mobile' => $row['mobile'],
            'locked' => ($row['status'] === 'locked')
        ];
    }, $rows);
}


function fetchallUsersBatched()
{
    global $con, $domain;
    $allUsers = [];
    $pageSize = 500;
    $offset = 0;

    while (true) {

       $sql = "SELECT u.common_name, u.department, u.designation, u.mobile, u.status, u.uid FROM users AS u ORDER BY u.id LIMIT {$pageSize} OFFSET {$offset}";

        $result = $con->get_query($sql);

        if ($result->num_rows === 0) {
            break;
        }
        while ($user = $result->fetch_assoc()) {
            $allUsers[] = [
                'uid'    => $user['uid'],
                'mail'   => $user['uid'] . $domain,
                'cn'     => $user['common_name'],
                'o'      => $user['department'],
                'title'  => $user['designation'],
                'mobile' => $user['mobile'],
                'locked' => ($user['status'] === 'locked')? "No" : "Yes"
            ];
        }
        $offset += $pageSize;
    }
    return $allUsers;
}

// function fetchallUsersBatched()
// {
//     global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn;
//     $ds = ldap_connect($ldaphost);
//     ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
//     ldap_set_option($ds, LDAP_OPT_REFERRALS, 0);

//     $allUsers = [];

//     if ($ds && ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
//         $filter = "(&(objectClass=inetOrgPerson)(uid=*))";
//         $attributes = ['uid', 'mail', 'cn', 'o', 'title', 'mobile', 'nsAccountLock'];

//         $pageSize = 500; // batch size for paging
//         $cookie = '';



//         // Fetch all users in batches with paged LDAP
//         do {
//             ldap_control_paged_result($ds, $pageSize, true, $cookie);
//             $sr = ldap_search($ds, $user_dn, $filter, $attributes);
//             $entries = ldap_get_entries($ds, $sr);

//             for ($i = 0; $i < $entries['count']; $i++) {
//                 $user = $entries[$i];

//                 // Simplify user data into an array for easier filtering/sorting
//                 $allUsers[] = [

//                     'uid' => isset($user['uid']) && !empty($user['mail']) ? $user['uid'][0] : '',
//                     'mail' => isset($user['mail']) && !empty($user['mail']) ? $user['mail'][0] : '',
//                     'cn' => isset($user['cn']) && !empty($user['cn']) ? $user['cn'][0] : '',
//                     'o' => isset($user['o']) && !empty($user['o']) ? $user['o'][0] : '',
//                     'title' => isset($user['title']) & !empty($user['title']) ? $user['title'][0] : '',
//                     'mobile' => isset($user['mobile']) && !empty($user['mobile']) ? $user['mobile'][0] : '',
//                     'locked' => (isset($user['nsaccountlock'][0]) && $user['nsaccountlock'][0] === 'true')
//                 ];
//             }

//             ldap_control_paged_result_response($ds, $sr, $cookie);
//         } while ($cookie !== null && $cookie !== '');

//         ldap_close($ds);
//     }
//     return $allUsers;
// }

function removeUserAliasFullEmailFromDB($uid, $aliasEmail, $con=null){
    global $con;
    $result = $con->get_query("SELECT id, aliases FROM uid_aliases WHERE uid = '{$uid}' LIMIT 1");
    $fetchedRecord = [];
    while ($row = $result->fetch_assoc()) {
        $fetchedRecord["id"] = $row['id'];
        $fetchedRecord["aliases"] = json_decode($row['aliases'], true);
    }
    $fetchedRecord["aliases"] = array_values(array_diff($fetchedRecord["aliases"], [$aliasEmail]));
    $result = $con->update(
        'uid_aliases',
        [
            'aliases'  => json_encode($fetchedRecord["aliases"])
        ],
        "id = {$fetchedRecord["id"]}"
    );
    return $result; 
}

function createAccountNotifications( string $name, string $email, string $mobile ): void {
 global $con;
    $payload = json_encode([
        'name' => $name,
        'email' => $email,
        'mobile' => $mobile,
    ]);

    $con->insert('notification_tasks', [
        'notification_type' => 'SMS',
        'recipient'         => $mobile,
        'payload'           => $payload
    ]);

    $con->insert('notification_tasks', [
        'notification_type' => 'EMAIL',
        'recipient'         => $email,
        'payload'           => $payload
    ]);
}

?>
