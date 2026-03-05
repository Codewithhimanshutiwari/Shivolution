<?php
// ═══════════════════════════════════════════════════
//  admin/blogs/manage.php  —  Blogs Manager
// ═══════════════════════════════════════════════════
require_once '../../config/db.php';
requireAdminLogin();

$pageTitle  = 'Blogs Manager';
$activeMenu = 'blogs';
$depth      = 2;

// ── TABLE SETUP ──────────────────────────────────────
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS blogs (
        id           INT AUTO_INCREMENT PRIMARY KEY,
        title        VARCHAR(500) NOT NULL,
        category     VARCHAR(100) DEFAULT 'Solar Basics',
        filter_key   VARCHAR(100) DEFAULT 'solar-basics',
        icon         VARCHAR(100) DEFAULT 'fas fa-solar-panel',
        image        VARCHAR(500),
        image_type   ENUM('upload','local','url') DEFAULT 'upload',
        excerpt      TEXT,
        body         LONGTEXT,
        tags         VARCHAR(500),
        author       VARCHAR(200) DEFAULT 'Shivolution Team',
        read_time    VARCHAR(50)  DEFAULT '5 min',
        views        VARCHAR(50)  DEFAULT '0',
        is_featured  TINYINT(1)   DEFAULT 0,
        is_active    TINYINT(1)   DEFAULT 1,
        sort_order   INT          DEFAULT 0,
        publish_date DATE,
        created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
        updated_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $cols = $pdo->query("SHOW COLUMNS FROM blogs")->fetchAll(PDO::FETCH_COLUMN);
    $needed = [
        'filter_key'   => "ALTER TABLE blogs ADD COLUMN filter_key VARCHAR(100) DEFAULT 'solar-basics'",
        'icon'         => "ALTER TABLE blogs ADD COLUMN icon VARCHAR(100) DEFAULT 'fas fa-solar-panel'",
        'image_type'   => "ALTER TABLE blogs ADD COLUMN image_type ENUM('upload','local','url') DEFAULT 'upload'",
        'excerpt'      => "ALTER TABLE blogs ADD COLUMN excerpt TEXT",
        'body'         => "ALTER TABLE blogs ADD COLUMN body LONGTEXT",
        'tags'         => "ALTER TABLE blogs ADD COLUMN tags VARCHAR(500)",
        'author'       => "ALTER TABLE blogs ADD COLUMN author VARCHAR(200) DEFAULT 'Shivolution Team'",
        'read_time'    => "ALTER TABLE blogs ADD COLUMN read_time VARCHAR(50) DEFAULT '5 min'",
        'views'        => "ALTER TABLE blogs ADD COLUMN views VARCHAR(50) DEFAULT '0'",
        'is_featured'  => "ALTER TABLE blogs ADD COLUMN is_featured TINYINT(1) DEFAULT 0",
        'is_active'    => "ALTER TABLE blogs ADD COLUMN is_active TINYINT(1) DEFAULT 1",
        'sort_order'   => "ALTER TABLE blogs ADD COLUMN sort_order INT DEFAULT 0",
        'publish_date' => "ALTER TABLE blogs ADD COLUMN publish_date DATE",
        'updated_at'   => "ALTER TABLE blogs ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ];
    foreach ($needed as $col => $sql) {
        if (!in_array($col, $cols)) $pdo->exec($sql);
    }
    $cols = $pdo->query("SHOW COLUMNS FROM blogs")->fetchAll(PDO::FETCH_COLUMN);
    $hasUpdatedAt = in_array('updated_at', $cols);

} catch (Exception $e) {
    die('DB Setup Error: ' . $e->getMessage());
}

// ── CATEGORIES ───────────────────────────────────────
$CATEGORIES = [
    'solar-basics'  => ['label'=>'Solar Basics',   'icon'=>'fas fa-solar-panel'],
    'savings'       => ['label'=>'Savings & ROI',  'icon'=>'fas fa-piggy-bank'],
    'technology'    => ['label'=>'Technology',     'icon'=>'fas fa-microchip'],
    'agriculture'   => ['label'=>'Agriculture',    'icon'=>'fas fa-seedling'],
    'government'    => ['label'=>'Govt Schemes',   'icon'=>'fas fa-landmark'],
    'tips'          => ['label'=>'Tips & Tricks',  'icon'=>'fas fa-lightbulb'],
    'news'          => ['label'=>'News',           'icon'=>'fas fa-newspaper'],
];

// ── HELPER ───────────────────────────────────────────
function getImgSrc($row) {
    if (empty($row['image'])) return '';
    $type = $row['image_type'] ?? 'upload';
    if ($type === 'url')   return $row['image'];
    if ($type === 'local') return '../../' . $row['image'];
    return UPLOAD_URL . 'gallery/' . $row['image'];
}

// ── DELETE ───────────────────────────────────────────
if (isset($_GET['delete'])) {
    try {
        $id  = (int)$_GET['delete'];
        $r   = $pdo->prepare("SELECT image,image_type FROM blogs WHERE id=?"); $r->execute([$id]); $row=$r->fetch();
        if ($row && ($row['image_type']??'') === 'upload' && !empty($row['image'])) {
            $fp = UPLOAD_PATH.'gallery/'.$row['image']; if(file_exists($fp)) unlink($fp);
        }
        $pdo->prepare("DELETE FROM blogs WHERE id=?")->execute([$id]);
        setFlash('success','Blog deleted successfully.');
    } catch (Exception $e) { setFlash('danger','Delete failed: '.$e->getMessage()); }
    header('Location: manage.php'); exit;
}

// ── TOGGLE ───────────────────────────────────────────
if (isset($_GET['toggle'])) {
    try {
        $pdo->prepare("UPDATE blogs SET is_active=1-is_active WHERE id=?")->execute([(int)$_GET['toggle']]);
        setFlash('success','Visibility updated.');
    } catch (Exception $e) { setFlash('danger','Toggle failed.'); }
    header('Location: manage.php'); exit;
}

if (isset($_GET['togglefeat'])) {
    try {
        $pdo->prepare("UPDATE blogs SET is_featured=1-is_featured WHERE id=?")->execute([(int)$_GET['togglefeat']]);
        setFlash('success','Featured status updated.');
    } catch (Exception $e) { setFlash('danger','Toggle failed.'); }
    header('Location: manage.php'); exit;
}

// ── REMOVE IMAGE ─────────────────────────────────────
if (isset($_GET['remove_image'])) {
    try {
        $id = (int)$_GET['remove_image'];
        $r  = $pdo->prepare("SELECT image,image_type FROM blogs WHERE id=?"); $r->execute([$id]); $row=$r->fetch();
        if ($row && ($row['image_type']??'') === 'upload' && !empty($row['image'])) {
            $fp = UPLOAD_PATH.'gallery/'.$row['image']; if(file_exists($fp)) unlink($fp);
        }
        $pdo->prepare("UPDATE blogs SET image=NULL,image_type='upload' WHERE id=?")->execute([$id]);
        setFlash('success','Image removed.');
    } catch (Exception $e) { setFlash('danger','Remove failed.'); }
    header('Location: manage.php?edit='.(int)$_GET['remove_image']); exit;
}

// ── POST ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title      = trim($_POST['title']      ?? '');
        $catKey     = trim($_POST['filter_key'] ?? 'solar-basics');
        $catLabel   = $CATEGORIES[$catKey]['label'] ?? 'Solar Basics';
        $icon       = $CATEGORIES[$catKey]['icon']  ?? 'fas fa-solar-panel';
        $excerpt    = trim($_POST['excerpt']    ?? '');
        $body       = trim($_POST['body']       ?? '');
        $tags       = trim($_POST['tags']       ?? '');
        $author     = trim($_POST['author']     ?? 'Shivolution Team');
        $readTime   = trim($_POST['read_time']  ?? '5 min');
        $views      = trim($_POST['views']      ?? '0');
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $pubDate    = trim($_POST['publish_date'] ?? date('Y-m-d'));
        $editId     = (int)($_POST['edit_id']   ?? 0);
        $imgName    = $_POST['existing_image']      ?? '';
        $imgType    = $_POST['existing_image_type'] ?? 'upload';

        if (empty($title)) { setFlash('danger','Title is required.'); header('Location: manage.php'.($editId?'?edit='.$editId:'')); exit; }

        // File upload
        if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
            $f = $_FILES['image'];
            $allowed = ['image/jpeg','image/jpg','image/png','image/webp','image/gif'];
            if (in_array($f['type'],$allowed) && $f['size'] <= 8*1024*1024) {
                $ext = strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
                $nn  = 'blog_'.uniqid().'.'.$ext;
                $dir = UPLOAD_PATH.'gallery/';
                if (!is_dir($dir)) mkdir($dir,0755,true);
                if (move_uploaded_file($f['tmp_name'],$dir.$nn)) {
                    if ($imgType==='upload' && !empty($imgName) && file_exists($dir.$imgName)) unlink($dir.$imgName);
                    $imgName=$nn; $imgType='upload';
                }
            } else { setFlash('danger','Upload failed: invalid type or >8MB.'); header('Location: manage.php'.($editId?'?edit='.$editId:'')); exit; }
        } elseif (!empty($_POST['image_url'])) {
            $imgName = trim($_POST['image_url']); $imgType = 'url';
        }

        if ($editId > 0) {
            $updSql = $hasUpdatedAt
                ? "UPDATE blogs SET title=?,category=?,filter_key=?,icon=?,image=?,image_type=?,excerpt=?,body=?,tags=?,author=?,read_time=?,views=?,is_featured=?,publish_date=?,updated_at=NOW() WHERE id=?"
                : "UPDATE blogs SET title=?,category=?,filter_key=?,icon=?,image=?,image_type=?,excerpt=?,body=?,tags=?,author=?,read_time=?,views=?,is_featured=?,publish_date=? WHERE id=?";
            $pdo->prepare($updSql)->execute([$title,$catLabel,$catKey,$icon,$imgName,$imgType,$excerpt,$body,$tags,$author,$readTime,$views,$isFeatured,$pubDate,$editId]);
            setFlash('success','Blog updated successfully!');
        } else {
            $mo = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0) FROM blogs")->fetchColumn();
            $pdo->prepare("INSERT INTO blogs (title,category,filter_key,icon,image,image_type,excerpt,body,tags,author,read_time,views,is_featured,publish_date,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$title,$catLabel,$catKey,$icon,$imgName,$imgType,$excerpt,$body,$tags,$author,$readTime,$views,$isFeatured,$pubDate,$mo+1]);
            setFlash('success','Blog added successfully!');
        }
    } catch (Exception $e) { setFlash('danger','Save failed: '.$e->getMessage()); }
    header('Location: manage.php'); exit;
}

