<?php
// ═══════════════════════════════════════════════════
//  api/blogs.php  —  Blogs API for blogs.html
// ═══════════════════════════════════════════════════
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, must-revalidate');

require_once '../config/db.php';

try {
    $stmt = $pdo->query("
        SELECT id, title, category, filter_key, icon, image, image_type,
               excerpt, body, tags, author, read_time, views, is_featured,
               is_active, sort_order, publish_date
        FROM blogs
        WHERE is_active = 1
        ORDER BY is_featured DESC, sort_order ASC, id DESC
    ");
    $blogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($blogs as &$b) {
        $b['id']          = (int)$b['id'];
        $b['is_active']   = (int)$b['is_active'];
        $b['is_featured'] = (int)$b['is_featured'];
        $b['sort_order']  = (int)($b['sort_order'] ?? 0);
        $b['views']       = (int)($b['views'] ?? 0);
        $b['icon']        = $b['icon']      ?? 'fas fa-solar-panel';
        $b['image_type']  = $b['image_type'] ?? 'upload';
        $b['author']      = $b['author']    ?? 'Shivolution Team';
        $b['read_time']   = $b['read_time'] ?? '5 min';
        $b['tags']        = $b['tags']      ?? '';

        // Resolve image URL for frontend
        if (!empty($b['image'])) {
            if ($b['image_type'] === 'url') {
                $b['img'] = $b['image'];
            } elseif ($b['image_type'] === 'local') {
                $b['img'] = $b['image']; // e.g. images/solar.png
            } else {
                $b['img'] = 'uploads/gallery/' . $b['image'];
            }
        } else {
            $b['img'] = null;
        }
    }
    unset($b);

    echo json_encode($blogs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode([]);
}