<?php
// © DataHive Technologies (PTY) LTD – Digital Receipt Page
require_once __DIR__.'/../includes/config.php';
$db = getDB();

// Works for both logged-in users and guests via token
$order_id = (int)($_GET['order_id'] ?? 0);
$token    = trim($_GET['token']     ?? '');

$order   = null;
$isGuest = false;

if ($token) {
    // Guest receipt via secure token
    $stmt = $db->prepare(
        "SELECT g.*, l.title AS listing_title, l.image,
                u.full_name AS seller_name, u.email AS seller_email
         FROM guest_orders g
         JOIN listings l ON g.listing_id = l.id
         JOIN users u    ON g.seller_id  = u.id
         WHERE g.receipt_token = ?"
    );
    $stmt->execute([$token]);
    $order   = $stmt->fetch();
    $isGuest = true;
} elseif ($order_id && isLoggedIn()) {
    // Logged-in user receipt
    $stmt = $db->prepare(
        "SELECT o.*, l.title AS listing_title, l.image,
                p.card_brand, p.card_last4, p.transaction_ref,
                seller.full_name AS seller_name,
                buyer.full_name  AS buyer_name,
                buyer.email      AS buyer_email
         FROM orders o
         JOIN listings l  ON o.listing_id = l.id
         JOIN users seller ON o.seller_id = seller.id
         JOIN users buyer  ON o.buyer_id  = buyer.id
         LEFT JOIN payments p ON p.order_id = o.id
         WHERE o.id = ? AND o.buyer_id = ?"
    );
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch();
}

