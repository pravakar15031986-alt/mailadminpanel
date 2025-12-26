<?php

set_time_limit(0);
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('memory_limit', '512M');

include_once(__DIR__ . "/../../pages/include.php");
require_once(__DIR__ . "/db.php");

function connect_to_ldap(array $ldap_params)
{
    $ds = ldap_connect($ldap_params['host']);
    if (!$ds) throw new Exception("Could not connect to LDAP server.");
    
    ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ds, LDAP_OPT_REFERRALS, 0);

    if (!@ldap_bind($ds, $ldap_params['admin_user'], $ldap_params['admin_pass'])) {
        throw new Exception("LDAP bind failed: " . ldap_error($ds));
    }
    return $ds;
}

function sync_users(Database $con, array $ldap_params, $ds): array
{
    echo "--- Syncing Users ---\n";

    $stats = ['synced' => 0, 'skipped' => 0, 'failed' => 0];

    $filter = "(&(objectClass=inetOrgPerson)(uid=*))";
    $attributes = ['uid', 'givenName', 'sn', 'cn', 'o', 'title', 'mobile', 'nsAccountLock', 'mailalternateaddress'];
    $pageSize = 500;
    $cookie = '';

    do {
        $options = [['oid' => LDAP_CONTROL_PAGEDRESULTS, 'value' => ['size' => $pageSize, 'cookie' => $cookie]]];
        $sr = ldap_search($ds, $ldap_params['user_dn'], $filter, $attributes, 0, 0, 0, LDAP_DEREF_NEVER, $options);
        if (!$sr) continue;

        $entries = ldap_get_entries($ds, $sr);

        for ($i = 0; $i < $entries['count']; $i++) {
            $user = $entries[$i];
            $uid = $user['uid'][0] ?? null;
            if (!$uid) { $stats['skipped']++; continue; }

            // Skip if user already exists
            $existingUser = $con->select_first('users', 'id', 'uid = ?', [$uid], 's');
            if ($existingUser) { $stats['skipped']++; continue; }

            echo "Syncing user: {$uid}... ";

            try {
                $userData = array_filter([
                    'first_name'  => $user['givenname'][0] ?? null,
                    'last_name'   => $user['sn'][0] ?? null,
                    'common_name' => $user['cn'][0] ?? '',
                    'designation' => $user['title'][0] ?? null,
                    'department'  => $user['o'][0] ?? null,
                    'mobile'      => $user['mobile'][0] ?? null,
                    'status'      => ($user['nsaccountlock'][0] ?? 'false') === 'true' ? 'locked' : 'active',
                    'uid'         => $uid // primary UID
                ], fn($v) => $v !== null);

                $newUserRow = $con->insert('users', $userData);
                if ($newUserRow === 'fail' || empty($newUserRow['id'])) throw new Exception("Insert into users table failed.");

                $userId = $newUserRow['id'];

                // Collect all aliases
                $allAliases = isset($user['mailalternateaddress']) ? array_filter($user['mailalternateaddress']) : [];
                array_unshift($allAliases, $uid); // make primary UID first
                $allAliases = array_unique($allAliases);

                // Insert into uid_aliases
                $aliasData = [
                    'user_id'    => $userId,
                    'is_primary' => true,
                    'aliases'    => json_encode($allAliases)
                ];
                $con->insert('uid_aliases', $aliasData);

                $stats['synced']++;
                echo "OK\n";

            } catch (Exception $e) {
                $stats['failed']++;
                echo "FAIL ({$e->getMessage()})\n";
            }
        }

        $serverctrls = [];
        ldap_get_option($ds, LDAP_OPT_SERVER_CONTROLS, $serverctrls);
        $cookie = $serverctrls[LDAP_CONTROL_PAGEDRESULTS]['value']['cookie'] ?? '';
    } while (!empty($cookie));

    return $stats;
}

