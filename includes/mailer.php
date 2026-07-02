<?php
// ============================================================
//  Hive Mailer
//  © DataHive Technologies (PTY) LTD
//  Uses PHP mail() — swap with PHPMailer+SMTP for production
// ============================================================

define('MAIL_FROM',      'noreply@hive.co.za');
define('MAIL_FROM_NAME', 'Hive | DataHive Technologies');

function sendMail(string $to, string $subject, string $htmlBody, string $type = 'general'): bool {
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: ".MAIL_FROM_NAME." <".MAIL_FROM.">\r\n";
    $headers .= "Reply-To: support@hive.co.za\r\n";
    $sent = @mail($to, $subject, $htmlBody, $headers);
    try {
        getDB()->prepare(
            "INSERT INTO email_log (to_email, subject, type, status) VALUES (?,?,?,?)"
        )->execute([$to, $subject, $type, $sent ? 'sent' : 'failed']);
    } catch (Exception $e) {}
    return $sent;
}

function emailWrap(string $content): string {
    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>Hive</title></head>
<body style="margin:0;padding:0;background:#F0EDE8;font-family:Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F0EDE8;padding:32px 16px;">
<tr><td align="center"><table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">
<tr><td style="background:#1A1A1A;border-radius:12px 12px 0 0;padding:28px 36px;">
  <div style="font-size:26px;font-weight:800;color:#F5A623;">⬡ Hive</div>
  <div style="font-size:11px;color:#666;margin-top:4px;text-transform:uppercase;letter-spacing:.08em;">DataHive Technologies (PTY) LTD</div>
</td></tr>
<tr><td style="background:#fff;padding:36px;">'.$content.'</td></tr>
<tr><td style="background:#2C2C2C;border-radius:0 0 12px 12px;padding:20px 36px;text-align:center;">
  <p style="color:#888;font-size:12px;margin:0;">&copy; '.date('Y').' DataHive Technologies (PTY) LTD &middot;
  <a href="'.SITE_URL.'" style="color:#F5A623;text-decoration:none;">hive.co.za</a> &middot;
  <a href="mailto:support@hive.co.za" style="color:#F5A623;text-decoration:none;">support@hive.co.za</a></p>
</td></tr>
</table></td></tr></table></body></html>';
}

function sendReceiptEmail(string $toEmail, string $toName, string $itemTitle,
    float $amount, string $txRef, string $cardBrand, string $cardLast4,
    string $sellerName, string $receiptUrl, bool $isGuest = false): bool {
    $subject = 'Your Hive Receipt — '.$txRef;
    $amt     = 'R '.number_format($amount, 2);
    $date    = date('d F Y \a\t H:i');
    $body = '
    <h2 style="font-size:22px;color:#1A1A1A;margin:0 0 6px;">Payment Confirmed ✅</h2>
    <p style="color:#8C8C8C;font-size:14px;margin:0 0 24px;">Hi '.htmlspecialchars($toName).', your purchase was successful.</p>
    <div style="background:#F0EDE8;border-radius:10px;padding:24px;margin-bottom:20px;">
      <table width="100%" cellpadding="0" cellspacing="0">
        <tr><td style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;color:#8C8C8C;">Item</td>
            <td align="right" style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;font-weight:700;">'.htmlspecialchars($itemTitle).'</td></tr>
        <tr><td style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;color:#8C8C8C;">Seller</td>
            <td align="right" style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;">'.htmlspecialchars($sellerName).'</td></tr>
        <tr><td style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;color:#8C8C8C;">Payment</td>
            <td align="right" style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;">'.htmlspecialchars($cardBrand).' &bull;&bull;&bull;&bull; '.htmlspecialchars($cardLast4).'</td></tr>
        <tr><td style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;color:#8C8C8C;">Reference</td>
            <td align="right" style="padding:8px 0;border-bottom:1px solid #ddd;font-size:12px;font-family:monospace;">'.htmlspecialchars($txRef).'</td></tr>
        <tr><td style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;color:#8C8C8C;">Date</td>
            <td align="right" style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;">'.$date.'</td></tr>
        <tr><td style="padding:12px 0 0;font-size:16px;font-weight:700;">Total</td>
            <td align="right" style="padding:12px 0 0;font-size:24px;font-weight:800;color:#D4891A;">'.$amt.'</td></tr>
      </table>
    </div>
    <div style="background:#FFF3D6;border-left:4px solid #F5A623;border-radius:6px;padding:12px 16px;margin-bottom:20px;">
      <strong style="font-size:13px;color:#D4891A;">🔒 Escrow Protected</strong>
      <p style="font-size:12px;color:#8C8C8C;margin:4px 0 0;">Your funds are held securely. Released to seller only after you confirm delivery.</p>
    </div>
    <div style="text-align:center;margin-bottom:20px;">
      <a href="'.htmlspecialchars($receiptUrl).'" style="display:inline-block;background:#F5A623;color:#1A1A1A;
         font-weight:700;font-size:15px;padding:14px 32px;border-radius:8px;text-decoration:none;">
        View Digital Receipt
      </a>
    </div>
    '.($isGuest ? '<div style="background:#EAF3FF;border-radius:8px;padding:12px 16px;margin-bottom:16px;">
      <strong style="font-size:13px;color:#2A6DAF;">💡 Create a Free Account</strong>
      <p style="font-size:12px;color:#8C8C8C;margin:4px 0 0;">Track orders, leave reviews and get full buyer protection.
      <a href="'.SITE_URL.'/pages/register.php" style="color:#2A6DAF;">Join free →</a></p>
    </div>' : '').'
    <p style="font-size:12px;color:#8C8C8C;margin:0;">
      Not you? Email <a href="mailto:support@hive.co.za" style="color:#F5A623;">support@hive.co.za</a> immediately.
    </p>';
    return sendMail($toEmail, $subject, emailWrap($body), 'receipt');
}

