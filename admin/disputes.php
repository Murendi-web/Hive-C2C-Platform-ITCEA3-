<?php
// © DataHive Technologies (PTY) LTD – Admin: Manage Disputes
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
requireAdmin();
$pageTitle = 'Manage Disputes';
$db   = getDB();
$user = currentUser();

// Handle resolve action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $did        = (int)($_POST['dispute_id']  ?? 0);
    $action     = trim($_POST['action']       ?? '');
    $resolution = trim($_POST['resolution']   ?? '');

    $dStmt = $db->prepare("SELECT * FROM disputes WHERE id = ?");
    $dStmt->execute([$did]);
    $dispute = $dStmt->fetch();

    if ($dispute && $resolution) {
        if ($action === 'refund_buyer') {
            // Refund escrow to buyer — add back to their wallet
            $db->prepare(
                "UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?"
            )->execute([$dispute['amount'] ?? 0, $dispute['buyer_id']]);

            // Get order amount
            $oAmt = $db->prepare("SELECT amount FROM orders WHERE id = ?");
            $oAmt->execute([$dispute['order_id']]);
            $amount = (float)$oAmt->fetchColumn();

            $db->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?")
               ->execute([$amount, $dispute['buyer_id']]);
            $db->prepare("UPDATE orders SET escrow_status='refunded', order_status='cancelled' WHERE id = ?")
               ->execute([$dispute['order_id']]);

            $db->prepare(
                "UPDATE disputes SET status='resolved_buyer', resolution=?, admin_id=?, resolved_at=NOW() WHERE id=?"
            )->execute([$resolution, $user['id'], $did]);

            notify($dispute['buyer_id'], 'dispute',
                '✅ Dispute Resolved — Refund Issued',
                'Admin reviewed your dispute and issued a refund. Funds added to your wallet.',
                SITE_URL.'/pages/wallet.php'
            );
            notify($dispute['seller_id'], 'dispute',
                '⚠️ Dispute Resolved in Buyer\'s Favour',
                'After review, the dispute on order #'.$dispute['order_id'].' was resolved in the buyer\'s favour.',
                SITE_URL.'/pages/orders.php'
            );
            flashSet('success', 'Dispute resolved — buyer refunded.');

        } elseif ($action === 'release_seller') {
            // Release escrow to seller
            $oAmt = $db->prepare("SELECT amount, seller_id FROM orders WHERE id = ?");
            $oAmt->execute([$dispute['order_id']]);
            $ord = $oAmt->fetch();

            $db->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?")
               ->execute([$ord['amount'], $ord['seller_id']]);
            $db->prepare("UPDATE orders SET escrow_status='released', order_status='delivered' WHERE id = ?")
               ->execute([$dispute['order_id']]);

            $db->prepare(
                "UPDATE disputes SET status='resolved_seller', resolution=?, admin_id=?, resolved_at=NOW() WHERE id=?"
            )->execute([$resolution, $user['id'], $did]);

            notify($dispute['seller_id'], 'dispute',
                '✅ Dispute Resolved — Funds Released',
                'Admin reviewed the dispute and released funds to your wallet.',
                SITE_URL.'/pages/wallet.php'
            );
            notify($dispute['buyer_id'], 'dispute',
                'ℹ️ Dispute Resolved in Seller\'s Favour',
                'After review, the dispute on order #'.$dispute['order_id'].' was resolved in the seller\'s favour.',
                SITE_URL.'/pages/orders.php'
            );
            flashSet('success', 'Dispute resolved — seller paid.');

        } elseif ($action === 'close') {
            $db->prepare(
                "UPDATE disputes SET status='closed', resolution=?, admin_id=?, resolved_at=NOW() WHERE id=?"
            )->execute([$resolution, $user['id'], $did]);
            flashSet('success', 'Dispute closed.');
        }

        // Add admin message to dispute thread
        if ($resolution) {
            $db->prepare(
                "INSERT INTO dispute_messages (dispute_id, sender_id, message) VALUES (?,?,?)"
            )->execute([$did, $user['id'], 'Admin resolution: '.$resolution]);
        }
    }
    redirect(SITE_URL.'/admin/disputes.php');
}

