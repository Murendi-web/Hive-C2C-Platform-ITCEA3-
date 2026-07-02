<?php
// © DataHive Technologies (PTY) LTD – Single Listing Page
require_once __DIR__.'/../includes/config.php';
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { flashSet('danger','Listing not found.'); redirect(SITE_URL.'/pages/listings.php'); }

$stmt = $db->prepare(
    "SELECT l.*, u.username, u.full_name, u.email AS seller_email,
            u.phone AS seller_phone, u.whatsapp AS seller_wa,
            u.is_verified, c.name AS category
     FROM listings l
     JOIN users u      ON l.seller_id   = u.id
     JOIN categories c ON l.category_id = c.id
     WHERE l.id = ?"
);
$stmt->execute([$id]);
$listing = $stmt->fetch();
if (!$listing) { flashSet('danger','Listing not found.'); redirect(SITE_URL.'/pages/listings.php'); }

$pageTitle = $listing['title'];

// Seller avg rating
$ratingStmt = $db->prepare('SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE seller_id=?');
$ratingStmt->execute([$listing['seller_id']]);
$ratingData = $ratingStmt->fetch();

// Already ordered?
$alreadyOrdered = false;
if (isLoggedIn()) {
    $oChk = $db->prepare('SELECT id FROM orders WHERE listing_id=? AND buyer_id=?');
    $oChk->execute([$id, $_SESSION['user_id']]);
    $alreadyOrdered = (bool)$oChk->fetch();
}

