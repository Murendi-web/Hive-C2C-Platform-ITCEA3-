<?php
// © DataHive Technologies (PTY) LTD – Public Seller Profile
require_once __DIR__.'/../includes/config.php';
$db = getDB();

$seller_id = (int)($_GET['id'] ?? 0);
if (!$seller_id) { redirect(SITE_URL.'/pages/listings.php'); }

$seller = $db->prepare("SELECT * FROM users WHERE id = ? AND role != 'admin'");
$seller->execute([$seller_id]);
$seller = $seller->fetch();
if (!$seller) { flashSet('danger','Seller not found.'); redirect(SITE_URL.'/pages/listings.php'); }

$pageTitle = $seller['full_name']."'s Profile";

// Stats
$totalSales = $db->prepare("SELECT COUNT(*) FROM orders WHERE seller_id = ? AND order_status = 'delivered'");
$totalSales->execute([$seller_id]);
$totalSales = (int)$totalSales->fetchColumn();

$ratingStmt = $db->prepare("SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE seller_id = ?");
$ratingStmt->execute([$seller_id]);
$ratingData = $ratingStmt->fetch();
$avgRating  = round((float)$ratingData['avg_r'], 1);
$ratingCount = (int)$ratingData['cnt'];

// Active listings
$listings = $db->prepare(
    "SELECT l.*, c.name AS category FROM listings l
     JOIN categories c ON l.category_id = c.id
     WHERE l.seller_id = ? AND l.status = 'active'
     ORDER BY l.created_at DESC"
);
$listings->execute([$seller_id]);
$listings = $listings->fetchAll();

// Reviews
$reviews = $db->prepare(
    "SELECT r.*, u.full_name AS reviewer_name
     FROM reviews r
     JOIN users u ON r.reviewer_id = u.id
     WHERE r.seller_id = ?
     ORDER BY r.created_at DESC LIMIT 20"
);
$reviews->execute([$seller_id]);
$reviews = $reviews->fetchAll();

// Rating breakdown
$breakdown = [];
for ($i = 5; $i >= 1; $i--) {
    $b = $db->prepare("SELECT COUNT(*) FROM reviews WHERE seller_id = ? AND rating = ?");
    $b->execute([$seller_id, $i]);
    $breakdown[$i] = (int)$b->fetchColumn();
}

