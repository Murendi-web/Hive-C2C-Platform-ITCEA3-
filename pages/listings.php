<?php
// © DataHive Technologies (PTY) LTD – Browse Listings with Search & Filters
require_once __DIR__.'/../includes/config.php';
$pageTitle = 'Browse Listings';
$db = getDB();

$q       = trim($_GET['q']       ?? '');
$cat     = (int)($_GET['cat']    ?? 0);
$cond    = trim($_GET['cond']    ?? '');
$minP    = trim($_GET['min_price'] ?? '');
$maxP    = trim($_GET['max_price'] ?? '');
$loc     = trim($_GET['location']  ?? '');
$sort    = trim($_GET['sort']    ?? 'newest');

$where  = ["l.status = 'active'"];
$params = [];

if ($q)    { $where[] = "(l.title LIKE ? OR l.description LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($cat)  { $where[] = "l.category_id = ?"; $params[] = $cat; }
if ($cond) { $where[] = "l.condition_ = ?";  $params[] = $cond; }
if ($minP) { $where[] = "l.price >= ?";      $params[] = (float)$minP; }
if ($maxP) { $where[] = "l.price <= ?";      $params[] = (float)$maxP; }
if ($loc)  { $where[] = "l.location LIKE ?"; $params[] = "%$loc%"; }

$orderMap = [
    'newest'     => 'l.created_at DESC',
    'oldest'     => 'l.created_at ASC',
    'price_asc'  => 'l.price ASC',
    'price_desc' => 'l.price DESC',
];
$order = $orderMap[$sort] ?? 'l.created_at DESC';

$sql = "SELECT l.*, u.username, u.is_verified, c.name AS category
        FROM listings l
        JOIN users u      ON l.seller_id   = u.id
        JOIN categories c ON l.category_id = c.id
        WHERE ".implode(' AND ', $where)." ORDER BY $order";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$listings   = $stmt->fetchAll();
$categories = $db->query("SELECT * FROM categories")->fetchAll();

// Price range for slider hints
$priceRange = $db->query("SELECT MIN(price) AS mn, MAX(price) AS mx FROM listings WHERE status='active'")->fetch();

$hasFilters = $q || $cat || $cond || $minP || $maxP || $loc || $sort !== 'newest';

include __DIR__.'/../includes/header.php';
?>
<div style="background:var(--coal);padding:2rem;color:var(--white);">
  <div style="max-width:1200px;margin:0 auto;">
    <h1 style="font-size:1.6rem;margin-bottom:1rem;">
      <?= $q ? 'Results for "<span style="color:var(--amber);">'.e($q).'</span>"' : 'Browse Listings' ?>
    </h1>

    <!-- Main search bar -->
    <form method="GET" id="search-form">
      <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
        <div style="flex:1;min-width:240px;display:flex;background:var(--coal-mid);
                    border-radius:8px;overflow:hidden;border:1.5px solid #3a3a3a;">
          <input type="text" name="q" placeholder="Search listings, brands, items…"
                 value="<?= e($q) ?>"
                 style="flex:1;background:transparent;border:none;padding:.75rem 1rem;
                        color:var(--white);font-family:inherit;font-size:.95rem;outline:none;">
          <button type="submit"
                  style="background:var(--amber);border:none;padding:.75rem 1.2rem;
                         color:var(--coal);cursor:pointer;font-size:1rem;">
            <i class="fas fa-search"></i>
          </button>
        </div>

        <!-- Location filter -->
        <input type="text" name="location" placeholder=" Location"
               value="<?= e($loc) ?>"
               style="background:var(--coal-mid);border:1.5px solid #3a3a3a;border-radius:8px;
                      padding:.75rem 1rem;color:var(--white);font-family:inherit;
                      font-size:.9rem;outline:none;min-width:160px;">

        <!-- Sort -->
        <select name="sort"
                style="background:var(--coal-mid);border:1.5px solid #3a3a3a;border-radius:8px;
                       padding:.75rem 1rem;color:var(--white);font-family:inherit;
                       font-size:.9rem;outline:none;cursor:pointer;">
          <option value="newest"     <?= $sort==='newest'    ?'selected':'' ?>>Newest First</option>
          <option value="price_asc"  <?= $sort==='price_asc' ?'selected':'' ?>>Price: Low → High</option>
          <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High → Low</option>
          <option value="oldest"     <?= $sort==='oldest'    ?'selected':'' ?>>Oldest First</option>
        </select>
      </div>

      <!-- Advanced filters row -->
      <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:.8rem;align-items:center;">
        <!-- Category chips -->
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
          <a href="?<?= http_build_query(array_merge($_GET,['cat'=>0])) ?>"
             class="chip <?= !$cat?'active':'' ?>" style="font-size:.8rem;padding:.3rem .8rem;">All</a>
          <?php foreach ($categories as $c): ?>
          <a href="?<?= http_build_query(array_merge($_GET,['cat'=>$c['id']])) ?>"
             class="chip <?= $cat===$c['id']?'active':'' ?>"
             style="font-size:.8rem;padding:.3rem .8rem;"><?= e($c['name']) ?></a>
          <?php endforeach; ?>
        </div>

        <!-- Condition -->
        <select name="cond"
                style="background:var(--coal-mid);border:1.5px solid #3a3a3a;border-radius:8px;
                       padding:.5rem .8rem;color:var(--white);font-family:inherit;font-size:.85rem;outline:none;">
          <option value="">Any Condition</option>
          <?php foreach (['new'=>'New','like_new'=>'Like New','good'=>'Good','fair'=>'Fair','poor'=>'Poor'] as $v=>$l): ?>
          <option value="<?= $v ?>" <?= $cond===$v?'selected':'' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>

        <!-- Price range -->
        <div style="display:flex;align-items:center;gap:.4rem;">
          <input type="number" name="min_price" placeholder="Min R"
                 value="<?= e($minP) ?>" min="0"
                 style="background:var(--coal-mid);border:1.5px solid #3a3a3a;border-radius:8px;
                        padding:.5rem .7rem;color:var(--white);font-family:inherit;
                        font-size:.85rem;outline:none;width:90px;">
          <span style="color:#888;">—</span>
          <input type="number" name="max_price" placeholder="Max R"
                 value="<?= e($maxP) ?>" min="0"
                 style="background:var(--coal-mid);border:1.5px solid #3a3a3a;border-radius:8px;
                        padding:.5rem .7rem;color:var(--white);font-family:inherit;
                        font-size:.85rem;outline:none;width:90px;">
        </div>

        <button type="submit" class="btn btn-primary btn-sm">
          <i class="fas fa-filter"></i> Apply
        </button>
        <?php if ($hasFilters): ?>
        <a href="<?= SITE_URL ?>/pages/listings.php" class="btn btn-outline btn-sm"
           style="border-color:#666;color:#aaa;">
          <i class="fas fa-times"></i> Clear
        </a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="section">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;">
    <p style="color:var(--stone);font-size:.9rem;">
      <strong style="color:var(--coal);"><?= count($listings) ?></strong> listing<?= count($listings)!==1?'s':'' ?> found
      <?= $hasFilters ? '— <a href="'.SITE_URL.'/pages/listings.php" style="color:var(--amber);">clear filters</a>' : '' ?>
    </p>
  </div>

  <?php if (empty($listings)): ?>
    <div style="text-align:center;padding:4rem;color:var(--stone);">
      <i class="fas fa-search" style="font-size:3rem;display:block;margin-bottom:1rem;opacity:.4;"></i>
      <p style="font-size:1.1rem;">No listings found.</p>
      <p style="font-size:.9rem;margin-top:.5rem;">Try different keywords, remove some filters, or
        <a href="<?= SITE_URL ?>/pages/sell.php" style="color:var(--amber);">list your own item</a>.
      </p>
    </div>
  <?php else: ?>
  <div class="listings-grid">
    <?php foreach ($listings as $l): ?>
    <a href="<?= SITE_URL ?>/pages/listing.php?id=<?= $l['id'] ?>" class="listing-card">
      <img src="<?= SITE_URL ?>/assets/img/listings/<?= e($l['image']) ?>"
           alt="<?= e($l['title']) ?>" loading="lazy"
           onerror="this.src='<?= SITE_URL ?>/assets/img/placeholder.jpg'">
      <div class="listing-card-body">
        <div class="listing-price"><?= formatZAR($l['price']) ?></div>
        <div class="listing-title"><?= e($l['title']) ?></div>
        <div class="listing-meta">
          <i class="fas fa-tag"></i> <?= e($l['category']) ?>
          <?php if ($l['location']): ?>&nbsp;·&nbsp;<i class="fas fa-map-marker-alt"></i> <?= e($l['location']) ?><?php endif; ?>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-top:.5rem;">
          <span class="listing-badge badge-<?= e($l['condition_']) ?>"><?= ucfirst(str_replace('_',' ',$l['condition_'])) ?></span>
          <?php if ($l['is_verified']): ?>
          <span style="font-size:.75rem;color:var(--success);"><i class="fas fa-check-circle"></i> Verified</span>
          <?php endif; ?>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
