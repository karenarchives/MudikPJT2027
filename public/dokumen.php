<?php
require __DIR__ . '/../config.php';
if (empty($_SESSION['admin'])) { http_response_code(403); exit('Khusus panitia'); }
$q = $pdo->prepare('SELECT nama_file FROM dokumen WHERE peserta_id=? AND jenis=?');
$q->execute([(int)($_GET['id'] ?? 0), $_GET['jenis'] ?? '']);
$f = __DIR__ . '/../uploads/' . basename((string)$q->fetchColumn());
if (!is_file($f)) { http_response_code(404); exit('Dokumen tidak ada'); }
header('Content-Type: ' . mime_content_type($f));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
readfile($f);
