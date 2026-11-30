<?php
require __DIR__ . '/../lib/app.php';
$u = need('toefl');
$min = (int)setting('toefl_min', '450');
$view = in_array($_GET['view'] ?? '', ['pengajuan', 'catat', 'riwayat'], true) ? $_GET['view'] : 'pengajuan';
$qStr = trim((string)($_GET['q'] ?? ''));
$allowedSt = $view === 'riwayat' ? ['ok', 'held'] : ['pending', 'held', 'recheck'];
$stFilter = in_array($_GET['st'] ?? '', $allowedSt, true) ? $_GET['st'] : '';
$pg = max(1, (int)($_GET['pg'] ?? 1));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $act = $_POST['act'] ?? '';
  $backView = in_array($_POST['back'] ?? '', ['pengajuan', 'catat', 'riwayat'], true) ? $_POST['back'] : 'pengajuan';
  $backPg = max(1, (int)($_POST['back_pg'] ?? 1));
  $backQs = array_filter([
    'view' => $backView,
    'q' => trim((string)($_POST['back_q'] ?? '')),
    'st' => trim((string)($_POST['back_st'] ?? '')),
    'pg' => $backPg > 1 ? $backPg : '',
  ], fn($v) => $v !== '');

  if ($act === 'min') {
    $v = (int)($_POST['min'] ?? -1);
    if ($v < 0 || $v > 677) flash('bad', 'Skor minimum tidak valid (0 sampai 677).');
    else { ex('REPLACE INTO pengaturan VALUES(?,?)', ['toefl_min', (string)$v]); audit($u['nama'], "Skor minimum TOEFL $v"); flash('ok', 'Skor minimum disimpan.'); }
  } elseif ($act === 'skor') {
    $m = mhs_by_nim($_POST['nim'] ?? ''); $s = (int)($_POST['skor'] ?? 0); $t = $_POST['tgl'] ?? '';
    if (!$m) flash('bad', 'NIM tidak ditemukan.'); elseif ($s < 310 || $s > 677) flash('bad', 'Skor TOEFL ITP harus antara 310 dan 677.');
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)) flash('bad', 'Isi tanggal tes.');
    else { ex('REPLACE INTO skor_toefl(mhs_id,skor,tgl_tes,no_sertifikat,oleh) VALUES(?,?,?,?,?)', [$m['user_id'], $s, $t, mb_substr(trim($_POST['no'] ?? ''), 0, 50), $u['id']]); audit($u['nama'], "Mencatat skor TOEFL {$m['nama']}: $s"); flash('ok', "Skor {$m['nama']} tercatat."); }
  } elseif ($act === 'ok' || $act === 'tahan') {
    $s = q1("SELECT p.id,p.mhs_id,us.nama FROM persetujuan s JOIN pendaftaran p ON p.id=s.pendaftaran_id JOIN users us ON us.id=p.mhs_id WHERE s.unit='toefl' AND p.id=? AND p.verified_at IS NULL", [(int)$_POST['pid']]);
    if (!$s) { http_response_code(404); exit; }
    $sk = q1('SELECT * FROM skor_toefl WHERE mhs_id=?', [$s['mhs_id']]);
    if ($act === 'ok') {
      if (!$sk || $sk['skor'] < $min) flash('bad', $sk ? "Skor {$sk['skor']} di bawah batas $min. Tolak/tahan dengan alasan." : 'Catat skor mahasiswa ini lebih dulu.');
      else { ex("UPDATE persetujuan SET status='ok',catatan='',oleh=?,at=? WHERE pendaftaran_id=? AND unit='toefl'", [$u['id'], now(), $s['id']]); notify((int)$s['mhs_id'], "Unit TOEFL menyetujui (skor {$sk['skor']})."); audit($u['nama'], "Menyetujui {$s['nama']}"); finalize((int)$s['id']); flash('ok', "Persetujuan TOEFL untuk {$s['nama']} disimpan."); }
    } else {
      $note = trim($_POST['note'] ?? '') ?: ($sk && $sk['skor'] < $min ? "Skor {$sk['skor']} di bawah batas $min, ikuti tes ulang" : '');
      if ($note === '') flash('bad', 'Tulis alasan penolakan/penahanan.');
      else { ex("UPDATE persetujuan SET status='held',catatan=?,oleh=?,at=? WHERE pendaftaran_id=? AND unit='toefl'", [mb_substr($note, 0, 300), $u['id'], now(), $s['id']]); notify((int)$s['mhs_id'], "Unit TOEFL menahan: $note"); audit($u['nama'], "Menahan {$s['nama']}: $note"); flash('ok', "Pengajuan {$s['nama']} ditolak/ditahan."); }
    }
  }
  redirect($_SERVER['SCRIPT_NAME'] . '?' . http_build_query($backQs));
}

