<?php
// ═══════════════════════════════════════════════════
//  admin/services/manage.php  —  Services Manager
// ═══════════════════════════════════════════════════

require_once '../../config/db.php';
requireAdminLogin();

$pageTitle  = 'Services Manager';
$activeMenu = 'services';
$depth      = 2;

// ── TABLE SETUP ──────────────────────────────────────
try {
    // Create table WITHOUT updated_at to be safe (it may not exist)
    $pdo->exec("CREATE TABLE IF NOT EXISTS services (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        title      VARCHAR(255) NOT NULL,
        description TEXT,
        icon       VARCHAR(100) DEFAULT 'fa-solar-panel',
        features   TEXT,
        image      VARCHAR(255),
        image_type ENUM('upload','local','url') DEFAULT 'upload',
        badge      VARCHAR(100),
        btn_text   VARCHAR(100) DEFAULT 'Learn More',
        btn_link   VARCHAR(255) DEFAULT 'contact.html',
        is_active  TINYINT(1) DEFAULT 1,
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Add columns if missing (safe migrations)
    $cols = $pdo->query("SHOW COLUMNS FROM services")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('image_type', $cols))
        $pdo->exec("ALTER TABLE services ADD COLUMN image_type ENUM('upload','local','url') DEFAULT 'upload' AFTER image");
    if (!in_array('badge', $cols))
        $pdo->exec("ALTER TABLE services ADD COLUMN badge VARCHAR(100) AFTER image_type");
    if (!in_array('btn_text', $cols))
        $pdo->exec("ALTER TABLE services ADD COLUMN btn_text VARCHAR(100) DEFAULT 'Learn More' AFTER badge");
    if (!in_array('btn_link', $cols))
        $pdo->exec("ALTER TABLE services ADD COLUMN btn_link VARCHAR(255) DEFAULT 'contact.html' AFTER btn_text");
    if (!in_array('sort_order', $cols))
        $pdo->exec("ALTER TABLE services ADD COLUMN sort_order INT DEFAULT 0");
    if (!in_array('is_active', $cols))
        $pdo->exec("ALTER TABLE services ADD COLUMN is_active TINYINT(1) DEFAULT 1");

    // Add updated_at only if it doesn't exist (optional, not used in queries below)
    if (!in_array('updated_at', $cols))
        $pdo->exec("ALTER TABLE services ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");

} catch (Exception $e) {
    die('DB Setup Error: ' . $e->getMessage());
}

