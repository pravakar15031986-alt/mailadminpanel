<?php
@require_once __DIR__ . '/../common/include/db.php';
require __DIR__.'/../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
/**
 * Required Helper Functions
 */
function readEnvFile($path=__DIR__."/../common/.env")
{
    $envData = [];

    if (!file_exists($path)) {
        return $envData; // Return empty array if not found
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) {
            continue;
        }

        list($key, $value) = explode('=', $line, 2);
        $value = trim($value, "\"' "); // Remove quotes and whitespace
        $envData[trim($key)] = $value;
    }
    return $envData;
}
$env = readEnvFile();
function getEnvValue($key, $default = '') {
    global $env;
    return isset($env[$key]) ? htmlspecialchars($env[$key]) : $default;
}

$SMS_API_KEY= getEnvValue('SMS_API_KEY', "4630DA74A38168");
$SMS_FROM= getEnvValue('SMS_FROM', "SECUOD");
$EMAIL_USERNAME=getEnvValue('EMAIL_USERNAME', "pravash.kmbb@gmail.com");
$EMAIL_APP_PASSWORD=getEnvValue('EMAIL_APP_PASSWORD', "mncndqmhfboinode");
$EMAIL_SET_FROM_EMAIL=getEnvValue('EMAIL_SET_FROM_EMAIL', "noreply@secuodsoft.com");
$EMAIL_SET_FROM_NAME=getEnvValue('EMAIL_SET_FROM_NAME', "Secuodsoft");
$EMAIL_TEMPLATE_NAME=getEnvValue('EMAIL_TEMPLATE_NAME', "secuodsoft.html");
$SMS_TEMPLATE=getEnvValue('SMS_TEMPLATE', "{{name}} is the One Time Password (OTP) for your mail password reset in {{email}}. Secuodsoft Technologies.");


/**
 * End
 */
$db = new Database();
/* Fetch pending notifications */
$sql = " SELECT * FROM notification_tasks WHERE status = 'PENDING' AND retry_count < 3 ORDER BY created_at LIMIT 20 ";

$res = $db->get_query($sql);

while ($task = $res->fetch_assoc()) {
    try {
        $payload = json_decode($task['payload'], true) ?? [];

        if ($task['notification_type'] === 'SMS') {

            // $message = "Welcome {{name}}! Your account with Email {{email}} has been created.";
            $message = $SMS_TEMPLATE;
            foreach ($payload as $key => $value) {
                $message = preg_replace("/{{\s*$key\s*}}/", $value, $message);
            }
            sendSMS($task['recipient'], $message);

        } elseif ($task['notification_type'] === 'EMAIL') {

            $html = file_get_contents(__DIR__ . '/'.$EMAIL_TEMPLATE_NAME);

            foreach ($payload as $key => $value) {
                $html = preg_replace("/{{\s*$key\s*}}/", $value, $html);
            }

            sendEmail( $task['recipient'], 'Welcome to Our Platform', $html );
        }

        $db->update(
            'notification_tasks',
            [
                'status'  => 'SENT',
                'sent_at'=> date('Y-m-d H:i:s')
            ],
            "id = {$task['id']}"
        );

    } catch (Throwable $e) {

        $db->update(
            'notification_tasks',
            [
                'status'      => 'FAILED',
                'retry_count'=> $task['retry_count'] + 1,
                'last_error' => $e->getMessage()
            ],
            "id = {$task['id']}"
        );
    }
}

/* ---------------- HELPERS ---------------- */
 
function sendSMS(string $mobileno,string $sms_text)
{
    global $SMS_API_KEY, $SMS_FROM;
    $sms_text = urlencode($sms_text);
    $url="http://websms.textidea.com/app/smsapi/index.php";
    $post = curl_init();
	curl_setopt($post,CURLOPT_URL, $url);
	curl_setopt($post, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($post, CURLOPT_POST, 1);
	curl_setopt($post, CURLOPT_POSTFIELDS, "key=".$SMS_API_KEY."&campaign=183604&routeid=18&type=text&contacts=".$mobileno."&senderid=".$SMS_FROM."&msg=".$sms_text);
    $result = curl_exec($post);
    echo $result;
    curl_close($post);
    return true;

}

// function sendEmail(string $to, string $subject, string $html): bool
// {
//     $headers  = "MIME-Version: 1.0\r\n";
//     $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
//     $headers .= "From: noreply@yourcompany.com\r\n";

//     return mail($to, $subject, $html, $headers);
// }

function sendEmail(string $to, string $subject, string $html): bool
{
    global $EMAIL_USERNAME, $EMAIL_APP_PASSWORD, $EMAIL_SET_FROM_EMAIL, $EMAIL_SET_FROM_NAME;
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $EMAIL_USERNAME;
        $mail->Password   = $EMAIL_APP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom($EMAIL_SET_FROM_EMAIL, $EMAIL_SET_FROM_NAME);
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;

        return $mail->send();
    } catch (Exception $e) {
        error_log("Email failed: {$mail->ErrorInfo}");
        return false;
    }
}
