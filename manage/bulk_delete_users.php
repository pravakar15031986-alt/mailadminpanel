<?php
include_once(__DIR__ . "/../pages/include.php");

// Connect and bind to LDAP
$ds = ldap_connect($ldaphost);
ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
ldap_set_option($ds, LDAP_OPT_REFERRALS, 0);

if (!$ds || !ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
    die("❌ Failed to connect or bind to LDAP.\n");
}

// Filter to select all inetOrgPerson (normal users)
$filter = "(&(objectClass=inetOrgPerson)(uid=*))";
$sr = ldap_search($ds, $user_dn, $filter, ['uid']);
$entries = ldap_get_entries($ds, $sr);

$total = $entries['count'];
echo "============================================\n";
echo "⚠️  Total users found: $total\n";
echo "============================================\n";

// Confirm deletion
echo "Type 'YES' to confirm deleting ALL users under $user_dn: ";
$confirm = trim(fgets(STDIN));

if (strtoupper($confirm) !== 'YES') {
    echo "❌ Cancelled. No users deleted.\n";
    ldap_close($ds);
    exit;
}

$deleted = 0;
$failed = 0;

for ($i = 0; $i < $entries["count"]; $i++) {
    $uid = $entries[$i]["uid"][0];
    $dn = "uid={$uid},{$user_dn}";

    // Skip admin or system users
    if (in_array($uid, ['admin', 'postmaster', 'ldapadmin'])) {
        echo "⏭️  Skipping protected user: $uid\n";
        continue;
    }

    if (@ldap_delete($ds, $dn)) {
        echo "✅ Deleted: $uid\n";
        $deleted++;
    } else {
        echo "❌ Failed: $uid — " . ldap_error($ds) . "\n";
        $failed++;
    }
}

ldap_close($ds);

echo "\n============================================\n";
echo "✅ Deleted: $deleted\n";
echo "❌ Failed: $failed\n";
echo "============================================\n";
