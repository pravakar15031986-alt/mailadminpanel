<?php
require_once(__DIR__ . "/../common/include/db.php");

$con = new Database();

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

/*-------------------------------------------------create user -----------------------------------------*/

function createUser(array $data, $ds = null, $mbox = null, $con = null)
{
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $user_dn, $domain;
    global $imaphost, $imapport, $cyrusadmin_username, $cyrusadmin_password, $disableArchive;
    global $con; // global DB connection

    /* ------------------ VALIDATE DB CONNECTION ------------------ */
    if (!$con) {
        error_log("DB connection not available in createUser()");
        return [
            'success' => false,
            'message' => 'Database connection not available'
        ];
    }

    /* ------------------ Extract user data ------------------ */
    $cn           = $data['cname'] ?? '';
    $sn           = $data['surname'] ?? '';
    $uid          = $data['userid'] ?? '';
    $givenName    = $data['givenName'] ?? '';
    $title        = $data['desig'] ?? '';
    $o            = $data['o'] ?? '';
    $mobile       = $data['mnumber'] ?? '';
    $userPassword = $data['password'] ?? '';
    $quota        = 1024000;

    /* ------------------ LDAP: Reuse or Create Connection ------------------ */
    $localLdap = false;
    if (!$ds) {
        $ds = ldap_connect($ldaphost);
        if (!$ds) {
            error_log("LDAP: Unable to connect");
            return ['success' => false, 'message' => 'LDAP connection failed'];
        }

        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);

        if (!@ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
            error_log("LDAP: Bind failed");
            ldap_close($ds);
            return ['success' => false, 'message' => 'LDAP bind failed'];
        }
        $localLdap = true;
    }



    $baseUid = $uid;
    $uid = getNextUidByCountFromLdap($baseUid, $ds);


    if (!$uid) {
        if ($localLdap) ldap_close($ds);
        return ['success' => false, 'message' => 'Failed to generate unique UID'];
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

    // if (!@ldap_add($ds, $dn, $info)) {
    //     error_log("LDAP: Failed to create user $uid : " . ldap_error($ds));
    //     if ($localLdap) ldap_close($ds);
    //     return ['success' => false, 'message' => 'LDAP user creation failed'];
    // }

    $maxRetries = 3;

    for ($attempt = 0; $attempt < $maxRetries; $attempt++) {

        if (@ldap_add($ds, $dn, $info)) {
            break; 
        }

        if (ldap_errno($ds) != 68) {
            return [
                'success' => false,
                'message' => ldap_error($ds)
            ];
        }

        $uid = getNextUidByCountFromLdap($baseUid, $ds);
        $dn  = "uid=$uid,$user_dn";
        $info['uid']  = $uid;
        $info['mail'] = $uid . $domain;
    }

    if ($attempt === $maxRetries) {
        return [
            'success' => false,
            'message' => 'UID generation failed after retries'
        ];
    }




    error_log("LDAP: $uid created successfully");

    /* ------------------ IMAP ------------------ */
    if (!function_exists('imap_open')) {
        error_log("IMAP extension missing on server");
        if ($localLdap) ldap_close($ds);
        return [
            'success' => false,
            'message' => 'Mail service not available'
        ];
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
            return ['success' => false, 'message' => 'IMAP connection failed'];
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
        return ['success' => false, 'message' => 'Mailbox creation failed'];
    }

    error_log("IMAP: $uid mailbox created successfully");

    /* ------------------ DATABASE ------------------ */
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
        if ($localImap) imap_close($mbox);
        if ($localLdap) ldap_close($ds);
        return ['success' => false, 'message' => 'Database insert failed'];
    }

    error_log("DB: User $uid inserted successfully");

    /* ------------------ CLEANUP ------------------ */
    if ($localImap) imap_close($mbox);
    if ($localLdap) ldap_close($ds);

    /* ------------------ RETURN RESULT ------------------ */
    $createNotification = createAccountNotifications($cn, "$uid$domain", $mobile);
    return [
    'success'  => true,
    'message'  => 'User created successfully',
    'uid'      => $uid,
    'email'    => $uid . $domain,
    'password' => $userPassword,
    'createNotification' => $createNotification
    ];

}


function info_log(string $message): void
{
    $logDir  = __DIR__ . '/../logs';
    $logFile = $logDir . '/app_info.log';

    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    file_put_contents(
        $logFile,
        '[' . date('Y-m-d H:i:s') . '] INFO: ' . $message . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}


function getNextUidByCountFromLdap(string $baseUid, $ds): string
{
    global $user_dn;

    $safeBase = ldap_escape($baseUid, '', LDAP_ESCAPE_FILTER);
    $filter   = "(uid={$safeBase}*)";

    // Fetch ONLY uid attribute
    $search = ldap_search(
        $ds,
        $user_dn,
        $filter,
        ['uid']
    );

    if (!$search) {
        // No users found → base UID is first
        return $baseUid;
    }

    $entries = ldap_get_entries($ds, $search);
    $count   = (int) $entries['count'];

    // If only baseUid exists (xyz), count = 1 → xyz2
    if ($count === 0) {
        return $baseUid;
    }

    return $baseUid . ($count + 1);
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