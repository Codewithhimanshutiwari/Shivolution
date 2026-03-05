<?php
// ═══════════════════════════════════════════════════
//  api/services.php  —  Services API for services.html
//  Returns active services as JSON array
// ═══════════════════════════════════════════════════
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, must-revalidate');

require_once '../config/db.php';

try {
    $stmt = $pdo->query("
        SELECT
            id,
            title,
            description,
            icon,
            features,
            image,
            image_type,
            badge,
            btn_text,
            btn_link,
            is_active,
            sort_order
        FROM services
        WHERE is_active = 1
        ORDER BY sort_order ASC, id ASC
    ");
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($services as &$svc) {
        $svc['id']         = (int)$svc['id'];
        $svc['is_active']  = (int)$svc['is_active'];
        $svc['sort_order'] = (int)($svc['sort_order'] ?? 0);
        $svc['image_type'] = $svc['image_type'] ?? 'upload';
        $svc['badge']      = $svc['badge']      ?? '';
        $svc['btn_text']   = $svc['btn_text']   ?? 'Learn More';
        $svc['btn_link']   = $svc['btn_link']   ?? 'contact.html';

        // Resolve full image path based on type so frontend doesn't need to guess
        if (!empty($svc['image'])) {
            $type = $svc['image_type'];
            if ($type === 'url') {
                // keep as-is (full URL)
            } elseif ($type === 'local') {
                // keep as-is (e.g. images/s-1.png — relative to site root)
            } else {
                // uploaded file — prefix with uploads/gallery/
                $svc['image'] = 'uploads/gallery/' . $svc['image'];
            }
        } else {
            $svc['image'] = null;
        }
    }
    unset($svc);

    echo json_encode($services, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(200);
    echo json_encode([]);
}