if (!$order) {
    die('<div style="font-family:sans-serif;padding:3rem;text-align:center;color:#d94040;">
         <strong>Receipt not found.</strong> Invalid link or you do not have permission to view this.</div>');
}

$pageTitle = 'Receipt — '.($order['transaction_ref'] ?? $order['receipt_token'] ?? '');
$txRef     = $isGuest ? substr($order['receipt_token'], 0, 16) : ($order['transaction_ref'] ?? 'N/A');
$cardBrand = $isGuest ? 'Card' : ($order['card_brand'] ?? 'Card');
$cardLast4 = $isGuest ? '****' : ($order['card_last4'] ?? '****');
$buyerName = $isGuest ? $order['guest_name'] : $order['buyer_name'];
$buyerEmail= $isGuest ? $order['guest_email'] : $order['buyer_email'];

include __DIR__.'/../includes/header.php';
?>
<div class="section" style="max-width:640px;">

  <!-- Print button -->
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;">
    <div>
      <h1 style="font-size:1.8rem;margin:0;">Digital Receipt</h1>
      <p class="text-muted" style="font-size:.85rem;">DataHive Technologies (PTY) LTD</p>
    </div>
    <button onclick="window.print()" class="btn btn-dark btn-sm">
      <i class="fas fa-print"></i> Print
    </button>
  </div>

  <!-- Receipt card -->
  <div class="card" id="receipt-card">
    <div class="card-body">

      <!-- Header -->
      <div style="text-align:center;padding-bottom:1.5rem;border-bottom:2px dashed var(--smoke);margin-bottom:1.5rem;">
        <div style="font-family:'Syne',sans-serif;font-size:1.8rem;font-weight:800;color:var(--amber);">⬡ Hive</div>
        <div style="font-size:.78rem;color:var(--stone);text-transform:uppercase;letter-spacing:.08em;">DataHive Technologies (PTY) LTD</div>
        <div style="margin-top:.8rem;">
          <span style="background:#e6f7ef;color:var(--success);font-weight:700;font-size:.85rem;
                       padding:.3rem .9rem;border-radius:999px;">
            <i class="fas fa-check-circle"></i> Payment Confirmed
          </span>
        </div>
      </div>

      <!-- Item -->
      <div style="display:flex;gap:1rem;align-items:center;margin-bottom:1.5rem;
                  padding-bottom:1.5rem;border-bottom:1px solid var(--smoke);">
        <img src="<?= SITE_URL ?>/assets/img/listings/<?= e($order['image']) ?>"
             style="width:72px;height:72px;object-fit:cover;border-radius:8px;flex-shrink:0;"
             onerror="this.style.display='none'" alt="">
        <div>
          <div style="font-weight:700;font-size:1rem;"><?= e($order['listing_title']) ?></div>
          <div style="font-size:.85rem;color:var(--stone);">Sold by <?= e($order['seller_name']) ?></div>
        </div>
        <div style="margin-left:auto;font-family:'Syne',sans-serif;font-weight:800;
                    font-size:1.5rem;color:var(--amber-dark);white-space:nowrap;">
          <?= formatZAR($order['amount']) ?>
        </div>
      </div>

      <!-- Details table -->
      <table style="width:100%;font-size:.9rem;border-collapse:collapse;">
        <?php
        $rows = [
            ['Buyer',           e($buyerName)],
            ['Email',           e($buyerEmail)],
            ['Payment Method',  e($cardBrand).' ····'.e($cardLast4)],
            ['Transaction Ref', '<code style="font-size:.82rem;">'.e($txRef).'</code>'],
            ['Date',            date('d F Y \a\t H:i', strtotime($order['created_at']))],
            ['Order Status',    ucfirst($order['order_status'])],
            ['Escrow Status',   ucfirst($order['escrow_status'])],
        ];
        foreach ($rows as [$label, $value]):
        ?>
        <tr>
          <td style="padding:.6rem 0;border-bottom:1px solid var(--smoke);
                     color:var(--stone);width:40%;"><?= $label ?></td>
          <td style="padding:.6rem 0;border-bottom:1px solid var(--smoke);
                     font-weight:600;text-align:right;"><?= $value ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
          <td style="padding:1rem 0 0;font-size:1.1rem;font-weight:700;">Total Paid</td>
          <td style="padding:1rem 0 0;font-family:'Syne',sans-serif;font-size:1.6rem;
                     font-weight:800;color:var(--amber-dark);text-align:right;">
            <?= formatZAR($order['amount']) ?>
          </td>
        </tr>
      </table>

      <!-- Escrow notice -->
      <div class="escrow-banner" style="margin-top:1.5rem;">
        <i class="fas fa-shield-alt"></i>
        <p style="font-size:.85rem;">
          <strong>Escrow Protected:</strong> Funds held securely by Hive until delivery is confirmed.
        </p>
      </div>

      <?php if ($isGuest): ?>
      <div class="alert alert-info mt-3">
        <i class="fas fa-info-circle"></i>
        <div>
          <strong>Create a free account</strong> to track your order, leave a review, and get full buyer protection.
          <a href="<?= SITE_URL ?>/pages/register.php" style="color:var(--amber);font-weight:700;">Join Hive →</a>
        </div>
      </div>
      <?php endif; ?>

      <!-- Footer -->
      <div style="text-align:center;margin-top:1.5rem;padding-top:1rem;
                  border-top:2px dashed var(--smoke);color:var(--stone);font-size:.78rem;">
        <p>This is your official digital receipt from Hive.</p>
        <p>Questions? <a href="mailto:support@hive.co.za" style="color:var(--amber);">support@hive.co.za</a></p>
        <p style="margin-top:.4rem;">&copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD</p>
      </div>
    </div>
  </div>

  <div style="display:flex;gap:1rem;justify-content:center;margin-top:1.5rem;flex-wrap:wrap;">
    <?php if (!$isGuest): ?>
    <a href="<?= SITE_URL ?>/pages/orders.php" class="btn btn-dark">
      <i class="fas fa-box"></i> My Orders
    </a>
    <?php endif; ?>
    <button onclick="window.print()" class="btn btn-outline">
      <i class="fas fa-print"></i> Print Receipt
    </button>
  </div>
</div>

<style>
@media print {
  .navbar, .site-footer, .btn, .escrow-banner { display: none !important; }
  body { background: white !important; }
  #receipt-card { box-shadow: none !important; }
  .section { max-width: 100% !important; }
}
</style>
<?php include __DIR__.'/../includes/footer.php'; ?>
