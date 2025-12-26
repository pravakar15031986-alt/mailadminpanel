<?php
include_once(__DIR__ . "/../pages/include.php");
require_once(__DIR__ . "/../common/include/db.php");
$con = new Database();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) && !empty($_POST['action']) ? $_POST['action'] : '';

    switch ($action) {
        case 'remove_user_from_group':
            $uid = isset($_POST['uid']) && !empty($_POST['uid']) ? $_POST['uid'] : null;
            $groupMail = isset($_POST['groupMail']) && !empty($_POST['groupMail']) ? $_POST['groupMail'] : null;
            $response = removeMemberFromGroup($uid, $groupMail);
            echo json_encode($response);
            break;
        case 'add_user_to_group':
            $uid = isset($_POST['uid']) && !empty($_POST['uid']) ? $_POST['uid'] : null;
            $groupMail = isset($_POST['groupMail']) && !empty($_POST['groupMail']) ? $_POST['groupMail'] : null;
            $response = addMemberToGroup($uid, $groupMail);
            echo json_encode($response);
            break;
        case 'add_multiple_users_to_group':
            $file = $_FILES['file'];
            $groupMail = isset($_POST['groupMail']) && !empty($_POST['groupMail']) ? $_POST['groupMail'] : null;
            $response = addMultipleMembersToGroup($groupMail, $file);
            echo json_encode($response);
            break;
        case 'create_group':
            $cn = isset($_POST['gname']) ? trim($_POST['gname']) : null;
            $response = createGroup($cn);
            echo json_encode($response);
            break;
        case 'remove_group':
            $groupMail = isset($_POST['groupMail']) ? trim($_POST['groupMail']) : null;
            $response = deleteGroupByMail($groupMail);
            echo json_encode($response);
            break;
        case 'export_group_members':
            $groupMail = isset($_POST['groupMail']) ? trim($_POST['groupMail']) : null;
            export_group_members_csv($groupMail);
            break;
        default:
            http_response_code(400);
            echo "Invalid action.";
            break;
    }

    exit;
}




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
    case "import_form":
        print_import_form();
        break;
    default:
        print_invalid_request_error("Invalid Form Requested.");
}




function print_import_form()
{
?>
    <form id="importGroupsForm" class="p-3" method="post" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="file" class="form-label">File</label>
            <input type="file" class="form-control" name="file" id="file" />
        </div>
        <button type="button" class="btn btn-primary">Preview</button>

        <div class="row">
            <div class="col-12">
                <h6>Preview Area</h6>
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
    <form id="createGroupForm" onsubmit="return createGroupSubmit(this);">
        <div class="mb-3">
            <label for="editGroupCname" class="form-label">Group Name</label>
            <input type="text" class="form-control" name="gname" id="editGroupCname" placeholder="Enter Group Name" />
        </div>
        <button type="submit" class="btn btn-primary savecustbtn">Save</button>
        <button type="button" class="btn btn-primary saveingspinnercustbtn" style="display:none;">Saving...<i class="fa fa-spinner fa-spin"></i></button>
    </form>
    <?php
}



