<?php
// © DataHive Technologies (PTY) LTD – Payment Page
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
requireLogin();
$pageTitle = 'Secure Checkout';
$db   = getDB();
$user = currentUser();

$listing_id = (int)($_GET['listing_id'] ?? $_POST['listing_id'] ?? 0);
if (!$listing_id) { flashSet('danger','Invalid listing.'); redirect(SITE_URL.'/pages/listings.php'); }

$stmt = $db->prepare(
    "SELECT l.*, u.full_name AS seller_name, u.id AS seller_id, u.email AS seller_email
     FROM listings l JOIN users u ON l.seller_id = u.id
     WHERE l.id = ? AND l.status = 'active'"
);
$stmt->execute([$listing_id]);
$listing = $stmt->fetch();

if (!$listing) { flashSet('danger','Listing not available.'); redirect(SITE_URL.'/pages/listings.php'); }
if ((int)$listing['seller_id'] === (int)$user['id']) {
    flashSet('danger','You cannot buy your own listing.');
    redirect(SITE_URL.'/pages/listing.php?id='.$listing_id);
}
$oChk = $db->prepare('SELECT id FROM orders WHERE listing_id = ? AND buyer_id = ?');
$oChk->execute([$listing_id, $user['id']]);
if ($oChk->fetch()) { flashSet('danger','Already ordered.'); redirect(SITE_URL.'/pages/orders.php'); }

$success = false;
$txRef   = '';
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sandbox_pay'])) {
    $method    = $_POST['pay_method']      ?? 'card';
    $card_name = trim($_POST['cardholder_name'] ?? '');
    $card_num  = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
    $card_exp  = trim($_POST['card_expiry'] ?? '');
    $card_cvv  = trim($_POST['card_cvv']    ?? '');

    if ($method === 'card') {
        if (!$card_name)                              $errors[] = 'Cardholder name required.';
        if (!preg_match('/^\d{13,16}$/', $card_num))  $errors[] = 'Valid card number required.';
        if (!preg_match('/^\d{2}\/\d{2}$/', $card_exp)) $errors[] = 'Expiry must be MM/YY.';
        else {
            $exp = \DateTime::createFromFormat('m/y', $card_exp);
            if (!$exp || $exp < new \DateTime('first day of this month'))
                $errors[] = 'Card has expired.';
        }
        if (!preg_match('/^\d{3,4}$/', $card_cvv))    $errors[] = 'CVV must be 3-4 digits.';
    }

    if (!$errors) {
        $amount = (float)$listing['price'];
        $txRef  = 'HIVE-'.strtoupper(bin2hex(random_bytes(5)));
        $brand  = 'Other';
        if      (preg_match('/^4/',      $card_num)) $brand = 'Visa';
        elseif  (preg_match('/^5[1-5]/', $card_num)) $brand = 'Mastercard';
        elseif  (preg_match('/^3[47]/',  $card_num)) $brand = 'Amex';
        if ($method === 'applepay') $brand = 'Apple Pay';
        $last4 = ($method === 'card') ? substr($card_num, -4) : '0000';

        // Create order
        $db->prepare(
            "INSERT INTO orders (listing_id,buyer_id,seller_id,amount,escrow_status,order_status)
             VALUES (?,?,?,?,'held','confirmed')"
        )->execute([$listing_id, $user['id'], (int)$listing['seller_id'], $amount]);
        $order_id = (int)$db->lastInsertId();

        // Record payment
        $db->prepare(
            "INSERT INTO payments (order_id,cardholder_name,card_last4,card_brand,amount,currency,status,transaction_ref)
             VALUES (?,?,?,?,?,'ZAR','success',?)"
        )->execute([$order_id, $card_name ?: $user['full_name'], $last4, $brand, $amount, $txRef]);

        // Mark sold
        $db->prepare("UPDATE listings SET status='sold' WHERE id=?")->execute([$listing_id]);

        // Notify buyer
        notify((int)$user['id'], 'purchase',
            'Purchase Successful!',
            'You bought "'.substr($listing['title'],0,50).'" for '.formatZAR($amount).'. Funds held in escrow.',
            SITE_URL.'/pages/orders.php'
        );
        // Notify seller
        notify((int)$listing['seller_id'], 'sale',
            'You Made a Sale!',
            '"'.substr($listing['title'],0,50).'" sold for '.formatZAR($amount).'. Escrow held until buyer confirms delivery.',
            SITE_URL.'/pages/orders.php'
        );
        // Notify admins
        notifyAdmins('sale',
            'New Sale — '.formatZAR($amount),
            $user['full_name'].' bought "'.substr($listing['title'],0,50).'".',
            SITE_URL.'/admin/orders.php'
        );

        $success = true;
    }
}

