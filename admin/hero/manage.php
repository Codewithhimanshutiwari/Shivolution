<?php
// ═══════════════════════════════════════════════════
//  admin/hero/manage.php  —  Hero / Banner Images
// ═══════════════════════════════════════════════════
require_once '../../config/db.php';
requireAdminLogin();

$pageTitle  = 'Hero / Banner Images';
$activeMenu = 'hero';
$depth      = 2;

// ── DELETE ───────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $r  = $pdo->prepare("SELECT filename FROM hero_images WHERE id=?");
    $r->execute([$id]);
    $f  = $r->fetchColumn();
    if ($f && file_exists(UPLOAD_PATH . 'gallery/' . $f)) unlink(UPLOAD_PATH . 'gallery/' . $f);
    $pdo->prepare("DELETE FROM hero_images WHERE id=?")->execute([$id]);
    setFlash('Image deleted.', 'success');
    header('Location: manage.php'); exit;
}

// ── TOGGLE ───────────────────────────────────────────
if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE hero_images SET is_active=1-is_active WHERE id=?")->execute([(int)$_GET['toggle']]);
    header('Location: manage.php'); exit;
}

// ── UPLOAD ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $page    = trim($_POST['page']     ?? 'home');
    $alt     = trim($_POST['alt_text'] ?? '');
    $file    = $_FILES['image'];
    $allowed = ['image/jpeg','image/jpg','image/png','image/webp'];

    if (!in_array($file['type'], $allowed)) {
        setFlash('Only JPG, PNG, WEBP allowed.', 'danger');
    } elseif ($file['size'] > 15 * 1024 * 1024) {
        setFlash('Max 15MB allowed.', 'danger');
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $fn  = uniqid('hero_') . '.' . $ext;
        $dir = UPLOAD_PATH . 'gallery/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        if (move_uploaded_file($file['tmp_name'], $dir . $fn)) {
            $pdo->prepare("INSERT INTO hero_images (page, filename, alt_text) VALUES (?,?,?)")
                ->execute([$page, $fn, $alt]);
            setFlash('Hero image uploaded!', 'success');
        } else {
            setFlash('Upload failed. Check folder permissions (755).', 'danger');
        }
    }
    header('Location: manage.php'); exit;
}

$heroes = $pdo->query("SELECT * FROM hero_images ORDER BY page, created_at DESC")->fetchAll();
$byPage = [];
foreach ($heroes as $h) $byPage[$h['page']][] = $h;

// Page color map
$pageColors = [
    'home'     => ['color' => '#60a5fa', 'icon' => 'fa-house'],
    'about'    => ['color' => '#a78bfa', 'icon' => 'fa-circle-info'],
    'services' => ['color' => '#fbbf24', 'icon' => 'fa-solar-panel'],
    'gallery'  => ['color' => '#f472b6', 'icon' => 'fa-images'],
    'products' => ['color' => '#34d399', 'icon' => 'fa-box'],
    'contact'  => ['color' => '#fb923c', 'icon' => 'fa-envelope'],
];

include '../_layout.php';
?>

<style>
/* ══════════════════════════
   UPLOAD DROP ZONE
══════════════════════════ */
.upload-drop {
    border: 2px dashed var(--border2); border-radius: 12px;
    padding: 24px 16px; text-align: center; cursor: pointer;
    transition: all 0.3s; background: var(--surface2);
    position: relative;
}
.upload-drop:hover,
.upload-drop.dragover { border-color: var(--accent2); background: rgba(176,184,200,0.06); }
.upload-drop.has-file  { border-color: var(--success); }
.upload-drop input[type="file"] {
    position: absolute; inset: 0; opacity: 0;
    cursor: pointer; width: 100%; height: 100%;
}
.upload-drop-icon  { font-size: 28px; color: var(--text-muted); margin-bottom: 7px; }
.upload-drop-label { font-size: 12.5px; color: var(--text-muted); line-height: 1.5; }
.upload-drop-label span { color: var(--accent); font-weight: 600; }

/* ══════════════════════════
   PAGE GROUP
══════════════════════════ */
.page-section { margin-bottom: 26px; }
.page-section:last-child { margin-bottom: 0; }