function sync_groups_and_memberships(Database $con, array $ldap_params, $ds): array
{
    echo "--- Syncing Groups and Memberships ---\n";

    $dbGroups = []; 
    $result = $con->get_query("SELECT id, group_email FROM `groups`");
    while ($row = $result->fetch_assoc()) $dbGroups[$row['group_email']] = $row['id'];

    $dbUidMap = []; 
    $result = $con->get_query("SELECT id, uid FROM users");
    while ($row = $result->fetch_assoc()) $dbUidMap[$row['uid']] = $row['id'];

    $dbMemberships = [];
    $result = $con->get_query("SELECT user_id, group_id FROM group_members");
    while ($row = $result->fetch_assoc()) $dbMemberships["{$row['user_id']}_{$row['group_id']}"] = true;

    $stats = ['groups_synced' => 0, 'groups_skipped' => 0, 'members_synced' => 0, 'members_skipped' => 0];

    $filter = "(objectClass=mailGroup)";
    $attributes = ['cn', 'mail', 'uniqueMember'];
    $pageSize = 500;
    $cookie = '';

    do {
        $options = [['oid' => LDAP_CONTROL_PAGEDRESULTS, 'value' => ['size' => $pageSize, 'cookie' => $cookie]]];
        $sr = ldap_search($ds, $ldap_params['group_dn'], $filter, $attributes, 0, 0, 0, LDAP_DEREF_NEVER, $options);
        if (!$sr) continue;

        $ldapGroups = ldap_get_entries($ds, $sr);

        for ($i = 0; $i < $ldapGroups['count']; $i++) {
            $ldapGroup = $ldapGroups[$i];
            $group_email = $ldapGroup['mail'][0];
            $group_id = $dbGroups[$group_email] ?? null;

            if (!$group_id) {
                echo "Syncing group: {$group_email}... ";
                $groupData = ['group_name' => $ldapGroup['cn'][0], 'group_email' => $group_email];
                $newGroupRow = $con->insert('`groups`', $groupData);

                if ($newGroupRow !== 'fail' && isset($newGroupRow['id'])) {
                    $group_id = $newGroupRow['id'];
                    $dbGroups[$group_email] = $group_id;
                    $stats['groups_synced']++;
                    echo "OK (ID: {$group_id})\n";
                } else {
                    echo "FAIL (Could not insert group)\n";
                }
            } else {
                $stats['groups_skipped']++;
            }

            if ($group_id && isset($ldapGroup['uniquemember'])) {
                foreach ($ldapGroup['uniquemember'] as $memberDn) {
                    preg_match('/uid=([^,]+)/', $memberDn, $matches);
                    $memberUid = $matches[1] ?? null;
                    if ($memberUid && isset($dbUidMap[$memberUid])) {
                        $user_id = $dbUidMap[$memberUid];
                        if (!isset($dbMemberships["{$user_id}_{$group_id}"])) {
                            $con->insert('group_members', ['user_id' => $user_id, 'group_id' => $group_id]);
                            $stats['members_synced']++;
                        } else $stats['members_skipped']++;
                    }
                }
            }
        }

        $serverctrls = [];
        ldap_get_option($ds, LDAP_OPT_SERVER_CONTROLS, $serverctrls);
        $cookie = $serverctrls[LDAP_CONTROL_PAGEDRESULTS]['value']['cookie'] ?? '';

    } while (!empty($cookie));

    return $stats;
}

// --- SCRIPT EXECUTION ---
echo "Starting LDAP to Database Sync Script\n\n";

try {
    $con = new Database();
    $ldap_params = [
        'host'       => $ldaphost,
        'admin_user' => $ldapadmin_username,
        'admin_pass' => $ldapadmin_password,
        'user_dn'    => $user_dn,
        'group_dn'   => $group_dn,
    ];

    $ldap_connection = connect_to_ldap($ldap_params);

    $userStats = sync_users($con, $ldap_params, $ldap_connection);
    echo "--- User Sync Summary ---\n";
    echo "Users Synced: {$userStats['synced']}\n";
    echo "Users Skipped: {$userStats['skipped']}\n";
    echo "Users Failed: {$userStats['failed']}\n\n";

    $groupStats = sync_groups_and_memberships($con, $ldap_params, $ldap_connection);
    echo "--- Group Sync Summary ---\n";
    echo "Groups Synced: {$groupStats['groups_synced']}\n";
    echo "Groups Skipped: {$groupStats['groups_skipped']}\n";
    echo "Group Memberships Synced: {$groupStats['members_synced']}\n";
    echo "Group Memberships Skipped: {$groupStats['members_skipped']}\n\n";

    ldap_close($ldap_connection);

} catch (Exception $e) {
    echo "A fatal error occurred: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Sync Complete\n";
