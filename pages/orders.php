<?php
// © DataHive Technologies (PTY) LTD
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
requireLogin();
$pageTitle = 'My Orders';
$db   = getDB();
$user = currentUser();

// Confirm delivery
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order_id'])) {
    $oid = (int)$_POST['confirm_order_id'];
    $chk = $db->prepare('SELECT * FROM orders WHERE id = ? AND buyer_id = ?');
    $chk->execute([$oid, $user['id']]);
    $order = $chk->fetch();
    if ($order) {
        $db->prepare(
            "UPDATE orders SET order_status = 'delivered', escrow_status = 'released' WHERE id = ?"
        )->execute([$oid]);
        $db->prepare(
            "UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?"
        )->execute([$order['amount'], $order['seller_id']]);
        notify((int)$order['seller_id'], 'escrow',
            '💰 Funds Released to Your Wallet!',
            formatZAR($order['amount']).' is now available in your Hive wallet.',
            SITE_URL.'/pages/wallet.php'
        );
        notifyAdmins('escrow', ' Escrow Released',
            'Order #'.$oid.' — '.formatZAR($order['amount']).' released to seller #'.$order['seller_id'].'.',
            SITE_URL.'/admin/orders.php'
        );
        flashSet('success', 'Delivery confirmed! Funds released to seller wallet.');
    }
    redirect(SITE_URL.'/pages/orders.php');
}

$purchases = $db->prepare(
    "SELECT o.*, l.title, l.image, p.card_last4, p.card_brand, p.transaction_ref,
            u.full_name AS seller_name, u.id AS seller_id
     FROM orders o
     JOIN listings l ON o.listing_id = l.id
     JOIN users u    ON o.seller_id  = u.id
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.buyer_id = ? ORDER BY o.created_at DESC"
);
$purchases->execute([$user['id']]);
$purchases = $purchases->fetchAll();

$sales = $db->prepare(
    "SELECT o.*, l.title, u.full_name AS buyer_name
     FROM orders o
     JOIN listings l ON o.listing_id = l.id
     JOIN users u    ON o.buyer_id   = u.id
     WHERE o.seller_id = ? ORDER BY o.created_at DESC"
);
$sales->execute([$user['id']]);
$sales = $sales->fetchAll();

// Pre-fetch reviewed and disputed order IDs for this user
$reviewedIds = [];
try {
    $rStmt = $db->prepare("SELECT order_id FROM reviews WHERE reviewer_id = ?");
    $rStmt->execute([$user['id']]);
    foreach ($rStmt->fetchAll() as $r) $reviewedIds[] = $r['order_id'];
} catch (PDOException $e) {
    $reviewedIds = [];
}

$disputedIds = [];
try {
    $dStmt = $db->prepare("SELECT order_id FROM disputes WHERE buyer_id = ?");
    $dStmt->execute([$user['id']]);
    foreach ($dStmt->fetchAll() as $d) $disputedIds[] = $d['order_id'];
} catch (PDOException $e) {
    // disputes table not created yet — run reviews_disputes_patch.sql
    $disputedIds = [];
}

include __DIR__.'/../includes/header.php';

