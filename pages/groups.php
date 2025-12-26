<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include_once(__DIR__ . "/include.php");
require_once(__DIR__ . "/../common/include/db.php");
$_SESSION["currentPage"] = "All Groups";
$con = new Database();
// =======================
// Fetch groups from DB
// =======================
$all_data = [];

$sql = "
    SELECT 
        g.id,
        g.group_name AS cn,
        g.group_email AS mail,
        COUNT(gm.user_id) AS membercount
    FROM `groups` g
    LEFT JOIN group_members gm ON g.id = gm.group_id
    GROUP BY g.id
    ORDER BY g.group_name ASC
";

$result = $con->get_query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $all_data[] = [
            "cn" => $row['cn'],
            "mail" => $row['mail'],
            "membercount" => $row['membercount']
        ];
    }
} else {
    $all_data = [];
}

// Encode for front-end use
$json_data = json_encode($all_data);
$json_decoded = json_decode($json_data, TRUE);
?>

<!-- Hidden data for frontend (JS use) -->
<input type="hidden" id="allGroupsData" value='<?= json_encode($json_decoded) ?>'>

<div class="row">
   <div class="col-8">
      <h4 class="subheading">Groups List</h4>
   </div>

   <div class="col-4 text-right">
        <?php if (check_action_access()) { ?>
            <form id="createGroupForm" onsubmit="return createGroupSubmit(this);">
                <div class="btn-group">
                    <input type="text" class="form-control form-control-sm" name="gname" id="editGroupCname" placeholder="New Group Name" required />
                    <button type="submit" class="btn btn-sm btn-primary savecustbtn" style="width: 110px">
                        <i class="fa fa-plus"></i> Create
                    </button>
                    <button type="button" class="btn btn-sm btn-primary saveingspinnercustbtn" style="width: 125px; display:none;">
                        Creating... <i class="fa fa-spinner fa-spin"></i>
                    </button>
                </div>
            </form>
        <?php } ?>
    </div>

   <div class="col-12 mt-2">
      <div class="card">
         <div class="card-body p-3">
            <table id="example3" class="table table-hover my-0">
               <thead>
                  <tr>
                    <th>#</th>
                    <th>Group Name</th>
                    <th>Email</th>
                    <th># Members</th>
                    <th class="text-center">Action</th>
                  </tr>
               </thead>
               <tbody>
                  <?php 
                  $index = 0;
                  foreach ($json_decoded as $result) { ?>
                        <tr>
                            <td><?= ++$index; ?></td>
                            <td><?= htmlspecialchars($result["cn"]); ?></td>
                            <td><?= htmlspecialchars($result["mail"]); ?></td>
                            <td><?= htmlspecialchars($result["membercount"]); ?></td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <!-- Export Members -->
                                    <form class="form-inline" id="exportGroupForm_<?= htmlspecialchars($result["cn"]); ?>" 
                                          action="<?=$BASE_PATH;?>manage/groups.php" method="post" target="_blank">
                                        <input type="hidden" name="groupMail" value='<?= htmlspecialchars($result['mail']); ?>'>
                                        <input type="hidden" name="action" value="export_group_members">
                                        <button class="btn btn-primary btn-sm">
                                            <i class="fa fa-download" title="Download Group Member's Information"></i>
                                        </button>
                                    </form>

                                    <!-- Manage Members -->
                                    <div class="btn-group" role="group" aria-label="User Actions">
                                        <a href="javascript:void(0);">
                                            <button class="btn btn-warning btn-sm" data-open-sidebar="mySidebarsf" id="manage_group" 
                                                    data-target="#manage_group" 
                                                    onclick="openGroupManagePage('<?= htmlspecialchars($result['mail']); ?>')"  
                                                    title="Manage Group Members">
                                                <i class="fa fa-users"></i>
                                            </button>
                                        </a>

                                        <!-- Delete Group -->
                                        <?php if (check_action_access()) { ?>
                                        <button class="btn btn-danger btn-sm" 
                                                onclick="confirmGroupDelete('<?= htmlspecialchars($result['mail']); ?>')" 
                                                title="Delete Group">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                        <?php } ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                  <?php } ?>
               </tbody>
            </table>
         </div>
      </div>
   </div>
</div>
