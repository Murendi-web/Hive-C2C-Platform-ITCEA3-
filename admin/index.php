<?php
// © DataHive Technologies (PTY) LTD – Admin Panel
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
requireAdmin();
$pageTitle = 'Admin Panel';
$db = getDB();

$totalUsers    = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalListings = $db->query("SELECT COUNT(*) FROM listings WHERE status='active'")->fetchColumn();
$totalOrders   = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalContacts = $db->query("SELECT COUNT(*) FROM contact_requests WHERE status='new'")->fetchColumn();
$totalRevenue  = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='success'")->fetchColumn();
$pendingW      = $db->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
$adminUnread   = unreadCount();

$recentUsers    = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10")->fetchAll();
$recentListings = $db->query(
    "SELECT l.*, u.username, c.name AS category FROM listings l
     JOIN users u ON l.seller_id=u.id JOIN categories c ON l.category_id=c.id
     ORDER BY l.created_at DESC LIMIT 10"
)->fetchAll();
$contacts = $db->query(
    "SELECT * FROM contact_requests ORDER BY created_at DESC LIMIT 10"
)->fetchAll();

include __DIR__.'/../includes/header.php';
?>
<?= flashHtml() ?>
<div class="section">

  <!-- Header -->
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
    <div>
      <h1 style="font-size:1.8rem;">Admin Panel</h1>
      <p class="text-muted" style="font-size:.85rem;">DataHive Technologies (PTY) LTD — Platform Management</p>
    </div>
    <span style="background:var(--danger);color:#fff;padding:.3rem .9rem;
                 border-radius:6px;font-size:.82rem;font-weight:700;">
      <i class="fas fa-shield-alt"></i> ADMIN
    </span>
  </div>

  <!-- Quick nav -->
  <div style="display:flex;gap:.7rem;flex-wrap:wrap;margin-bottom:2rem;">
    <a href="<?= SITE_URL ?>/admin/orders.php" class="btn btn-dark btn-sm">
      <i class="fas fa-box"></i> Manage Orders
    </a>
    <a href="<?= SITE_URL ?>/admin/withdrawals.php" class="btn btn-dark btn-sm">
      <i class="fas fa-money-bill-wave"></i> Withdrawals
      <?php if ($pendingW > 0): ?>
      <span style="background:var(--danger);color:#fff;border-radius:999px;
                   font-size:.7rem;padding:.1rem .4rem;margin-left:.3rem;font-weight:700;">
        <?= $pendingW ?>
      </span>
      <?php endif; ?>
    </a>
    <a href="<?= SITE_URL ?>/admin/audit_log.php" class="btn btn-dark btn-sm">
      <i class="fas fa-clipboard-list"></i> Audit Log
    </a>
    <a href="<?= SITE_URL ?>/admin/notifications.php" class="btn btn-dark btn-sm">
      <i class="fas fa-bell"></i> Notifications
      <?php if ($adminUnread > 0): ?>
      <span style="background:var(--danger);color:#fff;border-radius:999px;
                   font-size:.7rem;padding:.1rem .4rem;margin-left:.3rem;font-weight:700;">
        <?= $adminUnread ?>
      </span>
      <?php endif; ?>
    </a>
  </div>

  <!-- Stats -->
  <div class="dash-grid" style="margin-bottom:2.5rem;">
    <div class="stat-card">
      <div class="stat-num"><?= number_format($totalUsers) ?></div>
      <div class="stat-lbl"><i class="fas fa-users" style="color:var(--amber);"></i> Total Users</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= number_format($totalListings) ?></div>
      <div class="stat-lbl"><i class="fas fa-tag" style="color:var(--amber);"></i> Active Listings</div>
    </div>
    <div class="stat-card">
      <div class="stat-num"><?= number_format($totalOrders) ?></div>
      <div class="stat-lbl"><i class="fas fa-box" style="color:var(--amber);"></i> Total Orders</div>
    </div>
    <div class="stat-card">
      <div class="stat-num" style="font-size:1.2rem;"><?= formatZAR((float)$totalRevenue) ?></div>
      <div class="stat-lbl"><i class="fas fa-money-bill" style="color:var(--amber);"></i> Platform Revenue</div>
    </div>
    <div class="stat-card" style="border-left:4px solid <?= $totalContacts>0?'var(--danger)':'var(--success)' ?>;">
      <div class="stat-num" style="color:<?= $totalContacts>0?'var(--danger)':'var(--success)' ?>;">
        <?= $totalContacts ?>
      </div>
      <div class="stat-lbl"><i class="fas fa-envelope" style="color:var(--amber);"></i> Unread Messages</div>
    </div>
    <div class="stat-card" style="border-left:4px solid <?= $pendingW>0?'var(--amber)':'var(--success)' ?>;">
      <div class="stat-num" style="color:<?= $pendingW>0?'var(--amber-dark)':'var(--success)' ?>;">
        <?= $pendingW ?>
      </div>
      <div class="stat-lbl"><i class="fas fa-money-bill-wave" style="color:var(--amber);"></i> Pending Withdrawals</div>
    </div>
  </div>

  <!-- Recent Users -->
  <h2 style="font-size:1.2rem;margin-bottom:1rem;">Recent Users</h2>
  <div class="table-wrap card mb-3">
    <table>
      <thead>
        <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Verified</th><th>Joined</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($recentUsers as $u): ?>
        <tr>
          <td><?= $u['id'] ?></td>
          <td><strong><?= e($u['full_name']) ?></strong><br><small style="color:var(--stone);">@<?= e($u['username']) ?></small></td>
          <td style="font-size:.85rem;"><?= e($u['email']) ?></td>
          <td>
            <span style="font-size:.78rem;font-weight:700;padding:.2rem .5rem;border-radius:4px;
              background:<?= $u['role']==='admin'?'#fde8e8':($u['role']==='seller'?'var(--amber-pale)':'#eaf3ff') ?>;
              color:<?= $u['role']==='admin'?'var(--danger)':($u['role']==='seller'?'var(--amber-dark)':'#2a6daf') ?>;">
              <?= ucfirst($u['role']) ?>
            </span>
          </td>
          <td><?= $u['is_verified'] ? '<span style="color:var(--success);">✓ Yes</span>' : '<span style="color:var(--stone);">No</span>' ?></td>
          <td style="font-size:.82rem;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
          <td>
            <a href="<?= SITE_URL ?>/admin/toggle_verify.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline">
              <?= $u['is_verified'] ? 'Unverify' : 'Verify' ?>
            </a>
            <?php if ($u['role'] !== 'admin'): ?>
            <a href="<?= SITE_URL ?>/admin/delete_user.php?id=<?= $u['id'] ?>"
               class="btn btn-sm btn-danger"
               onclick="return confirm('Delete this user and all their data?')">Delete</a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Recent Listings -->
  <h2 style="font-size:1.2rem;margin-bottom:1rem;margin-top:2rem;">Recent Listings</h2>
  <div class="table-wrap card mb-3">
    <table>
      <thead><tr><th>Title</th><th>Seller</th><th>Category</th><th>Price</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($recentListings as $l): ?>
        <tr>
          <td><a href="<?= SITE_URL ?>/pages/listing.php?id=<?= $l['id'] ?>" style="color:var(--amber);"><?= e($l['title']) ?></a></td>
          <td><?= e($l['username']) ?></td>
          <td><?= e($l['category']) ?></td>
          <td><?= formatZAR($l['price']) ?></td>
          <td><span class="listing-badge badge-<?= $l['status']==='sold'?'sold':'good' ?>"><?= ucfirst($l['status']) ?></span></td>
          <td>
            <?php if ($l['status']==='active'): ?>
            <a href="<?= SITE_URL ?>/admin/remove_listing.php?id=<?= $l['id'] ?>"
               class="btn btn-sm btn-danger"
               onclick="return confirm('Remove this listing?')">Remove</a>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Contact Requests -->
  <h2 style="font-size:1.2rem;margin-bottom:1rem;margin-top:2rem;">Contact Requests</h2>
  <?php if (empty($contacts)): ?>
    <div class="alert alert-info"><i class="fas fa-check-circle"></i> No contact requests.</div>
  <?php else: ?>
  <div class="table-wrap card">
    <table>
      <thead><tr><th>From</th><th>Email</th><th>Subject</th><th>Message</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($contacts as $c): ?>
        <tr>
          <td><?= e($c['name']) ?></td>
          <td><?= e($c['email']) ?></td>
          <td><?= e($c['subject']) ?></td>
          <td style="max-width:200px;font-size:.85rem;"><?= e(substr($c['message'],0,60)) ?>…</td>
          <td>
            <span style="font-size:.78rem;font-weight:700;padding:.2rem .5rem;border-radius:4px;
              background:<?= $c['status']==='new'?'#fde8e8':($c['status']==='read'?'var(--amber-pale)':'#e6f7ef') ?>;
              color:<?= $c['status']==='new'?'var(--danger)':($c['status']==='read'?'var(--amber-dark)':'var(--success)') ?>;">
              <?= ucfirst($c['status']) ?>
            </span>
          </td>
          <td style="font-size:.82rem;"><?= date('d M Y', strtotime($c['created_at'])) ?></td>
          <td>
            <a href="<?= SITE_URL ?>/admin/resolve_contact.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-success">Resolve</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
