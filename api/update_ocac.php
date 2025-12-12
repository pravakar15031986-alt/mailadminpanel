<?php
header("Content-Type: application/json");

// No session needed for API
define("NO_SESSION_CHECK", true);

// Load DB class
require_once __DIR__ . "/../common/include/db.php";

// Init DB
$db = new Database();

if (!$db) {
    echo json_encode(["success" => false, "message" => "Database not initialized"]);
    exit;
}

// Validate POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
    exit;
}

// Mode handler
$mode = isset($_GET['mode']) ? trim($_GET['mode']) : "";

/*****************************************
 * MODE 1 — RESET ALL (is_ocac = 0)
 *****************************************/
if ($mode === "reset_only") {

    $q1 = $db->get_query("UPDATE department SET is_ocac = 0");

    if (!$q1) {
        echo json_encode([
            "success" => false,
            "message" => "Failed to reset is_ocac"
        ]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "message" => "All is_ocac set to 0"
    ]);
    exit;
}

/*****************************************
 * MODE 2 — RESET ALL + SET SPECIFIC EMAIL
 *****************************************/

$email = isset($_POST['email']) ? trim($_POST['email']) : "";

if ($email === "") {
    echo json_encode(["success" => false, "message" => "Email is required"]);
    exit;
}

// Escape email for raw SQL
$safeEmail = $db->escape_string($email);

// Step 1: Reset all
$q1 = $db->get_query("UPDATE department SET is_ocac = 0");

if (!$q1) {
    echo json_encode([
        "success" => false,
        "message" => "Reset all failed"
    ]);
    exit;
}

// Step 2: Update selected department
$q2 = $db->get_query(
    "UPDATE department SET is_ocac = 1 WHERE nodalofficer_emailid = '$safeEmail'"
);

if (!$q2) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to set is_ocac for $email"
    ]);
    exit;
}

echo json_encode([
    "success" => true,
    "message" => "Updated successfully",
    "email_set_to_ocac" => $email
]);
exit;

?>