function sendWithdrawalEmail(string $toEmail, string $toName,
    float $amount, string $bankName, string $accLast4, string $status, string $note = ''): bool {
    $amt = 'R '.number_format($amount, 2);
    $statusMap = [
        'requested' => ['Withdrawal Request Received 📨','#2A6DAF','#EAF3FF','We received your request and it is pending review.'],
        'approved'  => ['Withdrawal Approved ✅','#1E6E41','#E6F7EF','Your withdrawal is approved and being processed.'],
        'completed' => ['Withdrawal Completed 💰','#1E6E41','#E6F7EF','Funds have been sent. Allow 1–2 business days to reflect.'],
        'rejected'  => ['Withdrawal Rejected ❌','#D94040','#FDE8E8','Rejected. Funds returned to your Hive wallet.'],
    ];
    $info    = $statusMap[$status] ?? $statusMap['requested'];
    $subject = 'Hive Withdrawal — '.$info[0];
    $body = '
    <h2 style="font-size:22px;color:#1A1A1A;margin:0 0 6px;">'.$info[0].'</h2>
    <p style="color:#8C8C8C;font-size:14px;margin:0 0 20px;">Hi '.htmlspecialchars($toName).',</p>
    <div style="background:'.$info[2].';border-left:4px solid '.$info[1].';border-radius:6px;padding:14px 16px;margin-bottom:20px;">
      <p style="font-size:14px;color:'.$info[1].';margin:0;font-weight:600;">'.$info[3].'</p>
    </div>
    <div style="background:#F0EDE8;border-radius:10px;padding:24px;margin-bottom:20px;">
      <table width="100%" cellpadding="0" cellspacing="0">
        <tr><td style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;color:#8C8C8C;">Amount</td>
            <td align="right" style="padding:8px 0;border-bottom:1px solid #ddd;font-size:20px;font-weight:800;color:#D4891A;">'.$amt.'</td></tr>
        <tr><td style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;color:#8C8C8C;">Bank</td>
            <td align="right" style="padding:8px 0;border-bottom:1px solid #ddd;font-size:13px;">'.htmlspecialchars($bankName).'</td></tr>
        <tr><td style="padding:8px 0;font-size:13px;color:#8C8C8C;">Account</td>
            <td align="right" style="padding:8px 0;font-size:13px;">&bull;&bull;&bull;&bull;&bull;&bull; '.htmlspecialchars($accLast4).'</td></tr>
      </table>
    </div>
    '.($note ? '<div style="background:#F0EDE8;border-radius:8px;padding:12px 16px;margin-bottom:16px;">
      <strong style="font-size:12px;">Note:</strong>
      <p style="font-size:13px;margin:4px 0 0;">'.htmlspecialchars($note).'</p>
    </div>' : '').'
    <div style="text-align:center;">
      <a href="'.SITE_URL.'/pages/wallet.php" style="display:inline-block;background:#1A1A1A;color:#F5A623;
         font-weight:700;font-size:14px;padding:12px 28px;border-radius:8px;text-decoration:none;">
        View My Wallet
      </a>
    </div>';
    return sendMail($toEmail, $subject, emailWrap($body), 'withdrawal');
}
