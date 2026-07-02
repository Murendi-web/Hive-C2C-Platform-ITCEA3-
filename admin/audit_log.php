<?php
// © DataHive Technologies (PTY) LTD – Admin: Audit Log
require_once __DIR__.'/../includes/config.php';
requireAdmin();
$pageTitle = 'Audit Log';
$db = getDB();

$filterAction = trim($_GET['action'] ?? '');
$filterUser   = trim($_GET['user']   ?? '');
$where  = ['1=1'];
$params = [];
if ($filterAction) { $where[] = 'a.action LIKE ?'; $params[] = "%$filterAction%"; }
if ($filterUser)   { $where[] = '(u.full_name LIKE ? OR u.email LIKE ?)'; $params[] = "%$filterUser%"; $params[] = "%$filterUser%"; }

$logs = $db->prepare(
    "SELECT a.*, u.full_name, u.email
     FROM audit_log a
     LEFT JOIN users u ON a.user_id = u.id
     WHERE ".implode(' AND ', $where)."
     ORDER BY a.created_at DESC LIMIT 200"
);
$logs->execute($params);
$logs = $logs->fetchAll();

// Failed login attempts last 24h
$failedLogins = $db->query(
    "SELECT COUNT(*) FROM login_attempts WHERE attempted_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)"
)->fetchColumn();

// Most active IPs
$suspiciousIPs = $db->query(
    "SELECT ip_address, COUNT(*) AS attempts
     FROM login_attempts
     WHERE attempted_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
     GROUP BY ip_address ORDER BY attempts DESC LIMIT 5"
)->fetchAll();

$actionIcons = [
    'LOGIN_SUCCESS'          => ['fas fa-sign-in-alt',    'var(--success)'],
    'LOGIN_FAIL'             => ['fas fa-times-circle',   'var(--danger)'],
    'BRUTE_FORCE_BLOCKED'    => ['fas fa-ban',            'var(--danger)'],
    'CSRF_FAIL'              => ['fas fa-exclamation-triangle', 'var(--danger)'],
    'SESSION_HIJACK_ATTEMPT' => ['fas fa-user-secret',   'var(--danger)'],
    'WITHDRAWAL_REQUESTED'   => ['fas fa-money-bill',     'var(--amber-dark)'],
    'WITHDRAWAL_APPROVED'    => ['fas fa-check-circle',   'var(--success)'],
    'WITHDRAWAL_COMPLETED'   => ['fas fa-coins',          'var(--success)'],
    'WITHDRAWAL_REJECTED'    => ['fas fa-times',          'var(--danger)'],
    'ESCROW_RELEASED'        => ['fas fa-lock-open',      '#2a6daf'],
];

include __DIR__.'/../includes/header.php';
?>
<?= flashHtml() ?>
<div class="section">
  <h1 style="font-size:1.8rem;margin-bottom:.3rem;">
    <i class="fas fa-clipboard-list" style="color:var(--amber);"></i> Audit Log
  </h1>
  <p class="text-muted mb-3">DataHive Technologies (PTY) LTD — Security &amp; activity trail</p>

  <!-- Security summary -->
  <div class="dash-grid mb-3">
    <div class="stat-card" style="border-left:4px solid var(--danger);">
      <div class="stat-num" style="color:var(--danger);"><?= $failedLogins ?></div>
      <div class="stat-lbl"><i class="fas fa-times-circle" style="color:var(--danger);"></i> Failed Logins (24h)</div>
    </div>
    <div class="stat-card" style="border-left:4px solid var(--amber);">
      <div class="stat-num"><?= count($logs) ?></div>
      <div class="stat-lbl"><i class="fas fa-list"></i> Log Entries Shown</div>
    </div>
  </div>

  <!-- Suspicious IPs -->
  <?php if (!empty($suspiciousIPs)): ?>
  <div class="card mb-3">
    <div class="card-body">
      <h3 style="font-size:1rem;margin-bottom:.8rem;">
        <i class="fas fa-exclamation-triangle" style="color:var(--danger);"></i>
        Top Login Attempt IPs (Last 24h)
      </h3>
      <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
        <?php foreach ($suspiciousIPs as $ip): ?>
        <span style="background:#fde8e8;color:var(--danger);border-radius:6px;
                     padding:.35rem .8rem;font-size:.85rem;font-family:monospace;">
          <?= e($ip['ip_address']) ?> — <?= $ip['attempts'] ?> attempts
        </span>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Filters -->
  <form method="GET" style="display:flex;gap:.8rem;flex-wrap:wrap;margin-bottom:1.5rem;align-items:flex-end;">
    <div class="form-group" style="margin:0;flex:1;min-width:180px;">
      <label>Filter by Action</label>
      <input class="form-control" name="action" type="text"
             placeholder="e.g. LOGIN, WITHDRAWAL…" value="<?= e($filterAction) ?>">
    </div>
    <div class="form-group" style="margin:0;flex:1;min-width:180px;">
      <label>Filter by User</label>
      <input class="form-control" name="user" type="text"
             placeholder="Name or email…" value="<?= e($filterUser) ?>">
    </div>
    <button class="btn btn-dark" type="submit"><i class="fas fa-filter"></i> Filter</button>
    <?php if ($filterAction||$filterUser): ?>
    <a href="<?= SITE_URL ?>/admin/audit_log.php" class="btn btn-outline">Clear</a>
    <?php endif; ?>
  </form>

  <?php if (empty($logs)): ?>
    <div class="alert alert-info"><i class="fas fa-info-circle"></i> No audit log entries yet.</div>
  <?php else: ?>
  <div class="table-wrap card">
    <table>
      <thead>
        <tr><th>Time</th><th>Action</th><th>User</th><th>IP Address</th><th>Description</th></tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $log):
          $ai = $actionIcons[$log['action']] ?? ['fas fa-circle','var(--stone)'];
        ?>
        <tr>
          <td style="font-size:.82rem;color:var(--stone);white-space:nowrap;">
            <?= date('d M Y H:i:s', strtotime($log['created_at'])) ?>
          </td>
          <td>
            <span style="display:flex;align-items:center;gap:.5rem;font-size:.85rem;font-weight:700;">
              <i class="<?= $ai[0] ?>" style="color:<?= $ai[1] ?>;"></i>
              <?= e($log['action']) ?>
            </span>
          </td>
          <td style="font-size:.85rem;">
            <?php if ($log['full_name']): ?>
              <?= e($log['full_name']) ?><br>
              <span style="color:var(--stone);font-size:.78rem;"><?= e($log['email']) ?></span>
            <?php else: ?>
              <span style="color:var(--stone);">Guest</span>
            <?php endif; ?>
          </td>
          <td style="font-family:monospace;font-size:.83rem;"><?= e($log['ip_address'] ?? '—') ?></td>
          <td style="font-size:.85rem;color:var(--ash);"><?= e($log['description'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
