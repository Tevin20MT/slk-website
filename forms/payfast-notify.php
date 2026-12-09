<?php
/* PayFast ITN (payment notification). PayFast calls this URL; browsers never do. */
require __DIR__ . '/config.php';
header('HTTP/1.0 200 OK'); flush();

$post = $_POST; $sig = $post['signature'] ?? ''; unset($post['signature']);
$parts = [];
foreach ($post as $k => $v) { $parts[] = $k . '=' . urlencode(stripslashes($v)); }
$qs = implode('&', $parts);
if (PF_PASSPHRASE !== '') { $qs .= '&passphrase=' . urlencode(PF_PASSPHRASE); }
if (!hash_equals(md5($qs), $sig)) { log_row('payments', ['BAD_SIGNATURE', json_encode($post)]); exit; }

$ref = $post['m_payment_id'] ?? ''; $paid = $post['amount_gross'] ?? '0'; $status = $post['payment_status'] ?? '';
$expected = null;
if (($f = @fopen(__DIR__ . '/data/orders.csv', 'r'))) {
  while (($r = fgetcsv($f)) !== false) { if (($r[1] ?? '') === $ref) { $expected = $r[8] ?? null; } }
  fclose($f);
}
if ($expected === null || abs((float)$expected - (float)$paid) > 0.01) { log_row('payments', ['AMOUNT_MISMATCH', $ref, $paid, $expected]); exit; }
log_row('payments', [$ref, $status, $paid, $post['pf_payment_id'] ?? '']);
if ($status === 'COMPLETE') { notify("PAID: $ref (R$paid)", "Payment for $ref was confirmed by PayFast."); }
