<?php
// © DataHive Technologies (PTY) LTD – Admin: Manage Withdrawals
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
require_once __DIR__.'/../includes/mailer.php';
require_once __DIR__.'/../includes/security.php';
requireAdmin();
validateSession();
$pageTitle = 'Manage Withdrawals';
$db = getDB();

// Handle approve / reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $wid    = (int)($_POST['withdrawal_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $note   = trim($_POST['admin_note'] ?? '');

    $wStmt = $db->prepare("SELECT * FROM withdrawals WHERE id = ?");
    $wStmt->execute([$wid]);
    $w = $wStmt->fetch();

    if ($w) {
        if ($action === 'approve') {
            $db->prepare(
                "UPDATE withdrawals SET status='approved', admin_note=?, processed_at=NOW() WHERE id=?"
            )->execute([$note, $wid]);
            // Get seller details for email
            $uEmail = $db->prepare('SELECT email, full_name FROM users WHERE id=?');
            $uEmail->execute([$w['user_id']]);
            $uInfo = $uEmail->fetch();
            if ($uInfo) sendWithdrawalEmail($uInfo['email'], $uInfo['full_name'],
                (float)$w['amount'], $w['bank_name'], substr($w['account_number'],-4), 'approved', $note);
            auditLog('WITHDRAWAL_APPROVED', 'W#'.$wid.' — R'.$w['amount'].' for user #'.$w['user_id']);
            flashSet('success', 'Withdrawal #'.$wid.' approved.');

        } elseif ($action === 'complete') {
            $db->prepare(
                "UPDATE withdrawals SET status='completed', admin_note=?, processed_at=NOW() WHERE id=?"
            )->execute([$note, $wid]);
            // Release locked funds (already deducted from balance at request time)
            $db->prepare(
                "UPDATE users SET wallet_locked = wallet_locked - ? WHERE id = ?"
            )->execute([$w['amount'], $w['user_id']]);
            $uEmail2 = $db->prepare('SELECT email, full_name FROM users WHERE id=?');
            $uEmail2->execute([$w['user_id']]);
            $uInfo2 = $uEmail2->fetch();
            if ($uInfo2) sendWithdrawalEmail($uInfo2['email'], $uInfo2['full_name'],
                (float)$w['amount'], $w['bank_name'], substr($w['account_number'],-4), 'completed', $note);
            auditLog('WITHDRAWAL_COMPLETED', 'W#'.$wid.' — R'.$w['amount'].' paid to user #'.$w['user_id']);
            flashSet('success', 'Withdrawal #'.$wid.' marked as completed.');

        } elseif ($action === 'reject') {
            // Refund locked amount back to wallet
            $db->prepare(
                "UPDATE users SET wallet_balance = wallet_balance + ?,
                                  wallet_locked  = wallet_locked  - ?
                 WHERE id = ?"
            )->execute([$w['amount'], $w['amount'], $w['user_id']]);
            $db->prepare(
                "UPDATE withdrawals SET status='rejected', admin_note=?, processed_at=NOW() WHERE id=?"
            )->execute([$note ?: 'Rejected by admin.', $wid]);
            $uEmail3 = $db->prepare('SELECT email, full_name FROM users WHERE id=?');
            $uEmail3->execute([$w['user_id']]);
            $uInfo3 = $uEmail3->fetch();
            if ($uInfo3) sendWithdrawalEmail($uInfo3['email'], $uInfo3['full_name'],
                (float)$w['amount'], $w['bank_name'], substr($w['account_number'],-4), 'rejected', $note);
            auditLog('WITHDRAWAL_REJECTED', 'W#'.$wid.' — R'.$w['amount'].' refunded to user #'.$w['user_id']);
            flashSet('success', 'Withdrawal #'.$wid.' rejected and funds returned.');
        }
    }
    redirect(SITE_URL.'/admin/withdrawals.php');
}

$pending   = $db->query("SELECT w.*, u.full_name, u.email FROM withdrawals w JOIN users u ON w.user_id=u.id WHERE w.status IN ('pending','approved') ORDER BY w.requested_at ASC")->fetchAll();
$completed = $db->query("SELECT w.*, u.full_name FROM withdrawals w JOIN users u ON w.user_id=u.id WHERE w.status IN ('completed','rejected') ORDER BY w.processed_at DESC LIMIT 30")->fetchAll();
$totalPending = $db->query("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status='pending'")->fetchColumn();

