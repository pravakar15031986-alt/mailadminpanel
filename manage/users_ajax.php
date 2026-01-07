
<?php
include_once(__DIR__ . "/../pages/include.php");
require_once(__DIR__ . "/../common/include/db.php");

$con = new Database();

$start = (isset($_POST['start']) && !empty($_POST['start'])) ? intval($_POST['start']) : 0;
$length = (isset($_POST['length']) && !empty($_POST['length'])) ? intval($_POST['length']) : 10;
$searchValue = (isset($_POST['search']['value']) && !empty($_POST['search']['value'])) ? trim($_POST['search']['value']) : '';
$draw = (isset($_POST['draw']) && !empty($_POST['draw'])) ? intval($_POST['draw']) : 1;

// --- Get Total Records ---
$totalRecordsResult = $con->get_query("
    SELECT COUNT(DISTINCT u.id) AS total 
    FROM users u
    LEFT JOIN uid_aliases ua ON u.id = ua.user_id
");
$recordsTotal = $totalRecordsResult->fetch_assoc()['total'];

// --- Base Query ---
$baseQuery = "
    FROM users u
    LEFT JOIN uid_aliases ua ON u.id = ua.user_id
";

// --- Search Filtering ---
$whereClause = "";
if ($searchValue !== '') {
    $searchTerm = $con->escape_string($searchValue);
    $whereClause = "
        WHERE (
            u.uid LIKE '%{$searchTerm}%' 
            OR u.common_name LIKE '%{$searchTerm}%' 
            OR u.mobile LIKE '%{$searchTerm}%' 
            OR u.designation LIKE '%{$searchTerm}%'
            OR u.department LIKE '%{$searchTerm}%'
            OR ua.aliases LIKE '%{$searchTerm}%'
        )
    ";
}
   // Convert KB → human readable
 function formatSizeKB($kb) {
        if ($kb <= 0) return "0 MB";
        return round($kb / 1024, 2) . " MB";
    }
// --- Get Filtered Record Count ---
$filteredQuery = "
    SELECT COUNT(DISTINCT u.id) AS total
    {$baseQuery}
    {$whereClause}
";
$filteredRecordsResult = $con->get_query($filteredQuery);
$recordsFiltered = $filteredRecordsResult->fetch_assoc()['total'];

// --- Fetch Paginated Data ---
$dataQuery = "
    SELECT 
        u.uid,
        u.common_name, 
        u.designation, 
        u.department, 
        u.mobile, 
        u.status, 
        u.assigned_quota,
        (CAST(u.assigned_quota AS SIGNED) - CAST(u.used_quota AS SIGNED) ) as remaining_quota,
        ua.aliases,
        ua.is_primary
    {$baseQuery}
    {$whereClause}
    ORDER BY u.common_name ASC
    LIMIT {$length} OFFSET {$start}
";
$dbResult = $con->get_query($dataQuery);



$usersFromDb = [];
$uidsForLdap = [];
while ($user = $dbResult->fetch_assoc()) {
    $usersFromDb[] = $user;
    $uidsForLdap[] = $user['uid'];
}

// --- Fetch Photos for the Current Page of Users from Database ---
$photosFromDb = [];
if (!empty($uidsForLdap)) {
    // Fetch user IDs for the UIDs
    $uidsStr = implode("','", array_map([$con, 'escape_string'], $uidsForLdap));
    $photoQuery = "
        SELECT up.user_id, up.photo, u.uid
        FROM user_photo up
        INNER JOIN users u ON up.user_id = u.id
        WHERE u.uid IN ('{$uidsStr}')
    ";
    $photoResult = $con->get_query($photoQuery);
    while ($row = $photoResult->fetch_assoc()) {
        $photosFromDb[$row['uid']] = base64_encode($row['photo']); // encode binary to base64
    }
}


$data = [];
foreach ($usersFromDb as $user) {
    $photo = isset($photosFromDb[$user['uid']]) ? $photosFromDb[$user['uid']] : null;


    $uid = htmlspecialchars($user['uid']);
    $cn = htmlspecialchars($user['common_name']);
    $mail = htmlspecialchars($user['uid'] . $domain);
    $title = htmlspecialchars($user['designation'] ?: 'Not Available');
    $o = htmlspecialchars($user['department'] ?: 'Not Available');
    $mobile = htmlspecialchars($user['mobile']);
    $locked = ($user['status'] === 'locked');
   // Calculate quota using database values only
    $assignedKB  = (int)$user['assigned_quota'];     // already KB
    $usedKB  = (int)$user['used_quota'];     // already KB
    $remainingKB = $assignedKB - $used_quota;    // already KB
    // $usedKB      = max(0, $assignedKB - $remainingKB);

 

    $quotaValue = formatSizeKB($usedKB) . " / " . formatSizeKB($assignedKB);


    // $quotaValue = round($user['assigned_quota'] / (1024 * 1024), 2) . " GB";
    // $quotaValue = round($user['assigned_quota'] / 1024, 2) . " MB";


    $aliases = !empty($user['aliases']) ? json_decode($user['aliases'], true) : [];


    if ($photo) {
        $photoHtml = "<img src='data:image/jpeg;base64,{$photo}' alt='User Photo' style='width:35px;height:35px;border-radius:50%;'";
    } else {
        $photoHtml = "<img src='./manage/avatar.php?name=" . urlencode($cn) . "' alt='Default Avatar' style='width:35px;height:35px;border-radius:50%;'";
    }
    if (function_exists('check_action_access') && check_action_access()) {
        $photoHtml .= " data-open-sidebar='mySidebarsf' onclick=\"openSidebar('mySidebarsf3', '675px');openChangePhoto('{$uid}', this)\"";
    }
    $photoHtml .= " />";


    // Aliases HTML
    $aliasesHtml = !empty($aliases) ? implode(', ', array_map('htmlspecialchars', $aliases)) : "N/A";
    if (function_exists('check_action_access') && check_action_access()) {
        $encodedAliases = base64_encode(json_encode($aliases));
        $aliasesHtml .= ' <a href="javascript:void(0);" data-open-sidebar="mySidebarsf" onclick="openSidebar();openManageAlaiasModal(\'' . $uid . '\', \'' . $encodedAliases . '\')"><i title="Add / Edit Aliases" class="fa fa-pencil"></i></a>';
    }

    // Status HTML with toggle lock buttons
    $statusHtml = $locked ? "Locked" : "Active";
    if (function_exists('check_action_access') && check_action_access()) {
        if ($locked) {
            $statusHtml .= ' <a href="javascript:void(0);" onclick="toggleUserLock(\'' . $uid . '\', false)"><i class="fa fa-unlock" title="Activate ThisAccount."></i></a>';
        } else {
                $statusHtml .= ' <a href="javascript:void(0);" onclick="toggleUserLock(\'' . $uid . '\', true)"><i class="fa fa-lock" title="Lock This Account."></i></a>';
         }
    }

    // Quota HTML
    $quotaHtml = htmlspecialchars($quotaValue);
    if (function_exists('check_action_access') && check_action_access()) {
        $quotaHtml = '<a href="javascript:void(0);" data-open-sidebar="mySidebarsf" onclick="openSidebar();openUserEditQuotaModal(\'' . $uid . '\', \'' . htmlspecialchars($quotaValue) . '\')">' . $quotaHtml . '</a>';
    }

    // Action buttons
    $actionButtonsHtml = '';
    if (function_exists('check_action_access') && check_action_access()) {
        $actionButtonsHtml = '<div class="btn-group">
            <button class="btn btn-primary btn-sm" title="Edit User" onclick="openSidebar();openUserEditModal(\'' . $uid . '\')"><i class="fa fa-pencil-square-o"></i></button>
            <button class="btn btn-danger btn-sm" title="Delete User" onclick="confirmUserDelete(\'' . $uid . '\')"><i class="fa fa-trash-o"></i></button>
            <button class="btn btn-warning btn-sm" title="Change User Password" onclick="openSidebar();openUserChangePasswordModal(\'' . $uid . '\')"><i class="fa fa-key"></i></button>
        </div>';
    }

    $row = [
        $photoHtml,
        $cn,
        $uid,
        '<div><small><i class="fa fa-envelope-o"></i> ' . $mail . '</small></div><div><small><i class="fa fa-phone"></i> ' . $mobile . '</small></div>',
        '<div><small><i class="fa fa-briefcase"></i> ' . $title . '</small></div><div><small><i class="fa fa-building-o"></i> ' . $o . '</small></div>',
        $aliasesHtml,
        $statusHtml,
        $quotaHtml
    ];

    if ($actionButtonsHtml) {
        $row[] = $actionButtonsHtml;
    }

    $data[] = $row;
}

echo json_encode([
    "draw" => $draw,
    "recordsTotal" => $recordsTotal,
    "recordsFiltered" => $recordsFiltered,
    "data" => $data
]);
