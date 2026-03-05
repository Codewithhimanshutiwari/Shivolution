<?php
// ═══════════════════════════════════════════════════
//  admin/products/manage.php  —  Products Manager
// ═══════════════════════════════════════════════════
require_once '../../config/db.php';
requireAdminLogin();

$pageTitle  = 'Products Manager';
$activeMenu = 'products';
$depth      = 2;

// ── HELPER: Smart Image URL ─────────────────────────
// image column mein 3 tarah ke values ho sakti hain:
//   1. "images/s-1.png"   → website root relative (SQL insert se)
//   2. "prod_abc123.jpg"  → admin ne upload kiya (uploads/products/ mein hai)
//   3. "https://..."      → external URL
function getProductImageUrl(string $img): string {
    if (!$img) return '';
    if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) return $img;
    if (str_starts_with($img, 'images/'))  return '../../' . $img;   // admin/ se 2 level upar
    return UPLOAD_URL . 'products/' . $img;                           // admin uploaded file
}

// ── DELETE ───────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id  = (int)$_GET['delete'];
    $row = $pdo->prepare("SELECT image FROM products WHERE id=?");
    $row->execute([$id]);
    $img = $row->fetchColumn();
    // Sirf uploaded files delete karo, 'images/' wale nahi
    if ($img && !str_starts_with($img, 'images/') && !str_starts_with($img, 'http')) {
        $path = UPLOAD_PATH . 'products/' . $img;
        if (file_exists($path)) unlink($path);
    }
    $pdo->prepare("DELETE FROM products WHERE id=?")->execute([$id]);
    setFlash('Product deleted.', 'success');
    header('Location: manage.php'); exit;
}

// ── TOGGLE ───────────────────────────────────────────
if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE products SET is_active=1-is_active WHERE id=?")->execute([(int)$_GET['toggle']]);
    header('Location: manage.php'); exit;
}

// ── ADD / EDIT ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']        ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $price    = floatval($_POST['price']   ?? 0);
    $category = trim($_POST['category']    ?? '');
    $features = trim($_POST['features']    ?? '');
    $section  = trim($_POST['section']     ?? '');
    $badge    = trim($_POST['badge']       ?? '');
    $editId   = (int)($_POST['edit_id']    ?? 0);
    $imgName  = $_POST['existing_image']   ?? '';

    if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
        $file    = $_FILES['image'];
        $allowed = ['image/jpeg','image/jpg','image/png','image/webp'];
        if (in_array($file['type'], $allowed) && $file['size'] <= 5 * 1024 * 1024) {
            $ext     = pathinfo($file['name'], PATHINFO_EXTENSION);
            $imgName = uniqid('prod_') . '.' . strtolower($ext);
            if (!is_dir(UPLOAD_PATH . 'products/')) mkdir(UPLOAD_PATH . 'products/', 0755, true);
            move_uploaded_file($file['tmp_name'], UPLOAD_PATH . 'products/' . $imgName);
        }
    }

    if ($editId) {
        $pdo->prepare("UPDATE products SET name=?,description=?,price=?,category=?,features=?,image=?,section=?,badge=? WHERE id=?")
            ->execute([$name, $desc, $price, $category, $features, $imgName, $section, $badge, $editId]);
        setFlash('Product updated!', 'success');
    } else {
        $pdo->prepare("INSERT INTO products (name,description,price,category,features,image,section,badge) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$name, $desc, $price, $category, $features, $imgName, $section, $badge]);
        setFlash('Product added!', 'success');
    }
    header('Location: manage.php'); exit;
}

$products = $pdo->query("SELECT * FROM products ORDER BY sort_order, created_at DESC")->fetchAll();

$editProduct = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM products WHERE id=?");
    $s->execute([(int)$_GET['edit']]);
    $editProduct = $s->fetch();
}

$cats = ['Solar Panels','Battery Storage','Solar Lighting','Water Pumps','Smart Kits','Inverters','Accessories'];

$sections = [
    'Solar Home Products','Solar Equipment','Solar Water Solutions',
    'Solar Security Systems','EV Vehicles Solutions','Solar Air Solutions',
    'Solar Power Kits','Solar Smart Kits','Solar Lights Solutions',
    'Solar Power Storages','Solar Power Kitchen Appliances','Solar Farming & Agriculture',
];

include '../_layout.php';
?>

