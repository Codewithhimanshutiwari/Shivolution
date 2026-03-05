<?php
// ═══════════════════════════════════════════════════
//  api/projects.php  —  Projects API for projects.html
// ═══════════════════════════════════════════════════
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, must-revalidate');

require_once '../config/db.php';

try {
    $stmt = $pdo->query("
        SELECT id, title, category, tab_key, icon, image, image_type,
               description, features, is_active, sort_order
        FROM projects
        WHERE is_active = 1
        ORDER BY tab_key ASC, sort_order ASC, id ASC
    ");
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($projects as &$p) {
        $p['id']         = (int)$p['id'];
        $p['is_active']  = (int)$p['is_active'];
        $p['sort_order'] = (int)($p['sort_order'] ?? 0);
        $p['image_type'] = $p['image_type'] ?? 'upload';
        $p['icon']       = $p['icon']       ?? 'fas fa-solar-panel';

        // Resolve image URL
        if (!empty($p['image'])) {
            if ($p['image_type'] === 'url') {
                $p['img'] = $p['image'];
            } elseif ($p['image_type'] === 'local') {
                $p['img'] = $p['image'];
            } else {
                $p['img'] = 'uploads/gallery/' . $p['image'];
            }
        } else {
            $p['img'] = null;
        }

        // Parse features JSON array or newline string
        if (!empty($p['features'])) {
            $decoded = json_decode($p['features'], true);
            if (is_array($decoded)) {
                $p['feats'] = $decoded;
            } else {
                $p['feats'] = array_filter(array_map('trim', explode("\n", $p['features'])));
                $p['feats'] = array_values($p['feats']);
            }
        } else {
            $p['feats'] = [];
        }
    }
    unset($p);

    echo json_encode($projects, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode([]);
}