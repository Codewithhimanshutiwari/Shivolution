<?php
// ═══════════════════════════════════════════════════
//  api/gallery.php  —  Gallery API for gallery.html
//  Returns active gallery images as JSON
//  Also handles DB table creation + default seed
// ═══════════════════════════════════════════════════
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, must-revalidate');

require_once '../config/db.php';

try {
    // ── Ensure table exists ──────────────────────────
    $pdo->exec("CREATE TABLE IF NOT EXISTS gallery_images (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        title      VARCHAR(255)  DEFAULT '',
        filename   VARCHAR(255)  NOT NULL,
        category   VARCHAR(100)  DEFAULT 'general',
        description TEXT,
        is_active  TINYINT(1)   DEFAULT 1,
        sort_order INT           DEFAULT 0,
        created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
    )");

    // Add description column if missing (safe migration)
    $cols = $pdo->query("SHOW COLUMNS FROM gallery_images")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('description', $cols))
        $pdo->exec("ALTER TABLE gallery_images ADD COLUMN description TEXT AFTER category");
    if (!in_array('sort_order', $cols))
        $pdo->exec("ALTER TABLE gallery_images ADD COLUMN sort_order INT DEFAULT 0 AFTER is_active");

    // ── Seed default images if table is empty ────────
    $count = (int)$pdo->query("SELECT COUNT(*) FROM gallery_images")->fetchColumn();
    if ($count === 0) {
        $defaults = [
            ['Rooftop Solar System - 5KW',            'modern-solar-power-home.png',    'residential',  'Complete home solar installation with battery backup in Delhi NCR',    1],
            ['Manufacturing Unit - 100KW Solar Plant', 'industrial-solar.png',           'industrial',   'Large-scale solar power plant for industrial facility in UP',          2],
            ['Solar Street Lighting - Smart City',     'solar-smart-city.png',           'smartcity',    '50+ solar LED street lights with smart controls and monitoring',       3],
            ['Solar Water Pump for Agriculture',       'solar-irrigation-system.png',    'village',      'Solar-powered irrigation system for rural farming community',          4],
            ['Luxury Villa Solar System - 10KW',      'sustainable-luxury-villa.png',   'residential',  'Premium solar installation with hybrid inverter and lithium battery',  5],
            ['Warehouse Rooftop - 250KW Solar Array', 'solar-power-on-top.png',         'industrial',   'Complete rooftop solution reducing electricity costs by 70%',          6],
            ['Premium Solar Panel Range',             'solar-pannel-pn-concreate.png',  'products',     'High-efficiency monocrystalline and polycrystalline solar panels',     7],
            ['Solar EV Charging Station',             'modern-solar-ev-charging.png',   'smartcity',    'Green energy charging infrastructure for electric vehicles',           8],
            ['Rural Home Electrification',            'solar-power-village.png',        'village',      'Off-grid solar home systems for remote village households',            9],
            ['Solar Inverter Collection',             'solar-inverter-collection.png',  'products',     'On-grid, off-grid and hybrid inverters with MPPT technology',          10],
            ['Apartment Complex Solar - 30KW',        'residential-installation-1.png', 'residential',  'Multi-unit residential solar power system with individual metering',   11],
            ['Ground-Mounted Solar Farm - 500KW',     'industrial-solar-1.png',         'industrial',   'Mega solar power plant providing clean energy to industrial park',     12],
        ];
        $st = $pdo->prepare(
            "INSERT INTO gallery_images (title, filename, category, description, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, 1)"
        );
        foreach ($defaults as $row) {
            $st->execute($row);
        }
    }

    // ── Query ────────────────────────────────────────
    $category = trim($_GET['category'] ?? '');
    $sql      = "SELECT id, title, filename, category, description, is_active, sort_order, created_at
                 FROM gallery_images
                 WHERE is_active = 1";

    if ($category && $category !== 'all') {
        $stmt = $pdo->prepare($sql . " AND category = ? ORDER BY sort_order ASC, created_at DESC");
        $stmt->execute([$category]);
    } else {
        $stmt = $pdo->query($sql . " ORDER BY sort_order ASC, created_at DESC");
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ── Resolve image URL ────────────────────────────
    foreach ($rows as &$r) {
        $r['id']         = (int)$r['id'];
        $r['is_active']  = (int)$r['is_active'];
        $r['sort_order'] = (int)($r['sort_order'] ?? 0);
        $r['title']      = $r['title']       ?? '';
        $r['description']= $r['description'] ?? '';
        $r['category']   = $r['category']    ?? 'general';

        // Build public URL
        // Default seed images are in /images/ folder (local)
        // Admin uploaded images are in uploads/gallery/
        $filename = $r['filename'] ?? '';
        if (strpos($filename, 'gallery_') === 0) {
            // Admin uploaded — prefix with uploads/gallery/
            $r['url'] = UPLOAD_URL . 'gallery/' . $filename;
        } else {
            // Default seeded image — in images/ folder at site root
            $r['url'] = 'images/' . $filename;
        }
    }
    unset($r);

    echo json_encode([
        'success' => true,
        'count'   => count($rows),
        'images'  => $rows
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode([
        'success' => false,
        'images'  => [],
        'error'   => $e->getMessage()
    ]);
}