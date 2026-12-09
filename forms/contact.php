<?php
require __DIR__ . '/config.php';
guard('contact.html');
$name = clean($_POST['name'] ?? '', 100); $email = clean($_POST['email'] ?? '', 120);
$phone = clean($_POST['phone'] ?? '', 30); $subject = clean($_POST['subject'] ?? 'General enquiry', 80);
$message = trim(strip_tags($_POST['message'] ?? '')); $message = mb_substr($message, 0, 3000);
if ($name === '' || $message === '' || !email_ok($email)) { back('contact.html', 'invalid'); }
log_row('contact', [$name, $email, $phone, $subject, str_replace(["\r", "\n"], ' ', $message)]);
$ok = notify("Website message: $subject", "From: $name <$email>\nPhone: $phone\n\n$message", $email);
$ok ? go('../thank-you.html?t=contact') : back('contact.html', 'mail');
