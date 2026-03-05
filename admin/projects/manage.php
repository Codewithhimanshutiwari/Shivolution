<?php
// ═══════════════════════════════════════════════════
//  admin/projects/manage.php  —  Projects Manager
// ═══════════════════════════════════════════════════
require_once '../../config/db.php';
requireAdminLogin();

$pageTitle  = 'Projects Manager';
$activeMenu = 'projects';
$depth      = 2;

// ── TABLE SETUP ──────────────────────────────────────
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        title       VARCHAR(500) NOT NULL,
        category    VARCHAR(100) DEFAULT 'Smart City',
        tab_key     VARCHAR(100) DEFAULT 'smart-city',
        icon        VARCHAR(100) DEFAULT 'fas fa-solar-panel',
        image       VARCHAR(500),
        image_type  ENUM('upload','local','url') DEFAULT 'upload',
        description TEXT,
        features    TEXT,
        is_active   TINYINT(1)   DEFAULT 1,
        sort_order  INT          DEFAULT 0,
        created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $cols = $pdo->query("SHOW COLUMNS FROM projects")->fetchAll(PDO::FETCH_COLUMN);
    $needed = [
        'tab_key'    => "ALTER TABLE projects ADD COLUMN tab_key VARCHAR(100) DEFAULT 'smart-city'",
        'icon'       => "ALTER TABLE projects ADD COLUMN icon VARCHAR(100) DEFAULT 'fas fa-solar-panel'",
        'image_type' => "ALTER TABLE projects ADD COLUMN image_type ENUM('upload','local','url') DEFAULT 'upload'",
        'description'=> "ALTER TABLE projects ADD COLUMN description TEXT",
        'features'   => "ALTER TABLE projects ADD COLUMN features TEXT",
        'is_active'  => "ALTER TABLE projects ADD COLUMN is_active TINYINT(1) DEFAULT 1",
        'sort_order' => "ALTER TABLE projects ADD COLUMN sort_order INT DEFAULT 0",
        'updated_at' => "ALTER TABLE projects ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ];
    foreach ($needed as $col => $sql) {
        if (!in_array($col, $cols)) $pdo->exec($sql);
    }
    $cols = $pdo->query("SHOW COLUMNS FROM projects")->fetchAll(PDO::FETCH_COLUMN);
    $hasUpdatedAt = in_array('updated_at', $cols);

} catch (Exception $e) {
    die('DB Setup Error: ' . $e->getMessage());
}

// ── TABS ─────────────────────────────────────────────
$TABS = [
    'smart-city'    => ['label'=>'Smart City',        'icon'=>'fas fa-city'],
    'private-sector'=> ['label'=>'Private Sector',    'icon'=>'fas fa-building'],
    'marine'        => ['label'=>'Marine',            'icon'=>'fas fa-water'],
    'education'     => ['label'=>'Education',         'icon'=>'fas fa-graduation-cap'],
    'healthcare'    => ['label'=>'Healthcare',        'icon'=>'fas fa-hospital'],
    'agriculture'   => ['label'=>'Agriculture',       'icon'=>'fas fa-seedling'],
    'village'       => ['label'=>'Village',           'icon'=>'fas fa-home'],
    'solar-homes'   => ['label'=>'Solar Homes',       'icon'=>'fas fa-house-user'],
    'security'      => ['label'=>'Security',          'icon'=>'fas fa-shield-alt'],
    'solar-way'     => ['label'=>'Solar Way',         'icon'=>'fas fa-road'],
    'industrial'    => ['label'=>'Industrial',        'icon'=>'fas fa-industry'],
    'ev-transport'  => ['label'=>'EV & Transport',    'icon'=>'fas fa-charging-station'],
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
        $r   = $pdo->prepare("SELECT image,image_type FROM projects WHERE id=?"); $r->execute([$id]); $row=$r->fetch();
        if ($row && ($row['image_type']??'') === 'upload' && !empty($row['image'])) {
            $fp = UPLOAD_PATH.'gallery/'.$row['image']; if(file_exists($fp)) unlink($fp);
        }
        $pdo->prepare("DELETE FROM projects WHERE id=?")->execute([$id]);
        setFlash('success','Project deleted successfully.');
    } catch (Exception $e) { setFlash('danger','Delete failed: '.$e->getMessage()); }
    header('Location: manage.php'); exit;
}