// ── DATA ─────────────────────────────────────────────
try { $blogs = $pdo->query("SELECT * FROM blogs ORDER BY sort_order ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC); }
catch (Exception $e) { $blogs = []; }

$editBlog = null;
if (isset($_GET['edit'])) {
    try { $st=$pdo->prepare("SELECT * FROM blogs WHERE id=?"); $st->execute([(int)$_GET['edit']]); $tmp=$st->fetch(PDO::FETCH_ASSOC); if($tmp) $editBlog=$tmp; }
    catch (Exception $e) {}
}

$isEdit    = ($editBlog !== null);
$fTitle    = $isEdit ? htmlspecialchars($editBlog['title']        ?? '') : '';
$fCatKey   = $isEdit ? ($editBlog['filter_key'] ?? 'solar-basics')       : 'solar-basics';
$fExcerpt  = $isEdit ? htmlspecialchars($editBlog['excerpt']      ?? '') : '';
$fBody     = $isEdit ? htmlspecialchars($editBlog['body']         ?? '') : '';
$fTags     = $isEdit ? htmlspecialchars($editBlog['tags']         ?? '') : '';
$fAuthor   = $isEdit ? htmlspecialchars($editBlog['author']       ?? 'Shivolution Team') : 'Shivolution Team';
$fReadTime = $isEdit ? htmlspecialchars($editBlog['read_time']    ?? '5 min') : '5 min';
$fViews    = $isEdit ? htmlspecialchars($editBlog['views']        ?? '0') : '0';
$fFeatured = $isEdit ? !empty($editBlog['is_featured'])                   : false;
$fPubDate  = $isEdit ? ($editBlog['publish_date'] ?? date('Y-m-d'))       : date('Y-m-d');
$fEditId   = $isEdit ? (int)$editBlog['id']                               : 0;
$fExImg    = $isEdit ? htmlspecialchars($editBlog['image']        ?? '') : '';
$fExType   = $isEdit ? htmlspecialchars($editBlog['image_type']   ?? 'upload') : 'upload';
$fHdTitle  = $isEdit ? 'Edit Blog' : 'Add New Blog';
$fBtnLbl   = $isEdit ? 'Update Blog' : 'Add Blog';
$fEditTitle= $isEdit ? htmlspecialchars($editBlog['title'] ?? '') : '';

$hasImg    = $isEdit && !empty($editBlog['image']);
$imgSrcEsc = $hasImg ? htmlspecialchars(getImgSrc($editBlog)) : '';
$imgPathE  = $hasImg ? htmlspecialchars($editBlog['image']) : '';
$imgTypeV  = $isEdit ? ($editBlog['image_type'] ?? 'upload') : 'upload';
$imgTypeLbl= ['upload'=>'Admin Uploaded','local'=>'Default Image','url'=>'External URL'];
$imgTLbl   = $imgTypeLbl[$imgTypeV] ?? 'Unknown';
$imgTIco   = $imgTypeV==='url'?'fa-link':($imgTypeV==='local'?'fa-image':'fa-cloud-arrow-up');
$imgTBadge = $imgTypeV==='url'?'img-badge-url':($imgTypeV==='local'?'img-badge-local':'img-badge-upload');
$total     = count($blogs);

include '../_layout.php';
?>
<style>
.img-preview-box{background:var(--surface2);border:1px solid var(--border);border-radius:12px;overflow:hidden;margin-bottom:14px;}
.img-preview-header{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-bottom:1px solid var(--border);background:rgba(255,255,255,.03);}
.img-preview-body{padding:14px;display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap;}
.img-thumb-preview{flex-shrink:0;position:relative;width:130px;}
.img-thumb-preview img{width:130px;height:90px;object-fit:cover;border-radius:10px;border:1px solid var(--border);display:block;}
.img-no-img{width:130px;height:90px;background:var(--surface);border:2px dashed var(--border2);border-radius:10px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;color:var(--text-muted);font-size:11px;}
.img-no-img i{font-size:24px;opacity:.4;}
.img-badge{position:absolute;bottom:-8px;left:50%;transform:translateX(-50%);font-size:9.5px;font-weight:700;padding:2px 8px;border-radius:20px;white-space:nowrap;}
.img-badge-upload{background:rgba(52,211,153,.15);color:#34d399;border:1px solid rgba(52,211,153,.25);}
.img-badge-local{background:rgba(96,165,250,.15);color:#60a5fa;border:1px solid rgba(96,165,250,.25);}
.img-badge-url{background:rgba(251,191,36,.15);color:#fbbf24;border:1px solid rgba(251,191,36,.25);}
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
.sec-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;color:var(--text-muted);margin:20px 0 10px;padding-bottom:6px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:7px;}
.sec-label i{color:var(--accent2);font-size:11px;}
.edit-banner{background:rgba(251,191,36,.07);border:1px solid rgba(251,191,36,.2);border-radius:10px;padding:10px 14px;margin-bottom:16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.edit-banner-text{font-size:13px;color:#fbbf24;font-weight:600;flex:1;}
.hint-box{background:rgba(96,165,250,.06);border:1px solid rgba(96,165,250,.18);border-radius:10px;padding:10px 14px;margin-bottom:16px;font-size:12px;color:rgba(147,197,253,.85);display:flex;gap:9px;align-items:flex-start;}
.hint-box i{flex-shrink:0;margin-top:2px;color:var(--accent2);}
.flash-msg{padding:10px 16px;border-radius:8px;margin-bottom:16px;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;}
.flash-success{background:rgba(52,211,153,.1);border:1px solid rgba(52,211,153,.25);color:#34d399;}
.flash-danger{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);color:#f87171;}
.blog-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:10px;}
.feat-badge{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:20px;font-size:10px;font-weight:700;background:rgba(251,191,36,.15);color:#fbbf24;border:1px solid rgba(251,191,36,.3);}
.toggle-feat{background:none;border:none;cursor:pointer;padding:4px 8px;border-radius:6px;transition:all .2s;}
.toggle-feat:hover{background:rgba(251,191,36,.1);}
.cat-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:10px;font-weight:600;background:rgba(96,165,250,.1);border:1px solid rgba(96,165,250,.2);color:var(--accent2);}
.blog-card-list{display:none;}
.blog-card-item{background:var(--surface2);border:1px solid var(--border);border-radius:12px;padding:13px;display:flex;gap:12px;align-items:flex-start;margin-bottom:10px;}
.blog-card-item:last-child{margin-bottom:0;}
.blog-thumb{width:80px;height:55px;object-fit:cover;border-radius:8px;border:1px solid var(--border);flex-shrink:0;}
.blog-icon-box{width:80px;height:55px;background:var(--surface);border:1px solid var(--border);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:22px;color:var(--accent2);}
.blog-card-info{flex:1;min-width:0;}
.blog-card-title{font-size:13px;font-weight:700;color:var(--text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-bottom:4px;}
.blog-card-actions{display:flex;gap:7px;flex-wrap:wrap;}
.empty-state{text-align:center;padding:44px 20px;color:var(--text-muted);}
.empty-state i{font-size:44px;opacity:.12;display:block;margin-bottom:12px;}
@media(max-width:991.98px){.blog-table-wrap{display:none;}.blog-card-list{display:block;}}
@media(max-width:575.98px){.img-tabs{flex-direction:column;}.img-preview-body{flex-direction:column;}.img-thumb-preview,.img-thumb-preview img{width:100%;}}
</style>

<!-- PAGE HEADER -->
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <h2 style="font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;color:var(--text);margin:0">
        <i class="fa-solid fa-pen-nib me-2" style="color:var(--accent2)"></i>Blogs Manager
    </h2>
    <span style="background:var(--surface2);border:1px solid var(--border2);border-radius:20px;padding:3px 12px;font-size:11.5px;color:var(--accent);display:inline-flex;align-items:center;gap:6px">
        <i class="fa-solid fa-newspaper"></i> <?= $total ?> blogs
    </span>
</div>

<?php
$_flash = getFlash();
if ($_flash):
    $_fType = $_flash['type'] ?? 'success';
    $_fIco  = $_fType==='success' ? 'fa-circle-check' : 'fa-circle-exclamation';
    echo '<div class="flash-msg flash-'.htmlspecialchars($_fType).'">'
       . '<i class="fa-solid '.$_fIco.'"></i> '
       . htmlspecialchars($_flash['msg'] ?? '')
       . '</div>';
endif;
?>

<!-- FORM -->
<div class="adm-card mb-3" id="blogFormCard">
<?php if ($isEdit): ?>
<div class="edit-banner">
    <i class="fa-solid fa-pen-to-square" style="color:#fbbf24"></i>
    <span class="edit-banner-text">Editing: <strong><?= $fEditTitle ?></strong></span>
    <a href="manage.php" class="btn-adm-ghost" style="font-size:12px"><i class="fa-solid fa-xmark"></i> Cancel</a>
</div>
<?php else: ?>
<div class="hint-box">
    <i class="fa-solid fa-circle-info"></i>
    <div><strong>Tip:</strong> Naya blog add karo ya existing blog ke edit button pe click karo.</div>
</div>
<?php endif; ?>
<div class="adm-card-title"><i class="fa-solid <?= $isEdit ? 'fa-pen-to-square' : 'fa-circle-plus' ?>"></i> <?= $fHdTitle ?></div>

<form method="POST" enctype="multipart/form-data">
<?php if ($isEdit): ?>
    <input type="hidden" name="edit_id"             value="<?= $fEditId ?>">
    <input type="hidden" name="existing_image"      value="<?= $fExImg ?>">
    <input type="hidden" name="existing_image_type" value="<?= $fExType ?>">
<?php endif; ?>

    <!-- Basic Info -->
    <div class="sec-label"><i class="fa-solid fa-tag"></i> Basic Info</div>
    <div class="row g-3">
        <div class="col-12 col-md-8">
            <label class="form-label">Blog Title <span style="color:var(--danger)">*</span></label>
            <input type="text" name="title" class="form-control" required placeholder="e.g. Complete Guide to Solar Panel Types" value="<?= $fTitle ?>">
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Category</label>
            <select name="filter_key" class="form-select">
                <?php foreach ($CATEGORIES as $key => $cat): ?>
                <option value="<?= $key ?>"<?= $fCatKey===$key?' selected':'' ?>><?= htmlspecialchars($cat['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Author</label>
            <input type="text" name="author" class="form-control" placeholder="Shivolution Team" value="<?= $fAuthor ?>">
        </div>
        <div class="col-12 col-md-2">
            <label class="form-label">Read Time</label>
            <input type="text" name="read_time" class="form-control" placeholder="5 min" value="<?= $fReadTime ?>">
        </div>
        <div class="col-12 col-md-2">
            <label class="form-label">Views</label>
            <input type="text" name="views" class="form-control" placeholder="0" value="<?= $fViews ?>">
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Publish Date</label>
            <input type="date" name="publish_date" class="form-control" value="<?= htmlspecialchars($fPubDate) ?>">
        </div>
        <div class="col-12 col-md-4 d-flex align-items-end">
            <div class="form-check" style="background:var(--surface2);border:1px solid var(--border2);border-radius:9px;padding:12px 16px;width:100%">
                <input class="form-check-input" type="checkbox" name="is_featured" id="isFeatured" <?= $fFeatured?'checked':'' ?>>
                <label class="form-check-label" for="isFeatured" style="font-size:13px;font-weight:600;color:var(--text)">
                    <i class="fa-solid fa-star me-1" style="color:#fbbf24"></i> Mark as Featured
                </label>
                <div style="font-size:11px;color:var(--text-muted);margin-top:3px">Featured blog site pe prominently dikhega</div>
            </div>
        </div>
    </div>

    <!-- Image -->
    <div class="sec-label"><i class="fa-solid fa-image"></i> Blog Image</div>
<?php if ($isEdit): ?>
    <div class="img-preview-box">
        <div class="img-preview-header">
            <div style="display:flex;align-items:center;gap:8px"><i class="fa-solid fa-images" style="color:var(--accent2);font-size:13px"></i><span style="font-size:12px;font-weight:700;color:var(--text)">Current Image</span></div>
            <?php if ($hasImg): ?><a href="manage.php?remove_image=<?= $fEditId ?>" class="btn-remove-img" onclick="return confirm('Image hatao?')"><i class="fa-solid fa-trash-can"></i> Remove</a><?php endif; ?>
        </div>
        <div class="img-preview-body">
            <div class="img-thumb-preview">
                <?php if ($hasImg): ?>
                <img src="<?= $imgSrcEsc ?>" alt="current" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <div class="img-no-img" style="display:none"><i class="fa-solid fa-triangle-exclamation"></i><span>Error</span></div>
                <span class="img-badge <?= $imgTBadge ?>"><i class="fa-solid <?= $imgTIco ?>"></i> <?= $imgTLbl ?></span>
                <?php else: ?>
                <div class="img-no-img"><i class="fa-solid fa-image-slash"></i><span>No image</span></div>
                <?php endif; ?>
            </div>
            <div style="flex:1;min-width:0">
                <?php if ($hasImg): ?>
                <div style="font-size:10.5px;color:var(--text-muted);font-family:monospace;word-break:break-all;margin-bottom:10px;padding:5px 8px;background:var(--surface);border-radius:6px;border:1px solid var(--border)"><?= $imgPathE ?></div>
                <?php else: ?>
                <div style="font-size:11.5px;color:var(--text-muted)">No image set. Neeche se add karo.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
    <div class="img-tabs">
        <button type="button" class="img-tab active" onclick="switchTab('upload',this)"><i class="fa-solid fa-cloud-arrow-up"></i><?= $isEdit?'Replace/Upload':'Upload' ?></button>
        <button type="button" class="img-tab" onclick="switchTab('url',this)"><i class="fa-solid fa-link"></i>URL</button>
        <button type="button" class="img-tab" onclick="switchTab('none',this)"><i class="fa-solid fa-ban"></i>No Image</button>
    </div>
    <div class="img-tab-pane active" id="pane-upload">
        <input type="file" name="image" id="imgFileInput" class="form-control" accept="image/jpeg,image/jpg,image/png,image/webp,image/gif" onchange="previewUpload(this)">
        <small style="color:var(--text-muted);font-size:11px;margin-top:6px;display:block"><i class="fa-solid fa-circle-info me-1"></i>JPG PNG WEBP GIF | Max 8MB</small>
        <div class="up-preview" id="upPreviewWrap"><img id="upPreviewImg" src="" alt="preview"><small><i class="fa-solid fa-circle-check me-1"></i>Ready to upload</small></div>
    </div>
    <div class="img-tab-pane" id="pane-url">
        <input type="text" name="image_url" class="form-control" placeholder="https://images.unsplash.com/...?w=800" oninput="previewUrl(this.value)">
        <div class="up-preview" id="urlPreviewWrap"><img id="urlPreviewImg" src="" alt="preview" onerror="document.getElementById('urlPreviewWrap').style.display='none'"><small><i class="fa-solid fa-eye me-1"></i>URL preview</small></div>
    </div>
    <div class="img-tab-pane" id="pane-none">
        <div style="background:var(--surface2);border:2px dashed var(--border2);border-radius:10px;padding:20px;text-align:center;color:var(--text-muted);font-size:13px"><i class="fa-solid fa-ban" style="font-size:28px;display:block;margin-bottom:8px;opacity:.4;color:var(--accent2)"></i>No image — category icon dikhega</div>
    </div>

    <!-- Content -->
    <div class="sec-label"><i class="fa-solid fa-align-left"></i> Content</div>
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label">Excerpt <small style="color:var(--text-muted);text-transform:none;font-weight:400">(short preview — 1-2 lines)</small></label>
            <textarea name="excerpt" class="form-control" rows="2" placeholder="Short preview text shown on cards..."><?= $fExcerpt ?></textarea>
        </div>
        <div class="col-12">
            <label class="form-label">Full Body <small style="color:var(--text-muted);text-transform:none;font-weight:400">(HTML allowed — shown in modal popup)</small></label>
            <textarea name="body" class="form-control" rows="10" placeholder="Full blog content — HTML tags allowed like &lt;h3&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;li&gt;..."><?= $fBody ?></textarea>
        </div>
        <div class="col-12">
            <label class="form-label">Tags <small style="color:var(--text-muted);text-transform:none;font-weight:400">(comma separated: Solar Panels, Technology, Guide)</small></label>
            <input type="text" name="tags" class="form-control" placeholder="Solar Panels, Technology, Buyers Guide" value="<?= $fTags ?>">
        </div>
    </div>

    <div class="mt-4 d-flex gap-2 flex-wrap">
        <button type="submit" class="btn-adm-primary"><i class="fa-solid fa-floppy-disk"></i> <?= $fBtnLbl ?></button>
        <?php if ($isEdit): ?><a href="manage.php" class="btn-adm-ghost"><i class="fa-solid fa-xmark"></i> Cancel</a><?php endif; ?>
    </div>
</form>
</div>

<!-- ALL BLOGS TABLE -->
<div class="adm-card">
    <div class="adm-card-title">
        <i class="fa-solid fa-list-check"></i> All Blogs
        <span style="background:var(--surface2);border:1px solid var(--border2);border-radius:20px;padding:2px 10px;font-size:11px;color:var(--accent);margin-left:auto"><?= $total ?> total</span>
    </div>
<?php if ($total === 0): ?>
    <div class="empty-state"><i class="fa-solid fa-pen-nib"></i>Koi blog nahi. Upar se add karo!</div>
<?php else: ?>
    <!-- Desktop Table -->
    <div class="blog-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th style="width:90px">Image</th>
                    <th>Title</th>
                    <th style="width:120px">Category</th>
                    <th style="width:80px">Featured</th>
                    <th style="width:80px">Status</th>
                    <th style="width:130px">Actions</th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($blogs as $b):
    $rId     = (int)$b['id'];
    $rTitle  = htmlspecialchars($b['title']     ?? '');
    $rCat    = htmlspecialchars($b['category']  ?? '');
    $rKey    = htmlspecialchars($b['filter_key'] ?? '');
    $rIcon   = htmlspecialchars($b['icon']      ?? 'fas fa-solar-panel');
    $rActive = !empty($b['is_active']);
    $rFeat   = !empty($b['is_featured']);
    $rHasImg = !empty($b['image']);
    $rImgSrc = htmlspecialchars(getImgSrc($b));
    $rDate   = htmlspecialchars($b['publish_date'] ?? '');
    $rSCls   = $rActive ? 'badge-active' : 'badge-inactive';
    $rSTxt   = $rActive ? 'Active' : 'Hidden';
    $rSIco   = $rActive ? 'fa-circle-check' : 'fa-circle-xmark';
    $rTogIco = $rActive ? 'fa-eye-slash' : 'fa-eye';
?>
                <tr>
                    <td>
                        <?php if ($rHasImg): ?>
                        <img src="<?= $rImgSrc ?>" class="img-thumb" loading="lazy" onerror="this.style.visibility='hidden'">
                        <?php else: ?>
                        <div style="width:68px;height:48px;background:var(--surface2);border-radius:7px;display:flex;align-items:center;justify-content:center">
                            <i class="<?= $rIcon ?>" style="color:var(--accent2);font-size:18px"></i>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="font-weight:600;font-size:13px;max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= $rTitle ?></div>
                        <?php if ($rDate): ?><div style="font-size:11px;color:var(--text-muted);margin-top:2px"><i class="fa-solid fa-calendar me-1"></i><?= $rDate ?></div><?php endif; ?>
                    </td>
                    <td><span class="cat-pill"><i class="<?= $rIcon ?>"></i><?= $rCat ?></span></td>
                    <td>
                        <a href="manage.php?togglefeat=<?= $rId ?>" class="toggle-feat" title="Toggle Featured">
                            <?php if ($rFeat): ?><span class="feat-badge"><i class="fa-solid fa-star"></i> Featured</span>
                            <?php else: ?><span style="font-size:11px;color:var(--text-muted)"><i class="fa-regular fa-star"></i> No</span><?php endif; ?>
                        </a>
                    </td>
                    <td><span class="<?= $rSCls ?>"><i class="fa-solid <?= $rSIco ?>" style="font-size:9px"></i> <?= $rSTxt ?></span></td>
                    <td>
                        <div class="action-group">
                            <a href="manage.php?edit=<?= $rId ?>" class="btn-adm-ghost" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                            <a href="manage.php?toggle=<?= $rId ?>" class="btn-adm-warn" title="<?= $rActive?'Hide':'Show' ?>"><i class="fa-solid <?= $rTogIco ?>"></i></a>
                            <a href="manage.php?delete=<?= $rId ?>" class="btn-adm-danger" title="Delete" onclick="return confirm('Delete karna chahte ho?')"><i class="fa-solid fa-trash-can"></i></a>
                        </div>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- Mobile Cards -->
    <div class="blog-card-list">
<?php foreach ($blogs as $b):
    $rId    = (int)$b['id'];
    $rTitle = htmlspecialchars($b['title']  ?? '');
    $rIcon  = htmlspecialchars($b['icon']   ?? 'fas fa-solar-panel');
    $rCat   = htmlspecialchars($b['category'] ?? '');
    $rActive= !empty($b['is_active']);
    $rFeat  = !empty($b['is_featured']);
    $rHasImg= !empty($b['image']);
    $rImgSrc= htmlspecialchars(getImgSrc($b));
    $rSCls  = $rActive?'badge-active':'badge-inactive';
    $rSTxt  = $rActive?'Active':'Hidden';
    $rSIco  = $rActive?'fa-circle-check':'fa-circle-xmark';
    $rTogIco= $rActive?'fa-eye-slash':'fa-eye';
    $rTogTxt= $rActive?'Hide':'Show';
?>
        <div class="blog-card-item">
            <?php if ($rHasImg): ?><img src="<?= $rImgSrc ?>" class="blog-thumb" loading="lazy" onerror="this.style.visibility='hidden'"><?php else: ?><div class="blog-icon-box"><i class="<?= $rIcon ?>"></i></div><?php endif; ?>
            <div class="blog-card-info">
                <div class="blog-card-title"><?= $rTitle ?></div>
                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-bottom:7px">
                    <span class="cat-pill" style="font-size:9.5px"><?= $rCat ?></span>
                    <?php if($rFeat): ?><span class="feat-badge" style="font-size:9.5px"><i class="fa-solid fa-star"></i> Featured</span><?php endif; ?>
                    <span class="<?= $rSCls ?>" style="font-size:9.5px"><i class="fa-solid <?= $rSIco ?>" style="font-size:8px"></i> <?= $rSTxt ?></span>
                </div>
                <div class="blog-card-actions">
                    <a href="manage.php?edit=<?= $rId ?>" class="btn-adm-ghost" style="font-size:11.5px"><i class="fa-solid fa-pen-to-square"></i> Edit</a>
                    <a href="manage.php?toggle=<?= $rId ?>" class="btn-adm-warn" style="font-size:11.5px"><i class="fa-solid <?= $rTogIco ?>"></i> <?= $rTogTxt ?></a>
                    <a href="manage.php?delete=<?= $rId ?>" class="btn-adm-danger" style="font-size:11.5px" onclick="return confirm('Delete karo?')"><i class="fa-solid fa-trash-can"></i></a>
                </div>
            </div>
        </div>
<?php endforeach; ?>
    </div>
<?php endif; ?>
</div>

<script>
function switchTab(id,btn){document.querySelectorAll('.img-tab-pane').forEach(p=>p.classList.remove('active'));document.querySelectorAll('.img-tab').forEach(b=>b.classList.remove('active'));var p=document.getElementById('pane-'+id);if(p)p.classList.add('active');btn.classList.add('active');if(id!=='upload'){var fi=document.getElementById('imgFileInput');if(fi)fi.value='';document.getElementById('upPreviewWrap').style.display='none';}if(id!=='url')document.getElementById('urlPreviewWrap').style.display='none';}
function previewUpload(inp){var w=document.getElementById('upPreviewWrap'),p=document.getElementById('upPreviewImg');if(inp.files&&inp.files[0]){var r=new FileReader();r.onload=e=>{p.src=e.target.result;w.style.display='block';};r.readAsDataURL(inp.files[0]);}else w.style.display='none';}
var uT;function previewUrl(u){clearTimeout(uT);uT=setTimeout(()=>{var w=document.getElementById('urlPreviewWrap'),p=document.getElementById('urlPreviewImg');if(u&&u.startsWith('http')){p.src=u;w.style.display='block';}else w.style.display='none';},600);}
<?php if($isEdit): ?>document.addEventListener('DOMContentLoaded',()=>document.getElementById('blogFormCard').scrollIntoView({behavior:'smooth',block:'start'}));<?php endif; ?>
</script>
<?php include '../_layout_end.php'; ?>