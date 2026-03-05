<?php
// ═══════════════════════════════════════════════════
//  admin/gallery/manage.php  —  Gallery Manager
// ═══════════════════════════════════════════════════
require_once '../../config/db.php';
requireAdminLogin();

$pageTitle  = 'Gallery Manager';
$activeMenu = 'gallery';
$depth      = 2;

// ── TABLE SETUP + SAFE MIGRATIONS ────────────────────
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS gallery_images (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        title       VARCHAR(255)  DEFAULT '',
        filename    VARCHAR(255)  NOT NULL,
        category    VARCHAR(100)  DEFAULT 'general',
        description TEXT,
        is_active   TINYINT(1)   DEFAULT 1,
        sort_order  INT          DEFAULT 0,
        created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
    )");

    $cols = $pdo->query("SHOW COLUMNS FROM gallery_images")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('description', $cols))
        $pdo->exec("ALTER TABLE gallery_images ADD COLUMN description TEXT AFTER category");
    if (!in_array('sort_order', $cols))
        $pdo->exec("ALTER TABLE gallery_images ADD COLUMN sort_order INT DEFAULT 0 AFTER is_active");

    // Seed default images if table is empty
    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM gallery_images")->fetchColumn();
    if ($cnt === 0) {
        $defs = [
            ['Rooftop Solar System - 5KW',            'modern-solar-power-home.png',    'residential',  'Complete home solar installation with battery backup in Delhi NCR',     1],
            ['Manufacturing Unit - 100KW Solar Plant', 'industrial-solar.png',           'industrial',   'Large-scale solar power plant for industrial facility in UP',           2],
            ['Solar Street Lighting - Smart City',     'solar-smart-city.png',           'smartcity',    '50+ solar LED street lights with smart controls and monitoring',        3],
            ['Solar Water Pump for Agriculture',       'solar-irrigation-system.png',    'village',      'Solar-powered irrigation system for rural farming community',           4],
            ['Luxury Villa Solar System - 10KW',      'sustainable-luxury-villa.png',   'residential',  'Premium solar installation with hybrid inverter and lithium battery',   5],
            ['Warehouse Rooftop - 250KW Solar Array', 'solar-power-on-top.png',         'industrial',   'Complete rooftop solution reducing electricity costs by 70%',           6],
            ['Premium Solar Panel Range',             'solar-pannel-pn-concreate.png',  'products',     'High-efficiency monocrystalline and polycrystalline solar panels',      7],
            ['Solar EV Charging Station',             'modern-solar-ev-charging.png',   'smartcity',    'Green energy charging infrastructure for electric vehicles',            8],
            ['Rural Home Electrification',            'solar-power-village.png',        'village',      'Off-grid solar home systems for remote village households',             9],
            ['Solar Inverter Collection',             'solar-inverter-collection.png',  'products',     'On-grid, off-grid and hybrid inverters with MPPT technology',           10],
            ['Apartment Complex Solar - 30KW',        'residential-installation-1.png', 'residential',  'Multi-unit residential solar power system with individual metering',    11],
            ['Ground-Mounted Solar Farm - 500KW',     'industrial-solar-1.png',         'industrial',   'Mega solar power plant providing clean energy to industrial park',      12],
        ];
        $st = $pdo->prepare("INSERT INTO gallery_images (title,filename,category,description,sort_order,is_active) VALUES (?,?,?,?,?,1)");
        foreach ($defs as $d) $st->execute($d);
    }
} catch (Exception $e) {
    die('DB Setup Error: ' . $e->getMessage());
}

// ── CATEGORIES CONFIG ─────────────────────────────────
$CATEGORIES = [
    'general'      => ['label'=>'General',      'icon'=>'fa-images'],
    'installation' => ['label'=>'Installation', 'icon'=>'fa-screwdriver-wrench'],
    'commercial'   => ['label'=>'Commercial',   'icon'=>'fa-building'],
    'residential'  => ['label'=>'Residential',  'icon'=>'fa-house-chimney-window'],
    'industrial'   => ['label'=>'Industrial',   'icon'=>'fa-industry'],
    'products'     => ['label'=>'Products',     'icon'=>'fa-solar-panel'],
    'smartcity'    => ['label'=>'Smart City',   'icon'=>'fa-city'],
    'village'      => ['label'=>'Smart Village','icon'=>'fa-tractor'],
];

