<?php

function createMailAccount(Database $db, array $app)
{
    /* -------------------------------------------------------
       1) Generate a Unique Username
    ------------------------------------------------------- */
    $baseUsername = strtolower($app['first_name'] . "." . $app['last_name']);
    $username = $baseUsername;
    $count = 1;

    // Prepare LDAP
    $ldapBase = getEnvValue("USER_DN");
    $ldap = ldap_connect(getEnvValue("LDAPHOST"));
    ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);

    if (!ldap_bind($ldap, getEnvValue("LDAPADMIN_USERNAME"), getEnvValue("LDAPADMIN_PASSWORD"))) {
        return ["success" => false, "message" => "LDAP bind failed"];
    }

    // Check duplicates in LDAP
    while (true) {
        $dn = "uid=$username,$ldapBase";
        $check = @ldap_read($ldap, $dn, "(objectClass=*)");

        if ($check === false) {
            break; // username is available
        }

        $username = $baseUsername . $count;
        $count++;
    }

    $created_email = $username . getEnvValue("DOMAIN");


    /* -------------------------------------------------------
       2) Create LDAP User
    ------------------------------------------------------- */
    $entry = [
        "objectClass" => ["inetOrgPerson", "organizationalPerson", "top"],
        "cn"          => $app['common_name'],
        "sn"          => $app['last_name'],
        "givenName"   => $app['first_name'],
        "mail"        => $created_email,
        "uid"         => $username,
    ];

    $dn = "uid=$username,$ldapBase";

    if (@ldap_add($ldap, $dn, $entry) === false) {
        $err = ldap_error($ldap);
        if ($err !== "Already exists") {
            return ["success" => false, "message" => "LDAP add failed: $err"];
        }
    }


    /* -------------------------------------------------------
       3) Create Cyrus IMAP Mailbox (Correct Format!)
    ------------------------------------------------------- */
    $imapHost = getEnvValue("IMAPHOST");
    $imapPort = getEnvValue("IMAPPORT");

    $imap = @imap_open(
        "{" . $imapHost . ":" . $imapPort . "/imap/notls}",
        getEnvValue("CYRUSADMIN_USERNAME"),
        getEnvValue("CYRUSADMIN_PASSWORD")
    );

    if (!$imap) {
        return ["success" => false, "message" => "Cyrus connection failed"];
    }

    // CORRECT CYRUS FORMAT + UTF7 encoding
    $mailbox = "{" . $imapHost . ":" . $imapPort . "}" . "user/" . $username;
    $mailboxUTF7 = imap_utf7_encode($mailbox);

    // Check if mailbox exists
    $list = imap_getmailboxes($imap, "{" . $imapHost . ":" . $imapPort . "}", "*");
    $exists = false;

    if ($list !== false) {
        foreach ($list as $mbox) {
            if ($mbox->name === $mailboxUTF7) {
                $exists = true;
                break;
            }
        }
    }

    // Create mailbox ONLY if not exists
    if (!$exists) {
        if (!imap_createmailbox($imap, $mailboxUTF7)) {
            return ["success" => false, "message" => "Failed to create Cyrus mailbox"];
        }

        // Subscribe mailbox (recommended for Cyrus)
        imap_subscribe($imap, $mailboxUTF7);
    }


    /* -------------------------------------------------------
       4) Insert User Into Local DB
    ------------------------------------------------------- */
    $db->select_first("users", "*", "uid = ?", [$username], "s");

    if (empty($db->result)) {
        $db->insert("users", [
            "uid"            => $username,
            "first_name"     => $app["first_name"],
            "last_name"      => $app["last_name"],
            "common_name"    => $app["common_name"],
            "department"     => $app["department_name"],
            "designation"    => $app["designation"],
            "mobile"         => $app["mobile"],
            "assigned_quota" => 1024000,
            "remaining_quota"=> 1024000
        ]);
    }


    /* -------------------------------------------------------
       SUCCESS
    ------------------------------------------------------- */
    return [
        "success" => true,
        "created_email" => $created_email
    ];
}
?>
