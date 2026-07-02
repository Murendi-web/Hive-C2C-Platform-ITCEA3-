<?php
// © DataHive Technologies (PTY) LTD – Guest Checkout (no account needed)
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
require_once __DIR__.'/../includes/mailer.php';
$pageTitle = 'Guest Checkout';
$db = getDB();

// Redirect logged-in users to normal checkout
if (isLoggedIn()) {
    $lid = (int)($_GET['listing_id'] ?? $_POST['listing_id'] ?? 0);
    redirect(SITE_URL.'/pages/payment.php?listing_id='.$lid);
}

$listing_id = (int)($_GET['listing_id'] ?? $_POST['listing_id'] ?? 0);
if (!$listing_id) { redirect(SITE_URL.'/pages/listings.php'); }

$stmt = $db->prepare(
    "SELECT l.*, u.full_name AS seller_name, u.id AS seller_id, u.email AS seller_email
     FROM listings l JOIN users u ON l.seller_id = u.id
     WHERE l.id = ? AND l.status = 'active'"
);
$stmt->execute([$listing_id]);
$listing = $stmt->fetch();
if (!$listing) { flashSet('danger','Listing not available.'); redirect(SITE_URL.'/pages/listings.php'); }

$errors  = [];
$success = false;
$receipt = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guest_pay'])) {
    $name     = trim($_POST['guest_name']  ?? '');
    $email    = trim($_POST['guest_email'] ?? '');
    $phone    = trim($_POST['guest_phone'] ?? '');
    $cardName = trim($_POST['cardholder_name'] ?? '');
    $cardNum  = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
    $cardExp  = trim($_POST['card_expiry'] ?? '');
    $cardCvv  = trim($_POST['card_cvv']    ?? '');

    // Validate guest details
    if (!$name)                                             $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))         $errors[] = 'Valid email address required.';
    // Validate card
    if (!$cardName)                                         $errors[] = 'Cardholder name is required.';
    if (!preg_match('/^\d{13,16}$/', $cardNum))             $errors[] = 'Enter a valid card number.';
    if (!preg_match('/^\d{2}\/\d{2}$/', $cardExp))          $errors[] = 'Expiry must be MM/YY.';
    else {
        $exp = \DateTime::createFromFormat('m/y', $cardExp);
        if (!$exp || $exp < new \DateTime('first day of this month'))
            $errors[] = 'Card has expired.';
    }
    if (!preg_match('/^\d{3,4}$/', $cardCvv))               $errors[] = 'CVV must be 3 or 4 digits.';

    if (!$errors) {
        $brand  = 'Other';
        if      (preg_match('/^4/',      $cardNum)) $brand = 'Visa';
        elseif  (preg_match('/^5[1-5]/', $cardNum)) $brand = 'Mastercard';
        elseif  (preg_match('/^3[47]/',  $cardNum)) $brand = 'Amex';

        $last4  = substr($cardNum, -4);
        $txRef  = 'HIVE-G-'.strtoupper(bin2hex(random_bytes(5)));
        $token  = bin2hex(random_bytes(32)); // secure receipt token
        $amount = (float)$listing['price'];

        // Insert guest order
        $db->prepare(
            "INSERT INTO guest_orders
             (listing_id, seller_id, guest_name, guest_email, guest_phone,
              amount, card_last4, card_brand, transaction_ref, receipt_token, escrow_status, order_status)
             VALUES (?,?,?,?,?,?,?,?,?,'$token','held','confirmed')"
        )->execute([
            $listing_id, (int)$listing['seller_id'],
            $name, $email, $phone ?: null,
            $amount, $last4, $brand, $txRef,
        ]);

        // Mark listing sold
        $db->prepare("UPDATE listings SET status = 'sold' WHERE id = ?")->execute([$listing_id]);

        // Notify seller
        notify((int)$listing['seller_id'], 'sale',
            '💰 New Sale (Guest Buyer)',
            'Guest buyer '.$name.' purchased "'.$listing['title'].'" for '.formatZAR($amount).'.',
            SITE_URL.'/admin/orders.php'
        );
        notifyAdmins('sale', '💳 Guest Sale',
            $name.' (guest) purchased "'.$listing['title'].'" for '.formatZAR($amount).'.',
            SITE_URL.'/admin/orders.php'
        );

        // Send receipt email
        $receiptUrl = SITE_URL.'/pages/receipt.php?token='.$token;
        sendReceiptEmail($email, $name, $listing['title'],
            $amount, $txRef, $brand, $last4,
            $listing['seller_name'], $receiptUrl, true
        );

        $success = true;
        $receipt = ['txRef'=>$txRef,'token'=>$token,'url'=>$receiptUrl,'amount'=>$amount];
    }
}

