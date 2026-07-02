<?php
// © DataHive Technologies (PTY) LTD – Seller Wallet & Withdrawals
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
requireLogin();
$pageTitle = 'My Wallet';
$db   = getDB();
$user = currentUser();

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount  = (float)($_POST['amount']         ?? 0);
    $bank    = trim($_POST['bank_name']          ?? '');
    $holder  = trim($_POST['account_holder']     ?? '');
    $accNum  = trim($_POST['account_number']     ?? '');
    $branch  = trim($_POST['branch_code']        ?? '');
    $accType = trim($_POST['account_type']       ?? 'cheque');

    // Fresh balance
    $fresh = $db->prepare('SELECT wallet_balance FROM users WHERE id = ?');
    $fresh->execute([$user['id']]);
    $balance = (float)$fresh->fetchColumn();

    // Validate
    if ($amount < 50)                                             $errors[] = 'Minimum withdrawal is R50.00.';
    if ($amount > $balance)                                       $errors[] = 'Amount exceeds your available balance of '.formatZAR($balance).'.';
    if (!$bank)                                                   $errors[] = 'Please select your bank.';
    if (!$holder)                                                 $errors[] = 'Account holder name is required.';
    if (!preg_match('/^\d{9,12}$/', $accNum))                    $errors[] = 'Account number must be 9–12 digits, numbers only.';
    if (!preg_match('/^\d{6}$/', $branch))                       $errors[] = 'Branch code must be exactly 6 digits.';
    if (!in_array($accType, ['cheque','savings','transmission'])) $errors[] = 'Invalid account type.';

    // Rate limit — max 2 per 24 hours
    $rateChk = $db->prepare(
        "SELECT COUNT(*) FROM withdrawals WHERE user_id = ? AND requested_at > ?"
    );
    $rateChk->execute([$user['id'], date('Y-m-d H:i:s', strtotime('-24 hours'))]);
    if ((int)$rateChk->fetchColumn() >= 2) {
        $errors[] = 'Maximum 2 withdrawal requests per 24 hours.';
    }

    if (!$errors) {
        // Lock amount from wallet
        $db->prepare(
            "UPDATE users SET wallet_balance = wallet_balance - ?,
                              wallet_locked  = wallet_locked  + ?
             WHERE id = ? AND wallet_balance >= ?"
        )->execute([$amount, $amount, $user['id'], $amount]);

        $stmt = $db->prepare(
            "INSERT INTO withdrawals
             (user_id, amount, bank_name, account_holder, account_number, branch_code, account_type, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')"
        );
        $stmt->execute([$user['id'], $amount, $bank, $holder, $accNum, $branch, $accType]);

        // Notify admins
        notifyAdmins('withdrawal',
            '💸 New Withdrawal Request',
            $user['full_name'].' requested '.formatZAR($amount).' to '.$bank.'.',
            SITE_URL.'/admin/withdrawals.php'
        );
        // Notify seller
        notify($user['id'], 'withdrawal',
            'Withdrawal Request Submitted',
            'Your request for '.formatZAR($amount).' is pending admin approval. Processing takes 1–2 business days.',
            SITE_URL.'/pages/wallet.php'
        );

        $success = 'Withdrawal request submitted! You will be notified once approved.';
        // Refresh user
        $userStmt = $db->prepare('SELECT * FROM users WHERE id = ?');
        $userStmt->execute([$user['id']]);
        $user = $userStmt->fetch();
    }
}

// Wallet data
$walletStmt = $db->prepare('SELECT wallet_balance, wallet_locked FROM users WHERE id = ?');
$walletStmt->execute([$user['id']]);
$wallet  = $walletStmt->fetch();
$balance = (float)$wallet['wallet_balance'];
$locked  = (float)($wallet['wallet_locked'] ?? 0);

$pendingEscrow = $db->prepare(
    "SELECT COALESCE(SUM(amount),0) FROM orders
     WHERE seller_id = ? AND order_status = 'delivered' AND escrow_status = 'held'"
);
$pendingEscrow->execute([$user['id']]);
$pendingAmount = (float)$pendingEscrow->fetchColumn();

$history = $db->prepare(
    "SELECT * FROM withdrawals WHERE user_id = ? ORDER BY requested_at DESC LIMIT 20"
);
$history->execute([$user['id']]);
$withdrawals = $history->fetchAll();

$earned = $db->prepare(
    "SELECT COALESCE(SUM(amount),0) FROM orders WHERE seller_id = ? AND escrow_status = 'released'"
);
$earned->execute([$user['id']]);
$totalEarned = (float)$earned->fetchColumn();

