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

    try {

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
        echo json_encode([
            'status'  => 'success',
            'message' => 'Department details added successfully!',
            'data'    => $insert
        ]);
        exit;
    }

    throw new Exception('Database insert failed');

} catch (mysqli_sql_exception $e) {

    // Duplicate department name
    if (str_contains($e->getMessage(), 'department_name')) {
        $message = 'Department name already exists.';
    }
    // Duplicate short name
    elseif (str_contains($e->getMessage(), 'department_shortname')) {
        $message = 'Department short name already exists.';
    }
    // Duplicate nodal officer
    elseif (str_contains($e->getMessage(), 'nodalifficer_id')) {
        $message = 'This nodal officer is already assigned to another department.';
    }
    else {
        $message = 'Database error occurred.';
    }

    echo json_encode([
        'status'  => 'error',
        'message' => $message
    ]);
    exit;
}}
?>