.page-section-header {
    display: flex; align-items: center; gap: 10px;
    margin-bottom: 14px; padding-bottom: 10px;
    border-bottom: 1px solid var(--border);
}
.page-section-title {
    font-family: 'Rajdhani', sans-serif; font-size: 15px;
    font-weight: 700; color: var(--text); letter-spacing: 0.4px;
}
.page-dot {
    width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0;
}

/* ══════════════════════════
   HERO CARD
══════════════════════════ */
.hero-card {
    background: var(--surface2); border: 1px solid var(--border);
    border-radius: 12px; overflow: hidden;
    transition: border-color 0.2s, transform 0.2s;
}
.hero-card:hover { border-color: var(--border2); }

.hero-img {
    width: 100%; aspect-ratio: 16/9; object-fit: cover;
    display: block; background: var(--bg);
}
.hero-card-body { padding: 10px 12px 12px; }
.hero-alt {
    font-size: 11.5px; color: var(--text-muted);
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    margin-bottom: 6px;
}
.hero-date {
    font-size: 10.5px; color: var(--text-muted); margin-bottom: 8px;
}
.hero-actions {
    display: flex; align-items: center;
    justify-content: space-between; gap: 6px;
}
.hero-btn-group { display: flex; gap: 5px; }

/* ══════════════════════════
   COUNT PILL
══════════════════════════ */
.count-pill {
    background: var(--surface2); border: 1px solid var(--border2);
    border-radius: 20px; padding: 3px 11px; font-size: 11.5px;
    color: var(--accent); display: inline-flex; align-items: center; gap: 5px;
}

/* ══════════════════════════
   RESPONSIVE
══════════════════════════ */
@media (max-width: 575.98px) {
    /* On small phones hero cards: 2 per row */
    .hero-grid-col { padding-left: 6px; padding-right: 6px; }
    .hero-card-body { padding: 8px 10px 10px; }
    .hero-alt { font-size: 10.5px; }
}
</style>

<!-- ══════════════════════════════════════ -->
<!--  PAGE HEADER                          -->
<!-- ══════════════════════════════════════ -->
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <h2 style="font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;
               color:var(--text);margin:0;letter-spacing:0.5px">
        <i class="fas fa-image me-2" style="color:var(--accent2)"></i>Hero / Banner Images
    </h2>
    <span class="count-pill">
        <i class="fas fa-images"></i> <?= count($heroes) ?> total
    </span>
</div>

<!-- ══════════════════════════════════════ -->
<!--  UPLOAD FORM                          -->
<!-- ══════════════════════════════════════ -->
<div class="adm-card mb-3">
    <div class="adm-card-title">
        <i class="fas fa-cloud-upload-alt"></i> Upload Hero / Banner Image
    </div>
    <form method="POST" enctype="multipart/form-data">
        <div class="row g-3">

            <!-- File drop zone — full width on mobile -->
            <div class="col-12 col-md-5 order-md-last">
                <label class="form-label">Image File <span style="color:var(--danger)">*</span>
                    <small style="color:var(--text-muted);text-transform:none;font-weight:400">
                        JPG/PNG/WEBP · max 15MB
                    </small>
                </label>
                <div class="upload-drop" id="heroDrop">
                    <input type="file" name="image" id="heroFileInput"
                           accept="image/*" required onchange="handleHeroFile(this)">
                    <div class="upload-drop-icon"><i class="fas fa-image"></i></div>
                    <div class="upload-drop-label" id="heroDropLabel">
                        <span>Choose image</span> or drag here
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-7">
                <div class="mb-3">
                    <label class="form-label">Page</label>
                    <select name="page" class="form-select">
                        <option value="home">🏠 Home</option>
                        <option value="about">ℹ️ About</option>
                        <option value="services">⚡ Services</option>
                        <option value="gallery">🖼️ Gallery</option>
                        <option value="products">📦 Products</option>
                        <option value="contact">📩 Contact</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Alt Text
                        <small style="color:var(--text-muted);text-transform:none;font-weight:400">
                            (optional, SEO ke liye)
                        </small>
                    </label>
                    <input type="text" name="alt_text" class="form-control"
                           placeholder="e.g. Solar panel installation rooftop">
                </div>
                <button type="submit" class="btn-adm-primary w-100">
                    <i class="fas fa-upload"></i> Upload Image
                </button>
            </div>

        </div>
    </form>
</div>

