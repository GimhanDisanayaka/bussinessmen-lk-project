<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'admin') { http_response_code(403); exit('Access denied.'); }
require_once __DIR__ . '/config/database.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT document_path FROM verification_submissions WHERE verification_id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); exit('Document not found.'); }
$path = __DIR__ . '/' . $row['document_path'];
if (!is_file($path)) { http_response_code(404); exit('Stored file not found.'); }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
$allowed = ['application/pdf','image/jpeg','image/png'];
if (!in_array($mime, $allowed, true)) { http_response_code(403); exit('Unsupported file type.'); }
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="verification-document"');
header('X-Content-Type-Options: nosniff');
readfile($path);
