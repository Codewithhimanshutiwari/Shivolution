<?php
// ═══════════════════════════════════════════════════
//  admin/videos/manage.php  —  Video Manager
// ═══════════════════════════════════════════════════
require_once '../../config/db.php';
requireAdminLogin();

$pageTitle  = 'Video Manager';
$activeMenu = 'videos';
$depth      = 2;

// ── DELETE ───────────────────────────────────────────
if (isset($_GET['delete'])) {
    $id  = (int)$_GET['delete'];
    $row = $pdo->prepare("SELECT filename, type FROM videos WHERE id=?");
    $row->execute([$id]);
    $v = $row->fetch();
    if ($v && $v['type'] === 'upload' && $v['filename'] && file_exists(UPLOAD_PATH . 'videos/' . $v['filename'])) {
        unlink(UPLOAD_PATH . 'videos/' . $v['filename']);
    }
    $pdo->prepare("DELETE FROM videos WHERE id=?")->execute([$id]);
    setFlash('Video deleted.', 'success');
    header('Location: manage.php'); exit;
}

// ── TOGGLE ───────────────────────────────────────────
if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE videos SET is_active=1-is_active WHERE id=?")->execute([(int)$_GET['toggle']]);
    header('Location: manage.php'); exit;
}

// ── ADD VIDEO ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title']   ?? '');
    $type    = $_POST['type']         ?? 'youtube';
    $section = trim($_POST['section'] ?? 'general');
    $ytUrl   = trim($_POST['youtube_url'] ?? '');
    $editId  = (int)($_POST['edit_id'] ?? 0);

    if ($type === 'youtube') {
        preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $ytUrl, $m);
        $ytId      = $m[1] ?? '';
        $thumbnail = $ytId ? "https://img.youtube.com/vi/{$ytId}/hqdefault.jpg" : '';

        if ($editId) {
            $pdo->prepare("UPDATE videos SET title=?,youtube_url=?,type='youtube',section=?,thumbnail=? WHERE id=?")
                ->execute([$title, $ytUrl, $section, $thumbnail, $editId]);
            setFlash('Video updated!', 'success');
        } else {
            $pdo->prepare("INSERT INTO videos (title,youtube_url,type,section,thumbnail) VALUES (?,?,'youtube',?,?)")
                ->execute([$title, $ytUrl, $section, $thumbnail]);
            setFlash('YouTube video added!', 'success');
        }
    } elseif ($type === 'upload' && isset($_FILES['video_file']) && $_FILES['video_file']['size'] > 0) {
        $file    = $_FILES['video_file'];
        $allowed = ['video/mp4','video/webm','video/ogg'];
        if (!in_array($file['type'], $allowed)) {
            setFlash('Only MP4, WebM, OGG allowed.', 'danger');
        } elseif ($file['size'] > 200 * 1024 * 1024) {
            setFlash('Max 200MB allowed.', 'danger');
        } else {
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid('video_') . '.' . strtolower($ext);
            $dest     = UPLOAD_PATH . 'videos/' . $filename;
            if (!is_dir(UPLOAD_PATH . 'videos/')) mkdir(UPLOAD_PATH . 'videos/', 0755, true);
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $pdo->prepare("INSERT INTO videos (title,filename,type,section) VALUES (?,?,'upload',?)")
                    ->execute([$title, $filename, $section]);
                setFlash('Video uploaded!', 'success');
            } else {
                setFlash('Upload failed. Check folder permissions.', 'danger');
            }
        }
    }
    header('Location: manage.php'); exit;
}

$videos = $pdo->query("SELECT * FROM videos ORDER BY created_at DESC")->fetchAll();

include '../_layout.php';
?>

<style>
/* ══════════════════════════
   ADD FORM TABS
══════════════════════════ */
.vid-tabs {
    display: flex; gap: 4px;
    background: var(--surface2); border: 1px solid var(--border);
    border-radius: 10px; padding: 4px; margin-bottom: 18px;
}
.vid-tab-btn {
    flex: 1; padding: 9px 12px; border: none; border-radius: 7px;
    background: none; color: var(--text-muted); font-size: 13px;
    font-weight: 600; cursor: pointer; transition: all 0.2s;
    display: flex; align-items: center; justify-content: center; gap: 7px;
    min-height: 44px; -webkit-tap-highlight-color: transparent;
}
.vid-tab-btn.active {
    background: var(--surface); color: var(--text);
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
}
.vid-tab-btn i { font-size: 14px; }