// ── SEED DEFAULTS ────────────────────────────────────
function seedDefaults($pdo) {
    try {
        if ((int)$pdo->query("SELECT COUNT(*) FROM services")->fetchColumn() > 0) return;

        $d = [
            [
                'title'       => 'Solar Project Design & Installation',
                'description' => 'We provide expert design and installation of solar power systems for residential, commercial, and industrial applications — delivering quality-assured engineering at every step.',
                'icon'        => 'fa-solar-panel',
                'image'       => 'images/s-1.png',
                'image_type'  => 'local',
                'badge'       => 'Installation',
                'btn_text'    => 'Get Quote',
                'btn_link'    => 'contact.html',
                'features'    => "Residential Solar Systems\nCommercial & Industrial Installations\nCustom System Design & Sizing\nExpert Engineering Support\nQuality Assurance & Compliance\nGrid-tied & Off-grid Solutions",
                'sort_order'  => 1,
            ],
            [
                'title'       => 'Manufacturing',
                'description' => "We manufacture high-quality solar products directly from our own raw materials, meeting our clients' exact technical specifications and quality standards. From battery storage to smart solar kits — built to last.",
                'icon'        => 'fa-industry',
                'image'       => 'images/s-2.png',
                'image_type'  => 'local',
                'badge'       => 'Manufacturing',
                'btn_text'    => 'View Products',
                'btn_link'    => 'products.html',
                'features'    => "In-house Raw Material Sourcing\nBattery Storage Systems\nSolar Lighting & Street Lights\nWater Pumping Systems\nSmart Solar Kits\nISO Certified Products",
                'sort_order'  => 2,
            ],
            [
                'title'       => 'Trading',
                'description' => 'We buy and sell quality solar equipment backed by in-depth market analysis and strong commercial strategies — ensuring our clients always get the best value and the right products.',
                'icon'        => 'fa-exchange-alt',
                'image'       => 'images/s-3.png',
                'image_type'  => 'local',
                'badge'       => 'Trading',
                'btn_text'    => 'Request Supply',
                'btn_link'    => 'contact.html',
                'features'    => "Quality Solar Equipment Procurement\nCompetitive Market Pricing\nBulk Supply for Large Projects\nMarket Analysis & Commercial Strategy\nPanels, Inverters & Accessories\nTrusted Vendor Network",
                'sort_order'  => 3,
            ],
            [
                'title'       => 'Operation & Maintenance Services',
                'description' => 'Comprehensive maintenance, performance monitoring, and 24/7 technical support — ensuring your solar installations run at peak efficiency for their full lifespan.',
                'icon'        => 'fa-tools',
                'image'       => 'https://images.unsplash.com/photo-1581092160562-40aa08e78837?w=800',
                'image_type'  => 'url',
                'badge'       => 'O&M',
                'btn_text'    => 'Contact Support',
                'btn_link'    => 'contact.html',
                'features'    => "Regular Preventive Maintenance\nReal-time Performance Monitoring\n24/7 Technical Support\nEmergency Repairs\nSystem Optimization\nAnnual Service Contracts",
                'sort_order'  => 4,
            ],
            [
                'title'       => 'Solar Consultancy & Technical Support',
                'description' => 'Expert consultation covering feasibility, system sizing, energy audits, and ROI analysis — giving you the confidence to invest wisely in renewable energy.',
                'icon'        => 'fa-clipboard-check',
                'image'       => 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=800',
                'image_type'  => 'url',
                'badge'       => 'Consultancy',
                'btn_text'    => 'Get Consultation',
                'btn_link'    => 'contact.html',
                'features'    => "Feasibility Studies & Site Assessment\nSystem Sizing & Load Analysis\nROI & Payback Analysis\nEnergy Audit & Savings Report\nTechnical Guidance & Documentation\nProject Planning & Permitting Support",
                'sort_order'  => 5,
            ],
            [
                'title'       => 'Research & Innovation',
                'description' => 'We continuously explore new technology innovations and field research, collaborating with companies to identify and implement the emerging solar advancements that drive better outcomes for our clients.',
                'icon'        => 'fa-flask',
                'image'       => 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?w=800',
                'image_type'  => 'url',
                'badge'       => 'Research',
                'btn_text'    => 'Learn More',
                'btn_link'    => 'contact.html',
                'features'    => "New Technology Innovation\nField Research & Testing\nEfficiency Optimization Studies\nCollaboration with Industry Partners\nProduct Development Pipeline\nFuture Energy Solutions",
                'sort_order'  => 6,
            ],
        ];

        $st = $pdo->prepare("
            INSERT INTO services (title, description, icon, image, image_type, badge, btn_text, btn_link, features, sort_order, is_active)
            VALUES (:title, :description, :icon, :image, :image_type, :badge, :btn_text, :btn_link, :features, :sort_order, 1)
        ");
        foreach ($d as $row) {
            $st->execute($row);
        }
    } catch (Exception $e) {
        // Seed failed silently
    }
}
seedDefaults($pdo);

// ── HELPER ───────────────────────────────────────────
function getImgSrc($svc) {
    if (empty($svc['image'])) return '';
    $type = $svc['image_type'] ?? 'upload';
    if ($type === 'url')   return $svc['image'];
    if ($type === 'local') return '../../' . $svc['image'];
    return UPLOAD_URL . 'gallery/' . $svc['image'];
}

// ── ACTIONS ──────────────────────────────────────────

// DELETE
if (isset($_GET['delete'])) {
    try {
        $id  = (int)$_GET['delete'];
        $r   = $pdo->prepare("SELECT image, image_type FROM services WHERE id = ?");
        $r->execute([$id]);
        $row = $r->fetch();
        if ($row && ($row['image_type'] ?? '') === 'upload' && !empty($row['image'])) {
            $fp = UPLOAD_PATH . 'gallery/' . $row['image'];
            if (file_exists($fp)) unlink($fp);
        }
        $pdo->prepare("DELETE FROM services WHERE id = ?")->execute([$id]);
        setFlash('success', 'Service deleted successfully.');
    } catch (Exception $e) {
        setFlash('danger', 'Delete failed: ' . $e->getMessage());
    }
    header('Location: manage.php');
    exit;
}

// TOGGLE ACTIVE
if (isset($_GET['toggle'])) {
    try {
        $pdo->prepare("UPDATE services SET is_active = 1 - is_active WHERE id = ?")->execute([(int)$_GET['toggle']]);
        setFlash('success', 'Service visibility updated.');
    } catch (Exception $e) {
        setFlash('danger', 'Toggle failed: ' . $e->getMessage());
    }
    header('Location: manage.php');
    exit;
}

// MOVE UP / DOWN
if (isset($_GET['moveup']) || isset($_GET['movedown'])) {
    try {
        $id  = (int)($_GET['moveup'] ?? $_GET['movedown']);
        $dir = isset($_GET['moveup']) ? 'up' : 'down';

        $q = $pdo->prepare("SELECT sort_order FROM services WHERE id = ?");
        $q->execute([$id]);
        $cur = (int)$q->fetchColumn();

        if ($dir === 'up') {
            $q2 = $pdo->prepare("SELECT id, sort_order FROM services WHERE sort_order < ? ORDER BY sort_order DESC LIMIT 1");
        } else {
            $q2 = $pdo->prepare("SELECT id, sort_order FROM services WHERE sort_order > ? ORDER BY sort_order ASC LIMIT 1");
        }
        $q2->execute([$cur]);
        $sw = $q2->fetch();

        if ($sw) {
            $pdo->prepare("UPDATE services SET sort_order = ? WHERE id = ?")->execute([$sw['sort_order'], $id]);
            $pdo->prepare("UPDATE services SET sort_order = ? WHERE id = ?")->execute([$cur, $sw['id']]);
        }
    } catch (Exception $e) {
        setFlash('danger', 'Sort failed: ' . $e->getMessage());
    }
    header('Location: manage.php');
    exit;
}

// REMOVE IMAGE
if (isset($_GET['remove_image'])) {
    try {
        $id  = (int)$_GET['remove_image'];
        $r   = $pdo->prepare("SELECT image, image_type FROM services WHERE id = ?");
        $r->execute([$id]);
        $row = $r->fetch();
        if ($row && ($row['image_type'] ?? '') === 'upload' && !empty($row['image'])) {
            $fp = UPLOAD_PATH . 'gallery/' . $row['image'];
            if (file_exists($fp)) unlink($fp);
        }
        $pdo->prepare("UPDATE services SET image = NULL, image_type = 'upload' WHERE id = ?")->execute([$id]);
        setFlash('success', 'Image removed successfully.');
    } catch (Exception $e) {
        setFlash('danger', 'Remove image failed: ' . $e->getMessage());
    }
    header('Location: manage.php?edit=' . (int)$_GET['remove_image']);
    exit;
}

// ADD / UPDATE (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title   = trim($_POST['title']       ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $icon    = trim($_POST['icon']        ?? 'fa-solar-panel');
        $feats   = trim($_POST['features']    ?? '');
        $badge   = trim($_POST['badge']       ?? '');
        $btnTxt  = trim($_POST['btn_text']    ?? 'Learn More');
        $btnLnk  = trim($_POST['btn_link']    ?? 'contact.html');
        $editId  = (int)($_POST['edit_id']    ?? 0);
        $imgName = $_POST['existing_image']      ?? '';
        $imgType = $_POST['existing_image_type'] ?? 'upload';

        // Handle file upload
        if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
            $f = $_FILES['image'];
            $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
            if (in_array($f['type'], $allowed) && $f['size'] <= 8 * 1024 * 1024) {
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                $nn  = 'svc_' . uniqid() . '.' . $ext;
                $dir = UPLOAD_PATH . 'gallery/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                if (move_uploaded_file($f['tmp_name'], $dir . $nn)) {
                    // Delete old uploaded image
                    if ($imgType === 'upload' && !empty($imgName) && file_exists($dir . $imgName)) {
                        unlink($dir . $imgName);
                    }
                    $imgName = $nn;
                    $imgType = 'upload';
                }
            } else {
                setFlash('danger', 'Upload failed: invalid type or file exceeds 8MB.');
                header('Location: manage.php' . ($editId ? '?edit=' . $editId : ''));
                exit;
            }
        } elseif (!empty($_POST['image_url'])) {
            $imgName = trim($_POST['image_url']);
            $imgType = 'url';
        }
        // If "none" tab — keep existing image

        if (empty($title)) {
            setFlash('danger', 'Title is required.');
            header('Location: manage.php' . ($editId ? '?edit=' . $editId : ''));
            exit;
        }

        if ($editId > 0) {
            // ── UPDATE — no updated_at reference ──
            $stmt = $pdo->prepare("
                UPDATE services
                SET title       = ?,
                    description = ?,
                    icon        = ?,
                    features    = ?,
                    image       = ?,
                    image_type  = ?,
                    badge       = ?,
                    btn_text    = ?,
                    btn_link    = ?
                WHERE id = ?
            ");
            $stmt->execute([$title, $desc, $icon, $feats, $imgName, $imgType, $badge, $btnTxt, $btnLnk, $editId]);
            setFlash('success', 'Service updated successfully!');
        } else {
            // ── INSERT new ──
            $mo = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM services")->fetchColumn();
            $stmt = $pdo->prepare("
                INSERT INTO services (title, description, icon, features, image, image_type, badge, btn_text, btn_link, sort_order, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([$title, $desc, $icon, $feats, $imgName, $imgType, $badge, $btnTxt, $btnLnk, $mo + 1]);
            setFlash('success', 'Service added successfully!');
        }
    } catch (Exception $e) {
        setFlash('danger', 'Save failed: ' . $e->getMessage());
    }

    header('Location: manage.php');
    exit;
}

// ── DATA FETCH ───────────────────────────────────────
try {
    $services = $pdo->query("SELECT * FROM services ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $services = [];
}

$editSvc = null;
if (isset($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([(int)$_GET['edit']]);
        $tmp = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($tmp) $editSvc = $tmp;
    } catch (Exception $e) {
        // edit fetch failed
    }
}

// ── PRE-COMPUTE FORM VALUES ──────────────────────────
$isEdit    = ($editSvc !== null);
$fTitle    = $isEdit ? htmlspecialchars($editSvc['title']       ?? '')                 : '';
$fBadge    = $isEdit ? htmlspecialchars($editSvc['badge']       ?? '')                 : '';
$fIcon     = $isEdit ? htmlspecialchars($editSvc['icon']        ?? 'fa-solar-panel')   : 'fa-solar-panel';
$fBtnText  = $isEdit ? htmlspecialchars($editSvc['btn_text']    ?? 'Learn More')       : 'Learn More';
$fBtnLink  = $isEdit ? ($editSvc['btn_link'] ?? 'contact.html')                        : 'contact.html';
$fDesc     = $isEdit ? htmlspecialchars($editSvc['description'] ?? '')                 : '';
$fFeatures = $isEdit ? htmlspecialchars($editSvc['features']    ?? '')                 : '';
$fEditId   = $isEdit ? (int)$editSvc['id']                                             : 0;
$fExImg    = $isEdit ? htmlspecialchars($editSvc['image']       ?? '')                 : '';
$fExType   = $isEdit ? htmlspecialchars($editSvc['image_type']  ?? 'upload')           : 'upload';
$fHdIcon   = $isEdit ? 'fa-pen-to-square' : 'fa-circle-plus';
$fHdTitle  = $isEdit ? 'Edit Service'     : 'Add New Service';
$fBtnLbl   = $isEdit ? 'Update Service'   : 'Add Service';
$fEditTitle= $isEdit ? htmlspecialchars($editSvc['title'] ?? '') : '';

$hasImg    = $isEdit && !empty($editSvc['image']);
$imgSrcEsc = $hasImg ? htmlspecialchars(getImgSrc($editSvc)) : '';
$imgPathE  = $hasImg ? htmlspecialchars($editSvc['image'])   : '';
$imgTypeV  = $isEdit ? ($editSvc['image_type'] ?? 'upload')  : 'upload';

$imgTypeLbl = ['upload' => 'Admin Uploaded', 'local' => 'Default Image', 'url' => 'External URL'];
$imgTLbl    = $imgTypeLbl[$imgTypeV] ?? 'Unknown';
$imgTIco    = $imgTypeV === 'url' ? 'fa-link' : ($imgTypeV === 'local' ? 'fa-image' : 'fa-cloud-arrow-up');
$imgTBadge  = $imgTypeV === 'url' ? 'img-badge-url' : ($imgTypeV === 'local' ? 'img-badge-local' : 'img-badge-upload');

$btnLinks = [
    'contact.html'  => 'Contact Page',
    'products.html' => 'Products Page',
    'services.html' => 'Services Page',
    'about.html'    => 'About Page',
    'gallery.html'  => 'Gallery Page',
    'index.html'    => 'Home Page',
];
$total = count($services);

include '../_layout.php';
?>

<style>
.icon-preview{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:10px;background:linear-gradient(135deg,rgba(96,165,250,.12),rgba(52,211,153,.08));border:1px solid rgba(96,165,250,.25);font-size:19px;color:var(--accent2);flex-shrink:0;}
.icon-input-wrap{display:flex;gap:10px;align-items:flex-end;}.icon-input-wrap .form-control{flex:1;}
.img-manager{background:var(--surface2);border:1px solid var(--border);border-radius:12px;overflow:hidden;margin-bottom:14px;}
.img-manager-header{display:flex;align-items:center;justify-content:space-between;padding:11px 14px;border-bottom:1px solid var(--border);background:rgba(255,255,255,.03);}
.img-manager-body{padding:14px;display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap;}
.img-manager-preview{flex-shrink:0;position:relative;width:130px;}
.img-manager-preview img{width:130px;height:90px;object-fit:cover;border-radius:10px;border:1px solid var(--border);display:block;}
.img-no-img{width:130px;height:90px;background:var(--surface);border:2px dashed var(--border2);border-radius:10px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;color:var(--text-muted);font-size:11px;}
.img-no-img i{font-size:24px;opacity:.4;}
.img-badge{position:absolute;bottom:-8px;left:50%;transform:translateX(-50%);font-size:9.5px;font-weight:700;padding:2px 8px;border-radius:20px;white-space:nowrap;}
.img-badge-upload{background:rgba(52,211,153,.15);color:#34d399;border:1px solid rgba(52,211,153,.25);}
.img-badge-local{background:rgba(96,165,250,.15);color:#60a5fa;border:1px solid rgba(96,165,250,.25);}
.img-badge-url{background:rgba(251,191,36,.15);color:#fbbf24;border:1px solid rgba(251,191,36,.25);}
.img-info-box{flex:1;min-width:0;}
.img-info-path{font-size:10.5px;color:var(--text-muted);font-family:monospace;word-break:break-all;margin-bottom:10px;padding:5px 8px;background:var(--surface);border-radius:6px;border:1px solid var(--border);}
.btn-remove-img{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;font-size:11.5px;font-weight:600;background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);color:#f87171;cursor:pointer;text-decoration:none;transition:all .2s;}
.btn-remove-img:hover{background:rgba(239,68,68,.18);color:#fca5a5;}
.img-tabs{display:flex;border:1px solid var(--border2);border-radius:10px;overflow:hidden;margin-bottom:14px;}
.img-tab{flex:1;padding:10px 6px;text-align:center;background:var(--surface2);border:none;color:var(--text-muted);font-size:11.5px;font-weight:600;cursor:pointer;transition:all .2s;border-right:1px solid var(--border2);}
.img-tab:last-child{border-right:none;}
.img-tab.active{background:linear-gradient(135deg,rgba(96,165,250,.12),rgba(52,211,153,.08));color:var(--text);}
.img-tab i{display:block;font-size:16px;margin-bottom:3px;color:var(--accent2);}
.img-tab-pane{display:none;}.img-tab-pane.active{display:block;}
.up-preview{display:none;margin-top:10px;padding:10px;background:var(--surface2);border:1px solid rgba(52,211,153,.2);border-radius:8px;}
.up-preview img{height:80px;object-fit:cover;border-radius:7px;border:1px solid var(--border);display:block;margin-bottom:5px;}
.up-preview small{color:#34d399;font-size:11px;}
.icon-only-box{background:var(--surface2);border:2px dashed var(--border2);border-radius:10px;padding:24px;text-align:center;color:var(--text-muted);font-size:13px;}
.icon-only-box i{font-size:30px;display:block;margin-bottom:8px;opacity:.4;color:var(--accent2);}
.sec-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;color:var(--text-muted);margin:20px 0 10px;padding-bottom:6px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:7px;}
.sec-label i{color:var(--accent2);font-size:11px;}
.edit-banner{background:rgba(251,191,36,.07);border:1px solid rgba(251,191,36,.2);border-radius:10px;padding:10px 14px;margin-bottom:16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.edit-banner-text{font-size:13px;color:#fbbf24;font-weight:600;flex:1;}
.hint-box{background:rgba(96,165,250,.06);border:1px solid rgba(96,165,250,.18);border-radius:10px;padding:10px 14px;margin-bottom:16px;font-size:12px;color:rgba(147,197,253,.85);display:flex;gap:9px;align-items:flex-start;}
.hint-box i{flex-shrink:0;margin-top:2px;color:var(--accent2);}
.svc-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:10px;}
.adm-table{min-width:660px;}
.sort-arrows{display:flex;flex-direction:column;gap:2px;}
.sort-btn{background:var(--surface2);border:1px solid var(--border2);color:var(--text-muted);border-radius:5px;padding:3px 7px;font-size:10px;cursor:pointer;transition:all .15s;text-decoration:none;display:flex;align-items:center;justify-content:center;min-width:26px;}
.sort-btn:hover{background:rgba(255,255,255,.08);color:var(--text);}
.svc-card-list{display:none;}
.svc-card{background:var(--surface2);border:1px solid var(--border);border-radius:12px;padding:13px;display:flex;gap:12px;align-items:flex-start;margin-bottom:10px;}
.svc-card:last-child{margin-bottom:0;}
.svc-card-thumb{width:76px;height:58px;object-fit:cover;border-radius:8px;border:1px solid var(--border);flex-shrink:0;}
.svc-card-icon-box{width:76px;height:58px;background:var(--surface);border:1px solid var(--border);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:24px;color:var(--accent2);}
.svc-card-info{flex:1;min-width:0;}
.svc-card-name{font-size:13.5px;font-weight:700;color:var(--text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-bottom:5px;}
.svc-card-meta{display:flex;gap:7px;align-items:center;flex-wrap:wrap;margin-bottom:8px;}
.svc-card-actions{display:flex;gap:7px;flex-wrap:wrap;}
.empty-state{text-align:center;padding:44px 20px;color:var(--text-muted);}
.empty-state i{font-size:44px;opacity:.12;display:block;margin-bottom:12px;}
.flash-msg{padding:10px 16px;border-radius:8px;margin-bottom:16px;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;}
.flash-success{background:rgba(52,211,153,.1);border:1px solid rgba(52,211,153,.25);color:#34d399;}
.flash-danger{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);color:#f87171;}
@media(max-width:991.98px){.svc-table-wrap{display:none;}.svc-card-list{display:block;}}
@media(max-width:575.98px){.svc-card-thumb,.svc-card-icon-box{width:60px;height:50px;}.icon-input-wrap{flex-direction:column;align-items:stretch;}.img-tabs{flex-direction:column;}.img-manager-body{flex-direction:column;}.img-manager-preview,.img-manager-preview img{width:100%;}.img-no-img{width:100%;}}
</style>

<!-- PAGE HEADER -->
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <h2 style="font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;color:var(--text);margin:0">
        <i class="fa-solid fa-screwdriver-wrench me-2" style="color:var(--accent2)"></i>Services Manager
    </h2>
    <span style="background:var(--surface2);border:1px solid var(--border2);border-radius:20px;padding:3px 12px;font-size:11.5px;color:var(--accent);display:inline-flex;align-items:center;gap:6px">
        <i class="fa-solid fa-layer-group"></i> <?= $total ?> services
    </span>
</div>

<?php
$_flash = getFlash();
if ($_flash):
    $_fType = $_flash['type'] ?? 'success';
    $_fIco  = $_fType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation';
    echo '<div class="flash-msg flash-' . htmlspecialchars($_fType) . '">'
       . '<i class="fa-solid ' . $_fIco . '"></i> '
       . htmlspecialchars($_flash['msg'] ?? '')
       . '</div>';
endif;
?>

<!-- ═══════════ FORM ═══════════ -->
<div class="adm-card mb-3" id="svcFormCard">

<?php if ($isEdit): ?>
<div class="edit-banner">
    <i class="fa-solid fa-pen-to-square" style="color:#fbbf24"></i>
    <span class="edit-banner-text">Editing: <strong><?= $fEditTitle ?></strong></span>
    <a href="manage.php" class="btn-adm-ghost" style="font-size:12px"><i class="fa-solid fa-xmark"></i> Cancel</a>
</div>
<?php else: ?>
<div class="hint-box">
    <i class="fa-solid fa-circle-info"></i>
    <div><strong>Tip:</strong> Naya service add karo ya existing service ke edit button pe click karo.</div>
</div>
<?php endif; ?>

<div class="adm-card-title">
    <i class="fa-solid <?= $fHdIcon ?>"></i> <?= $fHdTitle ?>
</div>

<form method="POST" enctype="multipart/form-data">
<?php if ($isEdit): ?>
    <input type="hidden" name="edit_id"             value="<?= $fEditId ?>">
    <input type="hidden" name="existing_image"      value="<?= $fExImg ?>">
    <input type="hidden" name="existing_image_type" value="<?= $fExType ?>">
<?php endif; ?>

    <!-- Basic Info -->
    <div class="sec-label"><i class="fa-solid fa-tag"></i> Basic Info</div>
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label class="form-label">Service Title <span style="color:var(--danger)">*</span></label>
            <input type="text" name="title" class="form-control" required
                   placeholder="e.g. Solar Project Design" value="<?= $fTitle ?>">
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label">Badge Label <small style="color:var(--text-muted);text-transform:none;font-weight:400">(card pe)</small></label>
            <input type="text" name="badge" class="form-control" placeholder="e.g. Installation" value="<?= $fBadge ?>">
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label">Icon <small style="color:var(--text-muted);text-transform:none;font-weight:400">(e.g. fa-solar-panel)</small></label>
            <div class="icon-input-wrap">
                <input type="text" name="icon" id="iconInput" class="form-control"
                       placeholder="fa-solar-panel" value="<?= $fIcon ?>"
                       oninput="updateIconPreview(this.value)">
                <div class="icon-preview" id="iconPreview"><i class="fa-solid <?= $fIcon ?>"></i></div>
            </div>
        </div>
    </div>

    <!-- Image Section -->
    <div class="sec-label"><i class="fa-solid fa-image"></i> Service Image</div>

<?php if ($isEdit): ?>
    <div class="img-manager">
        <div class="img-manager-header">
            <div style="display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-images" style="color:var(--accent2);font-size:13px"></i>
                <span style="font-size:12px;font-weight:700;color:var(--text)">Current Image</span>
            </div>
<?php if ($hasImg): ?>
            <a href="manage.php?remove_image=<?= $fEditId ?>" class="btn-remove-img"
               onclick="return confirm('Image hatao?')">
                <i class="fa-solid fa-trash-can"></i> Remove
            </a>
<?php endif; ?>
        </div>
        <div class="img-manager-body">
            <div class="img-manager-preview">
<?php if ($hasImg): ?>
                <img src="<?= $imgSrcEsc ?>" alt="current"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <div class="img-no-img" style="display:none">
                    <i class="fa-solid fa-triangle-exclamation"></i><span>Error loading</span>
                </div>
                <span class="img-badge <?= $imgTBadge ?>">
                    <i class="fa-solid <?= $imgTIco ?>"></i> <?= $imgTLbl ?>
                </span>
<?php else: ?>
                <div class="img-no-img">
                    <i class="fa-solid fa-image-slash"></i><span>No image</span>
                </div>
                <span class="img-badge" style="background:rgba(156,163,175,.15);color:var(--text-muted);border:1px solid var(--border2)">
                    <i class="fa-solid fa-icons"></i> Icon only
                </span>
<?php endif; ?>
            </div>
            <div class="img-info-box">
<?php if ($hasImg): ?>
                <div class="img-info-path"><i class="fa-solid fa-folder-open me-1" style="color:var(--accent2)"></i><?= $imgPathE ?></div>
<?php else: ?>
                <div class="img-info-path" style="color:var(--text-muted)"><i class="fa-solid fa-circle-info me-1"></i>No image — icon shown on card</div>
<?php endif; ?>
                <p style="font-size:11.5px;color:var(--text-muted);margin:0">
                    <i class="fa-solid fa-arrow-turn-down me-1" style="color:var(--accent2)"></i>Neeche se replace karo ya remove karo.
                </p>
            </div>
        </div>
    </div>
<?php endif; ?>

    <div class="img-tabs">
        <button type="button" class="img-tab active" onclick="switchTab('upload',this)">
            <i class="fa-solid fa-cloud-arrow-up"></i><?= $isEdit ? 'Replace / Upload' : 'Upload' ?>
        </button>
        <button type="button" class="img-tab" onclick="switchTab('url',this)">
            <i class="fa-solid fa-link"></i>URL
        </button>
        <button type="button" class="img-tab" onclick="switchTab('none',this)">
            <i class="fa-solid fa-icons"></i>Icon Only
        </button>
    </div>

    <div class="img-tab-pane active" id="pane-upload">
        <input type="file" name="image" id="imgFileInput" class="form-control"
               accept="image/jpeg,image/jpg,image/png,image/webp,image/gif"
               onchange="previewUpload(this)">
        <small style="color:var(--text-muted);font-size:11px;margin-top:6px;display:block">
            <i class="fa-solid fa-circle-info me-1"></i>JPG PNG WEBP GIF | Max 8MB<?= $isEdit ? ' | Current image replace ho jayegi' : '' ?>
        </small>
        <div class="up-preview" id="upPreviewWrap">
            <img id="upPreviewImg" src="" alt="preview">
            <small><i class="fa-solid fa-circle-check me-1"></i>Ready — save karo</small>
        </div>
    </div>

    <div class="img-tab-pane" id="pane-url">
        <input type="text" name="image_url" id="imageUrlInput" class="form-control"
               placeholder="https://images.unsplash.com/photo-...?w=800"
               oninput="previewUrl(this.value)">
        <small style="color:var(--text-muted);font-size:11px;margin-top:6px;display:block">
            <i class="fa-solid fa-circle-info me-1"></i>Direct image URL paste karo
        </small>
        <div class="up-preview" id="urlPreviewWrap">
            <img id="urlPreviewImg" src="" alt="preview"
                 onerror="document.getElementById('urlPreviewWrap').style.display='none'">
            <small><i class="fa-solid fa-eye me-1"></i>URL preview</small>
        </div>
    </div>

    <div class="img-tab-pane" id="pane-none">
        <div class="icon-only-box"><i class="fa-solid fa-icons"></i>Sirf icon dikhega — image nahi</div>
    </div>

    <!-- Button Settings -->
    <div class="sec-label"><i class="fa-solid fa-arrow-pointer"></i> Button Settings</div>
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label class="form-label">Button Text</label>
            <input type="text" name="btn_text" class="form-control"
                   placeholder="e.g. Get Quote" value="<?= $fBtnText ?>">
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label">Button Link</label>
            <select name="btn_link" class="form-select">
<?php foreach ($btnLinks as $bVal => $bLbl): ?>
                <option value="<?= htmlspecialchars($bVal) ?>"<?= $fBtnLink === $bVal ? ' selected' : '' ?>>
                    <?= htmlspecialchars($bLbl) ?> (<?= htmlspecialchars($bVal) ?>)
                </option>
<?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Content -->
    <div class="sec-label"><i class="fa-solid fa-align-left"></i> Content</div>
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="5"
                      placeholder="Service ke baare mein..."><?= $fDesc ?></textarea>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label">Features <small style="color:var(--text-muted);text-transform:none;font-weight:400">(har line = ek feature)</small></label>
            <textarea name="features" class="form-control" rows="5"
                      placeholder="Feature 1&#10;Feature 2&#10;Feature 3"><?= $fFeatures ?></textarea>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2 flex-wrap">
        <button type="submit" class="btn-adm-primary">
            <i class="fa-solid fa-floppy-disk"></i> <?= $fBtnLbl ?>
        </button>
<?php if ($isEdit): ?>
        <a href="manage.php" class="btn-adm-ghost"><i class="fa-solid fa-xmark"></i> Cancel</a>
<?php endif; ?>
    </div>
</form>
</div>

<!-- ═══════════ ALL SERVICES TABLE ═══════════ -->
<div class="adm-card">
    <div class="adm-card-title">
        <i class="fa-solid fa-list-check"></i> All Services
        <span style="background:var(--surface2);border:1px solid var(--border2);border-radius:20px;padding:2px 10px;font-size:11px;color:var(--accent);margin-left:auto">
            <?= $total ?> total
        </span>
    </div>

<?php if ($total === 0): ?>
    <div class="empty-state">
        <i class="fa-solid fa-screwdriver-wrench"></i>
        Koi service nahi. Upar se add karo!
    </div>
<?php else: ?>

    <!-- Desktop Table -->
    <div class="svc-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th style="width:44px"></th>
                    <th style="width:100px">Image</th>
                    <th>Title</th>
                    <th style="width:120px">Icon</th>
                    <th style="width:90px">Button</th>
                    <th style="width:80px">Status</th>
                    <th style="width:130px">Actions</th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($services as $i => $sv):
    $rId      = (int)$sv['id'];
    $rTitle   = htmlspecialchars($sv['title'] ?? '');
    $rIcon    = htmlspecialchars($sv['icon']  ?? 'fa-solar-panel');
    $rBadge   = htmlspecialchars($sv['badge'] ?? '');
    $rBtnTxt  = htmlspecialchars($sv['btn_text'] ?? 'Learn More');
    $rBtnLnk  = htmlspecialchars($sv['btn_link'] ?? '');
    $rActive  = !empty($sv['is_active']);
    $rHasImg  = !empty($sv['image']);
    $rImgSrc  = htmlspecialchars(getImgSrc($sv));
    $rImgTyp  = $sv['image_type'] ?? 'upload';
    $rSCls    = $rActive ? 'badge-active' : 'badge-inactive';
    $rSTxt    = $rActive ? 'Active' : 'Hidden';
    $rSIco    = $rActive ? 'fa-circle-check' : 'fa-circle-xmark';
    $rTogIco  = $rActive ? 'fa-eye-slash' : 'fa-eye';
    $rTogTtl  = $rActive ? 'Hide' : 'Show';
    $rTypCol  = $rImgTyp === 'upload' ? '#34d399' : ($rImgTyp === 'url' ? '#fbbf24' : '#60a5fa');
    $rTypIco  = $rImgTyp === 'upload' ? 'fa-cloud-arrow-up' : ($rImgTyp === 'url' ? 'fa-link' : 'fa-image');
?>
                <tr>
                    <td>
                        <div class="sort-arrows">
<?php if ($i > 0): ?>
                            <a href="manage.php?moveup=<?= $rId ?>" class="sort-btn" title="Move Up"><i class="fa-solid fa-chevron-up"></i></a>
<?php else: ?>
                            <span class="sort-btn" style="opacity:.18;cursor:default"><i class="fa-solid fa-chevron-up"></i></span>
<?php endif; ?>
<?php if ($i < $total - 1): ?>
                            <a href="manage.php?movedown=<?= $rId ?>" class="sort-btn" title="Move Down"><i class="fa-solid fa-chevron-down"></i></a>
<?php else: ?>
                            <span class="sort-btn" style="opacity:.18;cursor:default"><i class="fa-solid fa-chevron-down"></i></span>
<?php endif; ?>
                        </div>
                    </td>
                    <td>
<?php if ($rHasImg): ?>
                        <div style="position:relative;display:inline-block">
                            <img src="<?= $rImgSrc ?>" class="img-thumb" loading="lazy"
                                 data-icon="<?= $rIcon ?>" onerror="imgFb(this)">
                            <span style="position:absolute;bottom:-5px;right:-5px;background:<?= $rTypCol ?>;border-radius:50%;width:14px;height:14px;display:flex;align-items:center;justify-content:center;border:1px solid var(--surface)">
                                <i class="fa-solid <?= $rTypIco ?>" style="font-size:7px;color:#000"></i>
                            </span>
                        </div>
<?php else: ?>
                        <div style="width:70px;height:50px;background:var(--surface2);border-radius:7px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--text-muted);gap:3px">
                            <i class="fa-solid <?= $rIcon ?>" style="font-size:18px;color:var(--accent2)"></i>
                            <span style="font-size:8px">icon</span>
                        </div>
<?php endif; ?>
                    </td>
                    <td>
                        <div style="font-weight:600;font-size:13px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= $rTitle ?></div>
<?php if ($rBadge): ?>
                        <span style="font-size:10px;background:rgba(96,165,250,.1);border:1px solid rgba(96,165,250,.2);border-radius:20px;padding:1px 8px;color:var(--accent2);display:inline-flex;align-items:center;gap:4px;margin-top:3px">
                            <i class="fa-solid fa-tag" style="font-size:8px"></i><?= $rBadge ?>
                        </span>
<?php endif; ?>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:6px">
                            <span style="width:28px;height:28px;background:rgba(96,165,250,.1);border:1px solid rgba(96,165,250,.2);border-radius:6px;display:flex;align-items:center;justify-content:center">
                                <i class="fa-solid <?= $rIcon ?>" style="color:var(--accent2);font-size:12px"></i>
                            </span>
                            <small style="color:var(--text-muted);font-size:10px;font-family:monospace"><?= $rIcon ?></small>
                        </div>
                    </td>
                    <td>
                        <div style="font-size:11px;font-weight:600;color:var(--text)"><?= $rBtnTxt ?></div>
                        <div style="font-size:9.5px;color:var(--text-muted);margin-top:2px"><?= $rBtnLnk ?></div>
                    </td>
                    <td>
                        <span class="<?= $rSCls ?>">
                            <i class="fa-solid <?= $rSIco ?>" style="font-size:9px"></i> <?= $rSTxt ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-group">
                            <a href="manage.php?edit=<?= $rId ?>" class="btn-adm-ghost" title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <a href="manage.php?toggle=<?= $rId ?>" class="btn-adm-warn" title="<?= $rTogTtl ?>">
                                <i class="fa-solid <?= $rTogIco ?>"></i>
                            </a>
                            <a href="manage.php?delete=<?= $rId ?>" class="btn-adm-danger" title="Delete"
                               onclick="return confirm('Delete karna chahte ho?')">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </div>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile Cards -->
    <div class="svc-card-list">
<?php foreach ($services as $i => $sv):
    $rId     = (int)$sv['id'];
    $rTitle  = htmlspecialchars($sv['title'] ?? '');
    $rIcon   = htmlspecialchars($sv['icon']  ?? 'fa-solar-panel');
    $rBadge  = htmlspecialchars($sv['badge'] ?? '');
    $rActive = !empty($sv['is_active']);
    $rHasImg = !empty($sv['image']);
    $rImgSrc = htmlspecialchars(getImgSrc($sv));
    $rSCls   = $rActive ? 'badge-active' : 'badge-inactive';
    $rSTxt   = $rActive ? 'Active' : 'Hidden';
    $rSIco   = $rActive ? 'fa-circle-check' : 'fa-circle-xmark';
    $rTogIco = $rActive ? 'fa-eye-slash' : 'fa-eye';
    $rTogTxt = $rActive ? 'Hide' : 'Show';
?>
        <div class="svc-card">
<?php if ($rHasImg): ?>
            <img src="<?= $rImgSrc ?>" class="svc-card-thumb" loading="lazy"
                 data-icon="<?= $rIcon ?>" onerror="cardFb(this)">
<?php else: ?>
            <div class="svc-card-icon-box"><i class="fa-solid <?= $rIcon ?>"></i></div>
<?php endif; ?>
            <div class="svc-card-info">
                <div class="svc-card-name"><?= $rTitle ?></div>
                <div class="svc-card-meta">
<?php if ($rBadge): ?>
                    <span style="font-size:10px;background:rgba(96,165,250,.1);border:1px solid rgba(96,165,250,.2);border-radius:20px;padding:1px 8px;color:var(--accent2)"><?= $rBadge ?></span>
<?php endif; ?>
                    <span class="<?= $rSCls ?>"><i class="fa-solid <?= $rSIco ?>" style="font-size:9px"></i> <?= $rSTxt ?></span>
                </div>
                <div class="svc-card-actions">
                    <a href="manage.php?edit=<?= $rId ?>" class="btn-adm-ghost"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                    <a href="manage.php?toggle=<?= $rId ?>" class="btn-adm-warn"><i class="fa-solid <?= $rTogIco ?>"></i> <?= $rTogTxt ?></a>
                    <a href="manage.php?delete=<?= $rId ?>" class="btn-adm-danger"
                       onclick="return confirm('Delete karo?')"><i class="fa-solid fa-trash-can"></i></a>
                </div>
                <div style="display:flex;gap:5px;margin-top:7px">
<?php if ($i > 0): ?>
                    <a href="manage.php?moveup=<?= $rId ?>" class="sort-btn" style="font-size:11px;padding:4px 10px"><i class="fa-solid fa-arrow-up"></i> Up</a>
<?php endif; ?>
<?php if ($i < $total - 1): ?>
                    <a href="manage.php?movedown=<?= $rId ?>" class="sort-btn" style="font-size:11px;padding:4px 10px"><i class="fa-solid fa-arrow-down"></i> Down</a>
<?php endif; ?>
                </div>
            </div>
        </div>
<?php endforeach; ?>
    </div>

<?php endif; ?>
</div>

<script>
function updateIconPreview(v) {
    document.getElementById('iconPreview').innerHTML =
        '<i class="fa-solid ' + (v.trim() || 'fa-solar-panel') + '"></i>';
}

function switchTab(id, btn) {
    document.querySelectorAll('.img-tab-pane').forEach(function(p) { p.classList.remove('active'); });
    document.querySelectorAll('.img-tab').forEach(function(b) { b.classList.remove('active'); });
    var p = document.getElementById('pane-' + id);
    if (p) p.classList.add('active');
    btn.classList.add('active');
    if (id !== 'upload') {
        var fi = document.getElementById('imgFileInput');
        if (fi) fi.value = '';
        document.getElementById('upPreviewWrap').style.display = 'none';
    }
    if (id !== 'url') {
        document.getElementById('urlPreviewWrap').style.display = 'none';
    }
}

function previewUpload(inp) {
    var w = document.getElementById('upPreviewWrap');
    var p = document.getElementById('upPreviewImg');
    if (inp.files && inp.files[0]) {
        var r = new FileReader();
        r.onload = function(e) { p.src = e.target.result; w.style.display = 'block'; };
        r.readAsDataURL(inp.files[0]);
    } else {
        w.style.display = 'none';
    }
}

var uT;
function previewUrl(u) {
    clearTimeout(uT);
    uT = setTimeout(function() {
        var w = document.getElementById('urlPreviewWrap');
        var p = document.getElementById('urlPreviewImg');
        if (u && u.indexOf('http') === 0) {
            p.src = u;
            w.style.display = 'block';
        } else {
            w.style.display = 'none';
        }
    }, 600);
}

function imgFb(el) {
    var ic = el.getAttribute('data-icon') || 'fa-solar-panel';
    var d  = document.createElement('div');
    d.style.cssText = 'width:70px;height:50px;background:var(--surface2);border-radius:7px;display:flex;align-items:center;justify-content:center';
    d.innerHTML = '<i class="fa-solid ' + ic + '" style="font-size:16px;color:var(--accent2)"></i>';
    el.parentNode.replaceChild(d, el);
}
function cardFb(el) {
    var ic = el.getAttribute('data-icon') || 'fa-solar-panel';
    var d  = document.createElement('div');
    d.className = 'svc-card-icon-box';
    d.innerHTML = '<i class="fa-solid ' + ic + '"></i>';
    el.parentNode.replaceChild(d, el);
}

<?php if ($isEdit): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('svcFormCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
});
<?php endif; ?>
</script>

<?php include '../_layout_end.php'; ?>