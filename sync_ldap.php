<?php
require_once __DIR__ . "/common/include.php";
require_once __DIR__ . "/common/include/db.php";

header("Content-Type: text/html; charset=utf-8");

echo "<h1 style='font-family: Arial;'>LDAP User Synchronization</h1><hr>";

$db = new Database();

// Load ENV
$ldaphost            = getEnvValue("LDAPHOST");
$ldapadmin_username  = getEnvValue("LDAPADMIN_USERNAME");
$ldapadmin_password  = getEnvValue("LDAPADMIN_PASSWORD");
$user_dn             = getEnvValue("USER_DN");

// Connect LDAP
$ldap = ldap_connect($ldaphost);
ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);

if (!ldap_bind($ldap, $ldapadmin_username, $ldapadmin_password)) {
    die("<span style='color:red;'>LDAP Bind Failed: " . ldap_error($ldap) . "</span>");
}

// Fetch important attributes
$filter = "(objectClass=inetOrgPerson)";
$attrs = ['uid', 'mail', 'cn', 'o', 'title', 'mobile', 'nsAccountLock', 'jpegphoto', 'mailAlternateAddress'];

$search  = ldap_search($ldap, $user_dn, $filter, $attrs);
$entries = ldap_get_entries($ldap, $search);

echo "<h3>Total LDAP Users Found: {$entries['count']}</h3><br>";

echo "
<table border='1' cellpadding='6' cellspacing='0' style='border-collapse:collapse; width:100%; font-family:Arial;'>
<thead style='background:#e3f2fd;'>
<tr>
    <th>UID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Mobile</th>
    <th>Designation</th>
    <th>Department</th>
    <th>Locked</th>
    <th>Status</th>
</tr>
</thead><tbody>
";

for ($i = 0; $i < $entries["count"]; $i++) {

    $uid         = $entries[$i]["uid"][0] ?? "";
    $cn          = $entries[$i]["cn"][0] ?? "";
    $sn          = $entries[$i]["sn"][0] ?? "";
    $first_name  = $entries[$i]["givenName"][0] ?? "";
    $email       = $entries[$i]["mail"][0] ?? "";
    $mobile      = $entries[$i]["mobile"][0] ?? ($entries[$i]["telephonenumber"][0] ?? "");
    $designation = $entries[$i]["title"][0] ?? "Not Available";
    $department  = $entries[$i]['o'][0] ?? 'Not Available';
    $locked = (isset($entries[$i]['nsaccountlock'][0]) && $entries[$i]['nsaccountlock'][0] === 'true')?'locked':'active';

    if (!$uid) continue;

    // Auto-fix names when CN contains full name
    if (!$first_name && strpos($cn, " ") !== false) {
        $parts = explode(" ", $cn, 2);
        $first_name = $parts[0];
        $sn         = $parts[1] ?? "";
    }

    // Sanitize
    $uidEsc         = $db->escape_string($uid);
    $cnEsc          = $db->escape_string($cn);
    $fnEsc          = $db->escape_string($first_name);
    $snEsc          = $db->escape_string($sn);
    $emailEsc       = $db->escape_string($email);
    $mobileEsc      = $db->escape_string($mobile);
    $desigEsc       = $db->escape_string($designation);
    $deptEsc        = $db->escape_string($department);

    // Check DB
    $exists = $db->get_query("SELECT id FROM users WHERE uid = '$uidEsc' LIMIT 1");

    if ($exists->num_rows > 0) {

        // UPDATE existing record
        $db->update(
            "users",
            [
                "common_name" => $cnEsc,
                "first_name"  => $fnEsc,
                "last_name"   => $snEsc,
                "designation" => $desigEsc,
                "department"  => $deptEsc,
                "mobile"      => $mobileEsc,
                "status"      => $locked,
            ],
            "uid = '$uidEsc'"
        );

        $status = "<span style='color:green;'>Updated</span>";

    } else {

        // INSERT new record
        $db->insert(
            "users",
            [
                "uid"         => $uidEsc,
                "common_name" => $cnEsc,
                "first_name"  => $fnEsc,
                "last_name"   => $snEsc,
                "designation" => $desigEsc,
                "department"  => $deptEsc,
                "mobile"      => $mobileEsc,
                "status"      => $locked,
            ]
        );

        $status = "<span style='color:#e65100;'>Inserted</span>";
    }

    if(($entries[$i]['mailalternateaddress']['count'] ?? 0) > 0 /*|| $email */)
    {
        // Get the user ID
        $user_result = $db->get_query("SELECT id FROM users WHERE uid = '$uidEsc' LIMIT 1");
        $user_data = $user_result->fetch_assoc();
        $user_id = $user_data['id'];

        // Delete all existing aliases for this user
        $db->get_query("DELETE FROM uid_aliases WHERE user_id = $user_id");

        /*
        // Add primary email as alias (if present)
        if ($email) {
            $db->insert(
                'uid_aliases',
                [
                    'user_id' => $user_id,
                    'uid' => $emailEsc,
                    'is_primary' => true
                ]
            );
        }
            */

        // Add all alternate email addresses
        if (($entries[$i]['mailalternateaddress']['count'] ?? 0) > 0) {
            $ALIASES = [];
            for ($j = 0; $j < $entries[$i]['mailalternateaddress']['count']; $j++) {
                $alias = $entries[$i]['mailalternateaddress'][$j];
                $ALIASES[] = $db->escape_string($alias);
            }
                $db->insert(
                    'uid_aliases',
                    [
                        'user_id' => $user_id,
                        'uid' => $uidEsc,
                        'is_primary' => 0,
                        'aliases' => json_encode($ALIASES)
                    ]
                );
            $status .= "<span style='color:#e65100;'> {$entries[$i]['mailalternateaddress']['count']} Aliases Added</span>";
        }
    }

    echo "
    <tr>
        <td>$uid</td>
        <td>$cn</td>
        <td>$email</td>
        <td>$mobile</td>
        <td>$designation</td>
        <td>$department</td>
        <td>$locked</td>
        <td>$status</td>
    </tr>";
}

echo "</tbody></table>";

echo "<hr><h3>LDAP Sync Completed</h3>";

ldap_unbind($ldap);
?>
