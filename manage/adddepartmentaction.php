<?php
require_once __DIR__ . '/../common/include/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $department_name        = $_POST['department_name'] ?? '';
    $department_shortname   = $_POST['department_shortname'] ?? '';
    $nodalifficer_id        = $_POST['nodalifficer_id'] ?? '';
    $nodalofficer_emailid   = $_POST['nodalofficer_emailid'] ?? '';
    $nodalofficer_name      = $_POST['nodalofficer_name'] ?? '';
    $nodalofficer_contact   = $_POST['nodalofficer_contact'] ?? '';

    // Initialize DB
    $db = new Database();

    // Insert using your db->insert() method (auto-escape included)
    $insert = $db->insert("department", [
        "department_name"         => $department_name,
        "department_shortname"    => $department_shortname,
        "nodalifficer_id"         => $nodalifficer_id,
        "nodalofficer_emailid"    => $nodalofficer_emailid,
        "nodalofficer_name"       => $nodalofficer_name,
        "nodalofficer_contact"    => $nodalofficer_contact
    ]);

    if ($insert !== 'fail') {
        $response = [
            'status'  => 'success',
            'message' => 'Department details added successfully!',
            'data'    => $insert
        ];
    } else {
        $response = [
            'status'  => 'error',
            'message' => 'Database insert failed'
        ];
    }

    header('Content-Type: application/json');
    echo json_encode($response);
}
?>
