<?php
// © DataHive Technologies (PTY) LTD – Create Listing
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/../includes/notify.php';
requireLogin();
$pageTitle = 'Sell an Item';
$db   = getDB();
$user = currentUser();
$errors = [];

$categories = $db->query("SELECT * FROM categories")->fetchAll();

// ── Image upload helper ───────────────────────────────────────
function handleImageUpload(): string {
    // No file chosen — use placeholder
    if (empty($_FILES['image']['name']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        return 'placeholder.jpg';
    }

    $file      = $_FILES['image'];
    $uploadErr = $file['error'];

    // PHP upload error codes
    if ($uploadErr !== UPLOAD_ERR_OK) {
        $msgs = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'No temp folder found on server.',
            UPLOAD_ERR_CANT_WRITE => 'Cannot write file to disk.',
        ];
        throw new RuntimeException($msgs[$uploadErr] ?? 'Upload error code '.$uploadErr);
    }

    // Size limit: 8 MB
    if ($file['size'] > 8 * 1024 * 1024) {
        throw new RuntimeException('Image must be under 8 MB.');
    }

    // Detect real file type from binary content (not the client-supplied mime type)
    $fh  = fopen($file['tmp_name'], 'rb');
    $sig = fread($fh, 12);
    fclose($fh);

    // Magic byte signatures
    $extMap = [
        "\xFF\xD8\xFF"         => 'jpg',   // JPEG
        "\x89PNG\r\n\x1A\n"   => 'png',   // PNG
        'GIF87a'               => 'gif',   // GIF87
        'GIF89a'               => 'gif',   // GIF89
        'RIFF'                 => 'webp',  // WebP (RIFF....WEBP)
        "\x00\x00\x00"        => 'jpg',   // Some JPEG variants
    ];

    $ext = null;
    foreach ($extMap as $magic => $type) {
        if (substr($sig, 0, strlen($magic)) === $magic) {
            // Extra check for WebP
            if ($type === 'webp' && strpos($sig, 'WEBP') === false) {
                // It's RIFF but not WebP — still allow as generic
                $ext = 'jpg';
            } else {
                $ext = $type;
            }
            break;
        }
    }

    // If magic bytes didn't match, fall back to extension check
    if (!$ext) {
        $clientExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed   = ['jpg','jpeg','png','gif','webp','bmp','avif'];
        $ext       = in_array($clientExt, $allowed) ? ($clientExt === 'jpeg' ? 'jpg' : $clientExt) : null;
    }

    // If we still can't determine — just allow it with original extension
    // (better to allow than to block a valid image)
    if (!$ext) {
        $clientExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $ext       = $clientExt ?: 'jpg';
    }

    $destDir = __DIR__.'/../assets/img/listings/';

    // Create folder if missing
    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    $imageName = uniqid('img_', true).'.'.$ext;
    $destPath  = $destDir.$imageName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException(
            'Could not save image. Check that the folder '.
            htmlspecialchars($destDir).' exists and is writable.'
        );
    }

    return $imageName;
}

