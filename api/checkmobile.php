<?php
include_once(__DIR__."/../common/include.php");
// require_once __DIR__ . '/../common/include/db.php';

// $db = new Database();

function ldap_get_mobile_number($phoneNumber) {
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $base_dn;

    $ldap = ldap_connect($ldaphost);
    ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);

    if (!@ldap_bind($ldap, $ldapadmin_username, $ldapadmin_password)) {
        http_response_code(400);
        return false;
    }

    $filter = "(mobile=$phoneNumber)";
    $attributes = ["mobile", "mail"];

    $search = ldap_search($ldap, $base_dn, $filter, $attributes);
    if (!$search) {
        ldap_unbind($ldap);
        return false;
    }

    $entries = ldap_get_entries($ldap, $search);
    ldap_unbind($ldap);

    if ($entries["count"] == 0) {
        return [];
    }

    $results = [];

    for ($i = 0; $i < $entries["count"]; $i++) {

        $email = isset($entries[$i]["mail"][0])
            ? trim($entries[$i]["mail"][0])
            : null;

        if (!empty($entries[$i]["mobile"])) {
            for ($j = 0; $j < $entries[$i]["mobile"]["count"]; $j++) {
                $results[] = [
                    "phone" => trim($entries[$i]["mobile"][$j]),
                    "email" => $email
                ];
            }
        }
    }

    return $results;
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
