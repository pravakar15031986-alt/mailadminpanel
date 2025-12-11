<?php
include_once(__DIR__."/../common/include.php");
require_once __DIR__ . '/../common/include/db.php';

$db = new Database();

function ldap_get_all_mobile_numbers() {
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $base_dn;
    $ldap = ldap_connect($ldaphost);
    ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);
    // Bind as admin
    if (!@ldap_bind($ldap, $ldapadmin_username, $ldapadmin_password)) {
        http_response_code(400);
        return false; 
    }
    // Fetch entries that have mobile numbers
    $filter = "(mobile=*)";
    $attributes = ["mobile"];
    $search = ldap_search($ldap, $base_dn, $filter, $attributes);
    if (!$search) {
        ldap_unbind($ldap);
        return false;
    }
    $entries = ldap_get_entries($ldap, $search);
    $mobileNumbers = [];
    if ($entries["count"] > 0) {
        for ($i = 0; $i < $entries["count"]; $i++) {

            if (!empty($entries[$i]["mobile"])) {
                for ($j = 0; $j < $entries[$i]["mobile"]["count"]; $j++) {
                    $mobileNumbers[] = trim($entries[$i]["mobile"][$j]);
                }
            }
        }
    }
    ldap_unbind($ldap);
    return array_values(array_unique($mobileNumbers));
}


// ---------------- MAIN REQUEST ------------------

if($_SERVER["REQUEST_METHOD"] == "POST"){
    header('Content-Type: application/json');
    header("Access-Control-Allow-Origin: *");
    $data = ldap_get_all_mobile_numbers();

    $department_list = [];

    $result = $db->con->query("
        SELECT id, department_name AS name 
        FROM department 
        WHERE is_ocac = 0 
        ORDER BY id DESC
    ");

    while ($row = $result->fetch_assoc()) {
        $department_list[] = $row;
    }

    echo json_encode([
        "success" => true,
        "count"   => count($data),
        "department_count"   => count($department_list),
        "data"    => $data,
        "department_list"    => $department_list
    ]);
    exit;
}

?>
