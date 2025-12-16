<?php
header("Content-Type: application/json");

define("NO_SESSION_CHECK", true);

require_once __DIR__ . "/../common/include/db.php";

$db = new Database();

if (!$db) {
    echo json_encode(["success" => false, "message" => "Database not initialized"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
    exit;
}

$mode = isset($_GET['mode']) ? trim($_GET['mode']) : "";

/*****************************************
 * MODE 1 — RESET ALL (is_ocac = 0)
 *****************************************/
if ($mode === "reset_only") {

    $db->begin_transaction();

    $q = $db->get_query("UPDATE department SET is_ocac = 0");
    $affected = $db->affected_rows();

    if ($q === false) {
        $db->rollback();
        echo json_encode([
            "success" => false,
            "message" => "Failed to reset is_ocac"
        ]);
        exit;
    }

    $db->commit();

    echo json_encode([
        "success" => true,
        "message" => "All departments reset",
        "rows_reset" => $affected
    ]);
    exit;
}

/*****************************************
 * MODE 2 — RESET ALL + SET OCAC (is_ocac = 1)
 *****************************************/
if ($mode === "set_ocac") {

    $email = isset($_POST['email']) ? trim($_POST['email']) : "";

    if ($email === "") {
        echo json_encode(["success" => false, "message" => "Email is required"]);
        exit;
    }

    $db->begin_transaction();

    // Reset all
    if ($db->get_query("UPDATE department SET is_ocac = 0") === false) {
        $db->rollback();
        echo json_encode(["success" => false, "message" => "Reset all failed"]);
        exit;
    }

    // Set OCAC for email
    $stmt = $db->prepare(
        "UPDATE department SET is_ocac = 1 WHERE nodalofficer_emailid = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        $db->rollback();
        echo json_encode([
            "success" => false,
            "message" => "No department found for given email",
            "email" => $email
        ]);
        exit;
    }

    $db->commit();

    echo json_encode([
        "success" => true,
        "message" => "OCAC updated successfully",
        "email_set_to_ocac" => $email
    ]);
    exit;
}

/*****************************************
 * MODE 3 — SET STATUS = 2 FOR SPECIFIC EMAIL (helpdesk)
 *****************************************/
if ($mode === "set_status_2") {

    $email = isset($_POST['email']) ? trim($_POST['email']) : "";

    if ($email === "") {
        echo json_encode(["success" => false, "message" => "Email is required"]);
        exit;
    }

    $db->begin_transaction();

    $stmt = $db->prepare(
        "UPDATE department SET is_ocac = 2 WHERE nodalofficer_emailid = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        $db->rollback();
        echo json_encode([
            "success" => false,
            "message" => "No department found for given email",
            "email" => $email
        ]);
        exit;
    }

    $db->commit();

    echo json_encode([
        "success" => true,
        "message" => "Status set to 2 successfully",
        "email" => $email,
        "status" => 2
    ]);
    exit;
}

/*****************************************
 * INVALID MODE
 *****************************************/
echo json_encode([
    "success" => false,
    "message" => "Invalid mode"
]);
exit;
