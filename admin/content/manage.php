<?php
// ═══════════════════════════════════════════════════
//  admin/content/manage.php  —  Page Content Editor
// ═══════════════════════════════════════════════════
require_once '../../config/db.php';
requireAdminLogin();

$pageTitle  = 'Page Content Editor';
$activeMenu = 'content';
$depth      = 2;

// ── SAVE all content ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    foreach ($_POST['content'] as $key => $value) {
        $pdo->prepare("UPDATE site_content SET content_value=? WHERE section_key=?")
            ->execute([trim($value), $key]);
    }
    setFlash('Content saved successfully!', 'success');
    header('Location: manage.php'); exit;
}

// ── ADD new section ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_section_label'])) {
    $key   = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($_POST['add_section_key'])));
    $label = trim($_POST['add_section_label']);
    $type  = $_POST['add_content_type'];
    $page  = trim($_POST['add_page']);
    $pdo->prepare("INSERT IGNORE INTO site_content (section_key,section_label,content_type,content_value,page) VALUES (?,?,?,'',?)")
        ->execute([$key, $label, $type, $page]);
    setFlash('New section added!', 'success');
    header('Location: manage.php'); exit;
}

// ── DELETE section ───────────────────────────────────
if (isset($_GET['delete_section'])) {
    $pdo->prepare("DELETE FROM site_content WHERE section_key=?")->execute([$_GET['delete_section']]);
    setFlash('Section deleted.', 'success');
    header('Location: manage.php'); exit;
}

$contents = $pdo->query("SELECT * FROM site_content ORDER BY page, section_key")->fetchAll();
$byPage   = [];
foreach ($contents as $c) $byPage[$c['page']][] = $c;

// Page icon map
$pageIcons = [
    'home'     => ['icon' => 'fa-house',        'color' => '#60a5fa'],
    'about'    => ['icon' => 'fa-circle-info',  'color' => '#a78bfa'],
    'services' => ['icon' => 'fa-solar-panel',  'color' => '#fbbf24'],
    'products' => ['icon' => 'fa-box',          'color' => '#34d399'],
    'gallery'  => ['icon' => 'fa-images',       'color' => '#f472b6'],
    'contact'  => ['icon' => 'fa-envelope',     'color' => '#fb923c'],
];

include '../_layout.php';
?>

<style>
/* ══════════════════════════
   PAGE BADGE
══════════════════════════ */
.page-badge {
    padding: 3px 11px; font-size: 10px; font-weight: 700;
    border-radius: 20px; text-transform: uppercase; letter-spacing: 1.2px;
    border: 1px solid; display: inline-flex; align-items: center; gap: 6px;
}

/* ══════════════════════════
   PAGE GROUP CARD
══════════════════════════ */
.page-group {
    background: var(--surface); border: 1px solid var(--border);
    border-radius: 14px; margin-bottom: 20px; overflow: hidden;
}
.page-group-header {
    padding: 14px 18px;
    background: var(--surface2); border-bottom: 1px solid var(--border);
    display: flex; align-items: center; gap: 10px;
    cursor: pointer; user-select: none;
    /* tap highlight */
    -webkit-tap-highlight-color: transparent;
}
.page-group-header:hover { background: rgba(255,255,255,0.05); }
.page-group-title-text {
    font-family: 'Rajdhani', sans-serif; font-size: 15px; font-weight: 700;
    color: var(--text); flex: 1;
}
.page-group-toggle {
    color: var(--text-muted); font-size: 13px;
    transition: transform 0.25s ease;
}
.page-group-body { padding: 0 18px; }
.page-group-body.collapsed { display: none; }

/* ══════════════════════════
   CONTENT ROW
══════════════════════════ */
.content-row {
    padding: 16px 0;
    border-bottom: 1px solid var(--border);
}
.content-row:last-child { border-bottom: none; padding-bottom: 8px; }

.content-row-header {
    display: flex; align-items: flex-start;
    justify-content: space-between; gap: 10px;
    margin-bottom: 10px;
}
.section-label {
    font-size: 13px; font-weight: 700; color: var(--text); line-height: 1.3;
}
.section-key {
    font-family: 'Courier New', monospace; font-size: 10.5px;
    color: var(--text-muted); margin-top: 2px;
    background: var(--surface2); padding: 1px 7px;
    border-radius: 4px; display: inline-block;
}