// Helper: get icon for category
function catIcon($cat, $CATS) {
    return $CATS[$cat]['icon'] ?? 'fa-images';
}

// Helper: resolve image src for admin preview
function resolveImgSrc($filename) {
    if (strpos($filename, 'gallery_') === 0) {
        // Admin uploaded
        return UPLOAD_URL . 'gallery/' . $filename;
    }
    // Default seeded (lives in images/ at site root)
    return '../../images/' . $filename;
}

// ── DELETE ──────────────────────────────────────────
if (isset($_GET['delete'])) {
    try {
        $id  = (int)$_GET['delete'];
        $row = $pdo->prepare("SELECT filename FROM gallery_images WHERE id=?");
        $row->execute([$id]);
        $file = $row->fetchColumn();
        // Only delete physical file if it was admin-uploaded (not default seed)
        if ($file && strpos($file, 'gallery_') === 0) {
            $fp = UPLOAD_PATH . 'gallery/' . $file;
            if (file_exists($fp)) unlink($fp);
        }
        $pdo->prepare("DELETE FROM gallery_images WHERE id=?")->execute([$id]);
        setFlash('success', 'Image deleted successfully.');
    } catch (Exception $e) {
        setFlash('danger', 'Delete failed: ' . $e->getMessage());
    }
    header('Location: manage.php'); exit;
}

// ── TOGGLE ACTIVE ────────────────────────────────────
if (isset($_GET['toggle'])) {
    try {
        $id = (int)$_GET['toggle'];
        $pdo->prepare("UPDATE gallery_images SET is_active = 1-is_active WHERE id=?")->execute([$id]);
        setFlash('success', 'Visibility updated.');
    } catch (Exception $e) {
        setFlash('danger', 'Toggle failed: ' . $e->getMessage());
    }
    header('Location: manage.php'); exit;
}

// ── MOVE UP / DOWN ───────────────────────────────────
if (isset($_GET['moveup']) || isset($_GET['movedown'])) {
    try {
        $id  = (int)($_GET['moveup'] ?? $_GET['movedown']);
        $dir = isset($_GET['moveup']) ? 'up' : 'down';
        $q   = $pdo->prepare("SELECT sort_order FROM gallery_images WHERE id=?");
        $q->execute([$id]); $cur = (int)$q->fetchColumn();
        if ($dir === 'up')
            $q2 = $pdo->prepare("SELECT id,sort_order FROM gallery_images WHERE sort_order < ? ORDER BY sort_order DESC LIMIT 1");
        else
            $q2 = $pdo->prepare("SELECT id,sort_order FROM gallery_images WHERE sort_order > ? ORDER BY sort_order ASC LIMIT 1");
        $q2->execute([$cur]); $sw = $q2->fetch();
        if ($sw) {
            $pdo->prepare("UPDATE gallery_images SET sort_order=? WHERE id=?")->execute([$sw['sort_order'],$id]);
            $pdo->prepare("UPDATE gallery_images SET sort_order=? WHERE id=?")->execute([$cur,$sw['id']]);
        }
    } catch (Exception $e) { setFlash('danger','Sort failed: '.$e->getMessage()); }
    header('Location: manage.php'); exit;
}

