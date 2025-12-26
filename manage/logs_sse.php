<?php
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
@include_once(__DIR__ . "/../common/include.php");
set_time_limit(0);
ob_implicit_flush(true);

//  allow PHP to exit when client disconnects
ignore_user_abort(false);

session_start();

/* ====== LOG COMMAND ====== */
$logFile = '/var/log/nginx/error.log';
$filter  = escapeshellarg($BASE_PATH);

// $cmd = "tail -n 50-F {$logFile} | grep --line-buffered {$filter}";
$cmd = "tail -n 200 -F {$logFile} | grep --line-buffered {$filter}";
// $cmd = "tail -F {$logFile} | grep --line-buffered {$filter}";



// $logFile = '/var/log/nginx/error.log';
// $today   = date('Y/m/d');

// $cmd = "
// grep '^{$today}' {$logFile} \
// | grep '$BASE_PATH' \
// | tail -n 200 \
// && tail -F {$logFile} \
// | grep --line-buffered '^{$today}' \
// | grep --line-buffered '$BASE_PATH'
// ";


$handle = popen($cmd, 'r');

if (!$handle) {
    echo "event: error\ndata: Cannot open log stream\n\n";
    flush();
    exit;
}

// Non-blocking pipe
stream_set_blocking($handle, false);

$lastPing = time();

/* ====== STREAM LOOP ====== */
while (true) {

    //  EXIT IMMEDIATELY IF CLIENT LEFT
    if (connection_status() !== CONNECTION_NORMAL) {
        pclose($handle);
        exit;
    }

    
    if (time() - $lastPing >= 10) {
        echo ": ping\n\n";
        flush();
        $lastPing = time();
    }

    $line = fgets($handle);
    if ($line !== false) {
        echo "data: " . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . "\n\n";
        flush();
    } else {
    
        usleep(100000);
    }
}