include __DIR__.'/../includes/header.php';
?>
<?= flashHtml() ?>
<div class="section">
  <h1 style="font-size:1.8rem;margin-bottom:.3rem;">Withdrawal Management</h1>
  <p class="text-muted mb-3">DataHive Technologies (PTY) LTD — Review and process seller payouts</p>

  <div class="dash-grid mb-3">
    <div class="stat-card">
      <div class="stat-num"><?= count($pending) ?></div>
      <div class="stat-lbl">Pending Requests</div>
    </div>
    <div class="stat-card">
      <div class="stat-num" style="font-size:1.3rem;"><?= formatZAR((float)$totalPending) ?></div>
      <div class="stat-lbl">Total Pending Value</div>
    </div>
  </div>

  <h2 style="font-size:1.1rem;margin-bottom:1rem;">
    Pending / Approved
    <?php if (count($pending)): ?>
      <span style="background:var(--danger);color:#fff;border-radius:999px;
                   font-size:.75rem;padding:.2rem .6rem;margin-left:.4rem;">
        <?= count($pending) ?>
      </span>
    <?php endif; ?>
  </h2>

  <?php if (empty($pending)): ?>
    <div class="alert alert-info mb-3"><i class="fas fa-check-circle"></i> No pending withdrawals.</div>
  <?php else: ?>
  <div class="table-wrap card mb-3">
    <table>
      <thead>
        <tr>
          <th>#</th><th>Seller</th><th>Amount</th><th>Bank</th>
          <th>Account</th><th>Requested</th><th>Status</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pending as $w): ?>
        <tr>
          <td><?= $w['id'] ?></td>
          <td>
            <strong><?= e($w['full_name']) ?></strong><br>
            <small style="color:var(--stone);"><?= e($w['email']) ?></small>
          </td>
          <td><strong><?= formatZAR($w['amount']) ?></strong></td>
          <td><?= e($w['bank_name']) ?></td>
          <td style="font-family:monospace;font-size:.88rem;">
            <?= e($w['account_holder']) ?><br>
            Acc: <?= e($w['account_number']) ?><br>
            Branch: <?= e($w['branch_code']) ?>
          </td>
          <td><?= date('d M Y H:i', strtotime($w['requested_at'])) ?></td>
          <td>
            <span style="font-size:.78rem;font-weight:700;padding:.2rem .5rem;border-radius:4px;
              background:<?= $w['status']==='approved'?'#eaf3ff':'#fff3d6' ?>;
              color:<?= $w['status']==='approved'?'#2a6daf':'#d4891a' ?>;">
              <?= ucfirst($w['status']) ?>
            </span>
          </td>
          <td>
            <form method="POST" style="display:flex;flex-direction:column;gap:.4rem;">
              <?= csrfField() ?>
              <input type="hidden" name="withdrawal_id" value="<?= $w['id'] ?>">
              <input class="form-control" name="admin_note" type="text"
                     placeholder="Optional note…"
                     style="font-size:.8rem;padding:.3rem .6rem;margin-bottom:.3rem;">
              <?php if ($w['status'] === 'pending'): ?>
              <button name="action" value="approve" class="btn btn-sm btn-success"
                      onclick="return confirm('Approve this withdrawal?')">
                <i class="fas fa-check"></i> Approve
              </button>
              <?php endif; ?>
              <?php if ($w['status'] === 'approved'): ?>
              <button name="action" value="complete" class="btn btn-sm btn-dark"
                      onclick="return confirm('Mark as paid/completed?')">
                <i class="fas fa-money-bill"></i> Mark Paid
              </button>
              <?php endif; ?>
              <button name="action" value="reject" class="btn btn-sm btn-danger"
                      onclick="return confirm('Reject and refund this withdrawal?')">
                <i class="fas fa-times"></i> Reject
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <!-- Completed history -->
  <h2 style="font-size:1.1rem;margin-bottom:1rem;margin-top:2rem;">Recent Completed / Rejected</h2>
  <?php if (empty($completed)): ?>
    <div class="alert alert-info"><i class="fas fa-info-circle"></i> No completed withdrawals yet.</div>
  <?php else: ?>
  <div class="table-wrap card">
    <table>
      <thead><tr><th>#</th><th>Seller</th><th>Amount</th><th>Bank</th><th>Status</th><th>Processed</th><th>Note</th></tr></thead>
      <tbody>
        <?php foreach ($completed as $w): ?>
        <tr>
          <td><?= $w['id'] ?></td>
          <td><?= e($w['full_name']) ?></td>
          <td><?= formatZAR($w['amount']) ?></td>
          <td><?= e($w['bank_name']) ?></td>
          <td>
            <span style="font-size:.78rem;font-weight:700;padding:.2rem .5rem;border-radius:4px;
              background:<?= $w['status']==='completed'?'#e6f7ef':'#fde8e8' ?>;
              color:<?= $w['status']==='completed'?'var(--success)':'var(--danger)' ?>;">
              <?= ucfirst($w['status']) ?>
            </span>
          </td>
          <td><?= $w['processed_at'] ? date('d M Y', strtotime($w['processed_at'])) : '—' ?></td>
          <td style="font-size:.85rem;color:var(--stone);"><?= e($w['admin_note'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
