<?php
// © DataHive Technologies (PTY) LTD
require_once __DIR__.'/../includes/config.php';
requireLogin();
$pageTitle = 'Dashboard';
$db = getDB();
$user = currentUser();

$myListings = $db->prepare(
    "SELECT l.*, c.name AS category FROM listings l
     JOIN categories c ON l.category_id=c.id
     WHERE l.seller_id=? ORDER BY l.created_at DESC"
);
$myListings->execute([$user['id']]);
$listings = $myListings->fetchAll();

$activeCount = count(array_filter($listings, fn($l) => $l['status']==='active'));
$soldCount   = count(array_filter($listings, fn($l) => $l['status']==='sold'));

$earnings = $db->prepare(
    "SELECT COALESCE(SUM(o.amount),0) FROM orders o WHERE o.seller_id=? AND o.order_status='delivered'"
);
$earnings->execute([$user['id']]);
$totalEarnings = (float)$earnings->fetchColumn();

$buyCount = $db->prepare("SELECT COUNT(*) FROM orders WHERE buyer_id=?");
$buyCount->execute([$user['id']]);
$totalBought = (int)$buyCount->fetchColumn();

include __DIR__.'/../includes/header.php';
?>
<?= flashHtml() ?>
<div class="section">
  <h1 style="font-size:2rem;margin-bottom:1.5rem;">Welcome, <?= e($user['full_name']) ?> 👋</h1>

  <div class="dash-grid">
    <div class="stat-card">
      <div class="stat-num"><?= $activeCount ?></div>
      <div class="stat-lbl">Active Listings</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $soldCount ?></div>
      <div class="stat-lbl">Items Sold</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= $totalBought ?></div>
      <div class="stat-lbl">Items Purchased</div>
    </div>
    <div class="stat-card">
      <div class="stat-num" style="font-size:1.4rem;"><?= formatZAR($totalEarnings) ?></div>
      <div class="stat-lbl">Total Earnings</div>
    </div>
  </div>

  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.2rem;">
    <h2 style="font-size:1.3rem;">My Listings</h2>
    <a href="<?= SITE_URL ?>/pages/sell.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Listing</a>
  </div>

  <?php if (empty($listings)): ?>
    <div class="text-center" style="padding:3rem;background:var(--white);border-radius:var(--radius);color:var(--stone);">
      <i class="fas fa-box-open" style="font-size:3rem;margin-bottom:1rem;display:block;"></i>
      <p>You haven't listed anything yet.</p>
      <a href="<?= SITE_URL ?>/pages/sell.php" class="btn btn-primary mt-2">List Your First Item</a>
    </div>
  <?php else: ?>
  <div class="table-wrap card">
    <table>
      <thead>
        <tr>
          <th>Item</th><th>Category</th><th>Price</th><th>Status</th><th>Date</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($listings as $l): ?>
        <tr>
          <td><strong><?= e($l['title']) ?></strong></td>
          <td><?= e($l['category']) ?></td>
          <td><?= formatZAR($l['price']) ?></td>
          <td><span class="listing-badge badge-<?= $l['status']==='sold'?'sold':$l['condition_'] ?>"><?= ucfirst($l['status']) ?></span></td>
          <td><?= date('d M Y', strtotime($l['created_at'])) ?></td>
          <td>
            <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= $l['id'] ?>" class="btn btn-sm btn-outline">View</a>
            <?php if ($l['status']==='active'): ?>
            <a href="<?= SITE_URL ?>/pages/delete_listing.php?id=<?= $l['id'] ?>"
               class="btn btn-sm btn-danger"
               onclick="return confirm('Remove this listing?')">Remove</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