// ── UPLOAD NEW IMAGE ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image']) && !isset($_POST['edit_id'])) {
    try {
        $title    = trim($_POST['title']       ?? '');
        $category = trim($_POST['category']    ?? 'general');
        $desc     = trim($_POST['description'] ?? '');
        $file     = $_FILES['image'];

        $allowed = ['image/jpeg','image/jpg','image/png','image/webp','image/gif'];
        if (!in_array($file['type'], $allowed)) {
            setFlash('danger', 'Only JPG, PNG, WEBP, GIF allowed.');
        } elseif ($file['size'] > 10 * 1024 * 1024) {
            setFlash('danger', 'Max file size is 10MB.');
        } else {
            $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = 'gallery_' . uniqid() . '.' . $ext;
            $dir      = UPLOAD_PATH . 'gallery/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            if (move_uploaded_file($file['tmp_name'], $dir . $filename)) {
                $mo = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0) FROM gallery_images")->fetchColumn();
                $pdo->prepare("INSERT INTO gallery_images (title,filename,category,description,sort_order,is_active) VALUES (?,?,?,?,?,1)")
                    ->execute([$title, $filename, $category, $desc, $mo + 1]);
                setFlash('success', 'Image uploaded successfully!');
            } else {
                setFlash('danger', 'Upload failed. Check folder permissions.');
            }
        }
    } catch (Exception $e) {
        setFlash('danger', 'Upload error: ' . $e->getMessage());
    }
    header('Location: manage.php'); exit;
}

// ── EDIT (title / category / description) ────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    try {
        $id       = (int)$_POST['edit_id'];
        $title    = trim($_POST['edit_title']       ?? '');
        $category = trim($_POST['edit_category']    ?? 'general');
        $desc     = trim($_POST['edit_description'] ?? '');
        $pdo->prepare("UPDATE gallery_images SET title=?, category=?, description=? WHERE id=?")
            ->execute([$title, $category, $desc, $id]);
        setFlash('success', 'Image info updated!');
    } catch (Exception $e) {
        setFlash('danger', 'Update failed: ' . $e->getMessage());
    }
    header('Location: manage.php'); exit;
}

