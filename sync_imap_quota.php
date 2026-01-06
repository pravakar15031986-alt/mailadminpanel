<?php
require_once __DIR__ . "/common/include.php";
require_once __DIR__ . "/common/include/db.php";

header("Content-Type: text/html; charset=utf-8");

echo "<h1 style='font-family:Arial;'>IMAP Quota Synchronization</h1><hr>";

$db = new Database();

$imaphost            = getEnvValue("IMAPHOST");
$imapport            = getEnvValue("IMAPPORT");
$cyrusadmin_username = getEnvValue("CYRUSADMIN_USERNAME");
$cyrusadmin_password = getEnvValue("CYRUSADMIN_PASSWORD");
$domain              = getEnvValue("DOMAIN");
$disableArchive      = (bool)getEnvValue("CREATE_ARCHIVE", "0");
$BASE_PATH      = getEnvValue("APPLICATION_PATH", "/admin-pravas/");

// Fetch all users from DB
$users = $db->get_query("SELECT uid, common_name FROM users ORDER BY id ASC");

echo "
<table border='1' cellpadding='6' cellspacing='0' style='border-collapse:collapse; width:100%;'>
<thead style='background:#e8f5e9;'>
<tr>
    <th>UID</th>
    <th>Name</th>
    <th>Assigned (KB)</th>
    <th>Used (KB)</th>
    <th>Remaining (KB)</th>
    <th>Status</th>
</tr>
</thead><tbody>
";

while ($row = $users->fetch_assoc()) {

    $uid = $row['uid'];
    $cn  = $row['common_name'];

    $imap = @imap_open(
        "{" . $imaphost . ":" . $imapport . "}",
        $cyrusadmin_username,
        $cyrusadmin_password,
        OP_HALFOPEN
    );

    $mailbox = "user/" . $uid . $domain;
    $quota = @imap_get_quota($imap, $mailbox);

    @imap_close($imap);

    $assigned   = $quota['limit'] ?? 0;
    $used       = $quota['usage'] ?? 0;
    $remaining  = ($assigned > 0) ? ($assigned - $used) : 0;
    // if($remaining < 0){
    //     custom_log_message("Quota Requires signed int as quota goes -ve for {$uid}. ". json_encode( $quota));
    //     $remaining = 0;
    //     continue;
    // }
    try{
        // Update DB
        $db->update(
            "users",
            [
                "assigned_quota"  => $assigned,
                "used_quota" => $used
            ],
            "uid = '" . $db->escape_string($uid) . "'"
        );
    }catch(Exception $e){
        custom_log_message("Failed To Sync Quota for {$uid}. ". json_encode( $quota));
    }

    $status = ($assigned > 0) ? "Updated" : "No Quota";

    echo "
    <tr>
        <td>$uid</td>
        <td>$cn</td>
        <td>$assigned</td>
        <td>$used</td>
        <td>$remaining</td>
        <td>$status</td>
    </tr>";
}

echo "</tbody></table>";

echo "<hr><h3>IMAP Quota Sync Complete</h3>";
?>
