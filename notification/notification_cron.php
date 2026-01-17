<?php
require_once __DIR__ . '/action.php';
require __DIR__.'/../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
$db = new Database();
// ensureNotificationTable($db);
/* Fetch pending notifications */
$sql = " SELECT * FROM notification_tasks WHERE status = 'PENDING' AND retry_count < 3 ORDER BY created_at LIMIT 20 ";

$res = $db->get_query($sql);

while ($task = $res->fetch_assoc()) {
    try {
        $payload = json_decode($task['payload'], true) ?? [];

        if ($task['notification_type'] === 'SMS') {

            // $message = "Welcome {{name}}! Your account with Email {{email}} has been created.";
            $message = "{{name}} is the One Time Password (OTP) for your mail password reset in {{email}}. Secuodsoft Technologies.";
            foreach ($payload as $key => $value) {
                $message = preg_replace("/{{\s*$key\s*}}/", $value, $message);
            }
            sendSMS($task['recipient'], $message);

        } elseif ($task['notification_type'] === 'EMAIL') {

            $html = file_get_contents(__DIR__ . '/mail.html');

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
    $sms_text = urlencode($sms_text);
    $api_key = "4630DA74A38168";
    $from = "SECUOD";
    $url="http://websms.textidea.com/app/smsapi/index.php";
    $post = curl_init();
	curl_setopt($post,CURLOPT_URL, "http://websms.textidea.com/app/smsapi/index.php");
	curl_setopt($post, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($post, CURLOPT_POST, 1);
	curl_setopt($post, CURLOPT_POSTFIELDS, "key=".$api_key."&campaign=183604&routeid=18&type=text&contacts=".$mobileno."&senderid=".$from."&msg=".$sms_text);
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
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'pravash.kmbb@gmail.com';
        $mail->Password   = 'mncndqmhfboinode';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('noreply@tcubemail.com', 'Secuodsoft');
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
