<?php
// © DataHive Technologies (PTY) LTD – Admin: All Orders
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
requireAdmin();
$pageTitle = 'Manage Orders';
$db = getDB();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid    = (int)($_POST['order_id'] ?? 0);
    $status = trim($_POST['order_status'] ?? '');
    $valid  = ['pending','confirmed','shipped','delivered','disputed','cancelled'];
    if ($oid && in_array($status, $valid)) {
        // If marking delivered, release escrow to seller wallet
        if ($status === 'delivered') {
            $oStmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
            $oStmt->execute([$oid]);
            $ord = $oStmt->fetch();
            if ($ord && $ord['escrow_status'] === 'held') {
                $db->prepare(
                    "UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?"
                )->execute([$ord['amount'], $ord['seller_id']]);
                $db->prepare(
                    "UPDATE orders SET escrow_status = 'released' WHERE id = ?"
                )->execute([$oid]);
                notify((int)$ord['seller_id'], 'escrow',
                    '💰 Funds Released to Your Wallet!',
                    formatZAR($ord['amount']).' is now available in your Hive wallet.',
                    SITE_URL.'/pages/wallet.php'
                );
            }
        }
        $db->prepare("UPDATE orders SET order_status = ? WHERE id = ?")->execute([$status, $oid]);
        flashSet('success', 'Order #'.$oid.' updated to '.ucfirst($status).'.');
    }
    redirect(SITE_URL.'/admin/orders.php');
}

// Filters
$filterStatus = trim($_GET['status'] ?? '');
$filterSearch = trim($_GET['q']      ?? '');
$where  = ['1=1'];
$params = [];
if ($filterStatus) { $where[] = 'o.order_status = ?'; $params[] = $filterStatus; }
if ($filterSearch) {
    $where[] = '(l.title LIKE ? OR buyer.full_name LIKE ? OR seller.full_name LIKE ?)';
    $params[] = "%$filterSearch%"; $params[] = "%$filterSearch%"; $params[] = "%$filterSearch%";
}

$sql = "SELECT o.*,
               l.title   AS listing_title,
               l.image   AS listing_image,
               buyer.full_name  AS buyer_name,
               buyer.email      AS buyer_email,
               seller.full_name AS seller_name,
               p.card_brand, p.card_last4, p.transaction_ref
        FROM orders o
        JOIN listings l      ON o.listing_id = l.id
        JOIN users buyer     ON o.buyer_id   = buyer.id
        JOIN users seller    ON o.seller_id  = seller.id
        LEFT JOIN payments p ON p.order_id   = o.id
        WHERE ".implode(' AND ', $where)."
        ORDER BY o.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Counts per status
$counts = [];
foreach (['pending','confirmed','shipped','delivered','disputed','cancelled'] as $s) {
    $c = $db->prepare("SELECT COUNT(*) FROM orders WHERE order_status = ?");
    $c->execute([$s]);
    $counts[$s] = (int)$c->fetchColumn();
}
$totalRevenue = $db->query("SELECT COALESCE(SUM(amount),0) FROM orders WHERE order_status='delivered'")->fetchColumn();

