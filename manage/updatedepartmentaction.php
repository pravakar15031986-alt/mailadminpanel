<?php
require_once __DIR__ . '/../common/include/db.php';

$db = new Database();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Validate & sanitize ID
    $id = $_GET['id'] ?? null;
    if (!$id || !is_numeric($id)) {
        echo json_encode(["status" => "error", "message" => "Invalid department ID"]);
        exit;
    }

    // Read form inputs
    $department_name        = $_POST['edit_departmentname']        ?? '';
    $shortname              = $_POST['edit_shortname']             ?? '';
    $nodalofficer_username  = $_POST['edit_nodalofficerusername']  ?? '';
    $nodalofficer_email     = $_POST['edit_nodalofficer_emailid']  ?? '';
    $nodalofficer_name      = $_POST['edit_nodalofficername']      ?? '';
    $nodalofficer_contact   = $_POST['edit_nodalofficercontact']   ?? '';

    // Prepared UPDATE query (safe)
    $stmt = $db->con->prepare("
        UPDATE department 
        SET 
            department_name = ?, 
            department_shortname = ?, 
            nodalifficer_id = ?, 
            nodalofficer_emailid = ?, 
            nodalofficer_name = ?, 
            nodalofficer_contact = ?
        WHERE id = ?
    ");

    $stmt->bind_param(
        "ssssssi",
        $department_name,
        $shortname,
        $nodalofficer_username,
        $nodalofficer_email,
        $nodalofficer_name,
        $nodalofficer_contact,
        $id
    );

    if ($stmt->execute()) {
        $response = [
            'status'  => 'success',
            'message' => 'Department Updated Successfully!'
        ];
    } else {
        $response = [
            'status'  => 'error',
            'message' => 'Database Error: ' . $stmt->error
        ];
    }

    $stmt->close();

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>
