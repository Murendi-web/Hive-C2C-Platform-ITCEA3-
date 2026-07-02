<?php
// © DataHive Technologies (PTY) LTD – Leave a Review
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
requireLogin();
$pageTitle = 'Leave a Review';
$db   = getDB();
$user = currentUser();

$order_id = (int)($_GET['order_id'] ?? $_POST['order_id'] ?? 0);
if (!$order_id) { flashSet('danger','Invalid order.'); redirect(SITE_URL.'/pages/orders.php'); }

// Verify this buyer owns this delivered order
$stmt = $db->prepare(
    "SELECT o.*, l.title AS listing_title, u.full_name AS seller_name, u.id AS seller_id
     FROM orders o
     JOIN listings l ON o.listing_id = l.id
     JOIN users u    ON o.seller_id  = u.id
     WHERE o.id = ? AND o.buyer_id = ? AND o.order_status = 'delivered'"
);
$stmt->execute([$order_id, $user['id']]);
$order = $stmt->fetch();
if (!$order) { flashSet('danger','You can only review delivered orders.'); redirect(SITE_URL.'/pages/orders.php'); }

// Already reviewed?
$chk = $db->prepare("SELECT id FROM reviews WHERE order_id = ?");
$chk->execute([$order_id]);
if ($chk->fetch()) { flashSet('danger','You have already reviewed this order.'); redirect(SITE_URL.'/pages/orders.php'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating  = (int)($_POST['rating']  ?? 0);
    $comment = trim($_POST['comment']  ?? '');

    if ($rating < 1 || $rating > 5) $errors[] = 'Please select a rating between 1 and 5.';
    if (!$comment)                   $errors[] = 'Please write a short comment.';
    if (strlen($comment) < 10)       $errors[] = 'Comment must be at least 10 characters.';

    if (!$errors) {
        $db->prepare(
            "INSERT INTO reviews (reviewer_id, seller_id, order_id, rating, comment)
             VALUES (?, ?, ?, ?, ?)"
        )->execute([$user['id'], $order['seller_id'], $order_id, $rating, $comment]);

        // Notify seller
        notify((int)$order['seller_id'], 'sale',
            '⭐ New Review Received',
            $user['full_name'].' left you a '.$rating.'-star review on "'.$order['listing_title'].'".',
            SITE_URL.'/pages/seller.php?id='.$order['seller_id']
        );

        flashSet('success', 'Review submitted! Thank you.');
        redirect(SITE_URL.'/pages/orders.php');
    }
}

include __DIR__.'/../includes/header.php';
?>
<div class="section" style="max-width:560px;">
  <h1 style="font-size:2rem;margin-bottom:.3rem;">Leave a Review</h1>
  <p class="text-muted mb-3">Share your experience to help other buyers on Hive.</p>

  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div>
  <?php endforeach; ?>

  <!-- Order summary -->
  <div class="card mb-3">
    <div class="card-body">
      <div style="font-size:.85rem;color:var(--stone);margin-bottom:.3rem;">Reviewing purchase from</div>
      <strong style="font-size:1.1rem;"><?= e($order['seller_name']) ?></strong>
      <div style="color:var(--ash);font-size:.9rem;margin-top:.3rem;"><?= e($order['listing_title']) ?></div>
      <div style="color:var(--success);font-weight:700;margin-top:.3rem;"><?= formatZAR($order['amount']) ?></div>
    </div>
  </div>

  <form method="POST" class="card">
    <div class="card-body">
      <input type="hidden" name="order_id" value="<?= $order_id ?>">

      <!-- Star rating -->
      <div class="form-group">
        <label>Your Rating</label>
        <div class="star-picker" id="star-picker">
          <?php for ($i = 1; $i <= 5; $i++): ?>
          <span class="star" data-value="<?= $i ?>" style="font-size:2.2rem;cursor:pointer;color:#ddd;transition:color .15s;">★</span>
          <?php endfor; ?>
        </div>
        <input type="hidden" name="rating" id="rating-input" value="<?= e($_POST['rating'] ?? '') ?>">
        <div id="rating-label" style="font-size:.85rem;color:var(--stone);margin-top:.4rem;"></div>
      </div>

      <div class="form-group">
        <label>Your Comment</label>
        <textarea class="form-control" name="comment" rows="4"
                  placeholder="How was the item? Was the seller responsive? Would you buy from them again?"
                  required><?= e($_POST['comment'] ?? '') ?></textarea>
      </div>

      <button class="btn btn-primary btn-full" type="submit">
        <i class="fas fa-star"></i> Submit Review
      </button>
    </div>
  </form>
</div>

<script>
(function () {
  var stars  = document.querySelectorAll('.star');
  var input  = document.getElementById('rating-input');
  var label  = document.getElementById('rating-label');
  var labels = ['','Terrible','Poor','Okay','Good','Excellent!'];
  var current = parseInt(input.value) || 0;

  function paint(val) {
    stars.forEach(function (s, i) {
      s.style.color = i < val ? '#F5A623' : '#ddd';
    });
    label.textContent = labels[val] || '';
  }

  paint(current);

  stars.forEach(function (star) {
    star.addEventListener('mouseenter', function () { paint(parseInt(star.dataset.value)); });
    star.addEventListener('mouseleave', function () { paint(current); });
    star.addEventListener('click', function () {
      current = parseInt(star.dataset.value);
      input.value = current;
      paint(current);
    });
  });
})();
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