/* ══════════════════════════
   ADD SECTION FORM
══════════════════════════ */
.add-section-toggle {
    display: flex; align-items: center; gap: 8px;
    background: var(--surface2); border: 1px dashed var(--border2);
    border-radius: 10px; padding: 12px 16px;
    cursor: pointer; color: var(--accent2);
    font-size: 13px; font-weight: 600;
    transition: all 0.2s; margin-bottom: 16px;
    -webkit-tap-highlight-color: transparent;
}
.add-section-toggle:hover { border-color: var(--accent); color: var(--text); }
.add-section-form { display: none; }
.add-section-form.open { display: block; }

/* ══════════════════════════
   STICKY SAVE BAR
══════════════════════════ */
.sticky-save {
    position: sticky; bottom: 0; left: 0; right: 0;
    background: var(--surface);
    border-top: 1px solid var(--border);
    padding: 12px 0;
    z-index: 100;
    margin: 0 -22px -50px; /* bleed to edges */
    padding-left: 22px; padding-right: 22px;
}

/* ══════════════════════════
   EMPTY STATE
══════════════════════════ */
.empty-state {
    text-align: center; padding: 40px 20px; color: var(--text-muted);
}
.empty-state i {
    font-size: 40px; opacity: 0.15;
    display: block; margin-bottom: 12px;
}

/* ══════════════════════════
   RESPONSIVE
══════════════════════════ */
@media (max-width: 575.98px) {
    .page-group-body { padding: 0 12px; }
    .sticky-save { margin: 0 -12px -50px; padding-left: 12px; padding-right: 12px; }
    .content-row { padding: 14px 0; }

    /* Stack add-section form fields */
    .add-form-grid { grid-template-columns: 1fr !important; }
}
</style>

<!-- ══════════════════════════════════════ -->
<!--  PAGE HEADER                          -->
<!-- ══════════════════════════════════════ -->
<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <h2 style="font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;
               color:var(--text);margin:0;letter-spacing:0.5px">
        <i class="fas fa-pen-nib me-2" style="color:var(--accent2)"></i>Page Content Editor
    </h2>
    <span style="font-size:12px;color:var(--text-muted)">
        <i class="fas fa-circle-info me-1"></i>
        <?= count($contents) ?> sections total
    </span>
</div>

<!-- ══════════════════════════════════════ -->
<!--  ADD NEW SECTION (collapsible)        -->
<!-- ══════════════════════════════════════ -->
<div class="adm-card mb-3">
    <div class="add-section-toggle" onclick="toggleAddForm()" id="addToggleBtn">
        <i class="fas fa-plus-circle"></i>
        Add New Editable Section
        <i class="fas fa-chevron-down ms-auto" id="addToggleIcon" style="transition:transform 0.25s"></i>
    </div>

    <div class="add-section-form" id="addSectionForm">
        <form method="POST">
            <div class="add-form-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px">
                <div>
                    <label class="form-label">Section Key <small style="color:var(--text-muted)">(unique, no spaces)</small></label>
                    <input type="text" name="add_section_key" class="form-control"
                           placeholder="e.g. home_hero_title" required pattern="[a-zA-Z0-9_]+">
                </div>
                <div>
                    <label class="form-label">Label <small style="color:var(--text-muted)">(shown in admin)</small></label>
                    <input type="text" name="add_section_label" class="form-control"
                           placeholder="e.g. Home Hero Title" required>
                </div>
                <div>
                    <label class="form-label">Content Type</label>
                    <select name="add_content_type" class="form-select">
                        <option value="text">Short Text</option>
                        <option value="textarea">Long Text / Paragraph</option>
                        <option value="html">HTML</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Page</label>
                    <select name="add_page" class="form-select">
                        <option value="home">Home</option>
                        <option value="about">About</option>
                        <option value="services">Services</option>
                        <option value="products">Products</option>
                        <option value="gallery">Gallery</option>
                        <option value="contact">Contact</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn-adm-primary">
                <i class="fas fa-plus"></i> Add Section
            </button>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════ -->
<!--  CONTENT SECTIONS BY PAGE             -->
<!-- ══════════════════════════════════════ -->
<?php if (empty($contents)): ?>
<div class="adm-card">
    <div class="empty-state">
        <i class="fas fa-pen-nib"></i>
        Koi section nahi hai abhi tak.<br>
        <small>Upar se "Add New Section" se start karo.</small>
    </div>