include __DIR__.'/../includes/header.php';
?>
<?= flashHtml() ?>
<div class="section" style="max-width:900px;">
  <h1 style="font-size:2rem;margin-bottom:.3rem;">
    <i class="fas fa-wallet" style="color:var(--amber);"></i> My Wallet
  </h1>
  <p class="text-muted mb-3">DataHive Technologies (PTY) LTD — Escrow &amp; Payouts</p>

  <!-- Balance cards -->
  <div class="dash-grid" style="margin-bottom:2rem;">
    <div class="stat-card" style="border-left:4px solid var(--success);">
      <div class="stat-num" style="color:var(--success);"><?= formatZAR($balance) ?></div>
      <div class="stat-lbl"><i class="fas fa-check-circle" style="color:var(--success);"></i> Available to Withdraw</div>
    </div>
    <div class="stat-card" style="border-left:4px solid var(--amber);">
      <div class="stat-num"><?= formatZAR($pendingAmount) ?></div>
      <div class="stat-lbl"><i class="fas fa-clock" style="color:var(--amber);"></i> Pending Escrow Release</div>
    </div>
    <div class="stat-card" style="border-left:4px solid #2a6daf;">
      <div class="stat-num" style="color:#2a6daf;"><?= formatZAR($locked) ?></div>
      <div class="stat-lbl"><i class="fas fa-lock" style="color:#2a6daf;"></i> Processing Withdrawal</div>
    </div>
    <div class="stat-card" style="border-left:4px solid var(--coal);">
      <div class="stat-num" style="font-size:1.3rem;"><?= formatZAR($totalEarned) ?></div>
      <div class="stat-lbl"><i class="fas fa-coins"></i> Total Earned</div>
    </div>
  </div>

  <div class="escrow-banner mb-3">
    <i class="fas fa-info-circle"></i>
    <div style="font-size:.87rem;">
      <strong>How payouts work:</strong> When a buyer confirms delivery, escrow is released to your wallet. Request a withdrawal and an admin will process it within 1–2 business days.
    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;align-items:start;">

    <!-- WITHDRAWAL FORM -->
    <div>
      <h2 style="font-size:1.2rem;margin-bottom:1rem;">Request Withdrawal</h2>

      <?php if ($success): ?>
        <div class="alert alert-success" data-auto-dismiss>
          <i class="fas fa-check-circle"></i> <?= e($success) ?>
        </div>
      <?php endif; ?>
      <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div>
      <?php endforeach; ?>

      <?php if ($balance < 50): ?>
        <div class="alert alert-info">
          <i class="fas fa-info-circle"></i> Your available balance is <strong><?= formatZAR($balance) ?></strong>. You need at least <strong>R50.00</strong> to withdraw.<?php if ($pendingAmount > 0): ?> You have <strong><?= formatZAR($pendingAmount) ?></strong> in pending escrow — it will appear once buyers confirm delivery.<?php endif; ?>
        </div>
      <?php endif; ?>

      <form method="POST" class="card">
        <div class="card-body">

          <div class="form-group">
            <label>Withdrawal Amount (ZAR)</label>
            <input class="form-control" name="amount" type="number"
                   min="50" step="0.01"
                   placeholder="Min R50.00"
                   value="<?= e($_POST['amount'] ?? '') ?>"
                   <?= $balance < 50 ? 'disabled' : '' ?> required>
            <small class="text-muted">Available: <strong style="color:var(--success);"><?= formatZAR($balance) ?></strong></small>
          </div>

          <hr style="border-color:var(--smoke);margin:1.2rem 0;">
          <p style="font-size:.9rem;font-weight:700;margin-bottom:1rem;color:var(--ash);">
            <i class="fas fa-university" style="color:var(--amber);"></i>
            South African Bank Account Details
          </p>

          <div class="form-group">
            <label>Bank Name</label>
            <select class="form-control" name="bank_name" required>
              <option value="">Select your bank…</option>
              <?php foreach (['ABSA','Capitec','FNB','Nedbank','Standard Bank',
                              'African Bank','Bidvest','Discovery Bank',
                              'Investec','Old Mutual','TymeBank','Other'] as $b): ?>
              <option value="<?= $b ?>" <?= (($_POST['bank_name'] ?? '') === $b) ? 'selected' : '' ?>><?= $b ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Account Holder Full Name</label>
            <input class="form-control" name="account_holder" type="text"
                   placeholder="Exactly as it appears on your bank account"
                   value="<?= e($_POST['account_holder'] ?? $user['full_name']) ?>" required>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Account Number</label>
              <input class="form-control" name="account_number" type="text"
                     inputmode="numeric" placeholder="e.g. 1234567890"
                     maxlength="12"
                     value="<?= e($_POST['account_number'] ?? '') ?>" required>
              <small class="text-muted">9–12 digits, no spaces</small>
            </div>
            <div class="form-group">
              <label>Branch Code</label>
              <input class="form-control" name="branch_code" type="text"
                     inputmode="numeric" placeholder="e.g. 632005"
                     maxlength="6"
                     value="<?= e($_POST['branch_code'] ?? '') ?>" required>
              <small class="text-muted">6 digits</small>
            </div>
          </div>

          <div class="form-group">
            <label>Account Type</label>
            <select class="form-control" name="account_type">
              <option value="cheque"       <?= (($_POST['account_type'] ?? 'cheque') === 'cheque')       ? 'selected' : '' ?>>Cheque / Current</option>
              <option value="savings"      <?= (($_POST['account_type'] ?? '') === 'savings')            ? 'selected' : '' ?>>Savings</option>
              <option value="transmission" <?= (($_POST['account_type'] ?? '') === 'transmission')       ? 'selected' : '' ?>>Transmission</option>
            </select>
          </div>

          <div style="background:var(--smoke);border-radius:8px;padding:.8rem 1rem;
                      font-size:.82rem;color:var(--ash);margin-bottom:1rem;">
            <i class="fas fa-shield-alt" style="color:var(--amber);"></i>
            <strong>Secure:</strong> Bank details are reviewed by DataHive Technologies (PTY) LTD staff only.
          </div>

          <button class="btn btn-primary btn-full" type="submit"
                  <?= $balance < 50 ? 'disabled style="opacity:.5;cursor:not-allowed;"' : '' ?>>
            <i class="fas fa-paper-plane"></i>
            <?= $balance < 50 ? 'Insufficient Balance' : 'Submit Withdrawal Request' ?>
          </button>
        </div>
      </form>
    </div>

    <!-- WITHDRAWAL HISTORY -->
    <div>
      <h2 style="font-size:1.2rem;margin-bottom:1rem;">Withdrawal History</h2>
      <?php if (empty($withdrawals)): ?>
        <div style="background:var(--white);border-radius:var(--radius);padding:2rem;
                    text-align:center;color:var(--stone);box-shadow:var(--shadow);">
          <i class="fas fa-history" style="font-size:2rem;display:block;margin-bottom:.8rem;"></i>
          No withdrawals yet.
        </div>
      <?php else: ?>
        <?php foreach ($withdrawals as $w):
          $sc = [
            'pending'    => ['#fff3d6','#d4891a'],
            'approved'   => ['#eaf3ff','#2a6daf'],
            'processing' => ['#eaf3ff','#2a6daf'],
            'completed'  => ['#e6f7ef','#1e6e41'],
            'rejected'   => ['#fde8e8','#d94040'],
          ][$w['status']] ?? ['#f5f5f5','#4a4a4a'];
        ?>
        <div style="background:var(--white);border-radius:var(--radius);padding:1rem 1.2rem;
                    margin-bottom:.8rem;box-shadow:var(--shadow);border-left:4px solid <?= $sc[1] ?>;">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-family:'Syne',sans-serif;font-size:1.05rem;"><?= formatZAR($w['amount']) ?></strong>
            <span style="font-size:.75rem;font-weight:700;padding:.2rem .6rem;border-radius:4px;
                         background:<?= $sc[0] ?>;color:<?= $sc[1] ?>;">
              <?= ucfirst($w['status']) ?>
            </span>
          </div>
          <div style="font-size:.85rem;color:var(--stone);margin-top:.4rem;">
            <?= e($w['bank_name']) ?> &middot; Acc ···<?= substr(e($w['account_number']), -4) ?> &middot; <?= date('d M Y', strtotime($w['requested_at'])) ?>
          </div>
          <?php if ($w['admin_note']): ?>
          <div style="font-size:.82rem;color:var(--ash);margin-top:.4rem;font-style:italic;">
            <i class="fas fa-comment-alt" style="color:var(--stone);"></i> <?= e($w['admin_note']) ?>
          </div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div><!-- /grid -->
</div>

<style>
@media(max-width:768px){
  .section > div[style*="grid-template-columns:1fr 1fr"] { grid-template-columns:1fr !important; }
}
</style>
<?php include __DIR__.'/../includes/footer.php'; ?>
