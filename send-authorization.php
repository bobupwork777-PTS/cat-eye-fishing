<?php
/**
 * Receives the authorization form on cancel.html and emails the completed PDF
 * to Cat Eye Outfitter and to the customer. The form data is not stored on the server.
 */

$wantsJson = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

function respond($status, $ok, $message, $errors = [])
{
    global $wantsJson;
    http_response_code($status);
    header('Cache-Control: no-store');
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message, 'errors' => (object) $errors]);
        exit;
    }
    // Plain page for visitors with JavaScript turned off.
    header('Content-Type: text/html; charset=utf-8');
    $e = function ($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Cat Eye Outfitter</title><body style="font:16px/1.6 Arial,sans-serif;max-width:600px;margin:60px auto;padding:0 20px;color:#010937">'
        . '<h1 style="font-size:26px">' . ($ok ? 'Authorization sent' : 'Not sent') . '</h1><p>' . $e($message) . '</p>';
    if ($errors) {
        echo '<ul><li>' . implode('</li><li>', array_map($e, $errors)) . '</li></ul>';
    }
    echo '<p><a href="cancel.html#authorization-form">Back to the form</a></p></body></html>';
    exit;
}

// Shown when sending fails. The code tells the site owner what to fix:
// FILES = PHPMailer folder or authorization-pdf.php missing, CONFIG = mail-config.php missing or broken,
// MAIL = the mail server refused, PHP = other server error. Details go to error_log.
function failed($code, $detail)
{
    error_log('send-authorization.php [' . $code . '] ' . $detail);
    $message = 'Your form could not be sent. Please call 1-888-228-3933 or email cateyeoutfitter@cateyeoutfitter.com. (Error code: ' . $code . ')';
    if (PHP_SAPI === 'cli-server') {
        $message .= ' [Local test only: ' . $detail . ']'; // never shown on the live site
    }
    respond(500, false, $message);
}

// If PHP crashes, still send a proper answer instead of an empty page.
register_shutdown_function(function () {
    $last = error_get_last();
    if ($last && in_array($last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_RECOVERABLE_ERROR], true) && !headers_sent()) {
        failed(strpos($last['file'], 'mail-config') !== false ? 'CONFIG' : 'PHP', $last['message'] . ' in ' . basename($last['file']) . ':' . $last['line']);
    }
});

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, false, 'Please use the form on the cancellation policy page.');
}

// One-line text only: removes line breaks so nobody can inject email headers.
function field($name)
{
    $v = isset($_POST[$name]) ? $_POST[$name] : '';
    if (!is_string($v) || !preg_match('//u', $v)) {
        return '';
    }
    return trim(preg_replace('/[\p{C}\s]+/u', ' ', $v));
}

$done = 'Thank you. Your authorization has been sent to Cat Eye Outfitter.';

// Hidden field that people never see. If it is filled in, a bot sent the form.
if (field('website') !== '') {
    respond(200, true, $done);
}

$name      = field('cardholder_full_name');
$email     = field('email_address');
$dates     = field('fishing_dates');
$phone     = field('telephone');
$amount    = str_replace([',', '$', ' '], '', field('authorized_max_amount'));
$currency  = field('currency');
$last4     = field('card_last_four_digits');
$consent   = field('consent_agreed');
$signature = field('typed_signature');
$signed    = field('date_signed');

