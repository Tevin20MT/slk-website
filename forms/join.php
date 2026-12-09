<?php
require __DIR__ . '/config.php';
guard('join.html');
$name = clean($_POST['name'] ?? '', 100); $phone = clean($_POST['phone'] ?? '', 30);
$email = clean($_POST['email'] ?? '', 120); $ward = clean($_POST['ward'] ?? '', 40); $role = clean($_POST['role'] ?? '', 60);
if ($name === '' || strlen(preg_replace('/\D/', '', $phone)) < 9 || ($email !== '' && !email_ok($email))) { back('join.html', 'invalid'); }
log_row('members', [$name, $phone, $email, $ward, $role]);
notify('New SLK26 volunteer: ' . $name, "Name: $name\nPhone: $phone\nEmail: $email\nWard: $ward\nRole: $role", $email);
go('../thank-you.html?t=join');
