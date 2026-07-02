<?php
// © DataHive Technologies (PTY) LTD – Hive C2C Platform Homepage
require_once __DIR__.'/includes/config.php';
$pageTitle = 'Home';
$db = getDB();

$listings = $db->query(
    "SELECT l.*, u.username, u.is_verified, c.name AS category
     FROM listings l
     JOIN users u      ON l.seller_id   = u.id
     JOIN categories c ON l.category_id = c.id
     WHERE l.status = 'active'
     ORDER BY l.created_at DESC LIMIT 12"
)->fetchAll();

$totalListings = (int)$db->query("SELECT COUNT(*) FROM listings WHERE status='active'")->fetchColumn();
$totalUsers    = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalOrders   = (int)$db->query("SELECT COUNT(*) FROM orders WHERE order_status='delivered'")->fetchColumn();
$categories    = $db->query("SELECT * FROM categories")->fetchAll();

include __DIR__.'/includes/header.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="hero-inner">
    <h1>Buy &amp; Sell with <span>Trust.</span><br>Built for SA.</h1>
    <p>Hive connects local buyers and sellers through a secure, escrow-protected marketplace — from Thohoyandou to Cape Town.</p>
    <div class="hero-actions">
      <a href="<?= SITE_URL ?>/pages/listings.php" class="btn btn-primary"><i class="fas fa-search"></i> Browse Listings</a>
      <a href="<?= SITE_URL ?>/pages/sell.php"     class="btn btn-outline"><i class="fas fa-plus"></i>  List an Item</a>
    </div>
    <div class="hero-stats">
      <div><div class="hero-stat-num"><?= number_format($totalListings) ?>+</div><div class="hero-stat-lbl">Active Listings</div></div>
      <div><div class="hero-stat-num"><?= number_format($totalUsers) ?>+</div><div class="hero-stat-lbl">Registered Members</div></div>
      <div><div class="hero-stat-num"><?= number_format($totalOrders) ?>+</div><div class="hero-stat-lbl">Trades Completed</div></div>
    </div>
  </div>
</section>

<!-- TRUST PILLARS -->
<div style="background:var(--amber);padding:2rem;">
  <div style="max-width:1100px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1.5rem;text-align:center;">
    <?php
    $pillars = [
      ['fas fa-shield-alt','Escrow Protection','Funds held safely until delivery confirmed.'],
      ['fas fa-id-card',   'Verified Sellers', 'Pro-Sellers ID-verified by DataHive.'],
      ['fas fa-map-marker-alt','Safe Hive Hubs','Neutral drop-off points across SA.'],
      ['fas fa-headset',   '24/7 Support',     'Fast dispute resolution, always.'],
    ];
    foreach ($pillars as [$ic,$t,$d]): ?>
    <div>
      <i class="<?= $ic ?>" style="font-size:1.8rem;margin-bottom:.5rem;display:block;"></i>
      <strong style="font-family:'Syne',sans-serif;"><?= $t ?></strong>
      <p style="font-size:.83rem;margin-top:.3rem;opacity:.85;"><?= $d ?></p>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- LISTINGS -->
<div class="section">
  <div class="section-header">
    <h2 class="section-title">Latest Listings</h2>
    <a href="<?= SITE_URL ?>/pages/listings.php" class="btn btn-outline btn-sm">View All</a>
  </div>

  <div class="category-chips">
    <span class="chip active" data-cat="all">All</span>
    <?php foreach ($categories as $cat): ?>
    <span class="chip" data-cat="<?= $cat['id'] ?>"><?= e($cat['name']) ?></span>
    <?php endforeach; ?>
  </div>

  <?php if (empty($listings)): ?>
    <div class="text-center" style="padding:3rem;color:var(--stone);">
      <i class="fas fa-box-open" style="font-size:3rem;display:block;margin-bottom:1rem;"></i>
      <p>No listings yet. <a href="<?= SITE_URL ?>/pages/sell.php" style="color:var(--amber);">Be the first to sell!</a></p>
    </div>
  <?php else: ?>
  <div class="listings-grid">
    <?php foreach ($listings as $l): ?>
    <div class="listing-card-wrap" data-cat="<?= $l['category_id'] ?>">
      <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= $l['id'] ?>" class="listing-card">
        <img src="<?= SITE_URL ?>/assets/img/listings/<?= e($l['image']) ?>"
             alt="<?= e($l['title']) ?>" loading="lazy"
             onerror="this.src='<?= SITE_URL ?>/assets/img/placeholder.jpg'">
        <div class="listing-card-body">
          <div class="listing-price"><?= formatZAR($l['price']) ?></div>
          <div class="listing-title"><?= e($l['title']) ?></div>
          <div class="listing-meta">
            <i class="fas fa-tag"></i> <?= e($l['category']) ?>
            <?php if ($l['location'] ?? ''): ?>&nbsp;·&nbsp;<i class="fas fa-map-marker-alt"></i> <?= e($l['location']) ?><?php endif; ?>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;margin-top:.5rem;">
            <span class="listing-badge badge-<?= e($l['condition_']) ?>"><?= ucfirst(str_replace('_',' ',$l['condition_'])) ?></span>
            <?php if ($l['is_verified']): ?>
            <span style="font-size:.75rem;color:var(--success);"><i class="fas fa-check-circle"></i> Verified</span>
            <?php endif; ?>
          </div>
        </div>
      </a>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- CTA -->
<div style="background:var(--coal);color:var(--white);padding:3rem 2rem;text-align:center;">
  <h2 style="font-family:'Syne',sans-serif;font-size:1.8rem;margin-bottom:.8rem;">Ready to start selling?</h2>
  <p style="color:#aaa;max-width:480px;margin:0 auto 1.5rem;">Join thousands of South African hustlers who turned their side-gig into a verified Hive business.</p>
  <a href="<?= SITE_URL ?>/pages/register.php" class="btn btn-primary">Create Free Account</a>
  <p style="margin-top:2rem;font-size:.75rem;color:var(--stone);">&copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD. All Rights Reserved.</p>
</div>

<?php include __DIR__.'/includes/footer.php'; ?>