.vid-tab-pane { display: none; }
.vid-tab-pane.active { display: block; }

/* ══════════════════════════
   URL PREVIEW
══════════════════════════ */
.yt-preview {
    margin-top: 10px; border-radius: 10px; overflow: hidden;
    border: 1px solid var(--border); display: none;
    background: var(--surface2);
}
.yt-preview img {
    width: 100%; max-height: 140px; object-fit: cover; display: block;
}
.yt-preview-info {
    padding: 8px 12px; font-size: 12px; color: var(--text-muted);
    display: flex; align-items: center; gap: 6px;
}

/* ══════════════════════════
   TABLE (desktop)
══════════════════════════ */
.vid-table-wrap {
    overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 10px;
}
.vid-table-wrap::-webkit-scrollbar { height: 4px; }
.vid-table-wrap::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 4px; }
.adm-table { min-width: 660px; }

/* ══════════════════════════
   VIDEO THUMB
══════════════════════════ */
.vid-thumb-img {
    width: 90px; height: 54px; object-fit: cover;
    border-radius: 7px; border: 1px solid var(--border);
}
.vid-thumb-placeholder {
    width: 90px; height: 54px; background: var(--surface2);
    border: 1px solid var(--border); border-radius: 7px;
    display: flex; align-items: center; justify-content: center;
    color: var(--text-muted); font-size: 18px;
}

