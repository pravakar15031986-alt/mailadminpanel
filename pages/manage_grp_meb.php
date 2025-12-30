<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include_once(__DIR__ . "/include.php");
require_once(__DIR__ . "/../common/include/db.php");

$_SESSION["currentPage"] = "All Groups";
$con = new Database();

// 1) Fetch all groups (for hidden JSON, if needed in JS)
$allGroups = [];

// Prepare query: get all groups with member count
$sql = "
    SELECT g.id, g.group_name, g.group_email, 
           COUNT(m.user_id) AS membercount
    FROM `groups` g
    LEFT JOIN group_members m ON g.id = m.group_id
    GROUP BY g.id, g.group_name, g.group_email
    ORDER BY g.group_name
";

// Execute query
$groupsRes = $con->get_query($sql);

// Fetch results
if ($groupsRes) {
    while ($row = $groupsRes->fetch_assoc()) {
        $allGroups[] = [
            'cn' => $row['group_name'],
            'mail' => $row['group_email'],
            'membercount' => (int)$row['membercount']
        ];
    }
}

$json_data = json_encode($allGroups);


// 2) Validate incoming request
$formName = $_GET['form_name'] ?? '';
$uid = $_GET['uid'] ?? '';
if ($formName !== 'edit' || !$uid) {
    echo "<div class='alert alert-danger'>Invalid request.</div>";
    exit;
}

// 3) Fetch all users for dropdown (use 'uid' instead of 'email')
$AllUsersData = [];
$usersRes = $con->get_query("
    SELECT uid, CONCAT(first_name, ' ', last_name) AS cn
    FROM users
    ORDER BY first_name, last_name
");
while ($row = $usersRes->fetch_assoc()) {
    $AllUsersData[] = [
        'uid'  => $row['uid'],
        'cn'   => $row['cn'],
        'mail' => $row['uid']  // uid acts as email
    ];
}

/// 4) Fetch current group members
$ALL_MEMBERS = [];
$ALL_EMAILS  = [];

// Get the group ID based on the group email (passed in $uid)
if ($con->select_first('`groups`', 'id, group_name', "group_email = ?", [$uid], "s")) {
    $groupRowRes = $con->result; // <-- fetch the actual row
    $groupId = (int)$groupRowRes['id'];

    // Query members using prepared statement to avoid SQL injection
    $membersRes = $con->get_query("
        SELECT u.uid, CONCAT(u.first_name,' ',u.last_name) AS cn
        FROM group_members gm
        INNER JOIN users u ON gm.user_id = u.id
        WHERE gm.group_id = $groupId
        ORDER BY u.first_name, u.last_name
    ");

    if ($membersRes) {
        while ($mRow = $membersRes->fetch_assoc()) {
            $ALL_MEMBERS[] = [
                'cn'   => $mRow['cn'],
                'mail' => $mRow['uid']  // Using UID as email
            ];
            $ALL_EMAILS[] = $mRow['uid'];
        }
    }
} else {
    echo "<div class='alert alert-danger'>Group not found in database: " . htmlspecialchars($uid) . "</div>";
    exit;
}


// Helper to render the “add single user” form
function renderAddToGroupForm(string $groupMail, array $allUsers, array $memberEmails) {
    ?>
    <form id="addUserToGroupForm" onsubmit="return addUserToGroup(this)">
        <input type="hidden" name="groupMail" value="<?= htmlspecialchars($groupMail) ?>">
        <div class="btn-group">
            <select name="uid" id="usersOfManageGroup" class="form-select form-select-sm select2" style="width:300px;">
                <option disabled selected>Select Users</option>
                <?php foreach ($allUsers as $u):
                    if (!in_array($u['mail'], $memberEmails)): ?>
                    <option value="<?= htmlspecialchars($u['uid']) ?>">
                        <?= htmlspecialchars($u['cn']) ?> (<?= htmlspecialchars($u['mail']) ?>)
                    </option>
                <?php endif; endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">Add</button>
            <button type="button" class="btn btn-sm btn-primary saveingspinnercustbtn" style="display:none;">
                Saving… <i class="fa fa-spinner fa-spin"></i>
            </button>
        </div>
    </form>
    <?php
}

?>

<input type="hidden" id="allGroupsData" value='<?= htmlspecialchars($json_data, ENT_QUOTES) ?>'>

<div class="row mb-3">
    <div class="col-6 my-auto">
        <h4 class="subheading mb-0"><a href="dashboard.php#groups" class="cutbgdgp">Group</a> / <?= htmlspecialchars($uid) ?></h4>
    </div>
    <div class="col-6 my-auto text-end">
        <div class="d-flex justify-content-end">
            <?php renderAddToGroupForm($uid, $AllUsersData, $ALL_EMAILS); ?>
            &nbsp;&nbsp; <button type="button" id="showImpfmarea" class="btn btn-sm btn-primary"><i class="fa fa-upload"></i> Import Members</button>
        </div>
    </div>
</div>

<!-- Bulk CSV import form -->
<form method="post" id="addMulitipleUsersToGroupForm" onsubmit="return addMultiUsersToGroup(this)" style="display:none;">
    <div class="imporcsvArea">
        <div id="upload-area" class="upload-box">
            <i class="fa fa-close fileclosed" id="hideImpfmarea"></i>
            <input type="file" name="fileGroup" id="fileGroup" accept=".csv" hidden>
            <i class="bi bi-upload" style="font-size: 2rem;"></i>
            <p class="mb-2">Drag and Drop file here or <a href="#" id="chooseFile" class="chosefiles">Choose file</a></p>
            <small class="text-muted">Supported format: CSV &nbsp; | &nbsp; Maximum size: 30MB</small>
            <div class="downsampCsv">
                <a href="<?=$BASE_PATH;?>assets/data/import_group_member.csv" download title="Download Sample CSV">
                    <i class="fa fa-download"></i> Download Sample CSV! 
                </a>
            </div>
            <div class="progress-container mt-3" id="progressSection">
                <div class="file-info mb-1">
                    <span id="fileName">YourFile.csv</span>
                    <span id="fileSize">0 MB</span>
                </div>
                <div class="progress">
                    <div id="progressBar" class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                        aria-valuemin="0" aria-valuemax="100">0%
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" name="groupMail" id="GroupForBulkAddMembers" value="<?= htmlspecialchars($uid); ?>">
    </div>
    <div class="text-center mt-3 mb-4">
        <button type="submit" class="btn btn-primary mainfileimprtbtns" style="display:none;">Import Members</button>
    </div>
</form>

<!-- Current group members table -->
<div class="card">
    <div class="card-body p-3">
        <table id="group_members_table" class="table table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <?php if (check_action_access()): ?><th class="text-center">Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php $i=1; foreach ($ALL_MEMBERS as $m): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><?= htmlspecialchars($m['cn']) ?></td>
                        <td><?= htmlspecialchars($m['mail']) ?></td>
                        <?php if (check_action_access()): ?>
                            <td class="text-center">
                                <button 
                                    class="btn btn-danger btn-sm"
                                    onclick="confirmMemberDelete('<?= htmlspecialchars($uid) ?>','<?= htmlspecialchars($m['mail']) ?>')">
                                    Delete
                                </button>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    $('#group_members_table').DataTable({});
});
</script>
