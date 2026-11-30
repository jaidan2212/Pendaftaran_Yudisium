<?php
require __DIR__ . '/lib/app.php';
$u = me();
$dest = ($u && $u['role'] !== 'mahasiswa') ? '/petugas.php' : '/index.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals(csrf(), (string)($_POST['_t'] ?? ''))) {
  $_SESSION = [];
  session_destroy();
}
redirect(BASE . $dest);
