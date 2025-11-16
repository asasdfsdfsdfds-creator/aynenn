<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/tags.php';
try {
  $ids = array_keys(get_trending_tag_ids($pdo, 48, 3, 50));
  if (!$ids) { echo json_encode(['success'=>true,'items'=>[]]); exit; }
  $in = implode(',', array_fill(0, count($ids), '?'));
  $st = $pdo->prepare("SELECT id, slug, name FROM tags WHERE id IN ($in) ORDER BY name");
  $st->execute($ids);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
  echo json_encode(['success'=>true,'items'=>$rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'items'=>[]]);
}
