<?php
define("NO_SESSION_CHECK", true);
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

require_once __DIR__ . '/../common/include/db.php';

$db = new Database();

// Use your class method
$db->select("department", "*", null, null, 'is_ocac = 0 ', "id DESC");
$data = $db->getResult();

echo json_encode([
    "success" => true,
    "count"   => count($data),
    "data"    => $data
]);
?>