function print_edit_form($uid)
{
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $group_dn, $user_dn;

    // To Select Users To Add In Group
    $all_data = [];
    $ds = ldap_connect("$ldaphost");
    if ($ds) {
        // binding to ldap server
        $r = ldap_bind($ds, $ldapadmin_username, $ldapadmin_password);

        // verify and get data
        if ($r) {
            $filterUID = "(uid=*)";
            $attrib = array('mail', 'cn');
            $sr = ldap_search($ds, $user_dn, $filterUID, $attrib);
            $info = ldap_get_entries($ds, $sr);
            $dn = $info['count'];
            for ($i = 0; $i < $dn; $i++) {
                $all_data[] = array(
                    "mail" => $info[$i]['mail'][0],
                    "cn" => $info[$i]['cn'][0]
                );
            }
        } else {
            echo "LDAP bind failed...";
        }

        ldap_close($ds);
    }

    $AllUsersData = $all_data;

    $ds = ldap_connect($ldaphost);
    if ($ds) {
        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
        $r = ldap_bind($ds, $ldapadmin_username, $ldapadmin_password);
        if ($r) {
            // Search in the group DN
            $filter = "(mail=$uid)";
            $sr = ldap_search($ds, $group_dn, $filter);
            $info = ldap_get_entries($ds, $sr);
            $ALL_MEMBERS = [];
            $ALL_EMAILS = [];
            if ($info['count'] > 0) {
                $group = $info[0]; // found group
                foreach ($group['uniquemember'] as $key => $member_dn) {
                    if ($key === 'count') continue; // skip the 'count' index
                    $user_result = ldap_read($ds, $member_dn, "(objectClass=inetOrgPerson)");
                    $user_entries = ldap_get_entries($ds, $user_result);
                    if ($user_entries['count'] > 0) {
                        $entry = $user_entries[0];
                        $user_cn = isset($entry['cn'][0]) && !empty($entry['cn'][0]) ? $entry['cn'][0] : 'Unknown';
                        $user_mail = isset($entry['mail'][0]) && !empty($entry['mail'][0]) ? $entry['mail'][0] : 'No email';
                        $ALL_MEMBERS[] = [
                            "cn" => $user_cn,
                            "mail" => $user_mail,
                            "member_dn" => $member_dn
                        ];
                        if (!in_array($user_mail, $ALL_EMAILS)) {
                            array_push($ALL_EMAILS, $user_mail);
                        }
                    }
                }

                if (check_action_access()) {
    ?>
                    <form class="row mb-4" method="post" id="addUserToGroupFOrm" onsubmit="return addUserToGroup(this)">
                        <div class="col-10">
                            <input type="hidden" name="groupMail" value="<?= htmlspecialchars($uid); ?>">
                            <select name="uid" id="usersOfManageGroup" class="form-select form-select-sm mb-3" style="width: 100%;" aria-label=".form-select-sm example">
                                <option value="" selected disabled>Select Users</option>
                                <?php
                                foreach ($AllUsersData as $eachUser) {
                                    if (!in_array($eachUser['mail'], $ALL_EMAILS)) {
                                        echo "<option value='{$eachUser["mail"]}'> {$eachUser['cn']} ( {$eachUser['mail']} ) </option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-2">
                            <button type="submit" class="btn btn-primary">Add</button>
                            <button type="button" class="btn btn-primary saveingspinnercustbtn" style="display:none;">Saving...<i class="fa fa-spinner fa-spin"></i></button>
                        </div>
                    </form>
                    <form class="row mb-4" method="post" id="addMulitipleUsersToGroupForm" onsubmit="return addMultiUsersToGroup(this)">
                        <h6>Impor Group Members</h6>
                        <div class="col-12">
                            <a href="<?=$BASE_PATH;?>assets/data/import_group_member.csv" download title="Download Sample CSV"><i class="fa fa-download"></i></a>
                            <input type="hidden" name="groupMail" id="GroupForBulkAddMembers" value="<?= htmlspecialchars($uid); ?>">
                        </div>
                        <div class="col-6">
                            <input type="file" name="fileGroup" id="fileGroup">
                        </div>
                        <div class="col-6">
                            <button type="submit" class="btn btn-primary">Import Members</button>
                        </div>
                    </form>
                <?php
                }
                ?>
                <table id="group_members_table" class="table table-hover my-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <?php if (check_action_access()) { ?>
                                <th>Actions</th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i = 1;
                        foreach ($ALL_MEMBERS as $eachROw) {
                        ?>
                            <tr>
                                <td><?= $i++; ?></td>
                                <td><?= htmlspecialchars($eachROw["cn"]); ?></td>
                                <td><?= htmlspecialchars($eachROw["mail"]); ?></td>
                                <?php if (check_action_access()) { ?>
                                    <td>
                                        <div class="btn-group-vertical" role="group" aria-label="User Actions">
                                            <button class="btn btn-danger btn-sm" onclick="confirmMemberDelete('<?= htmlspecialchars($uid); ?>', '<?= htmlspecialchars($eachROw['mail']); ?>')">Delete</button>
                                        </div>
                                    </td>
                                <?php } ?>
                            </tr>
                        <?php
                        }
                        ?>
                    </tbody>
                </table>
<?php
            }
        } else {
            echo "<div class='alert alert-danger'>LDAP bind failed.</div>";
        }
        ldap_close($ds);
    } else {
        echo "<div class='alert alert-danger'>Failed to connect to LDAP server.</div>";
    }
}

// Below Are the submit Function Handlers

function addMemberToGroup($uid, $groupMail)
{
    if (!$uid || !$groupMail) {
        return ['success' => false, 'message' => 'Missing uid or groupMail'];
    }
    if (strpos($uid, '@') !== false) {
        $uid = explode('@', $uid)[0];
    }

    global $con;

    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $group_dn, $user_dn;

    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        return ['success' => false, 'message' => 'Unable to connect to LDAP server'];
    }
    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

    if (!ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'LDAP bind failed'];
    }

    // Search group DN by mail attribute
    $filter = "(mail=" . ldap_escape($groupMail, '', LDAP_ESCAPE_FILTER) . ")";
    $sr = ldap_search($ds, $group_dn, $filter, ['cn']);
    $entries = ldap_get_entries($ds, $sr);

    if ($entries['count'] === 0) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'Group not found'];
    }

    $groupCN = $entries[0]['cn'][0];
    $groupDN = "cn=$groupCN,$group_dn";

    // Construct user DN
    $userDN = "uid=$uid,$user_dn";

    // Prepare modification: add uniqueMember
    $entry = ['uniqueMember' => $userDN];

    $r = ldap_mod_add($ds, $groupDN, $entry);

    ldap_close($ds);

    if ($r) { // $r likely indicates success from a preceding LDAP operation
    try {
        // --- SECURE DATABASE LOGIC ---

        // 1. Securely find the user's ID.
        $userFound = $con->select_first('users', 'id', "uid = ?", [$uid], "s");

        // 2. Securely find the group's ID.
        $groupFound = $con->select_first('`groups`', 'id', "group_email = ?", [$groupMail], "s");

        // 3. If both were found, proceed to insert the membership.
        if ($userFound && $groupFound) {
            $userData = $con->result; // Get result from the last successful select
            
            // Note: The previous select overwrote $con->result, so we need to re-fetch the user data.
            // A better long-term solution would be for select_first to return the data directly.
            $con->select_first('users', 'id', "uid = ?", [$uid], "s");
            $userData = $con->result;

            $con->select_first('`groups`', 'id', "group_email = ?", [$groupMail], "s");
            $groupData = $con->result;

            $membershipData = [
                'user_id'  => $userData['id'],
                'group_id' => $groupData['id']
            ];

            // 4. Securely insert the new membership and check for success.
            $userId  = (int) $membershipData['user_id'];
            $groupId = (int) $membershipData['group_id'];

            $insertSuccess = $con->get_query(
                "INSERT IGNORE INTO group_members (user_id, group_id) VALUES ($userId, $groupId)"
            );

            if ($insertSuccess) {
                return ['success' => true, 'message' => "User '{$uid}' successfully added to group '{$groupMail}'."];
            } else {
                return ['success' => false, 'message' => 'Failed to save membership to the database. The user may already be in the group.'];
            }
        } else {
            // Provide a more specific error message.
            if (!$userFound) {
                return ['success' => false, 'message' => "Could not add user to group: User '{$uid}' not found in the database."];
            } else {
                return ['success' => false, 'message' => "Could not add user to group: Group '{$groupMail}' not found in the database."];
            }
        }
        // --- END OF SECURE DATABASE LOGIC ---

    } catch (Exception $e) {
        return ['success' => false, 'message' => 'A database error occurred: ' . $e->getMessage()];
    }
} else {
    // LDAP operation failed
    return ['success' => false, 'message' => 'Failed to add user to group in LDAP.'];
}
}