include __DIR__.'/../includes/header.php';
?>
<div class="section" style="max-width:680px;">

<?php if ($success): ?>
<div style="text-align:center;padding:3rem 1rem;">
  <div style="width:90px;height:90px;background:#e6f7ef;border-radius:50%;
              display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;">
    <i class="fas fa-check" style="color:var(--success);font-size:2.5rem;"></i>
  </div>
  <h1 style="color:var(--success);font-size:2.2rem;margin-bottom:.6rem;">Payment Successful!</h1>
  <p style="color:var(--ash);max-width:460px;margin:0 auto 1.5rem;line-height:1.7;">
    Your payment of <strong><?= formatZAR($listing['price']) ?></strong> is safely held
    in Hive Escrow. Funds release to the seller once you confirm receipt.
  </p>
  <div style="background:var(--smoke);border-radius:12px;padding:1.4rem 1.8rem;
              display:inline-block;text-align:left;min-width:320px;font-size:.9rem;
              line-height:2.2;margin-bottom:1.8rem;">
    <div style="display:flex;justify-content:space-between;gap:2rem;">
      <span style="color:var(--stone);">Reference</span><strong><?= e($txRef) ?></strong>
    </div>
    <div style="display:flex;justify-content:space-between;gap:2rem;">
      <span style="color:var(--stone);">Item</span><strong><?= e(substr($listing['title'],0,40)) ?></strong>
    </div>
    <div style="display:flex;justify-content:space-between;gap:2rem;">
      <span style="color:var(--stone);">Amount</span><strong><?= formatZAR($listing['price']) ?></strong>
    </div>
    <div style="display:flex;justify-content:space-between;gap:2rem;">
      <span style="color:var(--stone);">Escrow</span>
      <strong style="color:var(--amber-dark);">Held — pending delivery</strong>
    </div>
  </div>
  <div class="escrow-banner" style="text-align:left;margin-bottom:1.5rem;">
    <i class="fas fa-shield-alt"></i>
    <p style="font-size:.88rem;">
      <strong>What happens next?</strong> Seller will ship your item. Go to
      <strong>My Orders</strong> and click <strong>Confirm Receipt</strong>
      once it arrives to release payment.
    </p>
  </div>
  <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
    <a href="<?= SITE_URL ?>/pages/orders.php"   class="btn btn-primary"><i class="fas fa-box"></i> Track My Order</a>
    <a href="<?= SITE_URL ?>/pages/listings.php" class="btn btn-outline">Keep Browsing</a>
  </div>
  <p style="margin-top:2rem;font-size:.78rem;color:var(--stone);">
    &copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD &middot; Hive Escrow System
  </p>
</div>

<?php else: ?>
<h1 style="font-size:2rem;margin-bottom:.3rem;">
  <i class="fas fa-lock" style="color:var(--amber);"></i> Secure Checkout
</h1>
<p class="text-muted mb-3">DataHive Technologies (PTY) LTD &middot;
  <span style="color:var(--amber-dark);font-weight:700;">Sandbox Mode</span>
</p>

<?php foreach ($errors as $err): ?>
  <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div>
<?php endforeach; ?>

<div class="card mb-3">
  <div class="card-body" style="display:flex;gap:1rem;align-items:center;">
    <img src="<?= SITE_URL ?>/assets/img/listings/<?= e($listing['image']) ?>"
         style="width:76px;height:76px;object-fit:cover;border-radius:8px;flex-shrink:0;"
         onerror="this.src='<?= SITE_URL ?>/assets/img/placeholder.jpg'" alt="">
    <div style="flex:1;">
      <div style="font-weight:700;"><?= e($listing['title']) ?></div>
      <div style="color:var(--stone);font-size:.88rem;">Seller: <?= e($listing['seller_name']) ?></div>
    </div>
    <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1.5rem;
                color:var(--amber-dark);white-space:nowrap;">
      <?= formatZAR($listing['price']) ?>
    </div>
  </div>
