<?php
// © DataHive Technologies (PTY) LTD – Open a Dispute
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
requireLogin();
$pageTitle = 'Open a Dispute';
$db   = getDB();
$user = currentUser();

$order_id = (int)($_GET['order_id'] ?? $_POST['order_id'] ?? 0);
if (!$order_id) { flashSet('danger','Invalid order.'); redirect(SITE_URL.'/pages/orders.php'); }

// Verify buyer owns this order and it's not cancelled
$stmt = $db->prepare(
    "SELECT o.*, l.title AS listing_title, u.full_name AS seller_name, u.id AS seller_id
     FROM orders o
     JOIN listings l ON o.listing_id = l.id
     JOIN users u    ON o.seller_id  = u.id
     WHERE o.id = ? AND o.buyer_id = ? AND o.order_status != 'cancelled'"
);
$stmt->execute([$order_id, $user['id']]);
$order = $stmt->fetch();
if (!$order) { flashSet('danger','Order not found.'); redirect(SITE_URL.'/pages/orders.php'); }

// Already disputed?
$chk = $db->prepare("SELECT id, status FROM disputes WHERE order_id = ?");
$chk->execute([$order_id]);
$existing = $chk->fetch();
if ($existing) {
    flashSet('danger','A dispute already exists for this order. Check your orders page.');
    redirect(SITE_URL.'/pages/orders.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason']      ?? '');
    $desc   = trim($_POST['description'] ?? '');

    if (!$reason)              $errors[] = 'Please select a reason.';
    if (!$desc)                $errors[] = 'Please describe the issue.';
    if (strlen($desc) < 20)   $errors[] = 'Description must be at least 20 characters.';

    // Evidence image upload (optional)
    $evidenceFile = null;
    if (!empty($_FILES['evidence']['name']) && $_FILES['evidence']['error'] === UPLOAD_ERR_OK) {
        $destDir = __DIR__.'/../assets/img/disputes/';
        if (!is_dir($destDir)) mkdir($destDir, 0755, true);
        $ext  = strtolower(pathinfo($_FILES['evidence']['name'], PATHINFO_EXTENSION));
        $name = 'dispute_'.$order_id.'_'.time().'.'.$ext;
        if (move_uploaded_file($_FILES['evidence']['tmp_name'], $destDir.$name)) {
            $evidenceFile = $name;
        }
    }

    if (!$errors) {
        // Insert dispute
        $db->prepare(
            "INSERT INTO disputes (order_id, buyer_id, seller_id, reason, description, evidence, status)
             VALUES (?, ?, ?, ?, ?, ?, 'open')"
        )->execute([$order_id, $user['id'], $order['seller_id'], $reason, $desc, $evidenceFile]);
        $dispute_id = $db->lastInsertId();

        // Update order status to disputed
        $db->prepare("UPDATE orders SET order_status = 'disputed' WHERE id = ?")->execute([$order_id]);

        // Notify admin
        notifyAdmins('dispute',
            '🚨 New Dispute Opened',
            $user['full_name'].' opened a dispute on order #'.$order_id.' — "'.$order['listing_title'].'".',
            SITE_URL.'/admin/disputes.php'
        );
        // Notify seller
        notify((int)$order['seller_id'], 'dispute',
            '⚠️ Dispute Opened on Your Order',
            $user['full_name'].' has raised a dispute on order #'.$order_id.'. Hive admin will review it.',
            SITE_URL.'/pages/orders.php'
        );
        // Confirm to buyer
        notify($user['id'], 'dispute',
            '🔍 Dispute Submitted',
            'Your dispute on "'.$order['listing_title'].'" has been received. Admin will respond within 24–48 hours.',
            SITE_URL.'/pages/orders.php'
        );

        flashSet('success', 'Dispute opened. Admin will review within 24–48 hours.');
        redirect(SITE_URL.'/pages/orders.php');
    }
}

include __DIR__.'/../includes/header.php';
?>
<div class="section" style="max-width:600px;">
  <h1 style="font-size:2rem;margin-bottom:.3rem;">
    <i class="fas fa-exclamation-triangle" style="color:var(--danger);"></i> Open a Dispute
  </h1>
  <p class="text-muted mb-3">DataHive Technologies (PTY) LTD — Buyer Protection</p>

  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div>
  <?php endforeach; ?>

  <!-- Order info -->
  <div class="card mb-3">
    <div class="card-body">
      <div style="font-size:.85rem;color:var(--stone);">Disputing order</div>
      <strong><?= e($order['listing_title']) ?></strong>
      <div style="display:flex;justify-content:space-between;margin-top:.5rem;font-size:.88rem;">
        <span style="color:var(--ash);">Seller: <?= e($order['seller_name']) ?></span>
        <span style="color:var(--danger);font-weight:700;"><?= formatZAR($order['amount']) ?></span>
      </div>
    </div>
  </div>

  <div class="escrow-banner mb-3">
    <i class="fas fa-shield-alt"></i>
    <div style="font-size:.87rem;">
      <strong>Escrow Protection Active:</strong> Your funds are still held by Hive.
      They will not be released until this dispute is resolved.
    </div>
  </div>

  <form method="POST" enctype="multipart/form-data" class="card">
    <div class="card-body">
      <input type="hidden" name="order_id" value="<?= $order_id ?>">

      <div class="form-group">
        <label>Reason for Dispute <span style="color:var(--danger);">*</span></label>
        <select class="form-control" name="reason" required>
          <option value="">Select a reason…</option>
          <?php
          $reasons = [
            'Item not received'         => 'Item not received',
            'Item not as described'     => 'Item not as described',
            'Item damaged'              => 'Item arrived damaged',
            'Wrong item sent'           => 'Wrong item was sent',
            'Seller unresponsive'       => 'Seller is not responding',
            'Suspected fraud'           => 'Suspected fraud / scam',
            'Other'                     => 'Other',
          ];
          foreach ($reasons as $v => $l): ?>
          <option value="<?= $v ?>" <?= (($_POST['reason'] ?? '') === $v) ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Describe the Issue <span style="color:var(--danger);">*</span></label>
        <textarea class="form-control" name="description" rows="5"
                  placeholder="Explain what happened in detail. Include dates, what was promised vs what you received…"
                  required><?= e($_POST['description'] ?? '') ?></textarea>
        <small class="text-muted">Minimum 20 characters.</small>
      </div>

      <div class="form-group">
        <label>Upload Evidence <span class="text-muted">(optional — photo of item, screenshot, etc.)</span></label>
        <input class="form-control" name="evidence" type="file" accept="image/*">
      </div>

      <div style="background:#fde8e8;border-radius:8px;padding:.8rem 1rem;
                  font-size:.83rem;color:var(--danger);margin-bottom:1rem;">
        <i class="fas fa-exclamation-triangle"></i>
        <strong>Important:</strong> Only open a dispute if you have a genuine issue.
        False disputes may result in account suspension.
      </div>

      <button class="btn btn-danger btn-full" type="submit">
        <i class="fas fa-flag"></i> Submit Dispute
      </button>
      <a href="<?= SITE_URL ?>/pages/orders.php"
         class="btn btn-outline btn-full mt-2">Cancel</a>
    </div>
  </form>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
