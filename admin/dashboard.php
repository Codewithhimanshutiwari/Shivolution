<?php
// ═══════════════════════════════════════════════════
//  admin/dashboard.php  —  Main Dashboard
// ═══════════════════════════════════════════════════
require_once '../config/db.php';
requireAdminLogin();

$pageTitle  = 'Dashboard';
$activeMenu = 'dashboard';
$depth      = 1;
include '_layout.php';

// ── Safe helpers ─────────────────────────────────────
function safeCount($pdo, $sql) {
    try { return (int)($pdo->query($sql)->fetchColumn() ?: 0); }
    catch (Exception $e) { return 0; }
}
function safeQuery($pdo, $sql) {
    try { return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC); }
    catch (Exception $e) { return []; }
}

// ── Stats ─────────────────────────────────────────────
$stats = [
    'gallery'         => safeCount($pdo, "SELECT COUNT(*) FROM gallery_images WHERE is_active=1"),
    'gallery_hidden'  => safeCount($pdo, "SELECT COUNT(*) FROM gallery_images WHERE is_active=0"),
    'videos'          => safeCount($pdo, "SELECT COUNT(*) FROM videos WHERE is_active=1"),
    'videos_hidden'   => safeCount($pdo, "SELECT COUNT(*) FROM videos WHERE is_active=0"),
    'products'        => safeCount($pdo, "SELECT COUNT(*) FROM products WHERE is_active=1"),
    'products_hidden' => safeCount($pdo, "SELECT COUNT(*) FROM products WHERE is_active=0"),
    'services'        => safeCount($pdo, "SELECT COUNT(*) FROM services WHERE is_active=1"),
    'services_hidden' => safeCount($pdo, "SELECT COUNT(*) FROM services WHERE is_active=0"),
    'blogs'           => safeCount($pdo, "SELECT COUNT(*) FROM blogs WHERE is_active=1"),
    'blogs_hidden'    => safeCount($pdo, "SELECT COUNT(*) FROM blogs WHERE is_active=0"),
    'blogs_featured'  => safeCount($pdo, "SELECT COUNT(*) FROM blogs WHERE is_featured=1"),
    'projects'        => safeCount($pdo, "SELECT COUNT(*) FROM projects WHERE is_active=1"),
    'projects_hidden' => safeCount($pdo, "SELECT COUNT(*) FROM projects WHERE is_active=0"),
];

// ── Recent data ───────────────────────────────────────
$recentGallery  = safeQuery($pdo, "SELECT * FROM gallery_images ORDER BY created_at DESC LIMIT 8");
$recentVideos   = safeQuery($pdo, "SELECT * FROM videos ORDER BY created_at DESC LIMIT 5");
$recentProducts = safeQuery($pdo, "SELECT * FROM products ORDER BY created_at DESC LIMIT 5");
$recentServices = safeQuery($pdo, "SELECT * FROM services ORDER BY sort_order ASC, id ASC LIMIT 6");
$recentBlogs    = safeQuery($pdo, "SELECT * FROM blogs ORDER BY created_at DESC LIMIT 5");
$recentProjects = safeQuery($pdo, "SELECT * FROM projects ORDER BY created_at DESC LIMIT 5");

// ── Image resolvers ───────────────────────────────────
// Gallery table: no image_type — detect by filename prefix
function galleryImg($img) {
    $fn = $img['filename'] ?? '';
    if (empty($fn)) return '';
    // Admin-uploaded files have prefix gallery_
    if (strpos($fn, 'gallery_') === 0) return UPLOAD_URL . 'gallery/' . $fn;
    // Default-seeded files live at site root /images/
    return '../images/' . $fn;
}
// Generic resolver for tables with image_type column
// dashboard is at admin/ so local images need ../
function resolveImg($row, $uploadFolder = 'gallery') {
    $file = $row['image'] ?? '';
    if (empty($file)) return '';
    $type = $row['image_type'] ?? 'upload';
    if ($type === 'url')   return $file;
    if ($type === 'local') return '../' . $file;
    return UPLOAD_URL . $uploadFolder . '/' . $file;
}
?>

