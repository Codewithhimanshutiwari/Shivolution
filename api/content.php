<?php
// api/content.php
require_once '../config/db.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$page = $_GET['page'] ?? '';
$key  = $_GET['key']  ?? '';

if ($key) {
    $stmt = $pdo->prepare("SELECT * FROM site_content WHERE section_key=?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    echo json_encode(['success'=>true, 'content'=>$row]);
} else {
    $sql = "SELECT * FROM site_content";
    if ($page) { $stmt = $pdo->prepare($sql." WHERE page=?"); $stmt->execute([$page]); }
    else { $stmt = $pdo->query($sql); }
    $rows = $stmt->fetchAll();
    $map = [];
    foreach ($rows as $r) $map[$r['section_key']] = $r['content_value'];
    echo json_encode(['success'=>true, 'content'=>$map]);
}
