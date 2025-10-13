<?php

set_time_limit(0);
ini_set('memory_limit', '2048M'); // increased memory

require_once __DIR__ . '/../vendor/autoload.php';
include_once(__DIR__ . "/../pages/include.php");
require_once(__DIR__ . "/../common/include/db.php");
require_once __DIR__ . '/users.php'; 

echo "========================================\n";
echo "Starting continuous user creation (Indian Names via Faker)\n";
echo "Press Ctrl+C to stop.\n";
echo "========================================\n\n";

$faker = Faker\Factory::create('en_IN'); // Indian locale
$ds = null;
$mbox = null;
$refreshInterval = 1000;
$i = 1;

while (true) {
    $start = microtime(true);
    echo "--> Creating user $i ... ";

    // Refresh LDAP/IMAP connections periodically
    if ($i % $refreshInterval === 1 || !$ds || !$mbox) {
        if ($mbox) { imap_close($mbox); $mbox = null; }
        if ($ds) { ldap_close($ds); $ds = null; }

        echo "\n Refreshing LDAP and IMAP connections...\n";

        // Reconnect LDAP
        $ds = ldap_connect($ldaphost);
        ldap_set_option($ds, LDAP_OPT_PROTOCOL_VERSION, 3);
        if (!@ldap_bind($ds, $ldapadmin_username, $ldapadmin_password)) {
            echo "LDAP bind failed — retrying...\n";
            usleep(200000);
            continue;
        }

        // Reconnect IMAP
        $mbox = @imap_open("{" . $imaphost . ":" . $imapport . "}", $cyrusadmin_username, $cyrusadmin_password, OP_HALFOPEN);
        if (!$mbox) {
            echo "IMAP connect failed: " . imap_last_error() . " — retrying...\n";
            usleep(200000);
            continue;
        }

        imap_errors(); // clear buffer
    }

    // Generate Indian-style names via Faker
    $first = $faker->firstName();
    $last  = $faker->lastName();

    // Clean UID base and ensure uniqueness
    $baseUid = strtolower(preg_replace('/[^a-z]/i', '', $first) . '.' . preg_replace('/[^a-z]/i', '', $last));
    $uid = $baseUid . substr(uniqid(), -5); // 5-char unique suffix

    // Generate a strong password
    $password = ucfirst($first) . '@' . rand(1000, 9999) . 'A!';

    $data = [
        'givenName' => $first,
        'surname'   => $last,
        'cname'     => "$first $last",
        'userid'    => $uid,
        'desig'     => $faker->jobTitle(),
        'o'         => $faker->company(),
        'mnumber'   => '+91' . $faker->numerify('9#########'),
        'password'  => $password,
    ];

    ob_start();
    createUser($data, $ds, $mbox, $con);
    $out = trim(ob_get_clean());

    $duration = round(microtime(true) - $start, 3);
    echo (strpos($out, 'successfully') !== false ? "[OK]" : "[FAIL]") . " ($duration s)\n";

    // Memory cleanup every 100 users
    if ($i % 100 === 0) {
        gc_collect_cycles();
        imap_errors();
        echo " Memory cleaned after $i users.\n";
    }

    $i++;
    usleep(5000); // 0.1 sec between users for faster creation
}

// Cleanup connections
if ($mbox) imap_close($mbox);
if ($ds) ldap_close($ds);