<!-- ══════════════════════════════════════ -->
<!--  ALL HERO IMAGES (grouped by page)    -->
<!-- ══════════════════════════════════════ -->
<div class="adm-card">
    <div class="adm-card-title">
        <i class="fas fa-images"></i> All Hero Images
    </div>

    <?php if (empty($heroes)): ?>
    <div style="text-align:center;padding:40px 20px;color:var(--text-muted)">
        <i class="fas fa-image" style="font-size:40px;opacity:0.15;display:block;margin-bottom:12px"></i>
        Koi hero image nahi hai abhi.<br>
        <small>Upar se upload karo.</small>
    </div>

    <?php else: ?>

    <?php foreach ($byPage as $pg => $items):
        $pc = $pageColors[$pg] ?? ['color' => '#888', 'icon' => 'fa-file'];
    ?>
    <div class="page-section">
        <div class="page-section-header">
            <div class="page-dot" style="background:<?= $pc['color'] ?>"></div>
            <i class="fas <?= $pc['icon'] ?>" style="color:<?= $pc['color'] ?>;font-size:13px"></i>
            <span class="page-section-title"><?= ucfirst($pg) ?> Page</span>
            <span style="font-size:11px;color:var(--text-muted);margin-left:2px">
                — <?= count($items) ?> image<?= count($items) > 1 ? 's' : '' ?>
            </span>
        </div>

        <div class="row g-2 g-sm-3">
            <?php foreach ($items as $h): ?>
            <div class="col-6 col-sm-4 col-md-3 col-lg-2 hero-grid-col">
                <div class="hero-card">
                    <img src="<?= UPLOAD_URL ?>gallery/<?= htmlspecialchars($h['filename']) ?>"
                         class="hero-img" loading="lazy"
                         alt="<?= htmlspecialchars($h['alt_text'] ?: 'Hero image') ?>"
                         onerror="this.style.opacity='0.2'">
                    <div class="hero-card-body">
                        <div class="hero-alt">
                            <?= $h['alt_text']
                                ? htmlspecialchars($h['alt_text'])
                                : '<em style="opacity:0.35">No alt text</em>' ?>
                        </div>
                        <div class="hero-date">
                            <?= date('d M Y', strtotime($h['created_at'])) ?>
                        </div>
                        <div class="hero-actions">
                            <span class="<?= $h['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                <?= $h['is_active'] ? 'Active' : 'Hidden' ?>
                            </span>
                            <div class="hero-btn-group">
                                <a href="manage.php?toggle=<?= $h['id'] ?>"
                                   class="btn-adm-warn"
                                   title="<?= $h['is_active'] ? 'Hide' : 'Show' ?>">
                                    <i class="fas fa-eye<?= $h['is_active'] ? '-slash' : '' ?>"></i>
                                </a>
                                <a href="manage.php?delete=<?= $h['id'] ?>"
                                   class="btn-adm-danger"
                                   onclick="return confirm('Is hero image ko delete karna chahte ho?')"
                                   title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>
</div>

<script>
// ── File Drop Zone ────────────────────────────────
const heroDrop  = document.getElementById('heroDrop');
const heroInput = document.getElementById('heroFileInput');
const heroLabel = document.getElementById('heroDropLabel');

function handleHeroFile(inp) {
    if (inp.files && inp.files[0]) {
        const name = inp.files[0].name;
        const size = (inp.files[0].size / (1024 * 1024)).toFixed(1);
        heroLabel.innerHTML = `<i class="fas fa-check-circle" style="color:var(--success);margin-right:5px"></i>
                               <strong style="color:var(--text)">${name}</strong><br>
                               <small style="color:var(--text-muted)">${size} MB</small>`;
        heroDrop.classList.add('has-file');
        heroDrop.querySelector('.upload-drop-icon').innerHTML = '<i class="fas fa-check-circle" style="color:var(--success)"></i>';
    }
}

heroDrop.addEventListener('dragover',  e => { e.preventDefault(); heroDrop.classList.add('dragover'); });
heroDrop.addEventListener('dragleave', () => heroDrop.classList.remove('dragover'));
heroDrop.addEventListener('drop', e => {
    e.preventDefault();
    heroDrop.classList.remove('dragover');
    if (e.dataTransfer.files[0]) {
        heroInput.files = e.dataTransfer.files;
        handleHeroFile(heroInput);
    }
});
</script>

<?php include '../_layout_end.php'; ?>