$openDisputes = $db->query(
    "SELECT d.*, o.amount,
            l.title AS listing_title,
            buyer.full_name  AS buyer_name,  buyer.email  AS buyer_email,
            seller.full_name AS seller_name, seller.email AS seller_email
     FROM disputes d
     JOIN orders o   ON d.order_id  = o.id
     JOIN listings l ON o.listing_id = l.id
     JOIN users buyer   ON d.buyer_id  = buyer.id
     JOIN users seller  ON d.seller_id = seller.id
     WHERE d.status IN ('open','under_review')
     ORDER BY d.opened_at ASC"
)->fetchAll();

$resolvedDisputes = $db->query(
    "SELECT d.*, o.amount, l.title AS listing_title,
            buyer.full_name AS buyer_name, seller.full_name AS seller_name
     FROM disputes d
     JOIN orders o ON d.order_id = o.id
     JOIN listings l ON o.listing_id = l.id
     JOIN users buyer  ON d.buyer_id  = buyer.id
     JOIN users seller ON d.seller_id = seller.id
     WHERE d.status NOT IN ('open','under_review')
     ORDER BY d.resolved_at DESC LIMIT 20"
)->fetchAll();

include __DIR__.'/../includes/header.php';
?>
<?= flashHtml() ?>
<div class="section">
  <h1 style="font-size:1.8rem;margin-bottom:.3rem;">
    <i class="fas fa-gavel" style="color:var(--amber);"></i> Manage Disputes
  </h1>
  <p class="text-muted mb-3">DataHive Technologies (PTY) LTD — Buyer Protection &amp; Escrow Decisions</p>

  <div class="dash-grid mb-3">
    <div class="stat-card" style="border-left:4px solid var(--danger);">
      <div class="stat-num" style="color:var(--danger);"><?= count($openDisputes) ?></div>
      <div class="stat-lbl">Open Disputes</div>
    </div>
    <div class="stat-card" style="border-left:4px solid var(--success);">
      <div class="stat-num" style="color:var(--success);"><?= count($resolvedDisputes) ?></div>
      <div class="stat-lbl">Resolved (recent)</div>
    </div>
  </div>

  <!-- Open disputes -->
  <h2 style="font-size:1.1rem;margin-bottom:1rem;">
    Open Disputes
    <?php if (count($openDisputes)): ?>
    <span style="background:var(--danger);color:#fff;border-radius:999px;
                 font-size:.75rem;padding:.2rem .6rem;margin-left:.4rem;">
      <?= count($openDisputes) ?>
    </span>
    <?php endif; ?>
  </h2>

  <?php if (empty($openDisputes)): ?>
    <div class="alert alert-success mb-3">
      <i class="fas fa-check-circle"></i> No open disputes. Platform is running smoothly!
    </div>
  <?php else: ?>
    <?php foreach ($openDisputes as $d): ?>
    <div class="card mb-3">
      <div class="card-body">
        <!-- Dispute header -->
        <div style="display:flex;justify-content:space-between;align-items:flex-start;
                    flex-wrap:wrap;gap:.8rem;margin-bottom:1rem;">
          <div>
            <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.3rem;">
              <span style="background:#fde8e8;color:var(--danger);font-size:.78rem;
                           font-weight:700;padding:.2rem .6rem;border-radius:4px;">
                DISPUTE #<?= $d['id'] ?>
              </span>
              <span style="font-size:.82rem;color:var(--stone);">
                Opened <?= date('d M Y H:i', strtotime($d['opened_at'])) ?>
              </span>
            </div>
            <strong style="font-size:1rem;"><?= e($d['listing_title']) ?></strong>
            <div style="font-size:.85rem;color:var(--stone);margin-top:.2rem;">
              Order #<?= $d['order_id'] ?> &middot; <?= formatZAR($d['amount']) ?>
            </div>
          </div>
          <div style="text-align:right;font-size:.85rem;">
            <div><strong>Buyer:</strong> <?= e($d['buyer_name']) ?></div>
            <div style="color:var(--stone);"><?= e($d['buyer_email']) ?></div>
            <div style="margin-top:.3rem;"><strong>Seller:</strong> <?= e($d['seller_name']) ?></div>
            <div style="color:var(--stone);"><?= e($d['seller_email']) ?></div>
          </div>
        </div>

        <!-- Reason & description -->
        <div style="background:var(--smoke);border-radius:8px;padding:.9rem 1rem;margin-bottom:1rem;">
          <strong style="font-size:.88rem;color:var(--danger);">
            <i class="fas fa-flag"></i> <?= e($d['reason']) ?>
          </strong>
          <p style="font-size:.88rem;color:var(--ash);margin-top:.4rem;line-height:1.6;">
            <?= nl2br(e($d['description'])) ?>
          </p>
          <?php if ($d['evidence']): ?>
          <div style="margin-top:.6rem;">
            <strong style="font-size:.82rem;">Evidence:</strong><br>
            <img src="<?= SITE_URL ?>/assets/img/disputes/<?= e($d['evidence']) ?>"
                 style="max-height:150px;border-radius:6px;margin-top:.4rem;cursor:pointer;"
                 onclick="window.open(this.src)"
                 alt="Evidence">
          </div>
          <?php endif; ?>
        </div>

        <!-- Resolution form -->
        <form method="POST">
          <input type="hidden" name="dispute_id" value="<?= $d['id'] ?>">
          <div class="form-group">
            <label>Resolution Note (required)</label>
            <textarea class="form-control" name="resolution" rows="2"
                      placeholder="Explain your decision to both parties…" required></textarea>
          </div>
          <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
            <button name="action" value="refund_buyer"
                    class="btn btn-danger btn-sm"
                    onclick="return confirm('Refund buyer and cancel order?')">
              <i class="fas fa-undo"></i> Refund Buyer (<?= formatZAR($d['amount']) ?>)
            </button>
            <button name="action" value="release_seller"
                    class="btn btn-success btn-sm"
                    onclick="return confirm('Release funds to seller?')">
              <i class="fas fa-check"></i> Release to Seller
            </button>
            <button name="action" value="close"
                    class="btn btn-outline btn-sm"
                    onclick="return confirm('Close dispute without action?')">
              <i class="fas fa-times"></i> Close
            </button>
          </div>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- Resolved -->
  <h2 style="font-size:1.1rem;margin-bottom:1rem;margin-top:2rem;">Recently Resolved</h2>
  <?php if (empty($resolvedDisputes)): ?>
    <div class="alert alert-info"><i class="fas fa-info-circle"></i> No resolved disputes yet.</div>
  <?php else: ?>
  <div class="table-wrap card">
    <table>
      <thead><tr><th>#</th><th>Item</th><th>Buyer</th><th>Seller</th><th>Amount</th><th>Outcome</th><th>Resolved</th></tr></thead>
      <tbody>
        <?php foreach ($resolvedDisputes as $d):
          $oc = ['resolved_buyer'=>['#fde8e8','var(--danger)','Refunded Buyer'],
                 'resolved_seller'=>['#e6f7ef','var(--success)','Released to Seller'],
                 'closed'=>['#f5f5f5','var(--stone)','Closed']][$d['status']] ?? ['#f5f5f5','#4a4a4a',$d['status']];
        ?>
        <tr>
          <td><?= $d['id'] ?></td>
          <td style="font-size:.88rem;"><?= e(substr($d['listing_title'],0,35)) ?>…</td>
          <td style="font-size:.85rem;"><?= e($d['buyer_name']) ?></td>
          <td style="font-size:.85rem;"><?= e($d['seller_name']) ?></td>
          <td><?= formatZAR($d['amount']) ?></td>
          <td>
            <span style="font-size:.78rem;font-weight:700;padding:.2rem .5rem;border-radius:4px;
                         background:<?= $oc[0] ?>;color:<?= $oc[1] ?>;">
              <?= $oc[2] ?>
            </span>
          </td>
          <td style="font-size:.82rem;"><?= $d['resolved_at'] ? date('d M Y', strtotime($d['resolved_at'])) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
