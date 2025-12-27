<?php
// mailer.php
// Usage: require_once __DIR__ . '/../helpers/mailer.php'; send_email($to, $subject, $bodyText, $bodyHtml=null);

$config = require __DIR__ . '/../helpers/mail.php';

function _mail_log($msg) {
    global $config;
    if (!empty($config['log_file'])) {
        @file_put_contents($config['log_file'], "[".date('Y-m-d H:i:s')."] ".$msg.PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

function send_email($to, $subject, $bodyText, $bodyHtml = null, $bcc = null) {
    global $config;

    // Normalize recipients
    if (is_string($to)) $to = [$to];

    // Prefer PHPMailer (installed via Composer)
    if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
        try {
            require_once __DIR__ . '/../vendor/autoload.php';
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);

            if ($config['driver'] === 'smtp') {
                $smtp = $config['smtp'];
                $mail->isSMTP();
                $mail->Host = $smtp['host'];
                $mail->SMTPAuth = true;
                $mail->Username = $smtp['username'];
                $mail->Password = $smtp['password'];
                if (!empty($smtp['encryption'])) $mail->SMTPSecure = $smtp['encryption'];
                $mail->Port = (int)$smtp['port'];
                $fromEmail = $smtp['from_email'];
                $fromName = $smtp['from_name'];
            } else {
                // If not using SMTP, use default
                $fromEmail = $config['mail']['from_email'];
                $fromName = $config['mail']['from_name'];
            }

            $mail->setFrom($fromEmail, $fromName);
            foreach ($to as $recipient) {
                $mail->addAddress($recipient);
            }
            if ($bcc) {
                if (is_array($bcc)) {
                    foreach ($bcc as $b) $mail->addBCC($b);
                } else {
                    $mail->addBCC($bcc);
                }
            }

            $mail->Subject = $subject;
            if ($bodyHtml) {
                $mail->isHTML(true);
                $mail->Body = $bodyHtml;
                $mail->AltBody = $bodyText;
            } else {
                $mail->isHTML(false);
                $mail->Body = $bodyText;
            }

            $mail->send();
            _mail_log("Email sent to ".implode(',', $to)." subject={$subject}");
            return true;
        } catch (Exception $e) {
            // PHPMailer failed, fall back to mail()
            _mail_log("PHPMailer error: " . $e->getMessage() . " — falling back to mail()");
        }
    } else {
        _mail_log("PHPMailer not found; falling back to mail()");
    }

    // Fallback to PHP mail()
    $fromEmail = $config['mail']['from_email'] ?? 'no-reply@localhost';
    $fromName = $config['mail']['from_name'] ?? 'OGS ICT';
    $headers = "From: {$fromName} <{$fromEmail}>\r\n";
    $headers .= "Reply-To: {$fromEmail}\r\n";
    $headers .= "X-Mailer: PHP/".phpversion()."\r\n";
    if ($bodyHtml) {
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body = $bodyHtml;
    } else {
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body = $bodyText;
    }

    $allOk = true;
    foreach ($to as $recipient) {
        $ok = @mail($recipient, $subject, $body, $headers);
        if (!$ok) {
            _mail_log("mail() failed for {$recipient} subject={$subject}");
            $allOk = false;
        }
    }
    if ($allOk) _mail_log("mail() succeeded to ".implode(',',$to)." subject={$subject}");
    return $allOk;
}
/*
|--------------------------------------------------------------------------
| SEND ASSIGNMENT EMAIL (NEW)
|--------------------------------------------------------------------------
*/
function sendAssignmentEmail(int $userId, string $writerName, string $contentTitle)
{
    global $pdo;

    // Fetch writer email
    $stmt = $pdo->prepare("SELECT email FROM users WHERE id = :id");
    $stmt->execute(['id' => $userId]);
    $email = $stmt->fetchColumn();

    if (!$email) {
        return;
    }

    // Reuse existing mail sender if you have one
    if (function_exists('sendEmail')) {
        $subject = 'New Content Assignment – OGS';
        $body = "
            <p>Dear <strong>{$writerName}</strong>,</p>
            <p>You have been assigned a new task:</p>
            <p><strong>{$contentTitle}</strong></p>
            <p>Please log in to the OGS system to begin work.</p>
            <br>
            <p>Office of the Government Spokesperson</p>
        ";

        sendEmail($email, $subject, $body);
        return;
    }

    /* 
     * Fallback: PHPMailer directly (only if sendEmail() doesn't exist)
     * Use your existing SMTP config below if needed
     */
}
