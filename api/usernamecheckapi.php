<?php
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

require_once __DIR__ . '/../common/include/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Initialize DB
    $db = new Database();

    // Safely build query using your class
    $emailEsc = $db->escape_string($email);
    $query = $db->con->query(
        "SELECT * FROM department 
         WHERE nodalofficer_emailid = '$emailEsc'
         ORDER BY id DESC"
    );

    $data = [];
    while ($row = $query->fetch_assoc()) {
        $data[] = $row;
    }

    if (!empty($data)) {

        // LDAP Authentication
        $ldap_server = "ldap://susil.secuodsoft.com:389";
        $ldap_dn = "ou=people,dc=secuodsoft,dc=com";
        $ldap_conn = ldap_connect($ldap_server);

        ldap_set_option($ldap_conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap_conn, LDAP_OPT_REFERRALS, 0);

        // Bind
        $bind = @ldap_bind(
            $ldap_conn,
            "uid=$email,$ldap_dn",
            $password
        );

        if ($bind) {
            echo json_encode([
                "success" => true,
                "count"   => count($data),
                "data"    => $data
            ]);
            exit();
        } else {
            echo json_encode([
                "success" => false,
                "message" => "Authentication failed",
                "data"    => []
            ]);
            exit();
        }
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Email not found in department table",
            "data"    => []
        ]);
        exit();
    }
}
?>



