<?php
session_start();
include_once(__DIR__ . "/../common/include.php");


// SECURITY CHECK — allow only logged-in users
if (!isset($_SESSION['status']) || $_SESSION['status'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$logFile = "/var/log/nginx/error.log";   // adjust if your log path is different

// Read last 200 lines only (for performance)
$linesToRead = 200;

if (!file_exists($logFile)) {
    echo json_encode(['success' => false, 'message' => 'Log file not found']);
    exit;
}

$lines = [];
$handle = fopen($logFile, "r");
if ($handle) {
    $buffer = 4096;
    fseek($handle, -1, SEEK_END);

    $pos = ftell($handle);
    $line = '';

    while ($pos > 0 && count($lines) < $linesToRead) {
        $char = fgetc($handle);

        if ($char === "\n") {
            $lines[] = strrev($line);
            $line = '';
        } else {
            $line .= $char;
        }

        fseek($handle, --$pos, SEEK_SET);
    }

    fclose($handle);
    $lines = array_reverse($lines);
}

echo json_encode([
    'success' => true,
    'logs' => $lines
]);