/* ══════════════════════════
   TYPE BADGE
══════════════════════════ */
.type-yt     { background: rgba(239,68,68,0.12);  color: #f87171; border: 1px solid rgba(239,68,68,0.25);  border-radius: 6px; padding: 2px 9px; font-size: 11px; font-weight: 600; white-space: nowrap; }
.type-upload { background: rgba(147,197,253,0.12); color: #93c5fd; border: 1px solid rgba(147,197,253,0.25); border-radius: 6px; padding: 2px 9px; font-size: 11px; font-weight: 600; white-space: nowrap; }

/* ══════════════════════════
   CARD VIEW (mobile)
══════════════════════════ */
.vid-card-list { display: none; }

.vid-card {
    background: var(--surface2); border: 1px solid var(--border);
    border-radius: 12px; padding: 12px;
    display: flex; gap: 12px; align-items: flex-start;
    margin-bottom: 10px;
}
.vid-card:last-child { margin-bottom: 0; }

.vid-card-thumb-img {
    width: 90px; height: 56px; object-fit: cover;
    border-radius: 8px; border: 1px solid var(--border); flex-shrink: 0;
}
.vid-card-thumb-placeholder {
    width: 90px; height: 56px; background: var(--surface);
    border: 1px solid var(--border); border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0; color: var(--text-muted); font-size: 20px;
}
.vid-card-info { flex: 1; min-width: 0; }
.vid-card-title {
    font-size: 13.5px; font-weight: 700; color: var(--text);
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-bottom: 5px;
}
.vid-card-meta { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; margin-bottom: 8px; }
.vid-card-actions { display: flex; gap: 7px; flex-wrap: wrap; }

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
@media (max-width: 991.98px) {
    .vid-table-wrap { display: none; }
    .vid-card-list  { display: block; }
}
@media (max-width: 575.98px) {
    .vid-tab-btn { font-size: 12px; padding: 8px 6px; gap: 5px; }
    .vid-card-thumb-img,
    .vid-card-thumb-placeholder { width: 76px; height: 48px; }
}
</style>

<!-- ══════════════════════════════════════ -->
<!--  PAGE HEADER                          -->
<!-- ══════════════════════════════════════ -->
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <h2 style="font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;
               color:var(--text);margin:0;letter-spacing:0.5px">
        <i class="fas fa-video me-2" style="color:var(--accent2)"></i>Video Manager
    </h2>
    <span class="count-pill">
        <i class="fas fa-film"></i> <?= count($videos) ?> videos
    </span>
</div>

<!-- ══════════════════════════════════════ -->
<!--  ADD VIDEO FORM                       -->
<!-- ══════════════════════════════════════ -->
<div class="adm-card mb-3">
    <div class="adm-card-title"><i class="fas fa-plus-circle"></i> Add New Video</div>

    <!-- Custom Tab Switcher -->
    <div class="vid-tabs">
        <button class="vid-tab-btn active" onclick="switchTab('youtube', this)" id="ytTabBtn">
            <i class="fab fa-youtube" style="color:#f87171"></i> YouTube URL
        </button>
        <button class="vid-tab-btn" onclick="switchTab('upload', this)" id="upTabBtn">
            <i class="fas fa-upload" style="color:#93c5fd"></i> Upload Video
        </button>
    </div>

    <!-- YouTube Tab -->
    <div class="vid-tab-pane active" id="tab-youtube">
        <form method="POST">
            <input type="hidden" name="type" value="youtube">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label">Video Title <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="title" class="form-control"
                           placeholder="e.g. Solar Installation Tour" required>
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label">YouTube URL <span style="color:var(--danger)">*</span></label>
                    <input type="url" name="youtube_url" id="ytUrlInput" class="form-control"
                           placeholder="https://youtube.com/watch?v=..."
                           required oninput="previewYT(this.value)">
                    <!-- Live thumbnail preview -->
                    <div class="yt-preview" id="ytPreview">
                        <img id="ytPreviewImg" src="" alt="Thumbnail">
                        <div class="yt-preview-info">
                            <i class="fab fa-youtube" style="color:#f87171"></i>
                            <span id="ytPreviewId"></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label">Section</label>
                    <select name="section" class="form-select">
                        <option value="general">General</option>
                        <option value="home">Home Page</option>
                        <option value="gallery">Gallery Page</option>
                        <option value="services">Services Page</option>
                        <option value="about">About Page</option>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn-adm-primary">
                        <i class="fab fa-youtube"></i> Add YouTube Video
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Upload Tab -->
    <div class="vid-tab-pane" id="tab-upload">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="type" value="upload">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label">Video Title <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="title" class="form-control"
                           placeholder="e.g. Project Walkthrough" required>
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label">Video File
                        <small style="color:var(--text-muted);text-transform:none;font-weight:400">
                            (MP4/WebM/OGG · max 200MB)
                        </small>
                    </label>
                    <input type="file" name="video_file" class="form-control"
                           accept="video/*" required onchange="showVideoName(this)">
                    <div id="videoNameDisplay" style="font-size:11.5px;color:var(--text-muted);margin-top:6px;display:none">
                        <i class="fas fa-check-circle" style="color:var(--success);margin-right:4px"></i>
                        <span id="videoFileName"></span>
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label">Section</label>
                    <select name="section" class="form-select">
                        <option value="general">General</option>
                        <option value="home">Home Page</option>
                        <option value="gallery">Gallery Page</option>
                        <option value="services">Services Page</option>
                        <option value="about">About Page</option>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn-adm-primary">
                        <i class="fas fa-upload"></i> Upload Video
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════ -->
<!--  ALL VIDEOS LIST                      -->
<!-- ══════════════════════════════════════ -->
<div class="adm-card">
    <div class="adm-card-title">
        <i class="fas fa-list"></i> All Videos
        <span class="count-pill ms-auto" style="font-size:11px"><?= count($videos) ?> total</span>
    </div>

    <?php if (empty($videos)): ?>
    <div style="text-align:center;padding:40px 20px;color:var(--text-muted)">
        <i class="fas fa-video" style="font-size:40px;opacity:0.15;display:block;margin-bottom:12px"></i>
        Koi video nahi hai abhi tak.
    </div>
    <?php else: ?>

    <!-- TABLE (desktop ≥992px) -->
    <div class="vid-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Thumb</th><th>Title</th><th>Type</th>
                    <th>Section</th><th>Date</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($videos as $v): ?>
            <tr>
                <td>
                    <?php if ($v['thumbnail']): ?>
                        <img src="<?= htmlspecialchars($v['thumbnail']) ?>"
                             class="vid-thumb-img" loading="lazy"
                             onerror="this.style.opacity='0.2'">
                    <?php else: ?>
                        <div class="vid-thumb-placeholder">
                            <i class="fas fa-film"></i>
                        </div>
                    <?php endif; ?>
                </td>
                <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;
                           white-space:nowrap;font-weight:600">
                    <?= htmlspecialchars($v['title']) ?>
                </td>
                <td>
                    <?php if ($v['type'] === 'youtube'): ?>
                        <span class="type-yt"><i class="fab fa-youtube me-1"></i>YouTube</span>
                    <?php else: ?>
                        <span class="type-upload"><i class="fas fa-file-video me-1"></i>Uploaded</span>
                    <?php endif; ?>
                </td>
                <td><span class="badge-cat"><?= htmlspecialchars($v['section']) ?></span></td>
                <td style="font-size:12px;color:var(--text-muted);white-space:nowrap">
                    <?= date('d M Y', strtotime($v['created_at'])) ?>
                </td>
                <td>
                    <span class="<?= $v['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                        <?= $v['is_active'] ? 'Active' : 'Hidden' ?>
                    </span>
                </td>
                <td>
                    <div class="action-group">
                        <a href="manage.php?toggle=<?= $v['id'] ?>" class="btn-adm-warn" title="Toggle">
                            <i class="fas fa-eye<?= $v['is_active'] ? '-slash' : '' ?>"></i>
                        </a>
                        <a href="manage.php?delete=<?= $v['id'] ?>" class="btn-adm-danger"
                           onclick="return confirm('Is video ko delete karna chahte ho?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- CARD VIEW (mobile/tablet <992px) -->
    <div class="vid-card-list">
        <?php foreach ($videos as $v): ?>
        <div class="vid-card">
            <?php if ($v['thumbnail']): ?>
                <img src="<?= htmlspecialchars($v['thumbnail']) ?>"
                     class="vid-card-thumb-img" loading="lazy"
                     onerror="this.style.opacity='0.2'">
            <?php else: ?>
                <div class="vid-card-thumb-placeholder">
                    <i class="fas fa-film"></i>
                </div>
            <?php endif; ?>
            <div class="vid-card-info">
                <div class="vid-card-title"><?= htmlspecialchars($v['title']) ?></div>
                <div class="vid-card-meta">
                    <?php if ($v['type'] === 'youtube'): ?>
                        <span class="type-yt"><i class="fab fa-youtube me-1"></i>YouTube</span>
                    <?php else: ?>
                        <span class="type-upload"><i class="fas fa-file-video me-1"></i>Uploaded</span>
                    <?php endif; ?>
                    <span class="badge-cat"><?= htmlspecialchars($v['section']) ?></span>
                    <span class="<?= $v['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                        <?= $v['is_active'] ? 'Active' : 'Hidden' ?>
                    </span>
                </div>
                <div class="vid-card-actions">
                    <a href="manage.php?toggle=<?= $v['id'] ?>" class="btn-adm-warn">
                        <i class="fas fa-eye<?= $v['is_active'] ? '-slash' : '' ?>"></i>
                        <?= $v['is_active'] ? 'Hide' : 'Show' ?>
                    </a>
                    <a href="manage.php?delete=<?= $v['id'] ?>" class="btn-adm-danger"
                       onclick="return confirm('Is video ko delete karna chahte ho?')">
                        <i class="fas fa-trash"></i> Del
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</div>

<script>
// ── Tab Switcher ──────────────────────────────────
function switchTab(tab, btn) {
    document.querySelectorAll('.vid-tab-pane').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.vid-tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    btn.classList.add('active');
}

// ── YouTube Live Preview ──────────────────────────
function previewYT(url) {
    const match = url.match(/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
    const preview = document.getElementById('ytPreview');
    if (match && match[1]) {
        const id = match[1];
        document.getElementById('ytPreviewImg').src = `https://img.youtube.com/vi/${id}/hqdefault.jpg`;
        document.getElementById('ytPreviewId').textContent = 'Video ID: ' + id;
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
}

// ── Video File Name Display ───────────────────────
function showVideoName(inp) {
    if (inp.files && inp.files[0]) {
        const name = inp.files[0].name;
        const size = (inp.files[0].size / (1024 * 1024)).toFixed(1);
        document.getElementById('videoFileName').textContent = name + ' (' + size + ' MB)';
        document.getElementById('videoNameDisplay').style.display = 'block';
    }
}
</script>

<?php include '../_layout_end.php'; ?>