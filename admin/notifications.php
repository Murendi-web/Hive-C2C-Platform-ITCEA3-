<?php
// © DataHive Technologies (PTY) LTD – Admin: Notifications
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
requireAdmin();
$pageTitle = 'Admin Notifications';
$db   = getDB();
$user = currentUser();

// Mark all read
$db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user['id']]);

$notes = $db->prepare(
    "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100"
);
$notes->execute([$user['id']]);
$notifications = $notes->fetchAll();

$icons = [
    'register'   => ['fas fa-user-plus',    '#2a6daf',  '#eaf3ff'],
    'listing'    => ['fas fa-tag',           '#d4891a',  '#fff3d6'],
    'sale'       => ['fas fa-coins',         '#1e6e41',  '#e6f7ef'],
    'purchase'   => ['fas fa-shopping-bag',  '#2a6daf',  '#eaf3ff'],
    'withdrawal' => ['fas fa-money-bill',    '#1e6e41',  '#e6f7ef'],
    'escrow'     => ['fas fa-shield-alt',    '#d4891a',  '#fff3d6'],
    'dispute'    => ['fas fa-exclamation',   '#d94040',  '#fde8e8'],
];

include __DIR__.'/../includes/header.php';
?>
<div class="section" style="max-width:800px;">
  <h1 style="font-size:1.8rem;margin-bottom:.3rem;">
    <i class="fas fa-bell" style="color:var(--amber);"></i> Admin Notifications
  </h1>
  <p class="text-muted mb-3">DataHive Technologies (PTY) LTD — Platform activity alerts</p>

  <?php if (empty($notifications)): ?>
    <div style="background:var(--white);border-radius:var(--radius);padding:3rem;
                text-align:center;color:var(--stone);box-shadow:var(--shadow);">
      <i class="fas fa-bell-slash" style="font-size:2.5rem;display:block;margin-bottom:1rem;"></i>
      <p>No notifications yet. You'll be alerted here for every registration, sale, listing, and withdrawal.</p>
    </div>
  <?php else: ?>
    <p class="text-muted mb-3" style="font-size:.88rem;"><?= count($notifications) ?> notifications</p>
    <?php foreach ($notifications as $n):
      $ic = $icons[$n['type']] ?? ['fas fa-info-circle','#4a4a4a','#f5f5f5'];
    ?>
    <div style="background:var(--white);border-radius:var(--radius);padding:1rem 1.2rem;
                margin-bottom:.8rem;box-shadow:var(--shadow);
                display:flex;gap:1rem;align-items:flex-start;">
      <div style="width:40px;height:40px;border-radius:10px;flex-shrink:0;
                  background:<?= $ic[2] ?>;display:flex;align-items:center;
                  justify-content:center;color:<?= $ic[1] ?>;">
        <i class="<?= $ic[0] ?>"></i>
      </div>
      <div style="flex:1;">
        <div style="font-weight:700;font-size:.95rem;"><?= e($n['title']) ?></div>
        <div style="color:var(--ash);font-size:.87rem;margin-top:.2rem;"><?= e($n['message']) ?></div>
        <div style="color:var(--stone);font-size:.78rem;margin-top:.4rem;">
          <?= date('d M Y \a\t H:i', strtotime($n['created_at'])) ?>
        </div>
        <?php if ($n['link']): ?>
        <a href="<?= e($n['link']) ?>"
           style="font-size:.83rem;color:var(--amber);font-weight:700;
                  display:inline-block;margin-top:.4rem;">
          View <i class="fas fa-arrow-right"></i>
        </a>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