include __DIR__.'/../includes/header.php';
?>
<div class="section" style="max-width:680px;">

<?php if ($success && $receipt): ?>
<!-- SUCCESS -->
<div style="text-align:center;padding:2rem 0 3rem;">
  <div style="width:80px;height:80px;background:#e6f7ef;border-radius:50%;
              display:flex;align-items:center;justify-content:center;margin:0 auto 1.2rem;">
    <i class="fas fa-check" style="color:var(--success);font-size:2rem;"></i>
  </div>
  <h1 style="color:var(--success);font-size:2rem;margin-bottom:.5rem;">Payment Successful!</h1>
  <p style="color:var(--ash);max-width:440px;margin:0 auto 1.5rem;">
    Your payment of <strong><?= formatZAR($receipt['amount']) ?></strong> is held in Hive Escrow.
    A receipt has been sent to your email.
  </p>
  <div style="background:var(--smoke);border-radius:12px;padding:1.2rem 1.5rem;
              display:inline-block;text-align:left;min-width:300px;font-size:.9rem;line-height:2;margin-bottom:1.5rem;">
    <div><span style="color:var(--stone);">Reference &nbsp;</span><strong><?= e($receipt['txRef']) ?></strong></div>
    <div><span style="color:var(--stone);">Item &nbsp;</span><strong><?= e(substr($listing['title'],0,40)) ?></strong></div>
    <div><span style="color:var(--stone);">Amount &nbsp;</span><strong><?= formatZAR($receipt['amount']) ?></strong></div>
    <div><span style="color:var(--stone);">Receipt &nbsp;</span><a href="<?= e($receipt['url']) ?>" style="color:var(--amber);font-weight:700;">View Receipt</a></div>
  </div>
  <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
    <a href="<?= e($receipt['url']) ?>" class="btn btn-primary"><i class="fas fa-receipt"></i> View Digital Receipt</a>
    <a href="<?= SITE_URL ?>/pages/register.php" class="btn btn-outline"><i class="fas fa-user-plus"></i> Create Account</a>
  </div>
  <div class="alert alert-info mt-3" style="text-align:left;">
    <i class="fas fa-envelope"></i>
    Receipt sent to your email. Check your inbox (and spam folder).
  </div>
</div>

<?php else: ?>
<!-- CHECKOUT FORM -->
<h1 style="font-size:2rem;margin-bottom:.3rem;">
  <i class="fas fa-user-clock" style="color:var(--amber);"></i> Guest Checkout
</h1>
<p class="text-muted mb-3">No account needed &mdash; pay securely as a guest.</p>

<?php foreach ($errors as $err): ?>
  <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div>
<?php endforeach; ?>

<!-- Already have account? -->
<div style="background:var(--amber-pale);border-radius:var(--radius);padding:.9rem 1.2rem;
            margin-bottom:1.2rem;display:flex;align-items:center;gap:.8rem;font-size:.88rem;">
  <i class="fas fa-info-circle" style="color:var(--amber-dark);"></i>
  <span>
    Have an account? <a href="<?= SITE_URL ?>/pages/login.php" style="color:var(--amber-dark);font-weight:700;">Login for better tracking</a>
    or <a href="<?= SITE_URL ?>/pages/register.php" style="color:var(--amber-dark);font-weight:700;">join free</a>.
  </span>
</div>

<!-- Item summary -->
<div class="card mb-3">
  <div class="card-body" style="display:flex;gap:1rem;align-items:center;">
    <img src="<?= SITE_URL ?>/assets/img/listings/<?= e($listing['image']) ?>"
         style="width:72px;height:72px;object-fit:cover;border-radius:8px;flex-shrink:0;"
         onerror="this.src='<?= SITE_URL ?>/assets/img/placeholder.jpg'" alt="">
    <div style="flex:1;">
      <div style="font-weight:700;"><?= e($listing['title']) ?></div>
      <div style="color:var(--stone);font-size:.88rem;">Sold by <?= e($listing['seller_name']) ?></div>
    </div>
    <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.5rem;
                color:var(--amber-dark);white-space:nowrap;">
      <?= formatZAR($listing['price']) ?>
    </div>
  </div>
</div>