$totalQueue = (int)q1("SELECT COUNT(*) c FROM persetujuan s JOIN pendaftaran p ON p.id=s.pendaftaran_id WHERE s.unit='toefl' AND p.verified_at IS NULL AND s.status IN ('pending','held')")['c'];
$totalSkor = (int)q1('SELECT COUNT(*) c FROM skor_toefl')['c'];

$rows = []; $list = []; $history = [];
$pgInfo = paginate_info(0, $pg);
if ($view === 'pengajuan') {
  $w = ["s.unit='toefl'", 'p.verified_at IS NULL'];
  $p = [];
  if ($stFilter === 'recheck') { $w[] = "s.status='pending'"; $w[] = 's.at IS NOT NULL'; }
  elseif (in_array($stFilter, ['pending', 'held'], true)) { $w[] = 's.status=?'; $p[] = $stFilter; }
  else { $w[] = "s.status IN ('pending','held')"; }
  if ($qStr !== '') {
    $w[] = '(m.nim LIKE ? OR us.nama LIKE ? OR m.prodi LIKE ?)';
    $lk = '%' . $qStr . '%'; array_push($p, $lk, $lk, $lk);
  }
  [$rows, $pgInfo] = q_paged('p.id,us.nama,m.nim,m.prodi,s.status,s.catatan,s.at,t.skor,t.tgl_tes,t.no_sertifikat',
    'FROM persetujuan s JOIN pendaftaran p ON p.id=s.pendaftaran_id JOIN users us ON us.id=p.mhs_id JOIN mahasiswa m ON m.user_id=p.mhs_id LEFT JOIN skor_toefl t ON t.mhs_id=p.mhs_id WHERE ' . implode(' AND ', $w),
    "ORDER BY (s.status='pending' AND s.at IS NOT NULL) DESC, s.at ASC, p.submitted_at ASC", $p, $pg);
} elseif ($view === 'catat') {
  $w = ['1=1']; $p = [];
  if ($qStr !== '') {
    $w[] = '(m.nim LIKE ? OR us.nama LIKE ? OR m.prodi LIKE ? OR t.no_sertifikat LIKE ?)';
    $lk = '%' . $qStr . '%'; array_push($p, $lk, $lk, $lk, $lk);
  }
  [$list, $pgInfo] = q_paged('t.*,us.nama,m.nim,m.prodi',
    'FROM skor_toefl t JOIN users us ON us.id=t.mhs_id JOIN mahasiswa m ON m.user_id=t.mhs_id WHERE ' . implode(' AND ', $w),
    'ORDER BY t.tgl_tes DESC, t.mhs_id DESC', $p, $pg);
} else {
  $w = ["s.unit='toefl'"]; $p = [];
  if (in_array($stFilter, ['ok', 'held'], true)) { $w[] = 's.status=?'; $p[] = $stFilter; }
  else { $w[] = "s.status IN ('ok','held')"; }
  if ($qStr !== '') {
    $w[] = '(m.nim LIKE ? OR us.nama LIKE ? OR m.prodi LIKE ? OR s.catatan LIKE ?)';
    $lk = '%' . $qStr . '%'; array_push($p, $lk, $lk, $lk, $lk);
  }
  [$history, $pgInfo] = q_paged('p.id,us.nama,m.nim,m.prodi,s.status,s.catatan,s.at,t.skor',
    'FROM persetujuan s JOIN pendaftaran p ON p.id=s.pendaftaran_id JOIN users us ON us.id=p.mhs_id JOIN mahasiswa m ON m.user_id=p.mhs_id LEFT JOIN skor_toefl t ON t.mhs_id=p.mhs_id WHERE ' . implode(' AND ', $w),
    'ORDER BY s.at DESC', $p, $pg);
}