include __DIR__.'/../includes/header.php';
?>
<div class="section" style="max-width:1000px;">

  <!-- Seller header -->
  <div class="card mb-3">
    <div class="card-body" style="display:flex;gap:1.5rem;align-items:center;flex-wrap:wrap;">
      <div style="width:80px;height:80px;border-radius:50%;background:var(--coal);
                  display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <span style="font-family:'Syne',sans-serif;font-size:2rem;color:var(--amber);font-weight:800;">
          <?= strtoupper(substr($seller['full_name'],0,1)) ?>
        </span>
      </div>
      <div style="flex:1;">
        <div style="display:flex;align-items:center;gap:.8rem;flex-wrap:wrap;">
          <h1 style="font-size:1.6rem;margin:0;"><?= e($seller['full_name']) ?></h1>
          <?php if ($seller['is_verified']): ?>
          <span style="background:#e6f7ef;color:var(--success);font-size:.8rem;font-weight:700;
                       padding:.25rem .7rem;border-radius:999px;">
            <i class="fas fa-check-circle"></i> Verified Seller
          </span>
          <?php endif; ?>
        </div>
        <div style="color:var(--stone);font-size:.88rem;margin-top:.3rem;">
          @<?= e($seller['username']) ?> &middot; Member since <?= date('M Y', strtotime($seller['created_at'])) ?>
        </div>
        <?php if ($seller['bio']): ?>
        <p style="margin-top:.6rem;color:var(--ash);font-size:.9rem;"><?= e($seller['bio']) ?></p>
        <?php endif; ?>
      </div>
      <div style="display:flex;gap:1.5rem;text-align:center;flex-shrink:0;">
        <div>
          <div style="font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;color:var(--amber);">
            <?= $totalSales ?>
          </div>
          <div style="font-size:.8rem;color:var(--stone);">Sales</div>
        </div>
        <div>
          <div style="font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;color:var(--amber);">
            <?= count($listings) ?>
          </div>
          <div style="font-size:.8rem;color:var(--stone);">Listings</div>
        </div>
        <div>
          <div style="font-family:'Syne',sans-serif;font-size:1.6rem;font-weight:800;color:var(--amber);">
            <?= $avgRating > 0 ? $avgRating : '—' ?>
          </div>
          <div style="font-size:.8rem;color:var(--stone);">Rating</div>
        </div>
      </div>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1.4fr;gap:2rem;align-items:start;">

    <!-- Reviews -->
    <div>
      <h2 style="font-size:1.2rem;margin-bottom:1rem;">
        Reviews (<?= $ratingCount ?>)
        <?php if ($avgRating > 0): ?>
        <span style="color:var(--amber);font-size:1rem;">
          <?php for ($i=1;$i<=5;$i++) echo $i<=$avgRating?'★':'☆'; ?>
          <?= $avgRating ?>
        </span>
        <?php endif; ?>
      </h2>

      <?php if ($ratingCount > 0): ?>
      <!-- Rating breakdown bars -->
      <div style="background:var(--white);border-radius:var(--radius);padding:1rem;
                  box-shadow:var(--shadow);margin-bottom:1rem;">
        <?php for ($i=5;$i>=1;$i--):
          $pct = $ratingCount > 0 ? round(($breakdown[$i]/$ratingCount)*100) : 0;
        ?>
        <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.4rem;font-size:.85rem;">
          <span style="width:14px;text-align:right;"><?= $i ?></span>
          <span style="color:var(--amber);">★</span>
          <div style="flex:1;background:#eee;border-radius:999px;height:8px;overflow:hidden;">
            <div style="width:<?= $pct ?>%;background:var(--amber);height:100%;border-radius:999px;transition:width .4s;"></div>
          </div>
          <span style="color:var(--stone);width:28px;"><?= $breakdown[$i] ?></span>
        </div>
        <?php endfor; ?>
      </div>
      <?php endif; ?>

      <?php if (empty($reviews)): ?>
        <div style="background:var(--white);border-radius:var(--radius);padding:1.5rem;
                    text-align:center;color:var(--stone);box-shadow:var(--shadow);">
          <i class="fas fa-star" style="font-size:2rem;display:block;margin-bottom:.6rem;opacity:.3;"></i>
          No reviews yet.
        </div>
      <?php else: ?>
        <?php foreach ($reviews as $r): ?>
        <div style="background:var(--white);border-radius:var(--radius);padding:1rem;
                    margin-bottom:.8rem;box-shadow:var(--shadow);">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-size:.92rem;"><?= e($r['reviewer_name']) ?></strong>
            <span style="color:var(--amber);font-size:.95rem;">
              <?php for ($i=1;$i<=5;$i++) echo $i<=$r['rating']?'★':'☆'; ?>
            </span>
          </div>
          <?php if ($r['comment']): ?>
          <p style="font-size:.88rem;color:var(--ash);margin-top:.5rem;line-height:1.6;">
            "<?= e($r['comment']) ?>"
          </p>
          <?php endif; ?>
          <div style="font-size:.78rem;color:var(--stone);margin-top:.4rem;">
            <?= date('d M Y', strtotime($r['created_at'])) ?>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Listings -->
    <div>
      <h2 style="font-size:1.2rem;margin-bottom:1rem;">Active Listings (<?= count($listings) ?>)</h2>
      <?php if (empty($listings)): ?>
        <div style="background:var(--white);border-radius:var(--radius);padding:1.5rem;
                    text-align:center;color:var(--stone);box-shadow:var(--shadow);">
          No active listings.
        </div>
      <?php else: ?>
      <div class="listings-grid" style="grid-template-columns:repeat(auto-fill,minmax(200px,1fr));">
        <?php foreach ($listings as $l): ?>
        <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= $l['id'] ?>" class="listing-card">
          <img src="<?= SITE_URL ?>/assets/img/listings/<?= e($l['image']) ?>"
               alt="<?= e($l['title']) ?>" loading="lazy"
               onerror="this.src='<?= SITE_URL ?>/assets/img/placeholder.jpg'">
          <div class="listing-card-body">
            <div class="listing-price"><?= formatZAR($l['price']) ?></div>
            <div class="listing-title"><?= e($l['title']) ?></div>
            <div class="listing-meta"><i class="fas fa-tag"></i> <?= e($l['category']) ?></div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<style>
@media(max-width:768px){
  .section > div[style*="grid-template-columns:1fr 1.4fr"] { grid-template-columns:1fr !important; }
}
</style>
<?php include __DIR__.'/../includes/footer.php'; ?>
