<?php
require_once __DIR__ . '/../common/include/db.php';

$db = new Database();
$id = $_GET['id'] ?? null;

if (!$id || !is_numeric($id)) {
    echo json_encode(["status" => "error", "message" => "Invalid ID"]);
    exit;
}

// Use PREPARED STATEMENT for safety
$stmt = $db->con->prepare("DELETE FROM department WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error"]);
}

$stmt->close();
exit;
?>