$nav = [
  ['href' => '?view=pengajuan', 'label' => 'Daftar Pengajuan', 'active' => $view === 'pengajuan', 'count' => $totalQueue ?: null],
  ['href' => '?view=catat', 'label' => 'Catat & Pengaturan', 'active' => $view === 'catat', 'count' => $totalSkor ?: null],
  ['href' => '?view=riwayat', 'label' => 'Riwayat Persetujuan', 'active' => $view === 'riwayat'],
];
$titles = [
  'pengajuan' => 'Persetujuan Digital Unit TOEFL',
  'catat' => 'Catat Skor & Pengaturan TOEFL',
  'riwayat' => 'Riwayat Persetujuan Unit TOEFL',
];
head($titles[$view], ['nav' => $nav]); ?>

<?php if ($view === 'pengajuan'): ?>
  <header class="page-head">
    <div>
      <h1>Persetujuan Digital Unit Penyelenggara TOEFL</h1>
      <p class="page-head-sub">Verifikasi skor TOEFL pendaftar yudisium secara digital tanpa pengurusan surat fisik.</p>
    </div>
    <div class="page-head-meta">
      <div class="meta-kv"><span>Batas Minimum</span><strong class="tnum"><?= $min ?></strong></div>
    </div>
  </header>

  <?php search_bar([
    'id' => 't-q-pengajuan',
    'hidden' => ['view' => 'pengajuan'],
    'q' => $qStr,
    'placeholder' => 'Cari NIM, nama, atau prodi...',
    'reset' => '?view=pengajuan',
    'selects' => [[
      'name' => 'st',
      'label' => 'Status',
      'value' => $stFilter,
      'options' => ['' => 'Semua status', 'recheck' => 'Periksa Ulang', 'pending' => 'Diperiksa', 'held' => 'Tertahan'],
    ]],
  ]); ?>

  <div class="table-wrap mb-4">
    <?php if ($rows): ?>
      <div class="table-scroll">
        <table class="tbl tbl-resp">
          <thead><tr><th>NIM</th><th>Nama</th><th>Skor TOEFL</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $r):
              $hasSkor = !empty($r['skor']);
              $low = $hasSkor && (int)$r['skor'] < $min;
            ?>
              <tr>
                <td data-label="NIM" class="tnum cell-main"><?= e($r['nim']) ?></td>
                <td data-label="Nama">
                  <div class="cell-main"><?= e($r['nama']) ?></div>
                  <div class="cell-sub"><?= e($r['prodi']) ?></div>
                </td>
                <td data-label="Skor TOEFL">
                  <?php if ($hasSkor): ?>
                    <strong class="tnum <?= $low ? 'bad-text' : 'ok-text' ?>"><?= (int)$r['skor'] ?></strong>
                    <?= $low ? '<span class="b held">Di bawah batas</span>' : '' ?>
                  <?php else: ?>
                    <span class="b none">Belum Ada Skor</span>
                  <?php endif ?>
                </td>
                <td data-label="Status"><?= unit_status_cell($r) ?></td>
                <td data-label="Aksi">
                  <form method="post" class="row">
                    <?= field() ?><input type="hidden" name="pid" value="<?= $r['id'] ?>"><input type="hidden" name="back" value="pengajuan"><input type="hidden" name="back_q" value="<?= e($qStr) ?>"><input type="hidden" name="back_st" value="<?= e($stFilter) ?>"><input type="hidden" name="back_pg" value="<?= $pgInfo['page'] ?>">
                    <input type="text" name="note" placeholder="Alasan jika ditolak/ditahan" value="<?= e($r['status'] === 'held' ? $r['catatan'] : '') ?>" style="flex:1 1 160px;min-width:140px">
                    <button name="act" value="ok" class="btn btn-approve btn-sm">Setujui</button>
                    <button name="act" value="tahan" class="btn btn-reject btn-sm">Tolak</button>
                  </form>
                </td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php render_pager($pgInfo, ['view' => 'pengajuan', 'q' => $qStr, 'st' => $stFilter]); ?>
    <?php else: ?>
      <?php empty_state($qStr !== '' || $stFilter !== '' ? 'Data pengajuan tidak ditemukan' : 'Tidak ada pengajuan menunggu', $qStr !== '' || $stFilter !== '' ? 'Coba kata kunci NIM atau nama lain.' : 'Seluruh pengajuan persetujuan TOEFL sudah diproses.'); ?>
    <?php endif ?>
  </div>

  <div class="notice-box info">
    Data skor diambil dari basis data sistem, petugas cukup memeriksa lalu menyetujui secara digital tanpa perlu tanda tangan surat fisik.
  </div>