function removeMemberFromGroup($uid, $groupMail)
{

    if (!$uid || !$groupMail) {
        return ['success' => false, 'message' => 'Missing uid or groupMail'];
    }
    if (strpos($uid, '@') !== false) {
        $uid = explode('@', $uid)[0];
    }

    global $con;

    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $group_dn, $user_dn;

    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        return ['success' => false, 'message' => 'Unable to connect to LDAP server'];
    }
    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

    if (!ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'LDAP bind failed'];
    }

    // Search group DN by mail attribute
    $filter = "(mail=" . ldap_escape($groupMail, '', LDAP_ESCAPE_FILTER) . ")";
    $sr = ldap_search($ds, $group_dn, $filter, ['cn']);
    $entries = ldap_get_entries($ds, $sr);

    if ($entries['count'] === 0) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'Group not found'];
    }

    $groupCN = $entries[0]['cn'][0];
    $groupDN = "cn=$groupCN,$group_dn";

    // Construct user DN
    $userDN = "uid=$uid,$user_dn";

    // Prepare modification: delete uniqueMember
    $entry = ['uniqueMember' => $userDN];

    $r = ldap_mod_del($ds, $groupDN, $entry);

    ldap_close($ds);

    if ($r) { // LDAP removal succeeded
    try {
        // --- SECURE DATABASE LOGIC ---

        // 1. Find the user's ID
        $userFound = $con->select_first('users', 'id', "uid = ?", [$uid], "s");
        if (!$userFound) {
            return ['success' => false, 'message' => "Could not remove user from group: User '{$uid}' not found in the database."];
        }
        $userId = (int)$con->result['id'];

        // 2. Find the group's ID
        $groupFound = $con->select_first('`groups`', 'id', "group_email = ?", [$groupMail], "s");
        if (!$groupFound) {
            return ['success' => false, 'message' => "Could not remove user from group: Group '{$groupMail}' not found in the database."];
        }
        $groupId = (int)$con->result['id'];

        // 3. Delete the membership record using correct columns
        $whereClause = "user_id = ? AND group_id = ?";
        $params = [$userId, $groupId];
        $types = "ii";

        $deletedRowCount = $con->delete('group_members', $whereClause, $params, $types);

        // 4. Check if a row was actually deleted
        if ($deletedRowCount > 0) {
            return ['success' => true, 'message' => "User '{$uid}' successfully removed from group '{$groupMail}' in the database."];
        } else {
            return ['success' => true, 'message' => "User '{$uid}' was not a member of the group in the database."];
        }

        // --- END OF SECURE DATABASE LOGIC ---

    } catch (Exception $e) {
        return ['success' => false, 'message' => 'A database error occurred: ' . $e->getMessage()];
    }
} else {
    // LDAP operation failed
    return ['success' => false, 'message' => 'Failed to remove user from group in LDAP.'];
}

}

