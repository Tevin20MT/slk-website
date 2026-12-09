<?php
/* SLK Independent – shared settings. Edit the values marked CHANGE. */
session_start();

const SITE_URL     = 'https://www.yourdomain.co.za';   // CHANGE: your live address, no trailing slash
const MAIL_TO      = 'info@yourdomain.co.za';          // CHANGE: where messages and orders are sent
const MAIL_FROM    = 'no-reply@yourdomain.co.za';      // CHANGE: a mailbox on your domain
const SHIPPING     = 60;

/* PayFast. These are the public SANDBOX test credentials. CHANGE before going live. */
const PF_SANDBOX      = true;
const PF_MERCHANT_ID  = '10000100';
const PF_MERCHANT_KEY = '46f0cd694581a';
const PF_PASSPHRASE   = '';

/* id => [name, price in rand]. Keep in sync with JS/script.js. Prices are always taken from here. */
const PRODUCTS = [
  'sweater'=>['Sweater',350],'hoodie'=>['Hoodie',400],'golfer'=>['Golfer t-shirt',300],
  'roundneck'=>['Round-neck t-shirt',220],'tracksuit'=>['Tracksuit',900],'overalls'=>['Overalls',1000],
  'apron'=>['Apron',150],'dress'=>['Dress (from)',650],'bucket'=>['Bucket hat',150],'cap'=>['Cap',150],'beanie'=>['Beanie',150],
];

function clean($v, $max = 300) {
  $v = trim(strip_tags((string)$v));
  $v = preg_replace('/[\r\n]+/', ' ', $v);
  return mb_substr($v, 0, $max);
}
function go($url)  { header('Location: ' . $url); exit; }
function back($page, $err) { go('../' . $page . '?error=' . $err); }
function guard($page) {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
  if (!empty($_POST['website'])) { go('../thank-you.html'); }              // honeypot: bots fill this
  if (time() - ($_SESSION['last'] ?? 0) < 4) { back($page, 'wait'); }      // simple rate limit
  $_SESSION['last'] = time();
  if (empty($_POST['consent'])) { back($page, 'invalid'); }
}
function email_ok($e) { return filter_var($e, FILTER_VALIDATE_EMAIL) !== false; }
function log_row($file, array $row) {
  $dir = __DIR__ . '/data';
  if (!is_dir($dir)) { mkdir($dir, 0750, true); }
  $f = fopen("$dir/$file.csv", 'a');
  if ($f) { flock($f, LOCK_EX); fputcsv($f, array_merge([date('c')], $row)); fclose($f); }
}
function notify($subject, $body, $reply = '') {
  $h = 'From: ' . MAIL_FROM . "\r\n" . ($reply ? 'Reply-To: ' . $reply . "\r\n" : '') . "Content-Type: text/plain; charset=UTF-8\r\n";
  return @mail(MAIL_TO, $subject, $body, $h);
}
function new_ref($p) { return $p . '-' . strtoupper(bin2hex(random_bytes(3))); }