<?php elseif ($view === 'catat'): ?>
  <header class="page-head">
    <div>
      <h1>Catat Skor &amp; Pengaturan TOEFL</h1>
      <p class="page-head-sub">Atur batas skor minimum serta catat atau cari data skor TOEFL mahasiswa secara terpisah.</p>
    </div>
    <div class="page-head-meta">
      <div class="meta-kv"><span>Batas Minimum</span><strong class="tnum"><?= $min ?></strong></div>
    </div>
  </header>

  <div class="grid-toefl-top">
    <section class="panel panel-pad">
      <h2 class="mb-3">Skor Minimum</h2>
      <form method="post" class="row">
        <?= field() ?><input type="hidden" name="act" value="min"><input type="hidden" name="back" value="catat"><input type="hidden" name="back_q" value="<?= e($qStr) ?>">
        <input class="tnum" type="number" name="min" value="<?= $min ?>" min="0" max="677" style="max-width:110px" aria-label="Skor minimum" required>
        <button class="btn btn-secondary">Simpan</button>
      </form>
    </section>

    <section class="panel panel-pad">
      <h2 class="mb-3">Catat Skor TOEFL</h2>
      <form method="post" class="action-strip" style="border:0;padding:0;background:transparent;box-shadow:none">
        <?= field() ?><input type="hidden" name="act" value="skor"><input type="hidden" name="back" value="catat"><input type="hidden" name="back_q" value="<?= e($qStr) ?>">
        <div class="field" style="flex:1 1 130px"><label class="field-label" for="t-nim">NIM</label><input id="t-nim" class="tnum" type="text" name="nim" placeholder="240411100144" required></div>
        <div class="field" style="flex:0 1 95px"><label class="field-label" for="t-skor">Skor</label><input id="t-skor" class="tnum" type="number" name="skor" placeholder="450" min="310" max="677" required></div>
        <div class="field" style="flex:1 1 135px"><label class="field-label" for="t-tgl">Tanggal Tes</label><input id="t-tgl" class="tnum" type="date" name="tgl" required></div>
        <div class="field" style="flex:1 1 130px"><label class="field-label" for="t-no">No. Sertifikat</label><input id="t-no" type="text" name="no" placeholder="Opsional"></div>
        <button class="btn btn-primary">Simpan Skor</button>
      </form>
    </section>
  </div>

  <?php search_bar([
    'id' => 't-q-catat',
    'hidden' => ['view' => 'catat'],
    'q' => $qStr,
    'placeholder' => 'Cari NIM, nama, prodi, atau nomor sertifikat...',
    'reset' => '?view=catat',
  ]); ?>

  <div class="sec-head" style="margin-top:0">
    <h2 class="sec-title">Skor TOEFL Tercatat</h2>
    <span class="sec-count"><?= $pgInfo['total'] ?> data</span>
  </div>
  <div class="table-wrap">
    <?php if ($list): ?>
      <div class="table-scroll">
        <table class="tbl tbl-resp">
          <thead><tr><th>NIM</th><th>Nama</th><th>Skor</th><th>Tanggal Tes</th><th>No. Sertifikat</th></tr></thead>
          <tbody>
            <?php foreach ($list as $t): $low = (int)$t['skor'] < $min; ?>
              <tr>
                <td data-label="NIM" class="tnum cell-main"><?= e($t['nim']) ?></td>
                <td data-label="Nama">
                  <div class="cell-main"><?= e($t['nama']) ?></div>
                  <div class="cell-sub"><?= e($t['prodi']) ?></div>
                </td>
                <td data-label="Skor"><strong class="tnum <?= $low ? 'bad-text' : 'ok-text' ?>"><?= (int)$t['skor'] ?></strong> <?= $low ? '<span class="b held">Di bawah batas</span>' : '' ?></td>
                <td data-label="Tanggal Tes" class="tnum"><?= e($t['tgl_tes']) ?></td>
                <td data-label="No. Sertifikat" class="mono"><?= $t['no_sertifikat'] ? e($t['no_sertifikat']) : '-' ?></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php render_pager($pgInfo, ['view' => 'catat', 'q' => $qStr]); ?>
    <?php else: ?>
      <?php empty_state($qStr !== '' ? 'Skor TOEFL tidak ditemukan' : 'Belum ada skor TOEFL tercatat', $qStr !== '' ? 'Periksa kata kunci pencarian Anda.' : 'Tambahkan skor mahasiswa melalui form di atas.'); ?>
    <?php endif ?>
  </div>