function createGroup($cn)
{
    if (!$cn) {
        return ['success' => false, 'message' => 'Group name is required.'];
    }

    global $con;


    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $group_dn, $domain;

    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        return ['success' => false, 'message' => 'Unable to connect to LDAP server.'];
    }

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

    // Bind to LDAP server
    $bind = ldap_bind($ds, $ldapadmin_username, $ldapadmin_password);
    if (!$bind) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'LDAP bind failed.'];
    }

    $dn = 'cn=' . $cn . ',' . $group_dn;

    $info = [
        'cn' => $cn,
        'objectclass' => ['top', 'groupOfUniqueNames', 'mailGroup'],
        'mail' => $cn . $domain
    ];

     $result = ldap_add($ds, $dn, $info);

    if ($result) {
        ldap_close($ds);

        try {
            $groupData = [
                'group_name'  => $cn,
                'group_email' => $cn . $domain
            ];
            
            // Call the new, simple, and secure insert method
            $db_success = $con->insert('`groups`', $groupData);

            if ($db_success) {
                // Now that the simple insert returns true, this message can be sent without a crash.
                return ['success' => true, 'message' => "Group '{$cn}' created in LDAP and database."];
            } else {
                return ['success' => false, 'message' => "Group '{$cn}' created in LDAP, but failed to save to the database."];
            }

        } catch (Exception $e) {
            // This will catch any unexpected database errors
            return ['success' => false, 'message' => "Group '{$cn}' created in LDAP, but a database error occurred: " . $e->getMessage()];
        }

    } else {
        return ['success' => false, 'message' => 'Group creation failed in LDAP.'];
    }
}

function deleteGroupByMail($groupMail)
{
    if (!$groupMail) {
        return ['success' => false, 'message' => 'Group mail is required.'];
    }

    global $con;


    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $group_dn;

    $ds = ldap_connect($ldaphost);
    if (!$ds) {
        return ['success' => false, 'message' => 'Unable to connect to LDAP server.'];
    }

    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

    if (!ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'LDAP bind failed.'];
    }

    // Search for group by mail to get the CN
    $filter = "(mail=" . ldap_escape($groupMail, '', LDAP_ESCAPE_FILTER) . ")";
    $sr = ldap_search($ds, $group_dn, $filter, ['cn']);
    $entries = ldap_get_entries($ds, $sr);

    if ($entries['count'] === 0) {
        ldap_close($ds);
        return ['success' => false, 'message' => 'Group not found with mail: ' . $groupMail];
    }

    $cn = $entries[0]['cn'][0];
    $dn = "cn=$cn,$group_dn";

    $result = ldap_delete($ds, $dn);
    ldap_close($ds);

    if ($result) {
    try {
        // --- SECURE DATABASE LOGIC ---
        // 1. Define the WHERE clause with a placeholder to prevent SQL injection.
        $whereClause = "group_email = ?";

        // 2. Place the data into a parameters array.
        $params = [$groupMail];

        // 3. Define the data type ('s' for string).
        $types = "s";

        // 4. Call the secure delete method.
        $deletedRowCount = $con->delete('`groups`', $whereClause, $params, $types);

        // 5. Check if any rows were actually deleted.
        if ($deletedRowCount > 0) {
            return ['success' => true, 'message' => "Group '{$groupMail}' deleted from LDAP and database."];
        } else {
            return ['success' => true, 'message' => "Group '{$groupMail}' deleted from LDAP, but was not found in the database."];
        }
        // --- END OF SECURE DATABASE LOGIC ---

    } catch (Exception $e) {
        // This catches any fatal database errors.
        return ['success' => false, 'message' => "Group '{$groupMail}' deleted from LDAP, but a database error occurred: " . $e->getMessage()];
    }
} else {
    // Use the specific LDAP error for better debugging.
    $ldap_error = ldap_error($ds); // Assuming $ds is available here
    return ['success' => false, 'message' => "Group deletion failed in LDAP: {$ldap_error}"];
}
}