include __DIR__.'/../includes/header.php';
?>
<?= flashHtml() ?>
<div class="section">
  <h1 style="font-size:1.8rem;margin-bottom:.3rem;">Manage Orders</h1>
  <p class="text-muted mb-3">DataHive Technologies (PTY) LTD — All platform transactions</p>

  <!-- Stats -->
  <div class="dash-grid mb-3">
    <?php
    $colours = ['pending'=>'#d4891a','confirmed'=>'#2a6daf','shipped'=>'#7b2daf',
                'delivered'=>'#1e6e41','disputed'=>'#d94040','cancelled'=>'#8c8c8c'];
    foreach ($counts as $s => $n): ?>
    <div class="stat-card" style="border-left:4px solid <?= $colours[$s] ?>;">
      <div class="stat-num" style="color:<?= $colours[$s] ?>;"><?= $n ?></div>
      <div class="stat-lbl"><?= ucfirst($s) ?></div>
    </div>
    <?php endforeach; ?>
    <div class="stat-card" style="border-left:4px solid var(--success);">
      <div class="stat-num" style="font-size:1.2rem;color:var(--success);"><?= formatZAR((float)$totalRevenue) ?></div>
      <div class="stat-lbl">Total Revenue</div>
    </div>
  </div>

  <!-- Filters -->
  <form method="GET" style="display:flex;gap:.8rem;flex-wrap:wrap;margin-bottom:1.5rem;align-items:flex-end;">
    <div class="form-group" style="margin:0;flex:1;min-width:200px;">
      <label>Search buyer / seller / item</label>
      <input class="form-control" name="q" type="text" placeholder="Search…" value="<?= e($filterSearch) ?>">
    </div>
    <div class="form-group" style="margin:0;min-width:160px;">
      <label>Status</label>
      <select class="form-control" name="status">
        <option value="">All Statuses</option>
        <?php foreach (array_keys($counts) as $s): ?>
        <option value="<?= $s ?>" <?= $filterStatus===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-dark" type="submit"><i class="fas fa-filter"></i> Filter</button>
    <?php if ($filterStatus||$filterSearch): ?>
    <a href="<?= SITE_URL ?>/admin/orders.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </form>

  <!-- Orders table -->
  <?php if (empty($orders)): ?>
    <div class="alert alert-info"><i class="fas fa-info-circle"></i> No orders found.</div>
  <?php else: ?>
  <div class="table-wrap card">
    <table>
      <thead>
        <tr>
          <th>#</th><th>Item</th><th>Buyer</th><th>Seller</th>
          <th>Amount</th><th>Payment</th><th>Status</th><th>Escrow</th>
          <th>Date</th><th>Update</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
        <tr>
          <td><?= $o['id'] ?></td>
          <td style="max-width:160px;">
            <div style="display:flex;align-items:center;gap:.6rem;">
              <img src="<?= SITE_URL ?>/assets/img/listings/<?= e($o['listing_image']) ?>"
                   style="width:36px;height:36px;object-fit:cover;border-radius:6px;flex-shrink:0;"
                   onerror="this.style.display='none'" alt="">
              <span style="font-size:.88rem;font-weight:600;"><?= e(substr($o['listing_title'],0,35)) ?>…</span>
            </div>
          </td>
          <td style="font-size:.85rem;"><?= e($o['buyer_name']) ?><br><span style="color:var(--stone);"><?= e($o['buyer_email']) ?></span></td>
          <td style="font-size:.85rem;"><?= e($o['seller_name']) ?></td>
          <td><strong><?= formatZAR($o['amount']) ?></strong></td>
          <td style="font-size:.8rem;">
            <?php if ($o['card_brand']): ?>
              <?= e($o['card_brand']) ?><?php if($o['card_last4']): ?> ····<?= e($o['card_last4']) ?><?php endif; ?><br>
              <span style="color:var(--stone);"><?= e(substr($o['transaction_ref'],0,16)) ?>…</span>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td>
            <?php
            $sc = ['pending'=>['#fff3d6','#d4891a'],'confirmed'=>['#eaf3ff','#2a6daf'],
                   'shipped'=>['#f3eaff','#7b2daf'],'delivered'=>['#e6f7ef','#1e6e41'],
                   'disputed'=>['#fde8e8','#d94040'],'cancelled'=>['#f5f5f5','#8c8c8c']];
            $c = $sc[$o['order_status']] ?? ['#f5f5f5','#4a4a4a'];
            ?>
            <span style="font-size:.78rem;font-weight:700;padding:.2rem .5rem;border-radius:4px;
                         background:<?= $c[0] ?>;color:<?= $c[1] ?>;">
              <?= ucfirst($o['order_status']) ?>
            </span>
          </td>
          <td style="font-size:.82rem;color:<?= $o['escrow_status']==='released'?'var(--success)':'var(--amber-dark)' ?>;">
            <?= ucfirst($o['escrow_status']) ?>
          </td>
          <td style="font-size:.82rem;color:var(--stone);"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
          <td>
            <form method="POST" style="display:flex;gap:.4rem;align-items:center;">
              <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
              <select name="order_status" class="form-control" style="font-size:.8rem;padding:.3rem .5rem;min-width:110px;">
                <?php foreach (array_keys($counts) as $s): ?>
                <option value="<?= $s ?>" <?= $o['order_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-dark" type="submit"><i class="fas fa-save"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
