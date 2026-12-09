<?php
/* Handles shop orders and donations. Prices are recalculated here; the browser is never trusted. */
require __DIR__ . '/config.php';
$type = ($_POST['type'] ?? 'order') === 'donation' ? 'donation' : 'order';
$page = $type === 'donation' ? 'donate.html' : 'checkout.html';
guard($page);
$name = clean($_POST['name'] ?? '', 100); $email = clean($_POST['email'] ?? '', 120);
if ($name === '' || !email_ok($email)) { back($page, 'invalid'); }
$lines = []; $total = 0; $phone = ''; $address = ''; $deliver = false;

if ($type === 'donation') {
  $amount = round((float)($_POST['amount'] ?? 0), 2);
  if ($amount < 20 || $amount > 50000) { back($page, 'invalid'); }
  $total = $amount; $lines[] = 'Donation'; $method = 'payfast'; $ref = new_ref('DON');
} else {
  $phone = clean($_POST['phone'] ?? '', 30); $address = clean($_POST['address'] ?? '', 300);
  $deliver = ($_POST['delivery'] ?? 'col') === 'del';
  $method = ($_POST['method'] ?? 'payfast') === 'cod' ? 'cod' : 'payfast';
  if (strlen(preg_replace('/\D/', '', $phone)) < 9 || ($deliver && $address === '')) { back($page, 'invalid'); }
  $cart = json_decode($_POST['cart'] ?? '[]', true);
  if (!is_array($cart) || !$cart) { back($page, 'empty'); }
  foreach ($cart as $i) {
    $id = $i['id'] ?? ''; $qty = (int)($i['qty'] ?? 0);
    if (!isset(PRODUCTS[$id]) || $qty < 1 || $qty > 50) { back($page, 'invalid'); }
    $size = clean($i['size'] ?? '', 12);
    $total += PRODUCTS[$id][1] * $qty;
    $lines[] = PRODUCTS[$id][0] . " ($size) x$qty";
  }
  if ($deliver) { $total += SHIPPING; $lines[] = 'Delivery'; }
  $ref = new_ref('SLK');
}
$total = number_format($total, 2, '.', '');
log_row('orders', [$ref, $type, $name, $email, $phone, $address, implode('; ', $lines), $total, $method, 'pending']);
notify("New $type $ref (R$total)", "Ref: $ref\nName: $name\nEmail: $email\nPhone: $phone\nAddress: $address\nItems: " . implode('; ', $lines) . "\nTotal: R$total\nPayment: $method", $email);

if ($method === 'cod') { go("../thank-you.html?t=order&ref=$ref"); }

/* Hand over to PayFast. Field order matters for the signature. */
$d = [
  'merchant_id'   => PF_MERCHANT_ID, 'merchant_key' => PF_MERCHANT_KEY,
  'return_url'    => SITE_URL . "/thank-you.html?t=paid&ref=$ref",
  'cancel_url'    => SITE_URL . '/' . $page . '?error=cancelled',
  'notify_url'    => SITE_URL . '/forms/payfast-notify.php',
  'name_first'    => $name, 'email_address' => $email,
  'm_payment_id'  => $ref, 'amount' => $total,
  'item_name'     => $type === 'donation' ? 'SLK Independent donation' : "SLK Independent order $ref",
];
$qs = http_build_query($d, '', '&', PHP_QUERY_RFC1738);
if (PF_PASSPHRASE !== '') { $qs .= '&passphrase=' . urlencode(PF_PASSPHRASE); }
$d['signature'] = md5($qs);
$action = PF_SANDBOX ? 'https://sandbox.payfast.co.za/eng/process' : 'https://www.payfast.co.za/eng/process';
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Redirecting to PayFast</title></head>
<body style="font-family:sans-serif;text-align:center;padding:60px"><p>Taking you to the secure payment page…</p>
<form id="pf" action="<?= htmlspecialchars($action) ?>" method="post">
<?php foreach ($d as $k => $v): ?><input type="hidden" name="<?= htmlspecialchars($k) ?>" value="<?= htmlspecialchars($v) ?>">
<?php endforeach; ?><noscript><button type="submit">Continue to PayFast</button></noscript></form>
<script>document.getElementById('pf').submit();</script></body></html>