// ── TOGGLE ───────────────────────────────────────────
if (isset($_GET['toggle'])) {
    try {
        $pdo->prepare("UPDATE projects SET is_active=1-is_active WHERE id=?")->execute([(int)$_GET['toggle']]);
        setFlash('success','Visibility updated.');
    } catch (Exception $e) { setFlash('danger','Toggle failed.'); }
    header('Location: manage.php'); exit;
}

// ── REMOVE IMAGE ─────────────────────────────────────
if (isset($_GET['remove_image'])) {
    try {
        $id = (int)$_GET['remove_image'];
        $r  = $pdo->prepare("SELECT image,image_type FROM projects WHERE id=?"); $r->execute([$id]); $row=$r->fetch();
        if ($row && ($row['image_type']??'') === 'upload' && !empty($row['image'])) {
            $fp = UPLOAD_PATH.'gallery/'.$row['image']; if(file_exists($fp)) unlink($fp);
        }
        $pdo->prepare("UPDATE projects SET image=NULL,image_type='upload' WHERE id=?")->execute([$id]);
        setFlash('success','Image removed.');
    } catch (Exception $e) { setFlash('danger','Remove failed.'); }
    header('Location: manage.php?edit='.(int)$_GET['remove_image']); exit;
}

// ── POST ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title   = trim($_POST['title']       ?? '');
        $tabKey  = trim($_POST['tab_key']     ?? 'smart-city');
        $catLabel= $TABS[$tabKey]['label']    ?? 'Smart City';
        $icon    = $TABS[$tabKey]['icon']     ?? 'fas fa-solar-panel';
        $desc    = trim($_POST['description'] ?? '');
        $feats   = trim($_POST['features']    ?? '');
        $editId  = (int)($_POST['edit_id']    ?? 0);
        $imgName = $_POST['existing_image']      ?? '';
        $imgType = $_POST['existing_image_type'] ?? 'upload';

        if (empty($title)) { setFlash('danger','Title is required.'); header('Location: manage.php'.($editId?'?edit='.$editId:'')); exit; }

        if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
            $f = $_FILES['image'];
            $allowed = ['image/jpeg','image/jpg','image/png','image/webp','image/gif'];
            if (in_array($f['type'],$allowed) && $f['size'] <= 8*1024*1024) {
                $ext = strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
                $nn  = 'proj_'.uniqid().'.'.$ext;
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
                ? "UPDATE projects SET title=?,category=?,tab_key=?,icon=?,image=?,image_type=?,description=?,features=?,updated_at=NOW() WHERE id=?"
                : "UPDATE projects SET title=?,category=?,tab_key=?,icon=?,image=?,image_type=?,description=?,features=? WHERE id=?";
            $pdo->prepare($updSql)->execute([$title,$catLabel,$tabKey,$icon,$imgName,$imgType,$desc,$feats,$editId]);
            setFlash('success','Project updated successfully!');
        } else {
            $mo = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0) FROM projects")->fetchColumn();
            $pdo->prepare("INSERT INTO projects (title,category,tab_key,icon,image,image_type,description,features,sort_order) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$title,$catLabel,$tabKey,$icon,$imgName,$imgType,$desc,$feats,$mo+1]);
            setFlash('success','Project added successfully!');
        }
    } catch (Exception $e) { setFlash('danger','Save failed: '.$e->getMessage()); }
    header('Location: manage.php'); exit;
}

