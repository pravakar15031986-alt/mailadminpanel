<?php
require_once __DIR__ . "/common/include.php";

// Load config from .env
$ldaphost             = getEnvValue('LDAPHOST');
$ldapadmin_username   = getEnvValue('LDAPADMIN_USERNAME');
$ldapadmin_password   = getEnvValue('LDAPADMIN_PASSWORD');
$user_dn              = getEnvValue('USER_DN');

// Sanity check
if (!$ldaphost || !$user_dn) {
    exit("Missing LDAP configuration. Check your .env file.");
}

echo "<h2>Full LDAP User Dump from: $user_dn</h2>";

$ldapconn = ldap_connect($ldaphost);
if (!$ldapconn) {
    exit("Failed to connect to LDAP server: $ldaphost");
}

ldap_set_option($ldapconn, LDAP_OPT_PROTOCOL_VERSION, 3);

$bind = ldap_bind($ldapconn, $ldapadmin_username, $ldapadmin_password);
if (!$bind) {
    exit("LDAP bind failed: " . ldap_error($ldapconn));
}

// Search inetOrgPerson users
$filter = "(objectClass=inetOrgPerson)";

// Request ALL attributes by passing an empty array
$attributes = [];

$result = ldap_search($ldapconn, $user_dn, $filter, $attributes);
if (!$result) {
    exit("LDAP search failed: " . ldap_error($ldapconn));
}

$entries = ldap_get_entries($ldapconn, $result);

echo "<pre>";

for ($i = 0; $i < $entries["count"]; $i++) {

    echo "---------------------------------------\n";
    echo "USER ENTRY #" . ($i + 1) . "\n";
    echo "---------------------------------------\n";

    foreach ($entries[$i] as $attr => $value) {

        // Skip numeric keys in the LDAP array
        if (is_numeric($attr)) {
            continue;
        }

        // Multi-value attributes
        if (is_array($value)) {
            if (isset($value["count"])) {
                unset($value["count"]);
            }
            echo strtoupper($attr) . ": " . implode(", ", $value) . "\n";
        } else {
            echo strtoupper($attr) . ": " . $value . "\n";
        }
    }

    echo "\n";
}

echo "</pre>";

ldap_unbind($ldapconn);
?>
