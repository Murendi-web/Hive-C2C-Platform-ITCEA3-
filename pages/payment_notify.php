<?php
// © DataHive Technologies (PTY) LTD – PayFast ITN Handler
// PayFast POSTs to this URL to confirm payment server-to-server
require_once __DIR__.'/../includes/config.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$pfData       = $_POST;
$pfParamString = '';

foreach ($pfData as $key => $val) {
    if ($key !== 'signature') {
        $pfParamString .= $key . '=' . urlencode(stripslashes($val)) . '&';
    }
}
$pfParamString = rtrim($pfParamString, '&');
if (PAYFAST_PASSPHRASE !== '') {
    $pfParamString .= '&passphrase=' . urlencode(PAYFAST_PASSPHRASE);
}

$signature = md5($pfParamString);

// Verify signature
if ($signature !== $pfData['signature']) {
    error_log('Hive PayFast ITN: Signature mismatch');
    http_response_code(400);
    exit;
}

// Verify payment status
if (($pfData['payment_status'] ?? '') === 'COMPLETE') {
    // Log it — order creation handled in payment_return.php
    error_log('Hive PayFast ITN: Payment complete – '.$pfData['m_payment_id']);
}

http_response_code(200);
echo 'OK';
