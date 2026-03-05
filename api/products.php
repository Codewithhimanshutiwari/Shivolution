<?php
// ════════════════════════════════════════════════════
//  api/products.php  —  Products API for products.html
// ════════════════════════════════════════════════════

// Koi bhi PHP warning/notice JSON mein na aaye
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, must-revalidate');

require_once '../config/db.php';

// ── Helper: PHP 7 compatible string starts_with ──────
function imgStartsWith(string $haystack, string $needle): bool {
    return strpos($haystack, $needle) === 0;
}

// ── Helper: Image URL resolve ─────────────────────────
// image column mein 3 tarah ki values:
//   "images/s-1.png"  → website root se relative (SQL insert se)
//   "prod_abc.jpg"    → admin uploaded → uploads/products/ folder mein
//   "https://..."     → external URL
function resolveImageUrl(string $img): string {
    if (!$img) return '';
    if (imgStartsWith($img, 'http://') || imgStartsWith($img, 'https://')) {
        return $img;                               // external URL as-is
    }
    if (imgStartsWith($img, 'images/')) {
        return $img;                               // website root relative — frontend handle karega
    }
    return UPLOAD_URL . 'products/' . $img;        // admin uploaded file
}

try {
    $category = isset($_GET['category']) ? trim($_GET['category']) : '';
    $section  = isset($_GET['section'])  ? trim($_GET['section'])  : '';

    // ── Check which columns exist ─────────────────────
    // section/badge columns purane DB mein nahi bhi ho sakte
    $colsResult = $pdo->query("SHOW COLUMNS FROM products");
    $existingCols = [];
    foreach ($colsResult->fetchAll(PDO::FETCH_ASSOC) as $col) {
        $existingCols[] = $col['Field'];
    }
    $hasSection = in_array('section', $existingCols);
    $hasBadge   = in_array('badge',   $existingCols);
    $hasSpecs   = in_array('specs',   $existingCols);

    // ── Build query ───────────────────────────────────
    $sql    = "SELECT * FROM products WHERE is_active = 1";
    $params = [];

    if ($category) {
        $sql    .= " AND category = ?";
        $params[] = $category;
    }
    if ($section && $hasSection) {
        $sql    .= " AND section = ?";
        $params[] = $section;
    }

    $sql .= " ORDER BY sort_order ASC, created_at ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ── Process each row ──────────────────────────────
    foreach ($rows as &$r) {
        $r['id']         = (int)($r['id']         ?? 0);
        $r['price']      = (float)($r['price']    ?? 0);
        $r['is_active']  = (int)($r['is_active']  ?? 1);
        $r['sort_order'] = (int)($r['sort_order'] ?? 0);

        // Image URL
        $img             = isset($r['image']) ? trim($r['image']) : '';
        $r['image_url']  = resolveImageUrl($img);

        // Features → array
        $featRaw = isset($r['features']) ? trim($r['features']) : '';
        if ($featRaw) {
            $decoded = json_decode($featRaw, true);
            if (is_array($decoded)) {
                $r['features_array'] = $decoded;
            } else {
                $r['features_array'] = array_values(
                    array_filter(
                        array_map('trim', explode("\n", $featRaw))
                    )
                );
            }
        } else {
            $r['features_array'] = [];
        }

        // Specs → array (only if column exists)
        $r['specs_array'] = [];
        if ($hasSpecs && !empty($r['specs'])) {
            $decoded = json_decode($r['specs'], true);
            if (is_array($decoded)) $r['specs_array'] = $decoded;
        }

        // Section — default 'Other' agar column nahi ya empty
        $r['section'] = ($hasSection && !empty($r['section'])) ? $r['section'] : 'Other';

        // Badge — default to category
        $r['badge']   = ($hasBadge   && !empty($r['badge']))   ? $r['badge']   : ($r['category'] ?? '');
    }
    unset($r);

    // ── Group by section ──────────────────────────────
    $grouped = [];
    foreach ($rows as $p) {
        $sec = $p['section'];
        if (!isset($grouped[$sec])) $grouped[$sec] = [];
        $grouped[$sec][] = $p;
    }

    // ── Preferred section order ───────────────────────
    $preferred = [
        'Solar Home Products','Solar Equipment','Solar Water Solutions',
        'Solar Security Systems','EV Vehicles Solutions','Solar Air Solutions',
        'Solar Power Kits','Solar Smart Kits','Solar Lights Solutions',
        'Solar Power Storages','Solar Power Kitchen Appliances','Solar Farming & Agriculture',
        'Other',
    ];
    $orderedSections = [];
    foreach ($preferred as $s) {
        if (isset($grouped[$s])) $orderedSections[] = $s;
    }
    // Remaining sections jo preferred list mein nahi
    foreach (array_keys($grouped) as $s) {
        if (!in_array($s, $orderedSections)) $orderedSections[] = $s;
    }

    echo json_encode([
        'success'  => true,
        'total'    => count($rows),
        'products' => $rows,
        'grouped'  => $grouped,
        'sections' => $orderedSections,
        'debug'    => [
            'has_section_col' => $hasSection,
            'has_badge_col'   => $hasBadge,
            'has_specs_col'   => $hasSpecs,
        ],
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    echo json_encode([
        'success'  => false,
        'error'    => $e->getMessage(),
        'products' => [],
        'grouped'  => [],
        'sections' => [],
    ]);
}