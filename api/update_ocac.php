<?php
header("Content-Type: application/json");

define("NO_SESSION_CHECK", true);

require_once __DIR__ . "/../common/include/db.php";

$db = new Database();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
    exit;
}

$mode  = isset($_GET['mode']) ? trim($_GET['mode']) : "";
$email = isset($_POST['email']) ? trim($_POST['email']) : "";

if ($email === "") {
    echo json_encode(["success" => false, "message" => "Email is required"]);
    exit;
}

/*****************************************
 * MODE 1 — SET OCAC (is_ocac = 1)
 *****************************************/
if ($mode === "set_ocac") {

    $db->begin_transaction();

    // 1 Clear existing OCAC (if any)
    $db->get_query("UPDATE department SET is_ocac = 0 WHERE is_ocac = 1");

    // 2 Set OCAC for given email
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
            "email"   => $email
        ]);
        exit;
    }

    $db->commit();

    echo json_encode([
        "success" => true,
        "message" => "OCAC updated successfully",
        "email"   => $email,
        "is_ocac" => 1
    ]);
    exit;
}

/*****************************************
 * MODE 2 — SET HELPDESK (is_ocac = 2)
 *****************************************/
if ($mode === "set_status_2") {

    $db->begin_transaction();

    // 1 Clear existing helpdesk (if any)
    $db->get_query("UPDATE department SET is_ocac = 0 WHERE is_ocac = 2");

    // 2 Set helpdesk for given email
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
            "email"   => $email
        ]);
        exit;
    }

    $db->commit();

    echo json_encode([
        "success" => true,
        "message" => "Helpdesk set successfully",
        "email"   => $email,
        "is_ocac" => 2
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
