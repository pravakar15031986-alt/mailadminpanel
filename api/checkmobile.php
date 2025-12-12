<?php
include_once(__DIR__."/../common/include.php");
// require_once __DIR__ . '/../common/include/db.php';

// $db = new Database();

function ldap_get_mobile_number($phoneNumber) {
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $base_dn;

    // Establish the LDAP connection
    $ldap = ldap_connect($ldaphost);
    ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);

    // Bind as admin
    if (!@ldap_bind($ldap, $ldapadmin_username, $ldapadmin_password)) {
        http_response_code(400);
        return false; 
    }

    // Create the filter to search for the specific phone number
    $filter = "(mobile=$phoneNumber)";
    $attributes = ["mobile"];

    // Execute the LDAP search
    $search = ldap_search($ldap, $base_dn, $filter, $attributes);

    // If the search failed
    if (!$search) {
        ldap_unbind($ldap);
        return false;
    }

    // Get the results of the search
    $entries = ldap_get_entries($ldap, $search);

    // Close the LDAP connection
    ldap_unbind($ldap);

    // If no entries found, return an empty array
    if ($entries["count"] == 0) {
        return [];
    }

    // Return the found mobile numbers
    $mobileNumbers = [];
    for ($i = 0; $i < $entries["count"]; $i++) {
        if (!empty($entries[$i]["mobile"])) {
            for ($j = 0; $j < $entries[$i]["mobile"]["count"]; $j++) {
                $mobileNumbers[] = trim($entries[$i]["mobile"][$j]);
            }
        }
    }

    // Return the unique mobile numbers
    return array_values(array_unique($mobileNumbers));
}

// ---------------- MAIN REQUEST ------------------

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header('Content-Type: application/json');
    header("Access-Control-Allow-Origin: *");

    // Get the phone number from the request
    if (isset($_POST['phone_number']) && !empty($_POST['phone_number'])) {
        $phoneNumber = $_POST['phone_number'];
        $data = ldap_get_mobile_number($phoneNumber);

        // Return the response
        echo json_encode([
            "success" => true,
            "count"   => count($data),
            "data"    => $data
        ]);
    } else {
        // If no phone number is provided, return an error
        echo json_encode([
            "success" => false,
            "message" => "Phone number is required."
        ]);
    }
    exit;
}
?>