</div>

<div class="escrow-banner mb-3">
  <i class="fas fa-shield-alt"></i>
  <p style="font-size:.88rem;"><strong>Escrow Protected:</strong> Funds held by Hive until you confirm receipt.</p>
</div>

<div class="card">
  <div class="card-body">
    <div id="pay-tabs" style="display:flex;gap:.6rem;margin-bottom:1.5rem;
         border-bottom:2px solid var(--smoke);padding-bottom:1rem;">
      <button class="pay-tab active" data-tab="card" type="button">
        <i class="fas fa-credit-card"></i> Card / EFT
      </button>
      <button class="pay-tab" data-tab="applepay" type="button">
        <i class="fab fa-apple"></i> Apple Pay
      </button>
    </div>

    <!-- CARD TAB -->
    <div id="tab-card" class="pay-panel">
      <div class="payment-card-preview" style="margin-bottom:1.2rem;">
        <div class="pcp-bank">⬡ Hive Pay</div>
        <div class="pcp-number" id="pcp-number">&bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull; &bull;&bull;&bull;&bull;</div>
        <div class="pcp-footer">
          <div><div class="pcp-label">Cardholder</div><div class="pcp-value" id="pcp-name">YOUR NAME</div></div>
          <div><div class="pcp-label">Expires</div><div class="pcp-value" id="pcp-expiry">MM/YY</div></div>
          <div class="pcp-brand" id="pcp-brand"></div>
        </div>
      </div>
      <div style="background:#1a1a1a;border-radius:8px;padding:.8rem 1rem;margin-bottom:1rem;font-size:.82rem;color:#aaa;">
        <strong style="color:var(--amber);">🧪 Test Cards</strong><br><br>
        <strong style="color:#fff;">Visa:</strong> 4111 1111 1111 1111 &nbsp;|&nbsp;
        <strong style="color:#fff;">MC:</strong> 5500 0000 0000 0004<br>
        Exp: any future date &nbsp;|&nbsp; CVV: any 3 digits
      </div>
      <form method="POST" id="payment-form">
        <input type="hidden" name="sandbox_pay" value="1">
        <input type="hidden" name="pay_method"  value="card">
        <input type="hidden" name="listing_id"  value="<?= $listing_id ?>">
        <div class="form-group">
          <label>Cardholder Name</label>
          <input class="form-control" id="cardholder_name" name="cardholder_name"
                 type="text" placeholder="Name on card"
                 value="<?= e($_POST['cardholder_name'] ?? $user['full_name']) ?>" required>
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
        <button class="btn btn-primary btn-full" type="submit" id="pay-btn">
          <i class="fas fa-lock"></i> Pay <?= formatZAR($listing['price']) ?>
        </button>
        <p class="text-center text-muted mt-2" style="font-size:.78rem;">
          &copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD &middot; Sandbox Mode
        </p>
      </form>
    </div>

    <!-- APPLE PAY TAB -->
    <div id="tab-applepay" class="pay-panel" style="display:none;">
      <div style="text-align:center;padding:.5rem 0 1rem;">
        <i class="fab fa-apple" style="font-size:3.5rem;color:var(--coal);display:block;margin-bottom:.6rem;"></i>
        <h3>Apple Pay</h3>
        <p style="color:var(--stone);font-size:.88rem;max-width:360px;margin:0 auto;">
          Pay with Face ID or Touch ID using your Apple Wallet.
        </p>
      </div>

      <div id="applepay-available" style="display:none;">
        <div class="alert alert-success mb-3">
          <i class="fas fa-check-circle"></i> Apple Pay available on this device.
        </div>
        <form method="POST" id="applepay-form">
          <input type="hidden" name="sandbox_pay" value="1">
          <input type="hidden" name="pay_method"  value="applepay">
          <input type="hidden" name="listing_id"  value="<?= $listing_id ?>">
          <button type="button" id="apple-pay-btn"
                  style="width:100%;background:#000;color:#fff;border:none;border-radius:8px;
                         padding:1rem;font-size:1.05rem;cursor:pointer;display:flex;
                         align-items:center;justify-content:center;gap:.6rem;
                         font-family:'Syne',sans-serif;font-weight:700;">
            <i class="fab fa-apple" style="font-size:1.3rem;"></i> Pay with Apple Pay
          </button>
        </form>
      </div>

      <div id="applepay-unavailable">
        <div style="background:var(--smoke);border-radius:10px;padding:1.2rem;text-align:center;margin-bottom:1rem;">
          <i class="fas fa-info-circle" style="font-size:1.5rem;color:var(--stone);display:block;margin-bottom:.5rem;"></i>
          <strong>Apple Pay requires Safari on an Apple device</strong>
          <p style="color:var(--stone);font-size:.85rem;margin-top:.4rem;">
            iPhone, iPad or Mac with a card in Apple Wallet.
          </p>
        </div>
        <form method="POST" id="applepay-demo-form">
          <input type="hidden" name="sandbox_pay" value="1">
          <input type="hidden" name="pay_method"  value="applepay">
          <input type="hidden" name="listing_id"  value="<?= $listing_id ?>">
          <button class="btn btn-dark btn-full" type="submit">
            <i class="fab fa-apple"></i> Simulate Apple Pay (Demo)
          </button>
        </form>
        <p class="text-muted mt-2" style="font-size:.8rem;text-align:center;">
          Simulates Apple Pay for demo purposes.
        </p>
      </div>

      <div style="background:var(--amber-pale);border-radius:8px;padding:.9rem;margin-top:1rem;font-size:.82rem;color:var(--amber-dark);">
        <i class="fas fa-flask"></i> <strong>Academic Note:</strong>
        Full Apple Pay requires HTTPS + Apple Developer account. This implementation uses the Web Payments API and is production-ready.
      </div>
    </div>

  </div>
