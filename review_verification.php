<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (($_SESSION['role'] ?? '') !== 'admin') { http_response_code(403); exit('Access denied.'); }
require_once __DIR__ . '/config/database.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
require_csrf_post();
$id = (int)($_POST['verification_id'] ?? 0);
$decision = $_POST['decision'] ?? '';
$note = trim($_POST['admin_note'] ?? '');
if ($id < 1 || !in_array($decision, ['approved','rejected'], true)) { exit('Invalid request.'); }
if (mb_strlen($note) > 500) { exit('Admin note is too long.'); }
$stmt = $pdo->prepare("UPDATE verification_submissions SET verification_status = CASE WHEN ? = 'approved' THEN 'reviewed' ELSE 'rejected' END, admin_notes = ?, admin_id = ?, reviewed_at = NOW() WHERE verification_id = ? AND verification_status = 'pending'");
$pdo->beginTransaction();
$stmt->execute([$decision, $note, (int)$_SESSION['user_id'], $id]);
$changed = $stmt->rowCount() === 1;
if ($changed) record_admin_activity($pdo, $decision, 'verification', $id, $note !== '' ? $note : null);
$pdo->commit();
header('Location: admin_verifications.php?' . ($changed ? 'updated=1' : 'updated=0')); exit;