include __DIR__.'/../includes/header.php';
?>
<?= flashHtml() ?>
<div class="section" style="max-width:1000px;">
  <a href="<?= SITE_URL ?>/pages/listings.php" style="color:var(--stone);font-size:.9rem;display:inline-flex;align-items:center;gap:.4rem;margin-bottom:1.5rem;">
    <i class="fas fa-arrow-left"></i> Back to Listings
  </a>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:2.5rem;align-items:start;">

    <!-- Image -->
    <div>
      <img src="<?= SITE_URL ?>/assets/img/listings/<?= e($listing['image']) ?>"
           alt="<?= e($listing['title']) ?>"
           style="width:100%;border-radius:12px;box-shadow:var(--shadow-lg);max-height:420px;object-fit:cover;"
           onerror="this.src='<?= SITE_URL ?>/assets/img/placeholder.jpg'">
      <?php if ($listing['status'] === 'sold'): ?>
        <div class="alert alert-danger mt-2"><i class="fas fa-times-circle"></i> This item has been sold.</div>
      <?php endif; ?>
    </div>

    <!-- Details -->
    <div>
      <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.5rem;">
        <span class="listing-badge badge-<?= e($listing['condition_']) ?>"><?= ucfirst(str_replace('_',' ',$listing['condition_'])) ?></span>
        <span class="text-muted" style="font-size:.85rem;"><i class="fas fa-tag"></i> <?= e($listing['category']) ?></span>
        <?php if ($listing['location']): ?>
        <span class="text-muted" style="font-size:.85rem;"><i class="fas fa-map-marker-alt"></i> <?= e($listing['location']) ?></span>
        <?php endif; ?>
      </div>

      <h1 style="font-size:1.8rem;margin-bottom:.5rem;"><?= e($listing['title']) ?></h1>
      <div style="font-family:'Syne',sans-serif;font-size:2.2rem;font-weight:800;color:var(--amber-dark);margin-bottom:1rem;">
        <?= formatZAR($listing['price']) ?>
      </div>

      <?php if ($listing['description']): ?>
      <p style="color:var(--ash);line-height:1.7;margin-bottom:1.5rem;"><?= nl2br(e($listing['description'])) ?></p>
      <?php endif; ?>

      <!-- ── ESCROW INFO ─────────────────────────────────── -->
      <div class="escrow-banner">
        <i class="fas fa-shield-alt"></i>
        <p><strong>Escrow Protected:</strong> Pay through Hive and your funds are held safely until you confirm the item is as described.</p>
      </div>

      <!-- ── BUY NOW ──────────────────────────────────────── -->
      <?php if ($listing['status'] === 'active'): ?>
        <?php if (isLoggedIn() && $_SESSION['user_id'] !== $listing['seller_id']): ?>
          <?php if ($alreadyOrdered): ?>
            <div class="alert alert-info"><i class="fas fa-clock"></i> You have already placed an order for this item.</div>
            <a href="<?= SITE_URL ?>/pages/orders.php" class="btn btn-dark btn-full">View My Orders</a>
          <?php else: ?>
            <a href="<?= SITE_URL ?>/pages/payment.php?listing_id=<?= $id ?>" class="btn btn-primary btn-full" style="margin-bottom:.8rem;">
              <i class="fas fa-lock"></i> Buy Now via Secure Escrow
            </a>
          <?php endif; ?>
        <?php elseif (!isLoggedIn()): ?>
          <a href="<?= SITE_URL ?>/pages/login.php" class="btn btn-primary btn-full"><i class="fas fa-sign-in-alt"></i> Login to Buy</a>
          <div style="text-align:center;margin:.6rem 0;font-size:.85rem;color:var(--stone);">— or —</div>
          <a href="<?= SITE_URL ?>/pages/guest_checkout.php?listing_id=<?= $id ?>" class="btn btn-outline btn-full">
            <i class="fas fa-user-clock"></i> Continue as Guest
          </a>
        <?php else: ?>
          <div class="alert alert-info"><i class="fas fa-info-circle"></i> This is your own listing.</div>
        <?php endif; ?>
      <?php endif; ?>

      <!-- ── SELLER CONTACT CARD ─────────────────────────── -->
      <div class="card mt-3">
        <div class="card-body">
          <h3 style="margin-bottom:1rem;font-size:1rem;display:flex;align-items:center;gap:.5rem;">
            <i class="fas fa-user-circle" style="color:var(--amber);"></i>
            Seller: <?= e($listing['full_name']) ?>
            <?php if ($listing['is_verified']): ?>
              <span style="font-size:.75rem;color:var(--success);background:#e6f7ef;padding:.15rem .5rem;border-radius:4px;"><i class="fas fa-check-circle"></i> Verified</span>
            <?php endif; ?>
          </h3>
          <?php if ($ratingData['cnt'] > 0): ?>
          <div style="margin-bottom:1rem;font-size:.88rem;color:var(--ash);">
            <?php
            $avg = round($ratingData['avg_r'], 1);
            for ($i=1;$i<=5;$i++) echo $i<=$avg ? '⭐' : '☆';
            echo ' '.$avg.' ('.$ratingData['cnt'].' review'.($ratingData['cnt']>1?'s':'').')';
            ?>
          </div>
          <?php endif; ?>

          <!-- Per-listing contact details (seller sets these when listing) -->
          <?php
          $phone = $listing['contact_phone'] ?: $listing['seller_phone'];
          $wa    = $listing['contact_whatsapp'] ?: $listing['seller_wa'];
          $email = $listing['contact_email'] ?: $listing['seller_email'];
          $note  = $listing['contact_note']  ?? '';
          ?>

          <div style="display:flex;flex-direction:column;gap:.7rem;font-size:.92rem;">
            <?php if ($phone): ?>
            <a href="tel:<?= e($phone) ?>" style="display:flex;align-items:center;gap:.8rem;color:var(--coal);">
              <span style="width:34px;height:34px;background:var(--amber-pale);border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--amber-dark);flex-shrink:0;">
                <i class="fas fa-phone"></i>
              </span>
              <span><?= e($phone) ?></span>
            </a>
            <?php endif; ?>

            <?php if ($wa): ?>
            <?php $waNum = preg_replace('/[^0-9]/','',$wa); ?>
            <a href="https://wa.me/27<?= ltrim($waNum,'0') ?>?text=Hi, I'm interested in your Hive listing: <?= urlencode($listing['title']) ?>"
               target="_blank"
               style="display:flex;align-items:center;gap:.8rem;color:var(--coal);">
              <span style="width:34px;height:34px;background:#e6f7ef;border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--success);flex-shrink:0;">
                <i class="fab fa-whatsapp"></i>
              </span>
              <span>Chat on WhatsApp</span>
            </a>
            <?php endif; ?>

            <?php if ($email): ?>
            <a href="mailto:<?= e($email) ?>?subject=Hive Listing: <?= urlencode($listing['title']) ?>"
               style="display:flex;align-items:center;gap:.8rem;color:var(--coal);">
              <span style="width:34px;height:34px;background:#eaf3ff;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#2a6daf;flex-shrink:0;">
                <i class="fas fa-envelope"></i>
              </span>
              <span><?= e($email) ?></span>
            </a>
            <?php endif; ?>

            <?php if (!$phone && !$wa && !$email): ?>
            <p class="text-muted" style="font-size:.85rem;"><i class="fas fa-info-circle"></i> Seller has not provided direct contact. Use Buy Now to proceed.</p>
            <?php endif; ?>

            <?php if ($note): ?>
            <div style="background:var(--smoke);border-radius:8px;padding:.75rem;font-size:.85rem;color:var(--ash);margin-top:.3rem;">
              <strong>Seller note:</strong> <?= e($note) ?>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <p class="text-muted mt-2" style="font-size:.78rem;">Listed <?= date('d M Y', strtotime($listing['created_at'])) ?></p>
    </div>
  </div><!-- /grid -->
</div>

<style>
@media(max-width:768px){
  .section > div[style*="grid"] { grid-template-columns:1fr !important; }
}
</style>
<?php include __DIR__.'/../includes/footer.php'; ?>