$errors = [];
if ($name === '' || strlen($name) > 200) {
    $errors['cardholder_full_name'] = 'Enter the cardholder full name.';
}
if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email_address'] = 'Enter a valid email address.';
}
if ($dates === '' || strlen($dates) > 200) {
    $errors['fishing_dates'] = 'Enter your fishing date(s).';
}
if (strlen($phone) > 40 || !preg_match('/^[0-9+().\-\sxext]+$/i', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 7) {
    $errors['telephone'] = 'Enter a valid telephone number.';
}
if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $amount) || (float) $amount <= 0) {
    $errors['authorized_max_amount'] = 'Enter an amount, for example 500.00.';
}
if (!in_array($currency, ['CAD', 'USD'], true)) {
    $errors['currency'] = 'Choose CAD or USD.';
}
if (!preg_match('/^\d{4}$/D', $last4)) {
    $errors['card_last_four_digits'] = 'Enter only the last four digits.';
}
if ($consent !== 'Yes') {
    $errors['consent_agreed'] = 'Tick the box to agree to the terms.';
}
if ($signature === '' || strlen($signature) > 200) {
    $errors['typed_signature'] = 'Type your full name as your signature.';
}
if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $signed, $d) || !checkdate((int) $d[2], (int) $d[3], (int) $d[1])) {
    $errors['date_signed'] = 'Enter the date signed.';
}
// No web links: the customer copy must not be usable for sending spam.
foreach (['cardholder_full_name' => $name, 'fishing_dates' => $dates, 'typed_signature' => $signature] as $key => $value) {
    if (preg_match('~://|www\.~i', $value)) {
        $errors[$key] = 'Web links are not allowed here.';
    }
}
if ($errors) {
    respond(422, false, 'Please correct the highlighted fields.', $errors);
}

foreach (['Exception', 'PHPMailer', 'SMTP'] as $class) {
    $file = __DIR__ . '/PHPMailer/' . $class . '.php';
    if (!is_readable($file)) {
        failed('FILES', 'Missing or unreadable: PHPMailer/' . $class . '.php');
    }
    require_once $file;
}
if (!is_readable(__DIR__ . '/authorization-pdf.php')) {
    failed('FILES', 'Missing or unreadable: authorization-pdf.php');
}
require_once __DIR__ . '/authorization-pdf.php';
if (!is_readable(__DIR__ . '/mail-config.php')) {
    failed('CONFIG', 'Missing or unreadable: mail-config.php');
}

// Prepares an email with the sender and sending method from mail-config.php.
function new_mail($config)
{
    $password = isset($config['smtp_pass']) ? str_replace(' ', '', $config['smtp_pass']) : '';
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    if ($password !== '') {
        // Send through the mailbox in mail-config.php
        $from = $config['smtp_user'];
        $mail->isSMTP();
        $mail->Host       = $config['smtp_host'];
        $mail->Port       = (int) $config['smtp_port'];
        $mail->SMTPSecure = $mail->Port === 465 ? 'ssl' : 'tls';
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['smtp_user'];
        $mail->Password   = $password;
        $mail->Timeout    = 20;
        $mail->getSMTPInstance()->Timelimit = 20; // stop waiting if the mail server goes silent
    } else {
        // Send through the hosting's own mail server
        if (PHP_SAPI === 'cli-server') {
            throw new Exception('This only sends on the live hosting. To send from your PC, fill in smtp_user and smtp_pass in mail-config.php.');
        }
        $from = !empty($config['mail_from']) ? $config['mail_from'] : 'noreply@cateyefishing.com';
        $mail->isMail();
        $mail->Sender = $from;
    }
    $mail->CharSet  = 'UTF-8';
    $mail->Encoding = 'base64';
    $mail->setFrom($from, 'Cat Eye Outfitter');
    return $mail;
}

// At most 5 customer copies per address per hour, so nobody can flood a stranger's inbox.
// Only the times are kept, in the server's temp folder, under a scrambled name.
function copy_allowed($email)
{
    $file  = sys_get_temp_dir() . '/cateye_' . md5(__DIR__ . strtolower($email));
    $times = is_file($file) ? explode(',', (string) @file_get_contents($file)) : [];
    $times = array_filter($times, function ($t) { return (int) $t > time() - 3600; });
    if (count($times) >= 5) {
        return false;
    }
    $times[] = time();
    @file_put_contents($file, implode(',', $times), LOCK_EX);
    return true;
}