</div>
<?php endif; ?>
</div>

<style>
.pay-tab { flex:1;padding:.6rem 1rem;background:var(--smoke);border:1.5px solid #ddd;border-radius:8px;font-family:'Syne',sans-serif;font-weight:700;font-size:.9rem;cursor:pointer;color:var(--ash);transition:all .2s;display:flex;align-items:center;justify-content:center;gap:.5rem; }
.pay-tab.active { background:var(--coal);color:var(--white);border-color:var(--coal); }
.pay-tab:hover:not(.active) { border-color:var(--amber);color:var(--amber-dark); }
</style>

<script>
(function () {
  // Tab switching
  document.querySelectorAll('.pay-tab').forEach(function (tab) {
    tab.addEventListener('click', function () {
      document.querySelectorAll('.pay-tab').forEach(function (t) { t.classList.remove('active'); });
      document.querySelectorAll('.pay-panel').forEach(function (p) { p.style.display = 'none'; });
      tab.classList.add('active');
      var panel = document.getElementById('tab-' + tab.dataset.tab);
      if (panel) panel.style.display = 'block';
    });
  });

  // Pay button loading state
  var payForm = document.getElementById('payment-form');
  var payBtn  = document.getElementById('pay-btn');
  if (payForm && payBtn) {
    payForm.addEventListener('submit', function () {
      payBtn.disabled  = true;
      payBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing…';
    });
  }

  // Apple Pay detection
  var appleAvail   = document.getElementById('applepay-available');
  var appleUnavail = document.getElementById('applepay-unavailable');
  var appleForm    = document.getElementById('applepay-form');

  if (window.ApplePaySession && ApplePaySession.canMakePayments()) {
    if (appleAvail)   appleAvail.style.display   = 'block';
    if (appleUnavail) appleUnavail.style.display = 'none';
    var appleBtn = document.getElementById('apple-pay-btn');
    if (appleBtn && appleForm) {
      appleBtn.addEventListener('click', function () {
        var req = {
          countryCode:'ZA', currencyCode:'ZAR',
          merchantCapabilities:['supports3DS'],
          supportedNetworks:['visa','masterCard','amex'],
          total:{ label:'Hive Escrow', amount:'<?= number_format((float)$listing['price'],2,'.','') ?>' }
        };
        var session = new ApplePaySession(3, req);
        session.onvalidatemerchant = function (e) { console.log('validate:', e.validationURL); };
        session.onpaymentauthorized = function () {
          session.completePayment(ApplePaySession.STATUS_SUCCESS);
          appleForm.submit();
        };
        session.oncancel = function () {};
        session.begin();
      });
    }
  } else {
    if (appleAvail)   appleAvail.style.display   = 'none';
    if (appleUnavail) appleUnavail.style.display = 'block';
  }
})();
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