<style>
/* ════ STAT CARDS ════ */
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:18px 16px;display:flex;flex-direction:column;text-decoration:none;transition:all .25s;height:100%;}
.stat-card:hover{transform:translateY(-4px);box-shadow:0 12px 35px rgba(0,0,0,.4);}
.stat-icon-box{width:42px;height:42px;border-radius:11px;display:flex;align-items:center;justify-content:center;margin-bottom:12px;font-size:18px;flex-shrink:0;}
.stat-number{font-family:'Rajdhani',sans-serif;font-size:34px;font-weight:800;line-height:1;}
.stat-label{font-size:11.5px;color:var(--text-muted);margin-top:4px;}
.stat-sub{font-size:10.5px;color:var(--text-muted);margin-top:10px;padding-top:8px;border-top:1px solid var(--border);}
.stat-hl{color:#f87171;}

/* ════ SECTION HEAD ════ */
.s-head{font-family:'Rajdhani',sans-serif;font-size:15px;font-weight:700;letter-spacing:.4px;display:flex;align-items:center;gap:8px;margin-bottom:14px;color:var(--text);}
.s-head i{color:var(--accent2);}
.s-head a{margin-left:auto;font-size:12px;color:var(--accent2);text-decoration:none;font-weight:500;white-space:nowrap;padding:4px 0;}

/* ════ QUICK ACTIONS ════ */
.q-btn{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:16px 8px;text-align:center;background:var(--surface2);border:1px solid var(--border);border-radius:12px;text-decoration:none;color:var(--text);transition:all .2s;gap:7px;height:100%;min-height:90px;touch-action:manipulation;}
.q-btn:hover{border-color:var(--accent2);transform:translateY(-3px);color:var(--text);}
.q-btn i{font-size:22px;color:var(--accent2);}
.q-btn .qt{font-size:12px;font-weight:600;line-height:1.3;}
.q-btn .qs{font-size:10.5px;color:var(--text-muted);display:none;}

/* ════ GALLERY GRID ════ */
.g-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;}
.g-wrap{overflow:hidden;border-radius:9px;aspect-ratio:4/3;background:var(--surface2);border:1px solid var(--border);}
.g-img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .2s;}
.g-img:hover{transform:scale(1.05);}
.g-fallback{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:22px;color:var(--accent2);}
.g-caption{font-size:10px;color:var(--text-muted);margin-top:3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}

/* ════ VIDEO ROWS ════ */
.v-row{display:flex;align-items:center;gap:11px;padding:10px;background:var(--surface2);border:1px solid var(--border);border-radius:10px;margin-bottom:8px;}
.v-row:last-child{margin-bottom:0;}
.v-thumb{width:68px;height:44px;object-fit:cover;border-radius:6px;flex-shrink:0;}
.v-no-thumb{width:68px;height:44px;background:var(--bg);border-radius:6px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}

/* ════ GENERIC LIST ROWS ════ */
.d-row{display:flex;align-items:center;gap:11px;padding:10px 0;border-bottom:1px solid var(--border);}
.d-row:last-child{border-bottom:none;padding-bottom:0;}
.d-thumb{width:46px;height:46px;object-fit:cover;border-radius:9px;border:1px solid var(--border);flex-shrink:0;}
.d-icon{width:46px;height:46px;background:var(--surface2);border-radius:9px;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:17px;color:var(--accent2);}
.d-title{font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.d-sub{font-size:11px;color:var(--text-muted);margin-top:2px;display:flex;gap:6px;align-items:center;flex-wrap:wrap;}
.d-right{display:flex;flex-direction:column;align-items:flex-end;gap:5px;flex-shrink:0;}
.d-edit{font-size:11px;color:var(--accent2);text-decoration:none;}

/* ════ SERVICES MINI GRID ════ */
.svc-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;}
.svc-card-mini{background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:11px 12px;display:flex;align-items:center;gap:10px;text-decoration:none;transition:all .2s;}
.svc-card-mini:hover{border-color:var(--accent2);transform:translateY(-2px);}
.svc-card-mini-icon{width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;}