$problem = '';
try {
    $config = require __DIR__ . '/mail-config.php';
    if (!is_array($config) || empty($config['mail_to'])) {
        failed('CONFIG', 'mail_to is not set in mail-config.php');
    }
    $amountText = number_format((float) $amount, 2);
    $pdf = build_authorization_pdf([
        'name' => $name, 'email' => $email, 'dates' => $dates, 'phone' => $phone,
        'amount' => $amountText, 'currency' => $currency, 'last4' => $last4,
        'signature' => $signature, 'signed' => $signed, 'received' => gmdate('Y-m-d H:i'),
    ]);
    $slug    = trim(substr(preg_replace('/[^A-Za-z0-9]+/', '_', $name), 0, 40), '_');
    $pdfName = 'Cat_Eye_Preauthorization' . ($slug !== '' ? '_' . $slug : '') . '.pdf';

    // 1. Email to Cat Eye Outfitter
    $mail = new_mail($config);
    $mail->addAddress($config['mail_to']);
    if (!empty($config['mail_bcc'])) {
        $mail->addBCC($config['mail_bcc']);
    }
    $mail->addReplyTo($email, $name);
    $mail->Subject = 'Short notice booking authorization: ' . $name;
    $mail->Body = implode("\n", [
        'A customer completed the short notice booking authorization on the website.',
        'The completed and signed agreement is attached as a PDF.',
        '',
        'Name: ' . $name,
        'Email: ' . $email,
        'Telephone: ' . $phone,
        'Fishing date(s): ' . $dates,
        'Authorized maximum: ' . $amountText . ' ' . $currency,
        'Signed by: ' . $signature . ' on ' . $signed,
        '',
        'Reply to this email to write to the customer.',
    ]);
    $mail->addStringAttachment($pdf, $pdfName, 'base64', 'application/pdf');
    $mail->send();
} catch (ParseError $e) { // typing mistake in mail-config.php (PHP 7 and newer)
    failed('CONFIG', $e->getMessage() . ' on line ' . $e->getLine());
} catch (Exception $e) { // PHP 5
    $problem = $e->getMessage();
} catch (Throwable $e) { // PHP 7 and newer
    $problem = $e->getMessage();
}

if ($problem !== '') {
    failed('MAIL', $problem);
}

// 2. Copy to the customer. If this one fails, the authorization itself has still been sent.
if (!isset($config['mail_customer']) || $config['mail_customer']) {
    $copySent = false;
    try {
        if (copy_allowed($email)) {
            $greeting = preg_match('/^[\p{L}\p{M} \'\x{2019}-]{1,60}$/u', $name) ? 'Hello ' . $name . ',' : 'Hello,';
            $mail = new_mail($config);
            $mail->addAddress($email);
            $mail->addReplyTo($config['mail_to'], 'Cat Eye Outfitter');
            $mail->Subject = 'Your Cat Eye Outfitter booking authorization';
            $mail->Body = implode("\n", [
                $greeting,
                '',
                'Thank you. We have received your short notice booking authorization. Your completed agreement is attached as a PDF for your records.',
                '',
                'Your reservation is not secured until the credit card preauthorization has been processed. Credit card information will be obtained separately through a secure method. Please do not email your full card number or security code.',
                '',
                'If anything in the attached agreement is wrong, or you did not fill in this form, reply to this email or call 1-888-228-3933.',
                '',
                'Cat Eye Outfitter',
                'cateyefishing.com',
            ]);
            $mail->addStringAttachment($pdf, $pdfName, 'base64', 'application/pdf');
            $mail->send();
            $copySent = true;
        } else {
            error_log('send-authorization.php: customer copy skipped, limit reached');
        }
    } catch (Exception $e) { // PHP 5
        error_log('send-authorization.php: customer copy failed: ' . $e->getMessage());
    } catch (Throwable $e) { // PHP 7 and newer
        error_log('send-authorization.php: customer copy failed: ' . $e->getMessage());
    }
    $done .= $copySent
        ? ' A PDF copy is on its way to ' . $email . '. If you do not see it, check your spam folder.'
        : ' We could not email you a copy. Call 1-888-228-3933 if you need one.';
}
respond(200, true, $done);
