<?php

use MODELS\USER;

error_reporting(E_ALL);
ini_set('display_errors', 1);


require_once __DIR__ . '/configuration/config.php';
require_once __DIR__ . '/configuration/functions.php';

require __DIR__ . '/PHPMailer.php';
require __DIR__ . '/SMTP.php';
require __DIR__ . '/Exception.php';


if (true) {
    $id = 5; // ehab
    $unreadCount = 7;
    echo "User ID: $id, Unread Messages: $unreadCount<br>";

    $user = USER::getById($id);
    $email = $user['pmail'] ?? '';

    echo "Preparing to send email to $email...<br>";



    $user_token = getUserSwToken($id);
    echo "User SW Token: $user_token<br>";
    $title = 'لديك رسائل غير مقروءة';
    $body = "لديك {$unreadCount} رسالة غير مقروءة في نظام المراسلات الخاص بشركة الرنة.\n\nيرجى تسجيل الدخول إلى النظام لمراجعتها.\n\nمع تحيات إدارة مطاعم و مطابخ الرنة المتميزة.
https://mails.alrannah.sa";

    include __DIR__ . '/../firebase/send.php';

//     $result = sendOfficialMail([
//         'to'      => $email,
//         'subject' => 'لديك معاملات غير محولة',
//         'body'    => "لديك {$unreadCount} مراسلة إدارية غير محولة في
// نظام المراسلات الخاص بشركة الرنة.\n\nيرجى تسجيل الدخول إلى النظام لمراجعتها.\n\nمع تحيات إدارة مطاعم و مطابخ الرنة المتميزة.
// https://mails.alrannah.sa"
//     ]);

    if ($result === true) {
        echo "✅ Email sent to user ID $id<br><br>";
    } else {
        echo "❌ Failed to send email to user ID $id: $result<br><br>";
    }
}



$IDs = getUsersIDs();
$cases = getUnreadCasesCount();

foreach ($IDs as $id) {
    $unreadCount = getUnreadMailsCount($id);
    echo "User ID: $id, Unread Messages: $unreadCount<br>";
    if ($unreadCount == 0) continue;

    $user = USER::getById($id);
    $email = $user['pmail'] ?? '';


    $user_token = getUserSwToken($id);
    $title = 'لديك رسائل غير مقروءة';
    $body = "لديك {$unreadCount} رسالة غير مقروءة في نظام المراسلات الخاص بشركة الرنة.\n\nيرجى تسجيل الدخول إلى النظام لمراجعتها.\n\nمع تحيات إدارة مطاعم و مطابخ الرنة المتميزة.
https://mails.alrannah.sa";


    // include __DIR__ . '/../firebase/send.php';

    if ($email === '') {
        echo "No email for user ID $id, skipping.<br>";
        continue;
    }

    echo "Preparing to send email to $email...<br>";

    $result = sendOfficialMail([
        'to'      => $email,
        'subject' => 'لديك رسائل غير مقروءة',
        'body'    => "لديك {$unreadCount} رسالة غير مقروءة في
نظام المراسلات الخاص بشركة الرنة.\n\nيرجى تسجيل الدخول إلى النظام لمراجعتها.\n\nمع تحيات إدارة مطاعم و مطابخ الرنة المتميزة.
https://mails.alrannah.sa"
    ]);

    if ($result === true) {
        echo "✅ Email sent to user ID $id<br><br>";
    } else {
        echo "❌ Failed to send email to user ID $id: $result<br><br>";
    }
}

if ($cases > 0) {
    $id = 8; // akram
    $unreadCount = getUnreadMailsCount($id);
    echo "User ID: $id, Unread Messages: $unreadCount<br>";

    $user = USER::getById($id);
    $email = $user['pmail'] ?? '';

    echo "Preparing to send email to $email...<br>";

    $result = sendOfficialMail([
        'to'      => $email,
        'subject' => 'لديك معاملات غير محولة',
        'body'    => "لديك {$unreadCount} مراسلة إدارية غير محولة في
نظام المراسلات الخاص بشركة الرنة.\n\nيرجى تسجيل الدخول إلى النظام لمراجعتها.\n\nمع تحيات إدارة مطاعم و مطابخ الرنة المتميزة.
https://mails.alrannah.sa"
    ]);

    if ($result === true) {
        echo "✅ Email sent to user ID $id<br><br>";
    } else {
        echo "❌ Failed to send email to user ID $id: $result<br><br>";
    }
}






use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Send plain-text official email via Gmail SMTP
 *
 * @param array $msg {
 *     @type string $to       Recipient email
 *     @type string $subject  Email subject
 *     @type string $body     Email body (plain text)
 *     @type string $alias    From alias local part (optional, default 'ehab')
 * }
 * @return bool|string True if sent, error string on failure
 */
function sendOfficialMail(array $msg)
{
    $GMAIL_USER = 'rannah.emails.public@gmail.com';
    $GMAIL_APP  = 'oatmgjppkygyjmzf';

    $FROM_ALIAS = strtolower($msg['alias'] ?? 'mails') . '@alrannah.sa';
    $FROM_NAME  = 'نظام المراسلات الإدارية للرنة';

    $TO_EMAIL = $msg['to'] ?? 'ehab1nmy@gmail.com';
    $subject  = $msg['subject'] ?? 'خطاب رسمي — اختبار';
    $body     = $msg['body'] ?? "نص الرسالة هنا…";

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $GMAIL_USER;
        $mail->Password   = $GMAIL_APP;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';
        $mail->Encoding   = 'base64';

        $mail->setFrom($FROM_ALIAS, $FROM_NAME);
        // $mail->addReplyTo($FROM_ALIAS, $FROM_NAME);
        $mail->addAddress($TO_EMAIL);

        $mail->isHTML(false); // plain text
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        return "Send failed: " . $mail->ErrorInfo;
    }
}

// --- Usage Example ---
$result = sendOfficialMail([
    'to'      => 'user@example.com',
    'subject' => 'لديك رسائل غير مقروءة',
    'body'    => "لديك 5 رسائل غير مقروءة في
نظام المراسلات الخاص بشركة الرنة.\n\nيرجى تسجيل الدخول إلى النظام لمراجعتها.\n\nمع تحيات إدارة مطاعم و مطابخ الرنة المتميزة.
https://mails.alrannah.sa"
]);

if ($result === true) {
    echo "✅ Email sent!";
} else {
    echo "❌ $result";
}