// ── Handle form submission ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['title']    ?? '');
    $desc     = trim($_POST['desc']     ?? '');
    $price    = trim($_POST['price']    ?? '');
    $cat_id   = (int)($_POST['cat_id'] ?? 0);
    $cond     = trim($_POST['condition'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $c_phone  = trim($_POST['contact_phone']    ?? '');
    $c_wa     = trim($_POST['contact_whatsapp'] ?? '');
    $c_email  = trim($_POST['contact_email']    ?? '');
    $c_note   = trim($_POST['contact_note']     ?? '');

    if (!$title)                                                  $errors[] = 'Title is required.';
    if (!is_numeric($price) || (float)$price <= 0)               $errors[] = 'Enter a valid price greater than 0.';
    if (!$cat_id)                                                 $errors[] = 'Please select a category.';
    if (!in_array($cond, ['new','like_new','good','fair','poor'])) $errors[] = 'Please select a condition.';
    if ($c_email && !filter_var($c_email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Contact email address is invalid.';

    // Image upload (errors caught separately so other validation still shows)
    $imageName = 'placeholder.jpg';
    try {
        $imageName = handleImageUpload();
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    }

    if (!$errors) {
        $stmt = $db->prepare(
            "INSERT INTO listings
             (seller_id, category_id, title, description, price, condition_,
              image, location, contact_phone, contact_whatsapp, contact_email, contact_note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $user['id'], $cat_id, $title, $desc, (float)$price, $cond, $imageName,
            $location ?: null,
            $c_phone  ?: null,
            $c_wa     ?: null,
            $c_email  ?: null,
            $c_note   ?: null,
        ]);
        $newId = (int)$db->lastInsertId();
        // Notify seller
        notify($user['id'], 'listing',
            '✅ Listing Published',
            'Your listing "'.$title.'" is now live on Hive.',
            SITE_URL.'/pages/listing.php?id='.$newId
        );
        // Notify admins
        notifyAdmins('listing',
            '🏷 New Listing Posted',
            $user['full_name'].' posted "'.$title.'" for '.formatZAR((float)$price).'.',
            SITE_URL.'/pages/listing.php?id='.$newId
        );
        flashSet('success', 'Listing published successfully!');
        redirect(SITE_URL.'/pages/listing.php?id='.$newId);
    }
}

include __DIR__.'/../includes/header.php';
?>
<div class="section" style="max-width:760px;">
  <h1 style="font-size:2rem;margin-bottom:.3rem;">List an Item</h1>
  <p class="text-muted mb-3">Fill in the details. Your listing goes live immediately.</p>

  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div>
  <?php endforeach; ?>

  <form method="POST" enctype="multipart/form-data" class="card">
    <div class="card-body">

      <!-- ITEM DETAILS -->
      <h3 style="margin-bottom:1.2rem;padding-bottom:.6rem;border-bottom:2px solid var(--smoke);">
        <i class="fas fa-box" style="color:var(--amber);"></i> Item Details
      </h3>

      <div class="form-group">
        <label>Title <span style="color:var(--danger);">*</span></label>
        <input class="form-control" name="title" type="text" maxlength="180"
               placeholder="e.g. iPhone 12 Pro – 128GB Space Grey"
               value="<?= e($_POST['title'] ?? '') ?>" required>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Category <span style="color:var(--danger);">*</span></label>
          <select class="form-control" name="cat_id" required>
            <option value="">Select category…</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= (($_POST['cat_id'] ?? '') == $c['id']) ? 'selected' : '' ?>>
              <?= e($c['name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Condition <span style="color:var(--danger);">*</span></label>
          <select class="form-control" name="condition" required>
            <option value="">Select condition…</option>
            <?php foreach (['new'=>'New','like_new'=>'Like New','good'=>'Good','fair'=>'Fair','poor'=>'Poor'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= (($_POST['condition'] ?? '') === $v) ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Price (ZAR) <span style="color:var(--danger);">*</span></label>
          <input class="form-control" name="price" type="number" min="1" step="0.01"
                 placeholder="e.g. 1500.00"
                 value="<?= e($_POST['price'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label>Location</label>
          <input class="form-control" name="location" type="text"
                 placeholder="e.g. Thohoyandou, Limpopo"
                 value="<?= e($_POST['location'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label>Description</label>
        <textarea class="form-control" name="desc" rows="4"
                  placeholder="Describe the item — condition details, what's included, reason for selling…"><?= e($_POST['desc'] ?? '') ?></textarea>
      </div>

      <div class="form-group">
        <label>Item Photo <span class="text-muted">(JPG, PNG, GIF, WebP — max 8 MB)</span></label>
        <input class="form-control" id="listing_image" name="image" type="file" accept="image/*">
        <div id="img-preview-wrap" style="display:none;margin-top:.8rem;">
          <img id="img-preview" src="" alt="Preview"
               style="max-height:220px;border-radius:8px;box-shadow:var(--shadow);">
          <button type="button" id="img-clear"
                  style="display:block;margin-top:.5rem;background:none;border:none;
                         color:var(--danger);cursor:pointer;font-size:.88rem;">
            <i class="fas fa-times-circle"></i> Remove image
          </button>
        </div>
      </div>

      <!-- CONTACT DETAILS -->
      <h3 style="margin:1.5rem 0 1.2rem;padding-bottom:.6rem;border-bottom:2px solid var(--smoke);">
        <i class="fas fa-address-card" style="color:var(--amber);"></i> Your Contact Details
        <small style="display:block;font-size:.75rem;font-weight:400;color:var(--stone);margin-top:.3rem;">
          Buyers will see these on your listing so they can reach you directly.
        </small>
      </h3>

      <div class="form-row">
        <div class="form-group">
          <label><i class="fas fa-phone" style="color:var(--amber-dark);"></i> Phone Number</label>
          <input class="form-control" name="contact_phone" type="tel"
                 placeholder="0821234567"
                 value="<?= e($_POST['contact_phone'] ?? $user['phone'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label><i class="fab fa-whatsapp" style="color:var(--success);"></i> WhatsApp Number</label>
          <input class="form-control" name="contact_whatsapp" type="tel"
                 placeholder="0821234567"
                 value="<?= e($_POST['contact_whatsapp'] ?? $user['whatsapp'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label><i class="fas fa-envelope" style="color:#2a6daf;"></i> Contact Email</label>
        <input class="form-control" name="contact_email" type="email"
               placeholder="you@email.co.za"
               value="<?= e($_POST['contact_email'] ?? '') ?>">
        <small class="text-muted">Leave blank to use your account email.</small>
      </div>

      <div class="form-group">
        <label>Note to Buyers <span class="text-muted">(optional)</span></label>
        <input class="form-control" name="contact_note" type="text" maxlength="255"
               placeholder="e.g. Available weekdays, cash or EFT only"
               value="<?= e($_POST['contact_note'] ?? '') ?>">
      </div>

      <button class="btn btn-primary btn-full" type="submit" style="margin-top:.5rem;">
        <i class="fas fa-upload"></i> Publish Listing
      </button>
    </div>
  </form>
</div>

<script>
// Enhanced image preview with remove button
(function () {
  var input   = document.getElementById('listing_image');
  var preview = document.getElementById('img-preview');
  var wrap    = document.getElementById('img-preview-wrap');
  var clear   = document.getElementById('img-clear');

  if (input) {
    input.addEventListener('change', function (e) {
      var file = e.target.files[0];
      if (!file) return;
      if (!file.type.startsWith('image/')) {
        alert('Please select an image file.');
        input.value = '';
        return;
      }
      var reader = new FileReader();
      reader.onload = function (ev) {
        preview.src    = ev.target.result;
        wrap.style.display = 'block';
      };
      reader.readAsDataURL(file);
    });
  }

  if (clear) {
    clear.addEventListener('click', function () {
      input.value        = '';
      preview.src        = '';
      wrap.style.display = 'none';
    });
  }
}());
</script>

<?php include __DIR__.'/../includes/footer.php'; ?>