function export_group_members_csv($groupMail)
{
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $group_dn;

    $ALL_MEMBERS = [];

    // Connect to LDAP
    $ds = ldap_connect($ldaphost);
    if ($ds) {
        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

        $r = ldap_bind($ds, $ldapadmin_username, $ldapadmin_password);
        if ($r) {
            // Find group by mail
            $filter = "(mail=$groupMail)";
            $sr = ldap_search($ds, $group_dn, $filter);
            $info = ldap_get_entries($ds, $sr);

            if ($info['count'] > 0) {
                $group = $info[0];
                if (isset($group['uniquemember'])) {
                    foreach ($group['uniquemember'] as $key => $member_dn) {
                        if ($key === 'count') continue;

                        // Fetch full user info
                        $attributes = ['uid', 'mail', 'cn', 'o', 'title', 'mobile', 'nsAccountLock'];
                        $user_result = ldap_read($ds, $member_dn, "(objectClass=inetOrgPerson)", $attributes);
                        $user_entries = ldap_get_entries($ds, $user_result);

                        if ($user_entries['count'] > 0) {
                            $entry = $user_entries[0];

                            $ALL_MEMBERS[] = [
                                'uid' => isset($entry['uid'][0]) && !empty($entry['uid'][0]) ? $entry['uid'][0] : '',
                                'mail' => isset($entry['mail'][0]) && !empty($entry['mail'][0]) ? $entry['mail'][0] : '',
                                'cn' => isset($entry['cn'][0]) & !empty($entry['cn'][0]) ? $entry['cn'][0] : '',
                                'o' => isset($entry['o'][0]) && $entry['o'][0] ? $entry['o'][0] : '',
                                'title' => isset($entry['title'][0]) && !empty($entry['title'][0]) ? $entry['title'][0] : '',
                                'mobile' => isset($entry['mobile'][0]) && !empty($entry['mobile'][0]) ? $entry['mobile'][0] : '',
                                'nsaccountlock' => isset($entry['nsaccountlock'][0]) && !empty($entry['nsaccountlock'][0]) ? $entry['nsaccountlock'][0] : '',
                            ];
                        }
                    }
                }
            } else {
                echo "No group found with mail: $groupMail";
                ldap_close($ds);
                return;
            }
        } else {
            echo "LDAP bind failed.";
            ldap_close($ds);
            return;
        }
        ldap_close($ds);
    } else {
        echo "Failed to connect to LDAP server.";
        return;
    }

    // Output CSV headers
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="group_members.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['#', 'UID', 'Email', 'Common Name', 'Organization', 'Designation', 'Mobile', 'Account Locked']);

    $i = 1;
    foreach ($ALL_MEMBERS as $member) {
        fputcsv($output, [
            $i++,
            $member['uid'],
            $member['mail'],
            $member['cn'],
            $member['o'],
            $member['title'],
            $member['mobile'],
            $member['nsaccountlock'],
        ]);
    }

    fclose($output);
    exit();
}

function addMultipleMembersToGroup($groupMail, $file)
{
    if (!$groupMail || !$file || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Invalid file or missing groupMail'];
    }

    $successCount = 0;
    $failures = [];

    $csvData = file_get_contents($file['tmp_name']);
    $rows = array_map('str_getcsv', explode("\n", $csvData));
    $header = array_map('trim', $rows[0]); // Header row

    // Find which column contains the UID or Email
    $uidIndex = null;
    foreach ($header as $i => $column) {
        if (strtolower($column) === 'uid' || strtolower($column) === 'email') {
            $uidIndex = $i;
            break;
        }
    }

    if ($uidIndex === null) {
        return ['success' => false, 'message' => 'CSV must contain "uid" or "email" column'];
    }

    for ($i = 1; $i < count($rows); $i++) {
        $row = $rows[$i];
        if (!isset($row[$uidIndex])) continue;

        $uidOrEmail = trim($row[$uidIndex]);
        if (empty($uidOrEmail)) continue;

        $response = addMemberToGroup($uidOrEmail, $groupMail);
        if ($response['success']) {
            $successCount++;
        } else {
            $failures[] = [
                'user' => $uidOrEmail,
                'error' => $response['message']
            ];
        }
    }

    return [
        'success' => true,
        'message' => "$successCount users added to group",
        'failures' => $failures
    ];
}
