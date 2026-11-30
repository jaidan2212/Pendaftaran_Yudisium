<?php
require __DIR__ . '/../lib/app.php'; require __DIR__ . '/../lib/unit_page.php';
unit_page(need('tanggungan'), 'tgg', ['label' => 'Tanggungan', 'jenis' => ['Laboratorium', 'Alat', 'Keuangan', 'Lainnya'], 'ph' => 'Keterangan tanggungan yang belum diselesaikan']);