// Status colour map — used in both purchases and sales loops
$sc = [
    'pending'    => ['#fff3d6','#d4891a'],
    'confirmed'  => ['#eaf3ff','#2a6daf'],
    'shipped'    => ['#f3eaff','#7b2daf'],
    'delivered'  => ['#e6f7ef','#1e6e41'],
    'disputed'   => ['#fde8e8','#d94040'],
    'cancelled'  => ['#f5f5f5','#8c8c8c'],
];
?>
<?= flashHtml() ?>
<div class="section">
  <h1 style="font-size:2rem;margin-bottom:2rem;">My Orders</h1>

  <!-- PURCHASES -->
  <h2 style="font-size:1.2rem;margin-bottom:1rem;">Items I Bought (<?= count($purchases) ?>)</h2>
  <?php if (empty($purchases)): ?>
    <div class="alert alert-info mb-3">
      <i class="fas fa-info-circle"></i> No purchases yet.
      <a href="<?= SITE_URL ?>/pages/listings.php">Browse listings</a>.
    </div>
  <?php else: ?>
  <div class="table-wrap card mb-3">
    <table>
      <thead>
        <tr>
          <th>Item</th><th>Seller</th><th>Amount</th>
          <th>Status</th><th>Escrow</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($purchases as $o): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:.6rem;">
              <img src="<?= SITE_URL ?>/assets/img/listings/<?= e($o['image']) ?>"
                   style="width:40px;height:40px;object-fit:cover;border-radius:6px;flex-shrink:0;"
                   onerror="this.style.display='none'" alt="">
              <strong style="font-size:.9rem;"><?= e(substr($o['title'],0,40)) ?></strong>
            </div>
          </td>
          <td>
            <a href="<?= SITE_URL ?>/pages/seller.php?id=<?= $o['seller_id'] ?>"
               style="color:var(--amber);font-weight:600;">
              <?= e($o['seller_name']) ?>
            </a>
          </td>
          <td><?= formatZAR($o['amount']) ?></td>
          <td>
            <?php $c = $sc[$o['order_status']] ?? ['#f5f5f5','#4a4a4a']; ?>
            <span style="font-size:.78rem;font-weight:700;padding:.2rem .5rem;border-radius:4px;
                         background:<?= $c[0] ?>;color:<?= $c[1] ?>;">
              <?= ucfirst($o['order_status']) ?>
            </span>
          </td>
          <td style="font-size:.82rem;color:<?= $o['escrow_status']==='released'?'var(--success)':'var(--amber-dark)' ?>;">
            <?= ucfirst($o['escrow_status']) ?>
          </td>
          <td>
            <div style="display:flex;flex-direction:column;gap:.4rem;">
              <?php if ($o['order_status'] === 'shipped'): ?>
                <form method="POST" style="margin:0;">
                  <input type="hidden" name="confirm_order_id" value="<?= $o['id'] ?>">
                  <button class="btn btn-sm btn-success" type="submit"
                          onclick="return confirm('Confirm you received this item?')">
                    <i class="fas fa-check"></i> Confirm Receipt
                  </button>
                </form>
              <?php endif; ?>

              <?php if ($o['order_status'] === 'delivered' && !in_array($o['id'], $reviewedIds)): ?>
                <a href="<?= SITE_URL ?>/pages/review.php?order_id=<?= $o['id'] ?>"
                   class="btn btn-sm btn-outline">
                  <i class="fas fa-star"></i> Leave Review
                </a>
              <?php elseif (in_array($o['id'], $reviewedIds)): ?>
                <span style="font-size:.78rem;color:var(--success);">
                  <i class="fas fa-check-circle"></i> Reviewed
                </span>
              <?php endif; ?>

              <?php if (!in_array($o['order_status'], ['cancelled','delivered']) && !in_array($o['id'], $disputedIds)): ?>
                <a href="<?= SITE_URL ?>/pages/dispute.php?order_id=<?= $o['id'] ?>"
                   class="btn btn-sm btn-danger">
                  <i class="fas fa-flag"></i> Dispute
                </a>
              <?php elseif (in_array($o['id'], $disputedIds)): ?>
                <span style="font-size:.78rem;color:var(--danger);font-weight:700;">
                  <i class="fas fa-exclamation-triangle"></i> Disputed
                </span>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <!-- SALES -->
  <h2 style="font-size:1.2rem;margin-bottom:1rem;margin-top:2rem;">Items I Sold (<?= count($sales) ?>)</h2>
  <?php if (empty($sales)): ?>
    <div class="alert alert-info">
      <i class="fas fa-info-circle"></i> No sales yet.
      <a href="<?= SITE_URL ?>/pages/sell.php">List an item</a>.
    </div>
  <?php else: ?>
  <div class="table-wrap card">
    <table>
      <thead>
        <tr><th>Item</th><th>Buyer</th><th>Amount</th><th>Status</th><th>Escrow</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($sales as $s): ?>
        <tr>
          <td><strong style="font-size:.9rem;"><?= e(substr($s['title'],0,40)) ?></strong></td>
          <td><?= e($s['buyer_name']) ?></td>
          <td><?= formatZAR($s['amount']) ?></td>
          <td>
            <?php $c = $sc[$s['order_status']] ?? ['#f5f5f5','#4a4a4a']; ?>
            <span style="font-size:.78rem;font-weight:700;padding:.2rem .5rem;border-radius:4px;
                         background:<?= $c[0] ?>;color:<?= $c[1] ?>;">
              <?= ucfirst($s['order_status']) ?>
            </span>
          </td>
          <td style="color:<?= $s['escrow_status']==='released'?'var(--success)':'var(--amber-dark)' ?>;">
            <?= ucfirst($s['escrow_status']) ?>
          </td>
          <td>
            <?php if ($s['order_status'] === 'confirmed'): ?>
              <a href="<?= SITE_URL ?>/pages/ship_order.php?id=<?= $s['id'] ?>"
                 class="btn btn-sm btn-dark">
                <i class="fas fa-truck"></i> Mark Shipped
              </a>
            <?php elseif ($s['order_status'] === 'delivered'): ?>
              <span style="font-size:.82rem;color:var(--success);">
                <i class="fas fa-check-circle"></i> Complete
              </span>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
