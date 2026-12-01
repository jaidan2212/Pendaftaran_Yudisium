<?php
// Berkas hanya bisa dibuka oleh pemiliknya (mahasiswa) dan admin akademik. Peran lain ditolak.
require __DIR__ . '/lib/app.php';
$u = me(); if (!$u) redirect(BASE . '/index.php');
$b = q1('SELECT b.*,p.mhs_id FROM berkas b JOIN pendaftaran p ON p.id=b.pendaftaran_id WHERE b.id=?', [(int)($_GET['id'] ?? 0)]);
if (!$b || !($u['role'] === 'admin' || ($u['role'] === 'mahasiswa' && (int)$b['mhs_id'] === (int)$u['id']))) { http_response_code(404); exit('Tidak ditemukan.'); }
$path = STORAGE_DIR . '/berkas/' . basename($b['file']);
if (!is_file($path)) { http_response_code(404); exit('File tidak ada.'); }
$ext = strtolower(pathinfo($b['file'], PATHINFO_EXTENSION));
$mime = $ext === 'pdf' ? 'application/pdf' : ($ext === 'png' ? 'image/png' : (in_array($ext, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'application/octet-stream'));
$disp = $mime === 'application/octet-stream' ? 'attachment' : 'inline';
header('X-Frame-Options: SAMEORIGIN');
header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disp . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $b['asli']) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