/* ════ MISC ════ */
.proj-pill{font-size:9.5px;padding:2px 7px;border-radius:20px;background:rgba(52,211,153,.1);border:1px solid rgba(52,211,153,.2);color:#34d399;font-weight:600;}
.blog-star{color:#fbbf24;font-size:10px;margin-right:2px;}
.cat-mini{font-size:9.5px;padding:2px 7px;border-radius:20px;background:rgba(167,139,250,.1);border:1px solid rgba(167,139,250,.2);color:#a78bfa;font-weight:600;}
.empty{text-align:center;padding:24px 16px;color:var(--text-muted);}
.empty i{font-size:30px;opacity:.15;display:block;margin-bottom:8px;}
.empty a{color:var(--accent);text-decoration:none;font-size:12.5px;}
.tip-row{display:flex;gap:11px;align-items:flex-start;padding:10px 0;border-bottom:1px solid var(--border);}
.tip-row:last-child{border-bottom:none;}
.tip-icon{width:30px;height:30px;border-radius:8px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:13px;}

/* ════ RESPONSIVE ════ */
@media(min-width:992px){.q-btn .qs{display:block;}.stat-number{font-size:36px;}.stat-icon-box{width:46px;height:46px;font-size:20px;}}
@media(max-width:991.98px){.g-grid{grid-template-columns:repeat(2,1fr);gap:7px;}.svc-grid{grid-template-columns:1fr;}}
@media(max-width:575.98px){.stat-card{padding:14px 13px;}.stat-number{font-size:26px;}.stat-icon-box{width:34px;height:34px;font-size:15px;margin-bottom:8px;}.q-btn{padding:12px 6px;gap:5px;min-height:74px;}.q-btn i{font-size:18px;}.q-btn .qt{font-size:10px;}.g-grid{grid-template-columns:repeat(2,1fr);gap:6px;}}
</style>

<!-- ═══════════════════════
     STAT CARDS
═══════════════════════ -->
<div class="row g-2 g-md-3 mb-3">

    <div class="col-6 col-lg-2">
        <a href="gallery/manage.php" class="stat-card" style="border-color:rgba(96,165,250,.2)">
            <div class="stat-icon-box" style="background:rgba(96,165,250,.12)"><i class="fas fa-photo-film" style="color:#60a5fa"></i></div>
            <div class="stat-number" style="color:#60a5fa"><?= $stats['gallery'] ?></div>
            <div class="stat-label">Gallery Active</div>
            <div class="stat-sub"><?= $stats['gallery']+$stats['gallery_hidden'] ?> total · <span class="stat-hl"><?= $stats['gallery_hidden'] ?> hidden</span></div>
        </a>
    </div>

    <div class="col-6 col-lg-2">
        <a href="videos/manage.php" class="stat-card" style="border-color:rgba(244,114,182,.2)">
            <div class="stat-icon-box" style="background:rgba(244,114,182,.12)"><i class="fas fa-circle-play" style="color:#f472b6"></i></div>
            <div class="stat-number" style="color:#f472b6"><?= $stats['videos'] ?></div>
            <div class="stat-label">Videos Active</div>
            <div class="stat-sub"><?= $stats['videos']+$stats['videos_hidden'] ?> total · <span class="stat-hl"><?= $stats['videos_hidden'] ?> hidden</span></div>
        </a>
    </div>

    <div class="col-6 col-lg-2">
        <a href="products/manage.php" class="stat-card" style="border-color:rgba(52,211,153,.2)">
            <div class="stat-icon-box" style="background:rgba(52,211,153,.12)"><i class="fas fa-cubes" style="color:#34d399"></i></div>
            <div class="stat-number" style="color:#34d399"><?= $stats['products'] ?></div>
            <div class="stat-label">Products Active</div>
            <div class="stat-sub"><?= $stats['products']+$stats['products_hidden'] ?> total · <span class="stat-hl"><?= $stats['products_hidden'] ?> hidden</span></div>
        </a>
    </div>

    <div class="col-6 col-lg-2">
        <a href="services/manage.php" class="stat-card" style="border-color:rgba(251,191,36,.2)">
            <div class="stat-icon-box" style="background:rgba(251,191,36,.12)"><i class="fas fa-screwdriver-wrench" style="color:#fbbf24"></i></div>
            <div class="stat-number" style="color:#fbbf24"><?= $stats['services'] ?></div>
            <div class="stat-label">Services Active</div>
            <div class="stat-sub"><?= $stats['services']+$stats['services_hidden'] ?> total · <span class="stat-hl"><?= $stats['services_hidden'] ?> hidden</span></div>
        </a>
    </div>

    <div class="col-6 col-lg-2">
        <a href="blogs/manage.php" class="stat-card" style="border-color:rgba(167,139,250,.2)">
            <div class="stat-icon-box" style="background:rgba(167,139,250,.12)"><i class="fas fa-pen-nib" style="color:#a78bfa"></i></div>
            <div class="stat-number" style="color:#a78bfa"><?= $stats['blogs'] ?></div>
            <div class="stat-label">Blogs Active</div>
            <div class="stat-sub"><?= $stats['blogs']+$stats['blogs_hidden'] ?> total · <span style="color:#fbbf24"><i class="fas fa-star" style="font-size:8px"></i> <?= $stats['blogs_featured'] ?> featured</span></div>
        </a>
    </div>

    <div class="col-6 col-lg-2">
        <a href="projects/manage.php" class="stat-card" style="border-color:rgba(251,113,133,.2)">
            <div class="stat-icon-box" style="background:rgba(251,113,133,.12)"><i class="fas fa-solar-panel" style="color:#fb7185"></i></div>
            <div class="stat-number" style="color:#fb7185"><?= $stats['projects'] ?></div>
            <div class="stat-label">Projects Active</div>
            <div class="stat-sub"><?= $stats['projects']+$stats['projects_hidden'] ?> total · <span class="stat-hl"><?= $stats['projects_hidden'] ?> hidden</span></div>
        </a>
    </div>

</div>

<!-- ═══════════════════════
     QUICK ACTIONS
═══════════════════════ -->
<div class="adm-card mb-3">
    <div class="s-head"><i class="fas fa-bolt"></i> Quick Actions</div>
    <div class="row g-2">
        <?php
        $actions = [
            ['gallery/manage.php',  'fa-cloud-arrow-up',     'Upload Image',  'Gallery mein add karo'],
            ['videos/manage.php',   'fa-circle-play',        'Add Video',     'YouTube ya upload'],
            ['products/manage.php', 'fa-cubes',              'Add Product',   'Naya product listing'],
            ['services/manage.php', 'fa-screwdriver-wrench', 'Add Service',   'Service card add karo'],
            ['blogs/manage.php',    'fa-pen-nib',            'Write Blog',    'Blog article likhao'],
            ['projects/manage.php', 'fa-solar-panel',        'Add Project',   'Project card add karo'],
            ['content/manage.php',  'fa-file-pen',           'Page Text',     'Hero, About etc.'],
            ['hero/manage.php',     'fa-panorama',           'Hero Banners',  'Banners change karo'],
        ];
        foreach ($actions as [$href,$icon,$label,$desc]): ?>
        <div class="col-4 col-sm-3 col-md-3" style="flex:1;min-width:90px;max-width:140px">
            <a href="<?= $href ?>" class="q-btn">
                <i class="fas <?= $icon ?>"></i>
                <span class="qt"><?= $label ?></span>
                <span class="qs"><?= $desc ?></span>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ═══════════════════════
     ROW 1: GALLERY + VIDEOS
═══════════════════════ -->
<div class="row g-3 mb-3">

    <div class="col-12 col-lg-8">
        <div class="adm-card h-100">
            <div class="s-head"><i class="fas fa-photo-film"></i> Recent Gallery <a href="gallery/manage.php">Manage All →</a></div>
            <?php if (empty($recentGallery)): ?>
            <div class="empty"><i class="fas fa-photo-film"></i>Abhi koi image nahi.<br><a href="gallery/manage.php">Pehli image upload karo →</a></div>
            <?php else: ?>
            <div class="g-grid">
                <?php foreach ($recentGallery as $img):
                    $src = galleryImg($img);
                ?>
                <div>
                    <div class="g-wrap">
                        <?php if ($src): ?>
                        <img src="<?= htmlspecialchars($src) ?>"
                             class="g-img"
                             alt="<?= htmlspecialchars($img['title'] ?: '') ?>"
                             loading="lazy"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <div class="g-fallback" style="display:none"><i class="fas fa-image"></i></div>
                        <?php else: ?>
                        <div class="g-fallback"><i class="fas fa-image"></i></div>
                        <?php endif; ?>
                    </div>
                    <?php if ($img['title']): ?>
                    <div class="g-caption"><?= htmlspecialchars($img['title']) ?></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="adm-card h-100">
            <div class="s-head"><i class="fas fa-circle-play"></i> Recent Videos <a href="videos/manage.php">Manage All →</a></div>
            <?php if (empty($recentVideos)): ?>
            <div class="empty"><i class="fas fa-circle-play"></i>Koi video nahi.<br><a href="videos/manage.php">Pehla video add karo →</a></div>
            <?php else: ?>
            <?php foreach ($recentVideos as $v): ?>
            <div class="v-row">
                <?php if (!empty($v['thumbnail'])): ?>
                    <img src="<?= htmlspecialchars($v['thumbnail']) ?>" class="v-thumb" loading="lazy" onerror="this.style.display='none'">
                <?php else: ?>
                    <div class="v-no-thumb"><i class="fas fa-film" style="color:var(--text-muted)"></i></div>
                <?php endif; ?>
                <div style="flex:1;min-width:0">
                    <div class="d-title"><?= htmlspecialchars($v['title'] ?? '') ?></div>
                    <div class="d-sub">
                        <?php if (($v['type']??'')==='youtube'): ?>
                            <i class="fab fa-youtube" style="color:#f87171"></i> YouTube
                        <?php else: ?>
                            <i class="fas fa-file-video" style="color:#93c5fd"></i> Uploaded
                        <?php endif; ?>
                        <?php if (!empty($v['section'])): ?>· <?= htmlspecialchars($v['section']) ?><?php endif; ?>
                    </div>
                </div>
                <span class="<?= !empty($v['is_active']) ? 'badge-active' : 'badge-inactive' ?>" style="flex-shrink:0">
                    <?= !empty($v['is_active']) ? 'Live' : 'Off' ?>
                </span>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- ═══════════════════════
     ROW 2: PRODUCTS + SERVICES
═══════════════════════ -->
<div class="row g-3 mb-3">

    <!-- Products -->
    <div class="col-12 col-lg-6">
        <div class="adm-card h-100">
            <div class="s-head"><i class="fas fa-cubes"></i> Recent Products <a href="products/manage.php">Manage All →</a></div>
            <?php if (empty($recentProducts)): ?>
            <div class="empty"><i class="fas fa-cubes"></i>Koi product nahi.<br><a href="products/manage.php">Add karo →</a></div>
            <?php else: ?>
            <?php foreach ($recentProducts as $p):
                $psrc = resolveImg($p, 'products');
            ?>
            <div class="d-row">
                <?php if ($psrc): ?>
                    <img src="<?= htmlspecialchars($psrc) ?>" class="d-thumb" loading="lazy"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                    <div class="d-icon" style="display:none"><i class="fas fa-cubes"></i></div>
                <?php else: ?>
                    <div class="d-icon"><i class="fas fa-cubes"></i></div>
                <?php endif; ?>
                <div style="flex:1;min-width:0">
                    <div class="d-title"><?= htmlspecialchars($p['name'] ?? '') ?></div>
                    <div class="d-sub">
                        <span class="badge-cat"><?= htmlspecialchars($p['category'] ?: 'General') ?></span>
                        <?php if (!empty($p['price'])): ?><span>₹<?= number_format((float)$p['price'],0) ?></span><?php endif; ?>
                    </div>
                </div>
                <div class="d-right">
                    <span class="<?= !empty($p['is_active']) ? 'badge-active' : 'badge-inactive' ?>"><?= !empty($p['is_active']) ? 'Active' : 'Hidden' ?></span>
                    <a href="products/manage.php?edit=<?= $p['id'] ?>" class="d-edit">Edit →</a>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Services -->
    <div class="col-12 col-lg-6">
        <div class="adm-card h-100">
            <div class="s-head"><i class="fas fa-screwdriver-wrench"></i> Services <a href="services/manage.php">Manage All →</a></div>
            <?php if (empty($recentServices)): ?>
            <div class="empty"><i class="fas fa-screwdriver-wrench"></i>Koi service nahi.<br><a href="services/manage.php">Add karo →</a></div>
            <?php else: ?>
            <div class="svc-grid">
                <?php foreach ($recentServices as $sv):
                    $svActive = !empty($sv['is_active']);
                    $svColor  = $svActive ? '#34d399' : '#6b7280';
                    $svBg     = $svActive ? 'rgba(52,211,153,.12)' : 'rgba(107,114,128,.1)';
                    // Icon may be "fa-solar-panel" or "fa-solid fa-solar-panel" etc.
                    $svIcon   = $sv['icon'] ?? 'fa-solar-panel';
                    $svIconClass = (strpos($svIcon,'fa-solid') !== false || strpos($svIcon,'fas ') !== false || strpos($svIcon,'fab ') !== false)
                                  ? $svIcon
                                  : 'fas ' . ltrim($svIcon, 'fa-' );
                    // Safe: just prefix fas if starts with fa-
                    $svIconClass = preg_match('/^fa[sbrld]? /', $svIcon) ? $svIcon : 'fas ' . $svIcon;
                ?>
                <a href="services/manage.php?edit=<?= $sv['id'] ?>" class="svc-card-mini">
                    <div class="svc-card-mini-icon" style="background:<?= $svBg ?>;color:<?= $svColor ?>">
                        <i class="<?= htmlspecialchars($svIconClass) ?>"></i>
                    </div>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:12px;font-weight:600;color:var(--text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($sv['title'] ?? '') ?></div>
                        <div style="display:flex;gap:5px;align-items:center;margin-top:3px;flex-wrap:wrap">
                            <?php if (!empty($sv['badge'])): ?>
                            <span style="font-size:9.5px;background:rgba(96,165,250,.1);border:1px solid rgba(96,165,250,.2);border-radius:20px;padding:1px 7px;color:var(--accent2)"><?= htmlspecialchars($sv['badge']) ?></span>
                            <?php endif; ?>
                            <span class="<?= $svActive ? 'badge-active' : 'badge-inactive' ?>" style="font-size:9px"><?= $svActive ? 'Active' : 'Hidden' ?></span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php if (($stats['services'] + $stats['services_hidden']) > 6): ?>
            <div style="text-align:center;margin-top:10px">
                <a href="services/manage.php" style="font-size:12px;color:var(--accent2);text-decoration:none">View All <?= $stats['services']+$stats['services_hidden'] ?> Services →</a>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- ═══════════════════════
     ROW 3: BLOGS + PROJECTS
═══════════════════════ -->
<div class="row g-3 mb-3">

    <!-- Blogs -->
    <div class="col-12 col-lg-6">
        <div class="adm-card h-100">
            <div class="s-head"><i class="fas fa-pen-nib"></i> Recent Blogs <a href="blogs/manage.php">Manage All →</a></div>
            <?php if (empty($recentBlogs)): ?>
            <div class="empty"><i class="fas fa-pen-nib"></i>Koi blog nahi.<br><a href="blogs/manage.php">Add karo →</a></div>
            <?php else: ?>
            <?php foreach ($recentBlogs as $b):
                $bSrc  = resolveImg($b, 'gallery');
                $bIcon = $b['icon'] ?? 'fas fa-solar-panel';
                $bFeat = !empty($b['is_featured']);
            ?>
            <div class="d-row">
                <?php if ($bSrc): ?>
                    <img src="<?= htmlspecialchars($bSrc) ?>" class="d-thumb" loading="lazy"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                    <div class="d-icon" style="display:none"><i class="<?= htmlspecialchars($bIcon) ?>"></i></div>
                <?php else: ?>
                    <div class="d-icon"><i class="<?= htmlspecialchars($bIcon) ?>"></i></div>
                <?php endif; ?>
                <div style="flex:1;min-width:0">
                    <div class="d-title">
                        <?php if ($bFeat): ?><i class="fas fa-star blog-star"></i><?php endif; ?>
                        <?= htmlspecialchars($b['title'] ?? '') ?>
                    </div>
                    <div class="d-sub">
                        <span class="cat-mini"><?= htmlspecialchars($b['category'] ?? '') ?></span>
                        <?php if (!empty($b['read_time'])): ?><span><i class="fas fa-clock" style="font-size:9px"></i> <?= htmlspecialchars($b['read_time']) ?></span><?php endif; ?>
                        <?php if (!empty($b['views'])): ?><span><i class="fas fa-eye" style="font-size:9px"></i> <?= htmlspecialchars($b['views']) ?></span><?php endif; ?>
                    </div>
                </div>
                <div class="d-right">
                    <span class="<?= !empty($b['is_active']) ? 'badge-active' : 'badge-inactive' ?>"><?= !empty($b['is_active']) ? 'Active' : 'Hidden' ?></span>
                    <a href="blogs/manage.php?edit=<?= $b['id'] ?>" class="d-edit">Edit →</a>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Projects -->
    <div class="col-12 col-lg-6">
        <div class="adm-card h-100">
            <div class="s-head"><i class="fas fa-solar-panel"></i> Recent Projects <a href="projects/manage.php">Manage All →</a></div>
            <?php if (empty($recentProjects)): ?>
            <div class="empty"><i class="fas fa-solar-panel"></i>Koi project nahi.<br><a href="projects/manage.php">Add karo →</a></div>
            <?php else: ?>
            <?php foreach ($recentProjects as $pr):
                $prSrc  = resolveImg($pr, 'gallery');
                $prIcon = $pr['icon'] ?? 'fas fa-solar-panel';
            ?>
            <div class="d-row">
                <?php if ($prSrc): ?>
                    <img src="<?= htmlspecialchars($prSrc) ?>" class="d-thumb" loading="lazy"
                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                    <div class="d-icon" style="display:none"><i class="<?= htmlspecialchars($prIcon) ?>"></i></div>
                <?php else: ?>
                    <div class="d-icon"><i class="<?= htmlspecialchars($prIcon) ?>"></i></div>
                <?php endif; ?>
                <div style="flex:1;min-width:0">
                    <div class="d-title"><?= htmlspecialchars($pr['title'] ?? '') ?></div>
                    <div class="d-sub">
                        <span class="proj-pill"><?= htmlspecialchars($pr['category'] ?? '') ?></span>
                    </div>
                </div>
                <div class="d-right">
                    <span class="<?= !empty($pr['is_active']) ? 'badge-active' : 'badge-inactive' ?>"><?= !empty($pr['is_active']) ? 'Active' : 'Hidden' ?></span>
                    <a href="projects/manage.php?edit=<?= $pr['id'] ?>" class="d-edit">Edit →</a>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- ═══════════════════════
     ADMIN GUIDE
═══════════════════════ -->
<div class="adm-card">
    <div class="s-head"><i class="fas fa-circle-question"></i> Admin Guide</div>
    <div class="row g-3">
        <div class="col-12 col-md-7">
            <?php
            $tips = [
                ['fa-photo-film',        '#60a5fa', 'Gallery Images',   'Upload karo → website pe API se automatically load hongi'],
                ['fa-pen-nib',           '#a78bfa', 'Blogs',            'Blog articles likhao — Featured mark karo homepage highlight ke liye'],
                ['fa-solar-panel',       '#fb7185', 'Projects',         'Sector-wise projects add karo — 12 categories available hain'],
                ['fa-screwdriver-wrench','#fbbf24', 'Services',         'Services page dynamic — admin se edit karo bina code chhue'],
                ['fa-toggle-off',        '#fb923c', 'Hide / Show',      'Koi bhi item temporarily hide karo — delete kiye bina'],
            ];
            foreach ($tips as [$icon,$color,$title,$tip]): ?>
            <div class="tip-row">
                <div class="tip-icon" style="background:<?= $color ?>18"><i class="fas <?= $icon ?>" style="color:<?= $color ?>"></i></div>
                <div>
                    <div style="font-size:13px;font-weight:700;color:var(--text);margin-bottom:2px"><?= $title ?></div>
                    <div style="font-size:11.5px;color:var(--text-muted);line-height:1.5"><?= $tip ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="col-12 col-md-5">
            <div style="background:rgba(96,165,250,.05);border:1px solid rgba(96,165,250,.15);border-radius:12px;padding:14px;height:100%">
                <div style="font-size:12px;color:#60a5fa;font-weight:700;margin-bottom:10px;display:flex;align-items:center;gap:7px">
                    <i class="fas fa-code"></i> Frontend API Endpoints
                </div>
                <?php foreach ([
                    ['/api/gallery.php',  'Gallery Images'],
                    ['/api/videos.php',   'Videos'],
                    ['/api/products.php', 'Products'],
                    ['/api/services.php', 'Services'],
                    ['/api/blogs.php',    'Blog Articles'],
                    ['/api/projects.php', 'Projects'],
                ] as [$ep,$lbl]): ?>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:7px">
                    <code style="font-size:10.5px;background:var(--bg);padding:2px 8px;border-radius:5px;color:#34d399;border:1px solid rgba(52,211,153,.15);flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= $ep ?></code>
                    <span style="font-size:10.5px;color:var(--text-muted);white-space:nowrap"><?= $lbl ?></span>
                </div>
                <?php endforeach; ?>
                <div style="margin-top:12px;padding:9px 10px;background:rgba(251,191,36,.07);border:1px solid rgba(251,191,36,.18);border-radius:8px">
                    <div style="font-size:11px;color:#fbbf24;font-weight:600;margin-bottom:3px"><i class="fas fa-lightbulb me-1"></i> Website Dynamic Karna</div>
                    <div style="font-size:10.5px;color:var(--text-muted);line-height:1.6">HTML pages mein <code style="color:#60a5fa;background:var(--bg);padding:1px 5px;border-radius:4px">fetch('/api/...')</code> add karo — content admin se auto sync hoga.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '_layout_end.php'; ?>