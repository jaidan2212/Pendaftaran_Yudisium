<?php
require __DIR__ . '/../lib/app.php';
$u = need('wisuda');
$g = (int)($_GET['g'] ?? 0);
$qStr = trim((string)($_GET['q'] ?? ''));
$prodiFilter = trim((string)($_GET['prodi'] ?? ''));
$pg = max(1, (int)($_GET['pg'] ?? 1));

$where = ['p.verified_at IS NOT NULL'];
$params = [];
if ($g > 0) { $where[] = 'p.gelombang_id=?'; $params[] = $g; }
if ($prodiFilter !== '') { $where[] = 'm.prodi=?'; $params[] = $prodiFilter; }
if ($qStr !== '') {
  $where[] = '(m.nim LIKE ? OR us.nama LIKE ? OR m.prodi LIKE ?)';
  $like = '%' . $qStr . '%';
  $params[] = $like; $params[] = $like; $params[] = $like;
}

$fromWhere = 'FROM pendaftaran p JOIN users us ON us.id=p.mhs_id JOIN mahasiswa m ON m.user_id=p.mhs_id JOIN gelombang w ON w.id=p.gelombang_id WHERE ' . implode(' AND ', $where);
if (isset($_GET['csv']) || isset($_GET['excel'])) {
  $rows = q('SELECT m.nim,us.nama,m.prodi,w.nama gelombang,p.verified_at ' . $fromWhere . ' ORDER BY p.verified_at DESC', $params);
} else {
  [$rows, $pgInfo] = q_paged('m.nim,us.nama,m.prodi,w.nama gelombang,p.verified_at', $fromWhere, 'ORDER BY p.verified_at DESC', $params, $pg);
}

if (isset($_GET['csv'])) {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="daftar-yudisiawan.csv"');
  echo "\xEF\xBB\xBF";
  $o = fopen('php://output', 'w');
  fputcsv($o, ['No', 'NIM', 'Nama', 'Program studi', 'Gelombang', 'Dinyatakan lengkap', 'Status'], ',', '"', '');
  foreach ($rows as $i => $r) {
    fputcsv($o, [
      $i + 1,
      safe_cell($r['nim']),
      safe_cell($r['nama']),
      safe_cell($r['prodi']),
      safe_cell($r['gelombang']),
      safe_cell($r['verified_at']),
      'Yudisiawan',
    ], ',', '"', '');
  }
  exit;
}

if (isset($_GET['excel'])) {
  header('Content-Type: application/vnd.ms-excel; charset=utf-8');
  header('Content-Disposition: attachment; filename="daftar-yudisiawan.xls"');
  echo "\xEF\xBB\xBF<html><head><meta charset=\"utf-8\"></head><body><table border=\"1\"><tr><th>No</th><th>NIM</th><th>Nama</th><th>Program Studi</th><th>Gelombang</th><th>Dinyatakan Lengkap</th><th>Status</th></tr>";
  foreach ($rows as $i => $r) {
    echo '<tr><td>' . ($i + 1) . '</td>'
      . '<td style="mso-number-format:\'@\'">' . e(safe_cell($r['nim'])) . '</td>'
      . '<td style="mso-number-format:\'@\'">' . e(safe_cell($r['nama'])) . '</td>'
      . '<td style="mso-number-format:\'@\'">' . e(safe_cell($r['prodi'])) . '</td>'
      . '<td style="mso-number-format:\'@\'">' . e(safe_cell($r['gelombang'])) . '</td>'
      . '<td>' . e(safe_cell($r['verified_at'])) . '</td>'
      . '<td>Yudisiawan</td></tr>';
  }
  echo '</table></body></html>';
  exit;
}

$waves = q('SELECT id,nama FROM gelombang ORDER BY tutup');
$prodis = array_column(q('SELECT DISTINCT prodi FROM mahasiswa ORDER BY prodi'), 'prodi');
$exportQs = http_build_query(array_filter(['g' => $g > 0 ? $g : '', 'prodi' => $prodiFilter, 'q' => $qStr], fn($v) => $v !== ''));
$exportSuffix = $exportQs !== '' ? ('&' . e($exportQs)) : '';
$prodiOpts = ['' => 'Semua prodi'];
foreach ($prodis as $pr) $prodiOpts[$pr] = $pr;
$waveOpts = ['0' => 'Semua gelombang'];
foreach ($waves as $w) $waveOpts[(string)$w['id']] = $w['nama'];

$nav = [
  ['href' => './', 'label' => 'Daftar Yudisiawan', 'active' => true, 'count' => $pgInfo['total'] ?: null],
];
head('Daftar Yudisiawan', ['nav' => $nav]); ?>

<header class="page-head">
  <div>
    <h1>Daftar Yudisiawan</h1>
    <p class="page-head-sub">Daftar disusun otomatis oleh sistem dari pendaftar yang berkasnya sudah valid, lalu dapat langsung diakses Bagian Data Wisudawan.</p>
  </div>
</header>

<?php search_bar([
  'id' => 'w-q',
  'q' => $qStr,
  'placeholder' => 'Cari NIM, nama, atau prodi...',
  'reset' => './',
  'selects' => [
    ['name' => 'prodi', 'label' => 'Program Studi', 'value' => $prodiFilter, 'options' => $prodiOpts],
    ['name' => 'g', 'label' => 'Gelombang', 'value' => (string)$g, 'options' => $waveOpts],
  ],
  'extraHtml' => '<a class="btn btn-outline" href="?excel=1' . $exportSuffix . '">' . icon('download', 15) . ' Unduh Excel</a><a class="btn btn-secondary" href="?csv=1' . $exportSuffix . '">' . icon('download', 15) . ' CSV</a>',
]); ?>

<div class="table-wrap">
  <?php if ($rows): ?>
    <div class="table-scroll">
      <table class="tbl tbl-resp">
        <thead><tr><th>No</th><th>NIM</th><th>Nama</th><th>Program Studi</th><th>Gelombang</th><th>Dinyatakan Lengkap</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $i => $r): ?>
            <tr>
              <td data-label="No" class="tnum m"><?= $pgInfo['offset'] + $i + 1 ?></td>
              <td data-label="NIM" class="tnum cell-main"><?= e($r['nim']) ?></td>
              <td data-label="Nama" class="cell-main"><?= e($r['nama']) ?></td>
              <td data-label="Program Studi"><?= e($r['prodi']) ?></td>
              <td data-label="Gelombang"><span class="b role"><?= e($r['gelombang']) ?></span></td>
              <td data-label="Dinyatakan Lengkap" class="tnum"><?= dt($r['verified_at']) ?></td>
              <td data-label="Status"><span class="b ok">Yudisiawan</span></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
    <?php render_pager($pgInfo, ['q' => $qStr, 'prodi' => $prodiFilter, 'g' => $g > 0 ? (string)$g : '']); ?>
  <?php else: ?>
    <?php empty_state('Belum ada yudisiawan', 'Belum terdapat mahasiswa yang dinyatakan lengkap sesuai filter pencarian saat ini.'); ?>
  <?php endif ?>
</div>
<?php foot();