<style>
.form-section-label {
    font-size: 10px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 1.5px; color: var(--text-muted);
    margin: 18px 0 10px; padding-bottom: 6px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; gap: 7px;
}
.curr-img-wrap {
    display: flex; align-items: center; gap: 10px;
    margin-top: 8px; padding: 8px 10px;
    background: var(--surface2); border: 1px solid var(--border);
    border-radius: 8px;
}
.curr-img-wrap img {
    height: 44px; width: 60px; object-fit: cover;
    border-radius: 6px; border: 1px solid var(--border);
}
.curr-img-wrap .img-err-fb {
    height: 44px; width: 60px; background: var(--surface);
    border: 1px solid var(--border); border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    color: var(--text-muted); font-size: 18px;
}
.curr-img-wrap span { font-size: 11.5px; color: var(--text-muted); }
.prod-table-wrap {
    overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 10px;
}
.prod-table-wrap::-webkit-scrollbar { height: 4px; }
.prod-table-wrap::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 4px; }
.adm-table { min-width: 700px; }
.img-thumb {
    width: 70px; height: 50px; object-fit: cover;
    border-radius: 7px; border: 1px solid var(--border); display: block;
}
.img-thumb-fb {
    width: 70px; height: 50px; background: var(--surface2);
    border-radius: 7px; border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    color: var(--text-muted); font-size: 20px;
}
.prod-card-list { display: none; }
.prod-card {
    background: var(--surface2); border: 1px solid var(--border);
    border-radius: 12px; padding: 12px;
    display: flex; gap: 12px; align-items: flex-start; margin-bottom: 10px;
}
.prod-card:last-child { margin-bottom: 0; }
.prod-card-thumb {
    width: 72px; height: 56px; object-fit: cover;
    border-radius: 8px; border: 1px solid var(--border); flex-shrink: 0;
}
.prod-card-no-img {
    width: 72px; height: 56px; background: var(--surface);
    border: 1px solid var(--border); border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; color: var(--text-muted); font-size: 20px;
}
.prod-card-info { flex: 1; min-width: 0; }
.prod-card-name {
    font-size: 13.5px; font-weight: 700; color: var(--text);
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-bottom: 4px;
}
.prod-card-meta { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; margin-bottom: 8px; }
.prod-card-price { font-size: 13px; font-weight: 700; color: var(--success); }
.prod-card-actions { display: flex; gap: 7px; flex-wrap: wrap; }
.count-pill {
    background: var(--surface2); border: 1px solid var(--border2);
    border-radius: 20px; padding: 3px 11px; font-size: 11.5px;
    color: var(--accent); display: inline-flex; align-items: center; gap: 5px;
}
.edit-banner {
    background: rgba(251,191,36,0.08); border: 1px solid rgba(251,191,36,0.25);
    border-radius: 10px; padding: 10px 14px; margin-bottom: 16px;
    display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
}
.edit-banner-text { font-size: 13px; color: #fbbf24; font-weight: 600; flex: 1; }
/* Image type badge */
.img-type-badge {
    display: inline-block; font-size: 9px; font-weight: 700;
    padding: 2px 6px; border-radius: 4px; text-transform: uppercase;
    letter-spacing: 0.5px; margin-left: 4px; vertical-align: middle;
}
.img-type-local    { background: rgba(99,179,237,0.15); color: #63b3ed; }
.img-type-uploaded { background: rgba(72,187,120,0.15); color: #48bb78; }
.img-type-url      { background: rgba(246,173,85,0.15);  color: #f6ad55; }
@media (max-width: 991.98px) {
    .prod-table-wrap { display: none; }
    .prod-card-list  { display: block; }
}
@media (max-width: 575.98px) {
    .prod-card-thumb, .prod-card-no-img { width: 60px; height: 48px; }
    .prod-card-name { font-size: 13px; }
}
</style>

<!-- PAGE HEADER -->
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <h2 style="font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;color:var(--text);margin:0;letter-spacing:0.5px">
        <i class="fas fa-box me-2" style="color:var(--accent2)"></i>Products Manager
    </h2>
    <span class="count-pill"><i class="fas fa-box"></i> <?= count($products) ?> products</span>
</div>

<!-- ADD / EDIT FORM -->
<div class="adm-card mb-3" id="productForm">

    <?php if ($editProduct): ?>
    <div class="edit-banner">
        <i class="fas fa-pen" style="color:#fbbf24"></i>
        <span class="edit-banner-text">Editing: <strong><?= htmlspecialchars($editProduct['name']) ?></strong></span>
        <a href="manage.php" class="btn-adm-ghost" style="font-size:12px"><i class="fas fa-times"></i> Cancel Edit</a>
    </div>
    <?php endif; ?>

    <div class="adm-card-title">
        <i class="fas <?= $editProduct ? 'fa-pen' : 'fa-plus-circle' ?>"></i>
        <?= $editProduct ? 'Edit Product' : 'Add New Product' ?>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <?php if ($editProduct): ?>
            <input type="hidden" name="edit_id" value="<?= $editProduct['id'] ?>">
            <input type="hidden" name="existing_image" value="<?= htmlspecialchars($editProduct['image'] ?? '') ?>">
        <?php endif; ?>

        <!-- Basic Info -->
        <div class="form-section-label"><i class="fas fa-tag"></i> Basic Info</div>
        <div class="row g-3">
            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label">Product Name <span style="color:var(--danger)">*</span></label>
                <input type="text" name="name" class="form-control" required
                       placeholder="e.g. Solar Panel 300W"
                       value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>">
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label">Category</label>
                <select name="category" class="form-select">
                    <?php foreach ($cats as $c): ?>
                    <option value="<?= $c ?>" <?= ($editProduct['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label">Price (₹)</label>
                <input type="number" name="price" class="form-control" step="0.01" min="0"
                       placeholder="0.00" value="<?= htmlspecialchars($editProduct['price'] ?? '') ?>">
            </div>
        </div>

        <!-- Section & Badge -->
        <div class="form-section-label" style="margin-top:20px"><i class="fas fa-layer-group"></i> Section & Badge</div>
        <div class="row g-3">
            <div class="col-12 col-sm-6">
                <label class="form-label">Website Section</label>
                <select name="section" class="form-select">
                    <option value="">-- Select Section --</option>
                    <?php foreach ($sections as $s): ?>
                    <option value="<?= $s ?>" <?= ($editProduct['section'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6">
                <label class="form-label">Badge Label <small style="color:var(--text-muted);font-weight:400">(popup mein dikhta hai)</small></label>
                <input type="text" name="badge" class="form-control"
                       placeholder="e.g. Grid Connected, Irrigation"
                       value="<?= htmlspecialchars($editProduct['badge'] ?? '') ?>">
            </div>
        </div>

        <!-- Image -->
        <div class="form-section-label" style="margin-top:20px"><i class="fas fa-image"></i> Product Image</div>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label">
                    <?= $editProduct ? 'Replace Image' : 'Upload Image' ?>
                    <small style="color:var(--text-muted);text-transform:none;font-weight:400">
                        (JPG/PNG/WEBP · max 5MB<?= $editProduct ? ' · optional' : '' ?>)
                    </small>
                </label>
                <input type="file" name="image" class="form-control" accept="image/*" <?= $editProduct ? '' : 'required' ?>>

                <?php if ($editProduct && !empty($editProduct['image'])): ?>
                <?php
                    $imgVal  = $editProduct['image'];
                    $imgUrl  = getProductImageUrl($imgVal);
                    $imgType = str_starts_with($imgVal,'http') ? 'url'
                             : (str_starts_with($imgVal,'images/') ? 'local' : 'uploaded');
                    $typeLbl = ['local'=>'Website Image','uploaded'=>'Uploaded','url'=>'External URL'];
                    $typeCls = ['local'=>'img-type-local','uploaded'=>'img-type-uploaded','url'=>'img-type-url'];
                ?>
                <div class="curr-img-wrap">
                    <img src="<?= htmlspecialchars($imgUrl) ?>"
                         alt="Current"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                    <div class="img-err-fb" style="display:none"><i class="fas fa-image"></i></div>
                    <span>
                        <i class="fas fa-check-circle" style="color:var(--success);margin-right:4px"></i>
                        Current image
                        <span class="img-type-badge <?= $typeCls[$imgType] ?>"><?= $typeLbl[$imgType] ?></span>
                        <br>
                        <span style="opacity:.6;font-size:10px"><?= htmlspecialchars($imgVal) ?></span>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Description & Features -->
        <div class="form-section-label" style="margin-top:20px"><i class="fas fa-align-left"></i> Details</div>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="4"
                          placeholder="Product ka description..."><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label">Features
                    <small style="color:var(--text-muted);text-transform:none;font-weight:400">(ek line = ek feature)</small>
                </label>
                <textarea name="features" class="form-control" rows="4"
                          placeholder="High efficiency&#10;5 year warranty&#10;Weather resistant"><?= htmlspecialchars($editProduct['features'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2 flex-wrap">
            <button type="submit" class="btn-adm-primary">
                <i class="fas fa-save"></i> <?= $editProduct ? 'Update Product' : 'Add Product' ?>
            </button>
            <?php if ($editProduct): ?>
            <a href="manage.php" class="btn-adm-ghost"><i class="fas fa-times"></i> Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- PRODUCTS LIST -->
<div class="adm-card">
    <div class="adm-card-title">
        <i class="fas fa-list"></i> All Products
        <span class="count-pill ms-auto" style="font-size:11px"><?= count($products) ?> total</span>
    </div>

    <?php if (empty($products)): ?>
    <div style="text-align:center;padding:40px 20px;color:var(--text-muted)">
        <i class="fas fa-box" style="font-size:40px;opacity:0.15;display:block;margin-bottom:12px"></i>
        Koi product nahi hai abhi tak.
    </div>
    <?php else: ?>

    <!-- TABLE VIEW (desktop ≥992px) -->
    <div class="prod-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th style="width:80px">Image</th>
                    <th>Name</th>
                    <th>Section</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p):
                $imgUrl = getProductImageUrl($p['image'] ?? '');
            ?>
            <tr>
                <td>
                    <?php if ($imgUrl): ?>
                        <img src="<?= htmlspecialchars($imgUrl) ?>"
                             class="img-thumb" loading="lazy"
                             onerror="this.outerHTML='<div class=\'img-thumb-fb\'><i class=\'fas fa-image\'></i></div>'">
                    <?php else: ?>
                        <div class="img-thumb-fb"><i class="fas fa-box"></i></div>
                    <?php endif; ?>
                </td>
                <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600">
                    <?= htmlspecialchars($p['name']) ?>
                </td>
                <td style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;color:var(--text-muted)">
                    <?= htmlspecialchars($p['section'] ?? '—') ?>
                </td>
                <td><span class="badge-cat"><?= htmlspecialchars($p['category']) ?></span></td>
                <td style="font-weight:600;color:var(--success)">
                    <?= $p['price'] ? '₹' . number_format($p['price'], 0) : '—' ?>
                </td>
                <td>
                    <span class="<?= $p['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                        <?= $p['is_active'] ? 'Active' : 'Hidden' ?>
                    </span>
                </td>
                <td>
                    <div class="action-group">
                        <a href="manage.php?edit=<?= $p['id'] ?>" class="btn-adm-ghost" title="Edit"><i class="fas fa-pen"></i></a>
                        <a href="manage.php?toggle=<?= $p['id'] ?>" class="btn-adm-warn" title="Toggle">
                            <i class="fas fa-eye<?= $p['is_active'] ? '-slash' : '' ?>"></i>
                        </a>
                        <a href="manage.php?delete=<?= $p['id'] ?>" class="btn-adm-danger"
                           onclick="return confirm('\'<?= addslashes(htmlspecialchars($p['name'])) ?>\' ko delete karna chahte ho?')"
                           title="Delete"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- CARD VIEW (mobile/tablet <992px) -->
    <div class="prod-card-list">
        <?php foreach ($products as $p):
            $imgUrl = getProductImageUrl($p['image'] ?? '');
        ?>
        <div class="prod-card">
            <?php if ($imgUrl): ?>
                <img src="<?= htmlspecialchars($imgUrl) ?>"
                     class="prod-card-thumb" loading="lazy"
                     onerror="this.outerHTML='<div class=\'prod-card-no-img\'><i class=\'fas fa-image\'></i></div>'">
            <?php else: ?>
                <div class="prod-card-no-img"><i class="fas fa-box"></i></div>
            <?php endif; ?>

            <div class="prod-card-info">
                <div class="prod-card-name"><?= htmlspecialchars($p['name']) ?></div>
                <div class="prod-card-meta">
                    <span class="badge-cat"><?= htmlspecialchars($p['category']) ?></span>
                    <?php if ($p['price']): ?>
                    <span class="prod-card-price">₹<?= number_format($p['price'], 0) ?></span>
                    <?php endif; ?>
                    <span class="<?= $p['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                        <?= $p['is_active'] ? 'Active' : 'Hidden' ?>
                    </span>
                </div>
                <div class="prod-card-actions">
                    <a href="manage.php?edit=<?= $p['id'] ?>" class="btn-adm-ghost"><i class="fas fa-pen"></i> Edit</a>
                    <a href="manage.php?toggle=<?= $p['id'] ?>" class="btn-adm-warn">
                        <i class="fas fa-eye<?= $p['is_active'] ? '-slash' : '' ?>"></i>
                        <?= $p['is_active'] ? 'Hide' : 'Show' ?>
                    </a>
                    <a href="manage.php?delete=<?= $p['id'] ?>" class="btn-adm-danger"
                       onclick="return confirm('\'<?= addslashes(htmlspecialchars($p['name'])) ?>\' delete karna chahte ho?')">
                        <i class="fas fa-trash"></i> Del
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</div>

<?php if ($editProduct): ?>
<script>document.getElementById('productForm').scrollIntoView({behavior:'smooth',block:'start'});</script>
<?php endif; ?>

<?php include '../_layout_end.php'; ?>