<?php
include_once(__DIR__."/../common/include.php");
require_once __DIR__ . '/../common/include/db.php';

$db = new Database();

function ldap_authenticate($username, $password){
    global $ldaphost, $ldapadmin_username, $ldapadmin_password, $base_dn;

    $ldap = ldap_connect($ldaphost);

    ldap_set_option($ldap, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($ldap, LDAP_OPT_REFERRALS, 0);

    // Bind as admin
    if (!@ldap_bind($ldap, $ldapadmin_username, $ldapadmin_password)) {
        http_response_code(400);
        return false; 
    }

    // Search user
    $filter = "(uid=" . ldap_escape($username, "", LDAP_ESCAPE_FILTER) . ")";
    $search = ldap_search($ldap, $base_dn, $filter);

    if (!$search || ldap_count_entries($ldap, $search) == 0){
        http_response_code(400);
        ldap_unbind($ldap);
        return false;
    }

    $entry  = ldap_first_entry($ldap, $search);
    $user_dn = ldap_get_dn($ldap, $entry);

    // Bind with user credentials
    $auth = @ldap_bind($ldap, $user_dn, $password);

    ldap_unbind($ldap);
    if(!$auth){
        http_response_code(400);
    }   
    return $auth;
}


// ---------------- MAIN REQUEST ------------------

if($_SERVER["REQUEST_METHOD"] == "POST"){

    header('Content-Type: application/json');
    header("Access-Control-Allow-Origin: *");

    $username = $_POST["username"] ?? "";
    $password = $_POST["password"] ?? "";

    if(!$username || !$password){
        http_response_code(400);
        echo json_encode(["success"=>false,"message"=>"Missing credentials"]);
        exit;
    }

    if(!ldap_authenticate($username, $password)){
        echo json_encode(["success"=>false,"message"=>"Authentication failed"]);
        exit;
    }

    // Prepare query (prevents SQL injection)
    $stmt = $db->con->prepare(
    "SELECT * FROM department WHERE nodalifficer_id = ? ORDER BY id DESC"
    );

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $data = $result->fetch_all(MYSQLI_ASSOC);




    if(empty($data)){
    http_response_code(400); 
    }

    echo json_encode([
        "success" => true,
        "count"   => count($data),
        "data"    => $data
    ]);

    exit;
}

?>
