<?php
// api/videos.php
require_once '../config/db.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$section = $_GET['section'] ?? '';
$sql = "SELECT * FROM videos WHERE is_active=1";
if ($section) {
    $stmt = $pdo->prepare($sql . " AND (section=? OR section='general') ORDER BY sort_order, created_at DESC");
    $stmt->execute([$section]);
} else {
    $stmt = $pdo->query($sql . " ORDER BY sort_order, created_at DESC");
}
$rows = $stmt->fetchAll();

foreach ($rows as &$r) {
    if ($r['type'] === 'upload') {
        $r['url'] = UPLOAD_URL . 'videos/' . $r['filename'];
    } else {
        preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $r['youtube_url'], $m);
        $r['embed_url'] = 'https://www.youtube.com/embed/' . ($m[1] ?? '');
    }
}

echo json_encode(['success'=>true, 'videos'=>$rows]);