// ── DATA ─────────────────────────────────────────────
try { $projects = $pdo->query("SELECT * FROM projects ORDER BY tab_key ASC, sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC); }
catch (Exception $e) { $projects = []; }

$editProj = null;
if (isset($_GET['edit'])) {
    try { $st=$pdo->prepare("SELECT * FROM projects WHERE id=?"); $st->execute([(int)$_GET['edit']]); $tmp=$st->fetch(PDO::FETCH_ASSOC); if($tmp) $editProj=$tmp; }
    catch (Exception $e) {}
}

$isEdit    = ($editProj !== null);
$fTitle    = $isEdit ? htmlspecialchars($editProj['title']       ?? '') : '';
$fTabKey   = $isEdit ? ($editProj['tab_key']   ?? 'smart-city')         : 'smart-city';
$fDesc     = $isEdit ? htmlspecialchars($editProj['description'] ?? '') : '';
$fFeatures = $isEdit ? htmlspecialchars($editProj['features']   ?? '') : '';
$fEditId   = $isEdit ? (int)$editProj['id']                             : 0;
$fExImg    = $isEdit ? htmlspecialchars($editProj['image']       ?? '') : '';
$fExType   = $isEdit ? htmlspecialchars($editProj['image_type']  ?? 'upload') : 'upload';
$fHdTitle  = $isEdit ? 'Edit Project' : 'Add New Project';
$fBtnLbl   = $isEdit ? 'Update Project' : 'Add Project';
$fEditTitle= $isEdit ? htmlspecialchars($editProj['title'] ?? '') : '';

$hasImg    = $isEdit && !empty($editProj['image']);
$imgSrcEsc = $hasImg ? htmlspecialchars(getImgSrc($editProj)) : '';
$imgPathE  = $hasImg ? htmlspecialchars($editProj['image']) : '';
$imgTypeV  = $isEdit ? ($editProj['image_type'] ?? 'upload') : 'upload';
$imgTypeLbl= ['upload'=>'Admin Uploaded','local'=>'Default Image','url'=>'External URL'];
$imgTLbl   = $imgTypeLbl[$imgTypeV] ?? 'Unknown';
$imgTIco   = $imgTypeV==='url'?'fa-link':($imgTypeV==='local'?'fa-image':'fa-cloud-arrow-up');
$imgTBadge = $imgTypeV==='url'?'img-badge-url':($imgTypeV==='local'?'img-badge-local':'img-badge-upload');
$total     = count($projects);

// Group by tab for stats
$tabCounts = [];
foreach ($projects as $p) { $k=$p['tab_key']??'other'; $tabCounts[$k] = ($tabCounts[$k]??0)+1; }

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
.proj-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:10px;}
.tab-pill{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:10px;font-weight:600;background:rgba(52,211,153,.1);border:1px solid rgba(52,211,153,.2);color:#34d399;}
.proj-card-list{display:none;}
.proj-card-item{background:var(--surface2);border:1px solid var(--border);border-radius:12px;padding:13px;display:flex;gap:12px;align-items:flex-start;margin-bottom:10px;}
.proj-card-item:last-child{margin-bottom:0;}
.proj-thumb{width:80px;height:55px;object-fit:cover;border-radius:8px;border:1px solid var(--border);flex-shrink:0;}
.proj-icon-box{width:80px;height:55px;background:var(--surface);border:1px solid var(--border);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:22px;color:var(--accent2);}
.proj-card-info{flex:1;min-width:0;}
.proj-card-title{font-size:13px;font-weight:700;color:var(--text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-bottom:4px;}
.proj-card-actions{display:flex;gap:7px;flex-wrap:wrap;}
.empty-state{text-align:center;padding:44px 20px;color:var(--text-muted);}
.empty-state i{font-size:44px;opacity:.12;display:block;margin-bottom:12px;}
@media(max-width:991.98px){.proj-table-wrap{display:none;}.proj-card-list{display:block;}}
@media(max-width:575.98px){.img-tabs{flex-direction:column;}.img-preview-body{flex-direction:column;}.img-thumb-preview,.img-thumb-preview img{width:100%;}}
</style>

<!-- PAGE HEADER -->
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <h2 style="font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;color:var(--text);margin:0">
        <i class="fa-solid fa-solar-panel me-2" style="color:var(--accent2)"></i>Projects Manager
    </h2>
    <span style="background:var(--surface2);border:1px solid var(--border2);border-radius:20px;padding:3px 12px;font-size:11.5px;color:var(--accent);display:inline-flex;align-items:center;gap:6px">
        <i class="fa-solid fa-layer-group"></i> <?= $total ?> projects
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
<div class="adm-card mb-3" id="projFormCard">
<?php if ($isEdit): ?>
<div class="edit-banner">
    <i class="fa-solid fa-pen-to-square" style="color:#fbbf24"></i>
    <span class="edit-banner-text">Editing: <strong><?= $fEditTitle ?></strong></span>
    <a href="manage.php" class="btn-adm-ghost" style="font-size:12px"><i class="fa-solid fa-xmark"></i> Cancel</a>
</div>
<?php else: ?>
<div class="hint-box">
    <i class="fa-solid fa-circle-info"></i>
    <div><strong>Tip:</strong> Naya project add karo ya existing project ke edit button pe click karo. Tab/sector select karke project organize karo.</div>
</div>
<?php endif; ?>
<div class="adm-card-title"><i class="fa-solid <?= $isEdit?'fa-pen-to-square':'fa-circle-plus' ?>"></i> <?= $fHdTitle ?></div>

<form method="POST" enctype="multipart/form-data">
<?php if ($isEdit): ?>
    <input type="hidden" name="edit_id"             value="<?= $fEditId ?>">
    <input type="hidden" name="existing_image"      value="<?= $fExImg ?>">
    <input type="hidden" name="existing_image_type" value="<?= $fExType ?>">
<?php endif; ?>

    <div class="sec-label"><i class="fa-solid fa-tag"></i> Basic Info</div>
    <div class="row g-3">
        <div class="col-12 col-md-8">
            <label class="form-label">Project Title <span style="color:var(--danger)">*</span></label>
            <input type="text" name="title" class="form-control" required placeholder="e.g. Smart City Solar Power Plants" value="<?= $fTitle ?>">
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label">Sector / Tab</label>
            <select name="tab_key" class="form-select">
                <?php foreach ($TABS as $key => $tab): ?>
                <option value="<?= $key ?>"<?= $fTabKey===$key?' selected':'' ?>>
                    <?= htmlspecialchars($tab['label']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="sec-label"><i class="fa-solid fa-image"></i> Project Image</div>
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
                <div style="font-size:10.5px;color:var(--text-muted);font-family:monospace;word-break:break-all;padding:5px 8px;background:var(--surface);border-radius:6px;border:1px solid var(--border)"><?= $imgPathE ?></div>
                <?php else: ?>
                <div style="font-size:11.5px;color:var(--text-muted)">No image — sector icon fallback dikhega.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
    <div class="img-tabs">
        <button type="button" class="img-tab active" onclick="switchTab('upload',this)"><i class="fa-solid fa-cloud-arrow-up"></i><?= $isEdit?'Replace/Upload':'Upload' ?></button>
        <button type="button" class="img-tab" onclick="switchTab('url',this)"><i class="fa-solid fa-link"></i>URL</button>
        <button type="button" class="img-tab" onclick="switchTab('none',this)"><i class="fa-solid fa-icons"></i>Icon Only</button>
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
        <div style="background:var(--surface2);border:2px dashed var(--border2);border-radius:10px;padding:20px;text-align:center;color:var(--text-muted);font-size:13px"><i class="fa-solid fa-icons" style="font-size:28px;display:block;margin-bottom:8px;opacity:.4;color:var(--accent2)"></i>Sirf icon dikhega — image nahi</div>
    </div>

    <div class="sec-label"><i class="fa-solid fa-align-left"></i> Content</div>
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Project ke baare mein short description..."><?= $fDesc ?></textarea>
        </div>
        <div class="col-12">
            <label class="form-label">Features / Highlights <small style="color:var(--text-muted);text-transform:none;font-weight:400">(har line = ek feature — modal popup mein dikhega)</small></label>
            <textarea name="features" class="form-control" rows="5" placeholder="Smart grid integration&#10;Real-time monitoring&#10;Government certified&#10;MW-scale capacity"><?= $fFeatures ?></textarea>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2 flex-wrap">
        <button type="submit" class="btn-adm-primary"><i class="fa-solid fa-floppy-disk"></i> <?= $fBtnLbl ?></button>
        <?php if ($isEdit): ?><a href="manage.php" class="btn-adm-ghost"><i class="fa-solid fa-xmark"></i> Cancel</a><?php endif; ?>
    </div>
</form>
</div>

<!-- ALL PROJECTS -->
<div class="adm-card">
    <div class="adm-card-title">
        <i class="fa-solid fa-list-check"></i> All Projects
        <span style="background:var(--surface2);border:1px solid var(--border2);border-radius:20px;padding:2px 10px;font-size:11px;color:var(--accent);margin-left:auto"><?= $total ?> total</span>
    </div>
<?php if ($total === 0): ?>
    <div class="empty-state"><i class="fa-solid fa-solar-panel"></i>Koi project nahi. Upar se add karo!</div>
<?php else: ?>
    <!-- Tab filter buttons -->
    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px" id="tabFilterBtns">
        <button class="sort-btn active" onclick="filterTab('all',this)" style="font-size:11px;padding:5px 12px">All (<?= $total ?>)</button>
        <?php foreach ($TABS as $key => $tab): if(!isset($tabCounts[$key])) continue; ?>
        <button class="sort-btn" onclick="filterTab('<?= $key ?>',this)" style="font-size:11px;padding:5px 12px"><?= htmlspecialchars($tab['label']) ?> (<?= $tabCounts[$key] ?>)</button>
        <?php endforeach; ?>
    </div>
    <!-- Desktop Table -->
    <div class="proj-table-wrap">
        <table class="adm-table" id="projTable">
            <thead><tr>
                <th style="width:90px">Image</th>
                <th>Title</th>
                <th style="width:130px">Sector</th>
                <th style="width:80px">Status</th>
                <th style="width:130px">Actions</th>
            </tr></thead>
            <tbody>
<?php foreach ($projects as $p):
    $rId     = (int)$p['id'];
    $rTitle  = htmlspecialchars($p['title']    ?? '');
    $rTabKey = htmlspecialchars($p['tab_key']  ?? '');
    $rCat    = htmlspecialchars($p['category'] ?? '');
    $rIcon   = htmlspecialchars($p['icon']     ?? 'fas fa-solar-panel');
    $rActive = !empty($p['is_active']);
    $rHasImg = !empty($p['image']);
    $rImgSrc = htmlspecialchars(getImgSrc($p));
    $rSCls   = $rActive?'badge-active':'badge-inactive';
    $rSTxt   = $rActive?'Active':'Hidden';
    $rSIco   = $rActive?'fa-circle-check':'fa-circle-xmark';
    $rTogIco = $rActive?'fa-eye-slash':'fa-eye';
?>
            <tr data-tab="<?= $rTabKey ?>">
                <td><?php if ($rHasImg): ?><img src="<?= $rImgSrc ?>" class="img-thumb" loading="lazy" onerror="this.style.visibility='hidden'"><?php else: ?><div style="width:68px;height:48px;background:var(--surface2);border-radius:7px;display:flex;align-items:center;justify-content:center"><i class="<?= $rIcon ?>" style="color:var(--accent2);font-size:18px"></i></div><?php endif; ?></td>
                <td><div style="font-weight:600;font-size:13px;max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= $rTitle ?></div></td>
                <td><span class="tab-pill"><i class="<?= $TABS[$rTabKey]['icon'] ?? 'fas fa-solar-panel' ?>"></i><?= $rCat ?></span></td>
                <td><span class="<?= $rSCls ?>"><i class="fa-solid <?= $rSIco ?>" style="font-size:9px"></i> <?= $rSTxt ?></span></td>
                <td><div class="action-group">
                    <a href="manage.php?edit=<?= $rId ?>" class="btn-adm-ghost" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                    <a href="manage.php?toggle=<?= $rId ?>" class="btn-adm-warn" title="<?= $rActive?'Hide':'Show' ?>"><i class="fa-solid <?= $rTogIco ?>"></i></a>
                    <a href="manage.php?delete=<?= $rId ?>" class="btn-adm-danger" onclick="return confirm('Delete karna chahte ho?')"><i class="fa-solid fa-trash-can"></i></a>
                </div></td>
            </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- Mobile Cards -->
    <div class="proj-card-list" id="projCardList">
<?php foreach ($projects as $p):
    $rId    = (int)$p['id'];
    $rTitle = htmlspecialchars($p['title']   ?? '');
    $rIcon  = htmlspecialchars($p['icon']    ?? 'fas fa-solar-panel');
    $rCat   = htmlspecialchars($p['category']?? '');
    $rTabKey= htmlspecialchars($p['tab_key'] ?? '');
    $rActive= !empty($p['is_active']);
    $rHasImg= !empty($p['image']);
    $rImgSrc= htmlspecialchars(getImgSrc($p));
    $rSCls  = $rActive?'badge-active':'badge-inactive';
    $rSTxt  = $rActive?'Active':'Hidden';
    $rSIco  = $rActive?'fa-circle-check':'fa-circle-xmark';
    $rTogIco= $rActive?'fa-eye-slash':'fa-eye';
    $rTogTxt= $rActive?'Hide':'Show';
?>
        <div class="proj-card-item" data-tab="<?= $rTabKey ?>">
            <?php if ($rHasImg): ?><img src="<?= $rImgSrc ?>" class="proj-thumb" loading="lazy" onerror="this.style.visibility='hidden'"><?php else: ?><div class="proj-icon-box"><i class="<?= $rIcon ?>"></i></div><?php endif; ?>
            <div class="proj-card-info">
                <div class="proj-card-title"><?= $rTitle ?></div>
                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-bottom:7px">
                    <span class="tab-pill" style="font-size:9.5px"><?= $rCat ?></span>
                    <span class="<?= $rSCls ?>" style="font-size:9.5px"><i class="fa-solid <?= $rSIco ?>" style="font-size:8px"></i> <?= $rSTxt ?></span>
                </div>
                <div class="proj-card-actions">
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

<style>
.sort-btn{background:var(--surface2);border:1px solid var(--border2);color:var(--text-muted);border-radius:5px;padding:3px 7px;font-size:10px;cursor:pointer;transition:all .15s;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;}
.sort-btn:hover,.sort-btn.active{background:rgba(96,165,250,.12);color:var(--accent);border-color:rgba(96,165,250,.3);}
</style>
<script>
function switchTab(id,btn){document.querySelectorAll('.img-tab-pane').forEach(p=>p.classList.remove('active'));document.querySelectorAll('.img-tab').forEach(b=>b.classList.remove('active'));var p=document.getElementById('pane-'+id);if(p)p.classList.add('active');btn.classList.add('active');if(id!=='upload'){var fi=document.getElementById('imgFileInput');if(fi)fi.value='';document.getElementById('upPreviewWrap').style.display='none';}if(id!=='url')document.getElementById('urlPreviewWrap').style.display='none';}
function previewUpload(inp){var w=document.getElementById('upPreviewWrap'),p=document.getElementById('upPreviewImg');if(inp.files&&inp.files[0]){var r=new FileReader();r.onload=e=>{p.src=e.target.result;w.style.display='block';};r.readAsDataURL(inp.files[0]);}else w.style.display='none';}
var uT;function previewUrl(u){clearTimeout(uT);uT=setTimeout(()=>{var w=document.getElementById('urlPreviewWrap'),p=document.getElementById('urlPreviewImg');if(u&&u.startsWith('http')){p.src=u;w.style.display='block';}else w.style.display='none';},600);}
function filterTab(tab,btn){
    document.querySelectorAll('#tabFilterBtns .sort-btn').forEach(b=>b.classList.remove('active')); btn.classList.add('active');
    document.querySelectorAll('#projTable tbody tr').forEach(r=>{ r.style.display=(tab==='all'||r.dataset.tab===tab)?'':'none'; });
    document.querySelectorAll('#projCardList .proj-card-item').forEach(r=>{ r.style.display=(tab==='all'||r.dataset.tab===tab)?'':'none'; });
}
<?php if($isEdit): ?>document.addEventListener('DOMContentLoaded',()=>document.getElementById('projFormCard').scrollIntoView({behavior:'smooth',block:'start'}));<?php endif; ?>
</script>
<?php include '../_layout_end.php'; ?>