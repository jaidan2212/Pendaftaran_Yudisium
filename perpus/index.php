<?php
require __DIR__ . '/../lib/app.php'; require __DIR__ . '/../lib/unit_page.php';
unit_page(need('perpus'), 'pustaka', ['label' => 'Pinjaman pustaka', 'jenis' => null, 'ph' => 'Judul buku atau denda yang belum diselesaikan']);