</div>
<?php else: ?>

<form method="POST" id="contentForm">
    <?php foreach ($byPage as $page => $sections):
        $pi = $pageIcons[$page] ?? ['icon' => 'fa-file', 'color' => '#888'];
    ?>
    <div class="page-group" id="group-<?= htmlspecialchars($page) ?>">

        <!-- Collapsible Header -->
        <div class="page-group-header" onclick="toggleGroup('<?= htmlspecialchars($page) ?>')">
            <div class="page-badge" style="color:<?= $pi['color'] ?>;border-color:<?= $pi['color'] ?>44;background:<?= $pi['color'] ?>14">
                <i class="fas <?= $pi['icon'] ?>"></i>
                <?= strtoupper($page) ?>
            </div>
            <span class="page-group-title-text"><?= ucfirst($page) ?> Page</span>
            <span style="font-size:11px;color:var(--text-muted);margin-right:6px">
                <?= count($sections) ?> sections
            </span>
            <i class="fas fa-chevron-down page-group-toggle" id="toggle-icon-<?= htmlspecialchars($page) ?>"></i>
        </div>

        <!-- Collapsible Body -->
        <div class="page-group-body" id="group-body-<?= htmlspecialchars($page) ?>">
            <?php foreach ($sections as $c): ?>
            <div class="content-row">
                <div class="content-row-header">
                    <div>
                        <div class="section-label"><?= htmlspecialchars($c['section_label']) ?></div>
                        <div class="section-key"><?= htmlspecialchars($c['section_key']) ?></div>
                    </div>
                    <a href="manage.php?delete_section=<?= urlencode($c['section_key']) ?>"
                       class="btn-adm-danger"
                       onclick="return confirm('\'<?= addslashes(htmlspecialchars($c['section_label'])) ?>\' section delete karna chahte ho?')"
                       title="Delete section"
                       style="flex-shrink:0;margin-top:2px">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>

                <?php if ($c['content_type'] === 'textarea' || $c['content_type'] === 'html'): ?>
                    <textarea name="content[<?= htmlspecialchars($c['section_key']) ?>]"
                              class="form-control" rows="4"
                              placeholder="Content yahan likho..."><?= htmlspecialchars($c['content_value']) ?></textarea>
                    <?php if ($c['content_type'] === 'html'): ?>
                    <small style="color:var(--text-muted);font-size:10.5px;margin-top:4px;display:block">
                        <i class="fas fa-code me-1"></i>HTML allowed
                    </small>
                    <?php endif; ?>
                <?php else: ?>
                    <input type="text"
                           name="content[<?= htmlspecialchars($c['section_key']) ?>]"
                           class="form-control"
                           value="<?= htmlspecialchars($c['content_value']) ?>"
                           placeholder="Content yahan likho...">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Sticky Save Bar -->
    <div class="sticky-save">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <button type="submit" class="btn-adm-primary">
                <i class="fas fa-save"></i> Save All Changes
            </button>
            <span style="font-size:12px;color:var(--text-muted)">
                <i class="fas fa-info-circle me-1"></i>
                Saare pages ke changes ek saath save honge
            </span>
        </div>
    </div>
</form>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Add Section Toggle ────────────────────────────
function toggleAddForm() {
    const form = document.getElementById('addSectionForm');
    const icon = document.getElementById('addToggleIcon');
    const open = form.classList.toggle('open');
    icon.style.transform = open ? 'rotate(180deg)' : '';
}

// ── Page Group Collapse ───────────────────────────
function toggleGroup(page) {
    const body = document.getElementById('group-body-' + page);
    const icon = document.getElementById('toggle-icon-' + page);
    const collapsed = body.classList.toggle('collapsed');
    icon.style.transform = collapsed ? 'rotate(-90deg)' : '';
}

// ── Unsaved changes warning ───────────────────────
let formChanged = false;
document.getElementById('contentForm')?.addEventListener('input', () => { formChanged = true; });
window.addEventListener('beforeunload', e => {
    if (formChanged) {
        e.preventDefault();
        e.returnValue = '';
    }
});
document.getElementById('contentForm')?.addEventListener('submit', () => { formChanged = false; });
</script>

<?php include '../_layout_end.php'; ?>