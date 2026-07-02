<?php
// © DataHive Technologies (PTY) LTD – Contact / Reach Out
require_once __DIR__.'/../includes/config.php';
$pageTitle = 'Contact Us';
$db = getDB();
$errors  = [];
$success = false;
$prefill = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']    ?? '');
    $email   = trim($_POST['email']   ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$name)    $errors[] = 'Your name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email address required.';
    if (!$message) $errors[] = 'Message cannot be empty.';
    if (strlen($message) < 10) $errors[] = 'Message is too short (min 10 characters).';

    if (!$errors) {
        $stmt = $db->prepare(
            "INSERT INTO contact_requests (name,email,subject,message) VALUES (?,?,?,?)"
        );
        $stmt->execute([$name, $email, $subject ?: 'General Enquiry', $message]);
        $success = true;
    }
}

include __DIR__.'/../includes/header.php';
?>
<div class="section" style="max-width:1000px;">
  <h1 style="font-size:2rem;margin-bottom:.3rem;">Contact Us</h1>
  <p class="text-muted mb-3">A product of <strong>DataHive Technologies (PTY) LTD</strong> — we're here to help.</p>

  <?php if ($success): ?>
    <div class="alert alert-success" data-auto-dismiss>
      <i class="fas fa-check-circle"></i>
      <div>
        <strong>Message sent!</strong> Our support team will respond within 24 hours. Reference: HIVE-<?= rand(100000,999999) ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="contact-grid">
    <!-- Info side -->
    <div>
      <div class="contact-info-item">
        <div class="contact-info-icon"><i class="fas fa-map-marker-alt"></i></div>
        <div>
          <strong>Head Office</strong>
          <p class="text-muted" style="font-size:.9rem;margin-top:.2rem;">DataHive Technologies (PTY) LTD<br>Thohoyandou, Limpopo, South Africa</p>
        </div>
      </div>
      <div class="contact-info-item">
        <div class="contact-info-icon"><i class="fas fa-envelope"></i></div>
        <div>
          <strong>Email Support</strong>
          <p class="text-muted" style="font-size:.9rem;margin-top:.2rem;">support@hive.co.za<br>admin@hive.co.za</p>
        </div>
      </div>
      <div class="contact-info-item">
        <div class="contact-info-icon"><i class="fab fa-whatsapp"></i></div>
        <div>
          <strong>WhatsApp Helpline</strong>
          <p class="text-muted" style="font-size:.9rem;margin-top:.2rem;">+27 60 000 0000<br>Mon–Fri, 8am–6pm SAST</p>
        </div>
      </div>
      <div class="contact-info-item">
        <div class="contact-info-icon"><i class="fas fa-shield-alt"></i></div>
        <div>
          <strong>Dispute Resolution</strong>
          <p class="text-muted" style="font-size:.9rem;margin-top:.2rem;">disputes@hive.co.za<br>Escrow & safety issues</p>
        </div>
      </div>

      <div style="background:var(--amber-pale);border-radius:10px;padding:1.2rem;margin-top:1rem;">
        <strong style="font-family:'Syne',sans-serif;font-size:.95rem;">⬡ Our Promise</strong>
        <p style="font-size:.85rem;margin-top:.5rem;color:var(--ash);">
          DataHive Technologies (PTY) LTD is committed to keeping South African trades safe, fast, and fair. Every message is read by a human within 24 hours.
        </p>
      </div>
    </div>

    <!-- Form side -->
    <div class="card">
      <div class="card-body">
        <h3 style="margin-bottom:1.2rem;">Send Us a Message</h3>

        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="POST">
          <div class="form-row">
            <div class="form-group">
              <label>Your Name <span style="color:var(--danger);">*</span></label>
              <input class="form-control" name="name" type="text" placeholder="Thabo Nkosi"
                     value="<?= e($_POST['name'] ?? $prefill['full_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
              <label>Email Address <span style="color:var(--danger);">*</span></label>
              <input class="form-control" name="email" type="email" placeholder="you@email.co.za"
                     value="<?= e($_POST['email'] ?? $prefill['email'] ?? '') ?>" required>
            </div>
          </div>
          <div class="form-group">
            <label>Subject</label>
            <select class="form-control" name="subject">
              <option value="">General Enquiry</option>
              <option value="Escrow / Payment Issue"   <?= (($_POST['subject'] ?? '') === 'Escrow / Payment Issue')   ? 'selected':'' ?>>Escrow / Payment Issue</option>
              <option value="Report a Seller"          <?= (($_POST['subject'] ?? '') === 'Report a Seller')          ? 'selected':'' ?>>Report a Seller</option>
              <option value="Account Problem"          <?= (($_POST['subject'] ?? '') === 'Account Problem')          ? 'selected':'' ?>>Account Problem</option>
              <option value="Partnership / Business"   <?= (($_POST['subject'] ?? '') === 'Partnership / Business')   ? 'selected':'' ?>>Partnership / Business</option>
              <option value="Technical Support"        <?= (($_POST['subject'] ?? '') === 'Technical Support')        ? 'selected':'' ?>>Technical Support</option>
            </select>
          </div>
          <div class="form-group">
            <label>Message <span style="color:var(--danger);">*</span></label>
            <textarea class="form-control" id="contact_message" name="message" rows="5"
                      placeholder="Tell us how we can help you…" required><?= e($_POST['message'] ?? '') ?></textarea>
            <small class="text-muted"><span id="char-count">0</span> characters</small>
          </div>
          <button class="btn btn-primary btn-full" type="submit">
            <i class="fas fa-paper-plane"></i> Send Message
          </button>
          <p class="text-center text-muted mt-2" style="font-size:.78rem;">
            &copy; <?= date('Y') ?> DataHive Technologies (PTY) LTD. Your message is securely received.
          </p>
        </form>
      </div>
    </div>
  </div><!-- /contact-grid -->
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