<div class="escrow-banner mb-3">
  <i class="fas fa-shield-alt"></i>
  <p style="font-size:.88rem;"><strong>Escrow Protected:</strong> Your funds are held by Hive until you receive your item.</p>
</div>

<form method="POST" class="card">
  <div class="card-body">
    <input type="hidden" name="guest_pay" value="1">
    <input type="hidden" name="listing_id" value="<?= $listing_id ?>">

    <!-- Guest details -->
    <h3 style="font-size:1rem;margin-bottom:1rem;padding-bottom:.6rem;border-bottom:2px solid var(--smoke);">
      <i class="fas fa-user" style="color:var(--amber);"></i> Your Details
    </h3>
    <div class="form-row">
      <div class="form-group">
        <label>Full Name <span style="color:var(--danger);">*</span></label>
        <input class="form-control" name="guest_name" type="text"
               placeholder="Thabo Nkosi"
               value="<?= e($_POST['guest_name'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>Phone (optional)</label>
        <input class="form-control" name="guest_phone" type="tel"
               placeholder="0821234567"
               value="<?= e($_POST['guest_phone'] ?? '') ?>">
      </div>
    </div>
    <div class="form-group">
      <label>Email Address <span style="color:var(--danger);">*</span></label>
      <input class="form-control" name="guest_email" type="email"
             placeholder="your@email.co.za — receipt will be sent here"
             value="<?= e($_POST['guest_email'] ?? '') ?>" required>
      <small class="text-muted">Your digital receipt and order updates go here.</small>
    </div>

    <!-- Card details -->
    <h3 style="font-size:1rem;margin:1.2rem 0 1rem;padding-bottom:.6rem;border-bottom:2px solid var(--smoke);">
      <i class="fas fa-credit-card" style="color:var(--amber);"></i> Payment Details
    </h3>

    <!-- Live card preview -->
    <div class="payment-card-preview" style="margin-bottom:1.2rem;">
      <div class="pcp-bank">⬡ Hive Pay</div>
      <div class="pcp-number" id="pcp-number">&bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull;</div>
      <div class="pcp-footer">
        <div><div class="pcp-label">Cardholder</div><div class="pcp-value" id="pcp-name">YOUR NAME</div></div>
        <div><div class="pcp-label">Expires</div><div class="pcp-value" id="pcp-expiry">MM/YY</div></div>
        <div class="pcp-brand" id="pcp-brand"></div>
      </div>
    </div>

    <div style="background:#1a1a1a;border-radius:8px;padding:.9rem 1rem;margin-bottom:1rem;font-size:.82rem;color:#aaa;">
      <strong style="color:var(--amber);">🧪 Test Cards</strong><br><br>
      <strong style="color:#fff;">Visa:</strong> 4111 1111 1111 1111 &nbsp;|&nbsp;
      <strong style="color:#fff;">MC:</strong> 5500 0000 0000 0004 &nbsp;|&nbsp;
      Exp: any future &nbsp;|&nbsp; CVV: any 3 digits
    </div>

    <div class="form-group">
      <label>Cardholder Name</label>
      <input class="form-control" id="cardholder_name" name="cardholder_name"
             type="text" placeholder="Name on card"
             value="<?= e($_POST['cardholder_name'] ?? '') ?>" required>
    </div>
    <div class="form-group">
      <label>Card Number</label>
      <input class="form-control" id="card_number" name="card_number"
             type="text" inputmode="numeric" placeholder="1234 5678 9012 3456"
             maxlength="19" required>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Expiry (MM/YY)</label>
        <input class="form-control" id="card_expiry" name="card_expiry"
               type="text" placeholder="MM/YY" maxlength="5" required>
      </div>
      <div class="form-group">
        <label>CVV</label>
        <div class="pw-wrap">
          <input class="form-control" id="card_cvv" name="card_cvv"
                 type="password" placeholder="&bull;&bull;&bull;" maxlength="4" required>
          <button type="button" class="toggle-password" data-target="card_cvv">
            <i class="fas fa-eye"></i>
          </button>
        </div>
      </div>
    </div>

    <button class="btn btn-primary btn-full" type="submit">
      <i class="fas fa-lock"></i> Pay <?= formatZAR($listing['price']) ?> as Guest
    </button>
    <p class="text-center text-muted mt-2" style="font-size:.78rem;">
      &copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD &middot; Sandbox Mode &middot; SSL Encrypted
    </p>
  </div>
</form>
<?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
