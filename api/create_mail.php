<?php
require_once __DIR__ . '/../common/include.php';
require_once __DIR__ . '/../common/include/db.php';
require_once __DIR__ . '/../manage/create_mail_helper.php';

header('Content-Type: application/json');

$db = new Database();

/* -------------------------------------------------------
   INPUT VALIDATION
------------------------------------------------------- */
$app_id = $_POST['application_id'] ?? null;
$remark = $_POST['remark'] ?? "Mail created successfully";

if (!$app_id) {
    echo json_encode(["success" => false, "message" => "Missing application ID"]);
    exit;
}

/* -------------------------------------------------------
   BUILD API URL (FETCH SINGLE APPLICATION)
------------------------------------------------------- */
$base = rtrim(getEnvValue("GET_APPLICATIONS_URL") ?? '', '/');
if (!$base) {
    echo json_encode(["success" => false, "message" => "GET_APPLICATIONS_URL missing in .env"]);
    exit;
}

$apiUrl = $base . "/departmentapplicationlist/get_application/" . $app_id;

/* -------------------------------------------------------
   FETCH APPLICATION DATA (NO CACHING)
------------------------------------------------------- */
$context = stream_context_create([
    "http" => [
        "header" =>
            "Cache-Control: no-cache, no-store, must-revalidate\r\n" .
            "Pragma: no-cache\r\n" .
            "Expires: 0\r\n"
    ]
]);

$response = @file_get_contents($apiUrl, false, $context);

if ($response === false) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to reach external application API",
        "debug"   => ["api_url" => $apiUrl]
    ]);
    exit;
}

/* -------------------------------------------------------
   VALIDATE JSON RESPONSE
------------------------------------------------------- */
$data = json_decode($response, true);

// If the API returned HTML → FLASK LOGIN PAGE
if (!is_array($data)) {
    echo json_encode([
        "success" => false,
        "message" => "API returned HTML instead of JSON (authentication issue?)",
        "debug"   => ["raw_response" => $response]
    ]);
    exit;
}

// API returned JSON but missing application data
if (empty($data["success"]) || empty($data["application"])) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid application data from external API",
        "debug"   => ["raw_response" => $response]
    ]);
    exit;
}

$app = $data["application"];  // Correct application object


/* -------------------------------------------------------
   CREATE MAILBOX / LDAP USER
------------------------------------------------------- */
$result = createMailAccount($db, $app);

if (empty($result["success"])) {
    echo json_encode([
        "success" => false,
        "message" => $result["message"] ?? "Mail creation failed",
        "debug"   => $result
    ]);
    exit;
}

$created_email = $result["created_email"] ?? null;
$password = $result["password"] ?? null;


if (!$created_email) {
    echo json_encode([
        "success" => false,
        "message" => "Mail created but helper did not return created_email"
    ]);
    exit;
}


/* -------------------------------------------------------
   UPDATE STATUS IN EXTERNAL SYSTEM
------------------------------------------------------- */
$updateBase = getEnvValue("GET_APPLICATIONS_URL") . "/departmentapplicationlist/complete";


// $updateBase = trim(getEnvValue("UPDATE_STATUS_URL") ?? '');
$updateResponse = "NOT_SENT";

if ($updateBase) {

    $finalUpdateUrl = rtrim($updateBase, '/') . "/" . $app_id;

    $payload = [
        "remark"  => $remark,
        "status"  => 3,
        "created_email" => $created_email
    ];

    $ch = curl_init($finalUpdateUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/x-www-form-urlencoded"
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $updateResponse = curl_exec($ch);

    $updateDebug = [
        "attempted"   => true,
        "url"         => $finalUpdateUrl,
        "sent_payload"=> $payload,
        "http_code"   => curl_getinfo($ch, CURLINFO_HTTP_CODE),
        "response"    => $updateResponse ?: "NO RESPONSE",
        "curl_error"  => curl_error($ch)
    ];

    curl_close($ch);

} else {
    $updateDebug = [
        "attempted" => false,
        "reason"    => "url missing in .env"
    ];
}


/* -------------------------------------------------------
   FINAL RESPONSE
------------------------------------------------------- */
echo json_encode([
    "success"        => true,
    "message"        => "Mail created successfully",
    "created_email"  => $created_email,
    "password"       => $password,   
    "status"         => 3,
    "update"         => $updateDebug
]);



exit;
?>