// ── FETCH ALL ────────────────────────────────────────
$images = $pdo->query("SELECT * FROM gallery_images ORDER BY sort_order ASC, created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$total  = count($images);

include '../_layout.php';
?>

<style>
/* ══════════════════════════════
   UPLOAD ZONE
══════════════════════════════ */
.upload-drop {
    border: 2px dashed var(--border2);
    border-radius: 12px; padding: 28px 20px;
    text-align: center; cursor: pointer;
    transition: all .3s; background: var(--surface2);
    position: relative;
}
.upload-drop:hover,.upload-drop.dragover {
    border-color: var(--accent2);
    background: rgba(176,184,200,.06);
}
.upload-drop input[type="file"] {
    position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%;
}
.upload-drop-icon { font-size:36px; color:var(--text-muted); margin-bottom:8px; }
.upload-drop-label { font-size:13px; color:var(--text-muted); }
.upload-drop-label span { color:var(--accent); font-weight:600; }
.upload-drop.has-file { border-color: #34d399; }
.upload-drop.has-file .upload-drop-icon { color: #34d399; }

/* ══════════════════════════════
   GALLERY TABLE
══════════════════════════════ */
.gal-table-wrap {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 10px;
}
.gal-table-wrap::-webkit-scrollbar { height: 4px; }
.gal-table-wrap::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 4px; }
.adm-table { min-width: 680px; }

/* Category icon badge */
.cat-badge {
    display: inline-flex; align-items: center; gap: 6px;
    background: rgba(96,165,250,.1); border: 1px solid rgba(96,165,250,.2);
    border-radius: 20px; padding: 3px 10px;
    font-size: 11px; color: var(--accent2); white-space: nowrap;
}
.cat-badge i { font-size: 11px; }

/* Sort arrows */
.sort-arrows { display:flex; flex-direction:column; gap:3px; }
.sort-btn {
    background: var(--surface2); border: 1px solid var(--border2);
    color: var(--text-muted); border-radius: 5px; padding:3px 7px;
    font-size: 10px; cursor: pointer; transition: all .15s;
    text-decoration:none; display:flex; align-items:center; justify-content:center;
    min-width: 26px;
}
.sort-btn:hover { background: rgba(255,255,255,.08); color: var(--text); }

/* ══════════════════════════════
   MOBILE CARD VIEW
══════════════════════════════ */
.gal-card-list { display: none; }
.gal-card-item {
    background: var(--surface2); border: 1px solid var(--border);
    border-radius: 12px; padding: 12px; display:flex; gap: 12px;
    align-items: flex-start; margin-bottom: 10px;
}
.gal-card-item:last-child { margin-bottom: 0; }
.gal-card-thumb {
    width: 84px; height: 64px; object-fit: cover;
    border-radius: 8px; border: 1px solid var(--border); flex-shrink: 0;
}
.gal-card-icon-box {
    width: 84px; height: 64px; background: var(--surface);
    border: 1px solid var(--border); border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; font-size: 26px; color: var(--accent2);
}
.gal-card-info { flex: 1; min-width: 0; }
.gal-card-title {
    font-size: 13px; font-weight: 600; color: var(--text);
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-bottom: 5px;
}
.gal-card-meta {
    font-size: 11px; color: var(--text-muted);
    display: flex; gap: 7px; align-items: center; flex-wrap: wrap; margin-bottom: 8px;
}
.gal-card-actions { display: flex; gap: 7px; flex-wrap: wrap; }

/* Count pill */
.count-pill {
    background: var(--surface2); border: 1px solid var(--border2);
    border-radius: 20px; padding: 3px 12px; font-size: 11.5px;
    color: var(--accent); display: inline-flex; align-items: center; gap: 5px;
}

/* Flash */
.flash-msg { padding:10px 16px; border-radius:8px; margin-bottom:16px; font-size:13px; font-weight:600; display:flex; align-items:center; gap:8px; }
.flash-success { background:rgba(52,211,153,.1); border:1px solid rgba(52,211,153,.25); color:#34d399; }
.flash-danger  { background:rgba(239,68,68,.1);  border:1px solid rgba(239,68,68,.25);  color:#f87171; }

/* ══════════════════════════════
   RESPONSIVE
══════════════════════════════ */
@media (max-width: 991.98px) {
    .gal-table-wrap { display: none; }
    .gal-card-list  { display: block; }
}
@media (max-width: 575.98px) {
    .upload-drop { padding: 20px 14px; }
    .upload-drop-icon { font-size: 28px; }
}
</style>

<!-- PAGE HEADER -->
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <h2 style="font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;color:var(--text);margin:0">
        <i class="fas fa-images me-2" style="color:var(--accent2)"></i>Gallery Manager
    </h2>
    <span class="count-pill">
        <i class="fas fa-photo-film"></i> <?= $total ?> images
    </span>
</div>

<!-- FLASH MESSAGE -->
<?php
$_flash = getFlash();
if ($_flash):
    $ft = $_flash['type'] ?? 'success';
    $fi = $ft === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation';
    echo '<div class="flash-msg flash-'.$ft.'"><i class="fas '.$fi.'"></i> '.htmlspecialchars($_flash['msg']??'').'</div>';
endif;
?>

<!-- ══════════════════════════════════════ -->
<!--  UPLOAD FORM                          -->
<!-- ══════════════════════════════════════ -->
<div class="adm-card mb-3">
    <div class="adm-card-title">
        <i class="fas fa-cloud-arrow-up"></i> Upload New Image
    </div>
    <form method="POST" enctype="multipart/form-data" id="uploadForm">
        <div class="row g-3">

            <!-- Drop Zone -->
            <div class="col-12 col-md-5 order-md-last">
                <label class="form-label">Image File <span style="color:var(--danger)">*</span></label>
                <div class="upload-drop" id="uploadDrop">
                    <input type="file" name="image" id="imageInput" accept="image/*" required
                           onchange="handleFileSelect(this)">
                    <div class="upload-drop-icon">
                        <i class="fas fa-cloud-arrow-up"></i>
                    </div>
                    <div class="upload-drop-label" id="dropLabel">
                        <span>Choose image</span> or drag & drop here<br>
                        <small style="font-size:10.5px;margin-top:4px;display:block;opacity:.7">
                            JPG · PNG · WEBP · GIF &nbsp;|&nbsp; Max 10MB
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-7">
                <div class="mb-3">
                    <label class="form-label">Image Title</label>
                    <input type="text" name="title" class="form-control"
                           placeholder="e.g. Rooftop Solar 5KW - Delhi">
                </div>
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <?php foreach ($CATEGORIES as $val => $cfg): ?>
                        <option value="<?= htmlspecialchars($val) ?>">
                            <?= htmlspecialchars($cfg['label']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description <small style="color:var(--text-muted);font-weight:400">(optional)</small></label>
                    <textarea name="description" class="form-control" rows="2"
                              placeholder="Project description…"></textarea>
                </div>
                <button type="submit" class="btn-adm-primary w-100">
                    <i class="fas fa-upload"></i> Upload Image
                </button>
            </div>

        </div>
    </form>
</div>

<!-- ══════════════════════════════════════ -->
<!--  ALL IMAGES                           -->
<!-- ══════════════════════════════════════ -->
<div class="adm-card">
    <div class="adm-card-title">
        <i class="fas fa-grip"></i> All Gallery Images
        <span class="count-pill ms-auto" style="font-size:11px"><?= $total ?> total</span>
    </div>

<?php if ($total === 0): ?>
    <div style="text-align:center;padding:44px 20px;color:var(--text-muted)">
        <i class="fas fa-images" style="font-size:44px;opacity:.1;display:block;margin-bottom:12px"></i>
        Koi image upload nahi ki gayi abhi tak.
    </div>
<?php else: ?>

    <!-- TABLE VIEW -->
    <div class="gal-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th style="width:44px"></th>
                    <th style="width:100px">Preview</th>
                    <th>Title</th>
                    <th style="width:140px">Category</th>
                    <th style="width:90px">Date</th>
                    <th style="width:80px">Status</th>
                    <th style="width:130px">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($images as $i => $img):
                $rId     = (int)$img['id'];
                $rTitle  = htmlspecialchars($img['title'] ?: '—');
                $rCat    = $img['category'] ?? 'general';
                $rIcon   = catIcon($rCat, $CATEGORIES);
                $rCatLbl = htmlspecialchars($CATEGORIES[$rCat]['label'] ?? ucfirst($rCat));
                $rActive = !empty($img['is_active']);
                $rSrc    = htmlspecialchars(resolveImgSrc($img['filename']));
                $rSCls   = $rActive ? 'badge-active' : 'badge-inactive';
                $rSTxt   = $rActive ? 'Active' : 'Hidden';
                $rSIco   = $rActive ? 'fa-circle-check' : 'fa-circle-xmark';
                $rTogIco = $rActive ? 'fa-eye-slash' : 'fa-eye';
                $rDate   = date('d M Y', strtotime($img['created_at']));
                $isDefault = strpos($img['filename'],'gallery_') !== 0;
            ?>
                <tr>
                    <td>
                        <div class="sort-arrows">
                            <?php if ($i > 0): ?>
                            <a href="manage.php?moveup=<?= $rId ?>" class="sort-btn" title="Move Up">
                                <i class="fas fa-chevron-up"></i>
                            </a>
                            <?php else: ?>
                            <span class="sort-btn" style="opacity:.2;cursor:default"><i class="fas fa-chevron-up"></i></span>
                            <?php endif; ?>
                            <?php if ($i < $total - 1): ?>
                            <a href="manage.php?movedown=<?= $rId ?>" class="sort-btn" title="Move Down">
                                <i class="fas fa-chevron-down"></i>
                            </a>
                            <?php else: ?>
                            <span class="sort-btn" style="opacity:.2;cursor:default"><i class="fas fa-chevron-down"></i></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <div style="position:relative;display:inline-block">
                            <img src="<?= $rSrc ?>"
                                 style="width:72px;height:52px;object-fit:cover;border-radius:7px;border:1px solid var(--border);display:block"
                                 loading="lazy" alt="<?= $rTitle ?>"
                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                            <div style="display:none;width:72px;height:52px;background:var(--surface2);border-radius:7px;border:1px solid var(--border);align-items:center;justify-content:center;font-size:22px;color:var(--accent2)">
                                <i class="fas <?= htmlspecialchars($rIcon) ?>"></i>
                            </div>
                            <?php if ($isDefault): ?>
                            <span title="Default image" style="position:absolute;bottom:-5px;right:-5px;background:#60a5fa;border-radius:50%;width:14px;height:14px;display:flex;align-items:center;justify-content:center;border:1px solid var(--surface)">
                                <i class="fas fa-database" style="font-size:7px;color:#000"></i>
                            </span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:600;font-size:13px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text)"><?= $rTitle ?></div>
                        <?php if (!empty($img['description'])): ?>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:2px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                            <?= htmlspecialchars($img['description']) ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="cat-badge">
                            <i class="fas <?= htmlspecialchars($rIcon) ?>"></i>
                            <?= $rCatLbl ?>
                        </span>
                    </td>
                    <td>
                        <span style="font-size:11.5px;color:var(--text-muted);white-space:nowrap"><?= $rDate ?></span>
                    </td>
                    <td>
                        <span class="<?= $rSCls ?>">
                            <i class="fas <?= $rSIco ?>" style="font-size:9px"></i> <?= $rSTxt ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-group">
                            <button class="btn-adm-ghost" title="Edit"
                                    onclick="openEdit(<?= $rId ?>,
                                        '<?= addslashes(htmlspecialchars($img['title']??'')) ?>',
                                        '<?= htmlspecialchars($rCat) ?>',
                                        '<?= addslashes(htmlspecialchars($img['description']??'')) ?>')">
                                <i class="fas fa-pen-to-square"></i>
                            </button>
                            <a href="manage.php?toggle=<?= $rId ?>" class="btn-adm-warn" title="<?= $rActive?'Hide':'Show' ?>">
                                <i class="fas <?= $rTogIco ?>"></i>
                            </a>
                            <a href="manage.php?delete=<?= $rId ?>" class="btn-adm-danger" title="Delete"
                               onclick="return confirm('Delete karna chahte ho?')">
                                <i class="fas fa-trash-can"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- CARD VIEW (mobile) -->
    <div class="gal-card-list">
        <?php foreach ($images as $i => $img):
            $rId     = (int)$img['id'];
            $rTitle  = htmlspecialchars($img['title'] ?: '(No title)');
            $rCat    = $img['category'] ?? 'general';
            $rIcon   = catIcon($rCat, $CATEGORIES);
            $rCatLbl = htmlspecialchars($CATEGORIES[$rCat]['label'] ?? ucfirst($rCat));
            $rActive = !empty($img['is_active']);
            $rSrc    = htmlspecialchars(resolveImgSrc($img['filename']));
            $rSCls   = $rActive ? 'badge-active' : 'badge-inactive';
            $rSTxt   = $rActive ? 'Active' : 'Hidden';
            $rTogIco = $rActive ? 'fa-eye-slash' : 'fa-eye';
            $rTogTxt = $rActive ? 'Hide' : 'Show';
        ?>
        <div class="gal-card-item">
            <img src="<?= $rSrc ?>" class="gal-card-thumb" loading="lazy" alt="<?= $rTitle ?>"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
            <div class="gal-card-icon-box" style="display:none">
                <i class="fas <?= htmlspecialchars($rIcon) ?>"></i>
            </div>
            <div class="gal-card-info">
                <div class="gal-card-title"><?= $rTitle ?></div>
                <div class="gal-card-meta">
                    <span class="cat-badge"><i class="fas <?= htmlspecialchars($rIcon) ?>"></i> <?= $rCatLbl ?></span>
                    <span class="<?= $rSCls ?>"><?= $rSTxt ?></span>
                </div>
                <div class="gal-card-actions">
                    <button class="btn-adm-ghost"
                            onclick="openEdit(<?= $rId ?>,
                                '<?= addslashes(htmlspecialchars($img['title']??'')) ?>',
                                '<?= htmlspecialchars($rCat) ?>',
                                '<?= addslashes(htmlspecialchars($img['description']??'')) ?>')">
                        <i class="fas fa-pen-to-square"></i> Edit
                    </button>
                    <a href="manage.php?toggle=<?= $rId ?>" class="btn-adm-warn">
                        <i class="fas <?= $rTogIco ?>"></i> <?= $rTogTxt ?>
                    </a>
                    <a href="manage.php?delete=<?= $rId ?>" class="btn-adm-danger"
                       onclick="return confirm('Delete karo?')">
                        <i class="fas fa-trash-can"></i>
                    </a>
                </div>
                <div style="display:flex;gap:5px;margin-top:7px">
                    <?php if ($i > 0): ?>
                    <a href="manage.php?moveup=<?= $rId ?>" class="sort-btn" style="font-size:11px;padding:4px 10px">
                        <i class="fas fa-arrow-up"></i> Up
                    </a>
                    <?php endif; ?>
                    <?php if ($i < $total - 1): ?>
                    <a href="manage.php?movedown=<?= $rId ?>" class="sort-btn" style="font-size:11px;padding:4px 10px">
                        <i class="fas fa-arrow-down"></i> Down
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

<?php endif; ?>
</div>

<!-- ══════════════════════════════════════ -->
<!--  EDIT MODAL                           -->
<!-- ══════════════════════════════════════ -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content"
             style="background:var(--surface);border:1px solid var(--border2);color:var(--text);border-radius:16px">
            <div class="modal-header" style="border-color:var(--border)">
                <h5 class="modal-title" style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:17px">
                    <i class="fas fa-pen-to-square me-2" style="color:var(--accent2)"></i>Edit Image Info
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="edit_id" id="editId">
                <div class="modal-body" style="padding:20px">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="edit_title" id="editTitle" class="form-control"
                               placeholder="Image ka title…">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="edit_category" id="editCategory" class="form-select">
                            <?php foreach ($CATEGORIES as $val => $cfg): ?>
                            <option value="<?= htmlspecialchars($val) ?>">
                                <?= htmlspecialchars($cfg['label']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Description</label>
                        <textarea name="edit_description" id="editDesc" class="form-control" rows="3"
                                  placeholder="Short description…"></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="border-color:var(--border);padding:14px 20px">
                    <button type="button" class="btn-adm-ghost" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-adm-primary">
                        <i class="fas fa-floppy-disk"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// ── Edit Modal ──────────────────────────────────────
function openEdit(id, title, category, desc) {
    document.getElementById('editId').value       = id;
    document.getElementById('editTitle').value    = title;
    document.getElementById('editCategory').value = category;
    document.getElementById('editDesc').value     = desc;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

// ── Upload Drop Zone ────────────────────────────────
const drop  = document.getElementById('uploadDrop');
const input = document.getElementById('imageInput');
const label = document.getElementById('dropLabel');

function handleFileSelect(inp) {
    if (inp.files && inp.files[0]) {
        const name = inp.files[0].name;
        const size = (inp.files[0].size / (1024*1024)).toFixed(1);
        label.innerHTML = `
            <i class="fas fa-circle-check" style="color:#34d399;margin-right:5px"></i>
            <strong style="color:var(--text)">${name}</strong><br>
            <small style="color:var(--text-muted)">${size} MB — ready to upload</small>`;
        drop.classList.add('has-file');
    }
}

drop.addEventListener('dragover',  e => { e.preventDefault(); drop.classList.add('dragover'); });
drop.addEventListener('dragleave', () => drop.classList.remove('dragover'));
drop.addEventListener('drop', e => {
    e.preventDefault();
    drop.classList.remove('dragover');
    if (e.dataTransfer.files[0]) {
        input.files = e.dataTransfer.files;
        handleFileSelect(input);
    }
});
</script>

<?php include '../_layout_end.php'; ?>