<?php
// © DataHive Technologies (PTY) LTD – PayFast Return Page
// PayFast redirects buyer here after payment
require_once __DIR__.'/../includes/config.php';
requireLogin();
$pageTitle = 'Payment Complete';
$db   = getDB();
$user = currentUser();

$listing_id = (int)($_GET['listing_id'] ?? 0);
$order_ref  = trim($_GET['order_ref']   ?? '');
$method     = trim($_GET['method']      ?? 'payfast');

if (!$listing_id || !$order_ref) {
    redirect(SITE_URL.'/pages/listings.php');
}

// Fetch listing
$stmt = $db->prepare("SELECT * FROM listings WHERE id = ?");
$stmt->execute([$listing_id]);
$listing = $stmt->fetch();

if ($listing) {
    // Check if order already recorded (notify.php may have done it first)
    $exists = $db->prepare("SELECT id FROM orders WHERE listing_id = ? AND buyer_id = ?");
    $exists->execute([$listing_id, $user['id']]);

    if (!$exists->fetch()) {
        // Create order record
        $oStmt = $db->prepare(
            "INSERT INTO orders (listing_id, buyer_id, seller_id, amount, escrow_status, order_status)
             VALUES (?, ?, ?, ?, 'held', 'confirmed')"
        );
        $oStmt->execute([
            $listing_id,
            $user['id'],
            $listing['seller_id'],
            (float)$listing['price'],
        ]);
        $order_id = (int)$db->lastInsertId();

        // Record payment
        $pStmt = $db->prepare(
            "INSERT INTO payments
             (order_id, cardholder_name, card_last4, card_brand, amount, currency, status, transaction_ref)
             VALUES (?, ?, '----', ?, ?, 'ZAR', 'success', ?)"
        );
        $pStmt->execute([
            $order_id,
            $user['full_name'],
            strtoupper($method === 'applepay' ? 'Apple Pay' : 'PayFast'),
            (float)$listing['price'],
            $order_ref,
        ]);

        // Mark listing sold
        $db->prepare("UPDATE listings SET status = 'sold' WHERE id = ?")->execute([$listing_id]);
    }
}

include __DIR__.'/../includes/header.php';
?>
<div class="section" style="max-width:600px;text-align:center;padding-top:3rem;padding-bottom:4rem;">
  <div style="width:80px;height:80px;background:#e6f7ef;border-radius:50%;
              display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;">
    <i class="fas fa-check" style="color:var(--success);font-size:2rem;"></i>
  </div>

  <h1 style="color:var(--success);font-size:2rem;margin-bottom:.5rem;">Payment Successful!</h1>
  <p style="color:var(--ash);max-width:440px;margin:0 auto 1.5rem;line-height:1.7;">
    Your payment of <strong><?= $listing ? formatZAR($listing['price']) : '' ?></strong>
    is now held in Hive Escrow. Funds will be released to the seller once you confirm delivery.
  </p>

  <div style="background:var(--smoke);border-radius:12px;padding:1.4rem;
              margin:0 auto 2rem;max-width:380px;text-align:left;font-size:.9rem;line-height:2;">
    <div style="display:flex;justify-content:space-between;">
      <span style="color:var(--stone);">Reference</span>
      <strong><?= e($order_ref) ?></strong>
    </div>
    <div style="display:flex;justify-content:space-between;">
      <span style="color:var(--stone);">Item</span>
      <strong style="max-width:220px;text-align:right;"><?= $listing ? e(substr($listing['title'],0,40)) : '—' ?></strong>
    </div>
    <div style="display:flex;justify-content:space-between;">
      <span style="color:var(--stone);">Amount</span>
      <strong><?= $listing ? formatZAR($listing['price']) : '' ?></strong>
    </div>
    <div style="display:flex;justify-content:space-between;">
      <span style="color:var(--stone);">Method</span>
      <strong><?= $method === 'applepay' ? '🍎 Apple Pay' : '💳 PayFast' ?></strong>
    </div>
    <div style="display:flex;justify-content:space-between;">
      <span style="color:var(--stone);">Escrow</span>
      <strong style="color:var(--amber-dark);">Held — pending delivery</strong>
    </div>
  </div>

  <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
    <a href="<?= SITE_URL ?>/pages/orders.php"   class="btn btn-primary">
      <i class="fas fa-box"></i> Track My Order
    </a>
    <a href="<?= SITE_URL ?>/pages/listings.php" class="btn btn-outline">
      Continue Shopping
    </a>
  </div>

  <p style="margin-top:2.5rem;font-size:.75rem;color:var(--stone);">
    &copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD &middot; Hive Escrow System
  </p>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