<?php else: ?>
  <header class="page-head">
    <div>
      <h1>Riwayat Persetujuan Unit TOEFL</h1>
      <p class="page-head-sub">Daftar persetujuan dan penahanan Unit TOEFL yang sudah diproses.</p>
    </div>
    <span class="sec-count"><?= $pgInfo['total'] ?> data</span>
  </header>

  <?php search_bar([
    'id' => 't-q-riwayat',
    'hidden' => ['view' => 'riwayat'],
    'q' => $qStr,
    'placeholder' => 'Cari NIM, nama, prodi, atau catatan...',
    'reset' => '?view=riwayat',
    'selects' => [[
      'name' => 'st',
      'label' => 'Status',
      'value' => $stFilter,
      'options' => ['' => 'Semua status', 'ok' => 'Disetujui', 'held' => 'Tertahan'],
    ]],
  ]); ?>

  <div class="table-wrap">
    <?php if ($history): ?>
      <div class="table-scroll">
        <table class="tbl tbl-resp">
          <thead><tr><th>NIM</th><th>Nama</th><th>Program Studi</th><th>Skor</th><th>Status</th><th>Catatan</th><th>Waktu</th></tr></thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr>
                <td data-label="NIM" class="tnum cell-main"><?= e($h['nim']) ?></td>
                <td data-label="Nama" class="cell-main"><?= e($h['nama']) ?></td>
                <td data-label="Prodi"><?= e($h['prodi']) ?></td>
                <td data-label="Skor" class="tnum"><?= $h['skor'] ? (int)$h['skor'] : '-' ?></td>
                <td data-label="Status"><?= badge($h['status']) ?></td>
                <td data-label="Catatan"><?= $h['catatan'] ? e($h['catatan']) : '-' ?></td>
                <td data-label="Waktu" class="tnum m"><?= dt($h['at']) ?></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php render_pager($pgInfo, ['view' => 'riwayat', 'q' => $qStr, 'st' => $stFilter]); ?>
    <?php else: ?>
      <?php empty_state($qStr !== '' || $stFilter !== '' ? 'Riwayat tidak ditemukan' : 'Belum ada riwayat persetujuan', $qStr !== '' || $stFilter !== '' ? 'Coba ubah kata kunci atau status filter.' : 'Riwayat persetujuan maupun penahanan Unit TOEFL akan tampil di sini.'); ?>
    <?php endif ?>
  </div>
<?php endif;
foot();
