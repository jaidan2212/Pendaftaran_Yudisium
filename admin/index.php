<?php
require __DIR__ . '/../lib/app.php';
$u = need('admin');
$tab = in_array($_GET['tab'] ?? '', ['antrean', 'yudisiawan', 'gelombang', 'audit'], true) ? $_GET['tab'] : 'antrean';
$qStr = trim((string)($_GET['q'] ?? ''));
$prodiFilter = trim((string)($_GET['prodi'] ?? ''));
$stFilter = in_array($_GET['st'] ?? '', ['antrean', 'siap', 'menunggu_unit', 'revisi', 'valid'], true) ? $_GET['st'] : '';
$g = (int)($_GET['g'] ?? 0);
$pg = max(1, (int)($_GET['pg'] ?? 1));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $act = $_POST['act'] ?? '';
  if ($act === 'gelombang') {
    $id = $_POST['id'] ?? 'baru'; $nama = mb_substr(trim($_POST['nama'] ?? ''), 0, 60); $b = $_POST['buka'] ?? ''; $t = $_POST['tutup'] ?? '';
    if ($nama === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $b) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) || $b > $t) flash('bad', 'Nama dan tanggal gelombang tidak valid.');
    else {
      $j = mb_substr(trim($_POST['jadwal'] ?? ''), 0, 300);
      if ($id === 'baru') ex('INSERT INTO gelombang(nama,buka,tutup,jadwal) VALUES(?,?,?,?)', [$nama, $b, $t, $j]);
      else ex('UPDATE gelombang SET nama=?,buka=?,tutup=?,jadwal=? WHERE id=?', [$nama, $b, $t, $j, (int)$id]);
      audit($u['nama'], "Mengatur $nama"); flash('ok', 'Gelombang disimpan.');
    }
    redirect('?tab=gelombang');
  } elseif (in_array($act, ['ok', 'tolak', 'ok_all'], true)) {
    $pid = (int)($_POST['pid'] ?? 0);
    $p = q1('SELECT p.*,us.nama FROM pendaftaran p JOIN users us ON us.id=p.mhs_id WHERE p.id=? AND p.submitted_at IS NOT NULL', [$pid]);
    if (!$p) { http_response_code(404); exit('Tidak ditemukan.'); }
    if (!all_units_ok($pid)) {
      flash('bad', 'Verifikasi berkas belum dapat dilakukan karena ketiga unit (Unit TOEFL, Perpustakaan, dan Unit Bebas Tanggungan) belum semuanya menyetujui.');
    } elseif (!$p['verified_at']) {
      if ($act === 'ok_all') {
        $req = req_kinds($p);
        $allDocRows = doc_rows_for_pendaftaran($pid);
        $haveKinds = array_unique(array_column($allDocRows, 'jenis'));
        $missing = array_values(array_diff($req, $haveKinds));
        $rejectedRows = array_values(array_filter($allDocRows, fn($row) => isset(DOCS[$row['jenis']]) && $row['status'] === 'rejected'));
        if ($missing) {
          flash('bad', 'Tidak dapat mengesahkan semua berkas karena belum lengkap: ' . implode(', ', array_map(fn($k) => DOCS[$k][0], $missing)) . '.');
        } elseif ($rejectedRows) {
          flash('bad', 'Tidak dapat mengesahkan semua berkas karena masih ada berkas ditolak yang belum diunggah ulang: ' . implode(', ', array_map('doc_title', $rejectedRows)) . '.');
        } else {
          $changed = ex("UPDATE berkas SET status='ok',catatan='' WHERE pendaftaran_id=? AND status='uploaded'", [$pid]);
          if ($changed > 0) {
            audit($u['nama'], "Mengesahkan seluruh berkas {$p['nama']}");
            flash('ok', "Seluruh berkas {$p['nama']} disahkan.");
          } else {
            flash('ok', "Seluruh berkas {$p['nama']} sudah berstatus sah.");
          }
          finalize($pid);
        }
      } else {
        $b = q1('SELECT * FROM berkas WHERE id=? AND pendaftaran_id=?', [(int)($_POST['bid'] ?? 0), $pid]);
        if ($b && isset(DOCS[$b['jenis']])) {
          $label = doc_title($b); $note = mb_substr(trim($_POST['note'] ?? ''), 0, 300);
          if ($act === 'ok') {
            ex("UPDATE berkas SET status='ok',catatan='' WHERE id=?", [$b['id']]);
            audit($u['nama'], "Mengesahkan $label {$p['nama']}");
            flash('ok', "$label disahkan.");
          } elseif ($note === '') {
            flash('bad', 'Tulis alasan penolakan / catatan revisi.');
          } else {
            ex("UPDATE berkas SET status='rejected',catatan=? WHERE id=?", [$note, $b['id']]);
            notify((int)$p['mhs_id'], "$label ditolak: $note Cukup unggah ulang berkas ini.");
            audit($u['nama'], "Menolak $label {$p['nama']}: $note");
            flash('ok', "Notifikasi revisi $label dikirim ke mahasiswa.");
          }
          finalize($pid);
        }
      }
    } else {
      flash('wt', "Pendaftaran {$p['nama']} sudah dinyatakan lengkap.");
    }
    $backQs = array_filter([
      'tab' => 'antrean',
      'id' => $pid,
      'q' => trim((string)($_POST['back_q'] ?? '')),
      'prodi' => trim((string)($_POST['back_prodi'] ?? '')),
      'st' => trim((string)($_POST['back_st'] ?? '')),
    ], fn($v) => $v !== '' && $v !== 0);
    redirect('?' . http_build_query($backQs));
  }
}

$allSubmitted = q("SELECT p.id,p.submitted_at,p.verified_at,us.nama,m.nim,m.prodi,
  (SELECT COUNT(*) FROM berkas b WHERE b.pendaftaran_id=p.id AND b.status='uploaded') pend,
  (SELECT COUNT(*) FROM berkas b WHERE b.pendaftaran_id=p.id AND b.status='rejected') rej
  FROM pendaftaran p JOIN users us ON us.id=p.mhs_id JOIN mahasiswa m ON m.user_id=p.mhs_id
  WHERE p.submitted_at IS NOT NULL ORDER BY (p.verified_at IS NOT NULL), p.submitted_at");
foreach ($allSubmitted as &$r) {
  $r['ap'] = array_column(q('SELECT unit,status FROM persetujuan WHERE pendaftaran_id=?', [$r['id']]), 'status', 'unit');
  $r['units_ok'] = count(array_filter(array_keys(UNITS), fn($uk) => ($r['ap'][$uk] ?? '') === 'ok')) === count(UNITS);
}
unset($r);

$pendingCount = count(array_filter($allSubmitted, fn($r) => !$r['verified_at']));
$verCount = count(array_filter($allSubmitted, fn($r) => (bool)$r['verified_at']));
$prodiList = array_column(q('SELECT DISTINCT prodi FROM mahasiswa ORDER BY prodi'), 'prodi');
$prodiOpts = ['' => 'Semua prodi'];
foreach ($prodiList as $pr) $prodiOpts[$pr] = $pr;

$nav = [
  ['href' => '?tab=antrean', 'label' => 'Verifikasi Berkas', 'active' => $tab === 'antrean', 'count' => $pendingCount ?: null],
  ['href' => '?tab=yudisiawan', 'label' => 'Daftar Yudisiawan', 'active' => $tab === 'yudisiawan', 'count' => $verCount ?: null],
  ['href' => '?tab=gelombang', 'label' => 'Gelombang', 'active' => $tab === 'gelombang'],
  ['href' => '?tab=audit', 'label' => 'Riwayat Aktivitas', 'active' => $tab === 'audit'],
];
$titles = [
  'antrean' => 'Verifikasi Berkas Digital',
  'yudisiawan' => 'Daftar Yudisiawan',
  'gelombang' => 'Pengaturan Gelombang Yudisium',
  'audit' => 'Riwayat Aktivitas',
];
head($titles[$tab], ['nav' => $nav, 'container' => 'wide']); ?>

<?php if ($tab === 'gelombang'):
  $waves = q('SELECT * FROM gelombang ORDER BY tutup');
  $today = date('Y-m-d');
?>
  <header class="page-head">
    <div>
      <h1>Pengaturan Gelombang Yudisium</h1>
      <p class="page-head-sub">Atur periode pendaftaran dan jadwal pagelaran yudisium untuk notifikasi otomatis.</p>
    </div>
  </header>

  <div class="panel mb-5">
    <?php if ($waves): ?>
      <?php foreach ($waves as $w):
        if ($w['tutup'] < $today) { $wst = ['none', 'Selesai']; }
        elseif ($w['buka'] > $today) { $wst = ['info', 'Akan Datang']; }
        else { $wst = ['ok', 'Aktif']; }
      ?>
        <form method="post" class="wave-row">
          <?= field() ?><input type="hidden" name="act" value="gelombang"><input type="hidden" name="id" value="<?= $w['id'] ?>">
          <div class="row-between mb-3"><strong><?= e($w['nama']) ?></strong><span class="b <?= $wst[0] ?>"><?= $wst[1] ?></span></div>
          <div class="wave-grid">
            <div class="field"><label class="field-label">Nama Gelombang</label><input type="text" name="nama" value="<?= e($w['nama']) ?>" required></div>
            <div class="field"><label class="field-label">Tanggal Buka</label><input class="tnum" type="date" name="buka" value="<?= $w['buka'] ?>" required></div>
            <div class="field"><label class="field-label">Tanggal Tutup</label><input class="tnum" type="date" name="tutup" value="<?= $w['tutup'] ?>" required></div>
            <div class="field"><label class="field-label">Jadwal Pagelaran Yudisium</label><input type="text" name="jadwal" value="<?= e($w['jadwal']) ?>" placeholder="Mis. Sabtu, 9 Januari 2027 pukul 08.00 WIB"></div>
            <button class="btn btn-secondary">Simpan</button>
          </div>
        </form>
      <?php endforeach ?>
    <?php else: ?>
      <?php empty_state('Belum ada gelombang', 'Tambahkan gelombang baru pada form di bawah.'); ?>
    <?php endif ?>
  </div>

  <div class="sec-head"><h2 class="sec-title">Tambah Gelombang</h2></div>
  <form method="post" class="panel panel-pad">
    <?= field() ?><input type="hidden" name="act" value="gelombang"><input type="hidden" name="id" value="baru">
    <div class="wave-grid">
      <div class="field"><label class="field-label" for="w-nama">Nama Gelombang</label><input id="w-nama" type="text" name="nama" placeholder="Gelombang V" required></div>
      <div class="field"><label class="field-label" for="w-buka">Tanggal Buka</label><input id="w-buka" class="tnum" type="date" name="buka" required></div>
      <div class="field"><label class="field-label" for="w-tutup">Tanggal Tutup</label><input id="w-tutup" class="tnum" type="date" name="tutup" required></div>
      <div class="field"><label class="field-label" for="w-jadwal">Jadwal Pagelaran Yudisium</label><input id="w-jadwal" type="text" name="jadwal" placeholder="Keterangan jadwal yudisium"></div>
      <button class="btn btn-primary">Tambah</button>
    </div>
  </form>

<?php elseif ($tab === 'yudisiawan'):
  $where = ['p.verified_at IS NOT NULL']; $params = [];
  if ($g > 0) { $where[] = 'p.gelombang_id=?'; $params[] = $g; }
  if ($prodiFilter !== '') { $where[] = 'm.prodi=?'; $params[] = $prodiFilter; }
  if ($qStr !== '') {
    $where[] = '(m.nim LIKE ? OR us.nama LIKE ? OR m.prodi LIKE ?)';
    $lk = '%' . $qStr . '%'; array_push($params, $lk, $lk, $lk);
  }
  [$yRows, $pgInfo] = q_paged('m.nim,us.nama,m.prodi,w.nama gelombang,p.verified_at',
    'FROM pendaftaran p JOIN users us ON us.id=p.mhs_id JOIN mahasiswa m ON m.user_id=p.mhs_id JOIN gelombang w ON w.id=p.gelombang_id WHERE ' . implode(' AND ', $where),
    'ORDER BY p.verified_at DESC', $params, $pg);
  $waves = q('SELECT id,nama FROM gelombang ORDER BY tutup');
  $waveOpts = ['0' => 'Semua gelombang'];
  foreach ($waves as $wv) $waveOpts[(string)$wv['id']] = $wv['nama'];
?>
  <header class="page-head">
    <div>
      <h1>Daftar Yudisiawan</h1>
      <p class="page-head-sub">Disusun otomatis oleh sistem setelah berkas valid dan ketiga unit menyetujui.</p>
    </div>
    <span class="sec-count"><?= $pgInfo['total'] ?> yudisiawan</span>
  </header>

  <?php search_bar([
    'id' => 'a-q-yudisiawan',
    'hidden' => ['tab' => 'yudisiawan'],
    'q' => $qStr,
    'placeholder' => 'Cari NIM, nama, atau prodi...',
    'reset' => '?tab=yudisiawan',
    'selects' => [
      ['name' => 'prodi', 'label' => 'Program Studi', 'value' => $prodiFilter, 'options' => $prodiOpts],
      ['name' => 'g', 'label' => 'Gelombang', 'value' => (string)$g, 'options' => $waveOpts],
    ],
  ]); ?>

  <div class="table-wrap">
    <?php if ($yRows): ?>
      <div class="table-scroll">
        <table class="tbl tbl-resp">
          <thead><tr><th>No</th><th>NIM</th><th>Nama</th><th>Program Studi</th><th>Gelombang</th><th>Dinyatakan Lengkap</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($yRows as $i => $yr): ?>
              <tr>
                <td data-label="No" class="tnum m"><?= $pgInfo['offset'] + $i + 1 ?></td>
                <td data-label="NIM" class="tnum cell-main"><?= e($yr['nim']) ?></td>
                <td data-label="Nama" class="cell-main"><?= e($yr['nama']) ?></td>
                <td data-label="Prodi"><?= e($yr['prodi']) ?></td>
                <td data-label="Gelombang"><span class="b role"><?= e($yr['gelombang']) ?></span></td>
                <td data-label="Lengkap" class="tnum"><?= dt($yr['verified_at']) ?></td>
                <td data-label="Status"><span class="b ok">Yudisiawan</span></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php render_pager($pgInfo, ['tab' => 'yudisiawan', 'q' => $qStr, 'prodi' => $prodiFilter, 'g' => $g > 0 ? (string)$g : '']); ?>
    <?php else: ?>
      <?php empty_state($qStr !== '' || $prodiFilter !== '' || $g > 0 ? 'Data yudisiawan tidak ditemukan' : 'Belum ada yudisiawan', $qStr !== '' || $prodiFilter !== '' || $g > 0 ? 'Coba kata kunci atau filter lain.' : 'Pendaftar otomatis tampil setelah seluruh berkas dan unit disetujui.'); ?>
    <?php endif ?>
  </div>

<?php elseif ($tab === 'audit'):
  $w = ['1=1']; $p = [];
  if ($qStr !== '') {
    $w[] = '(aktor LIKE ? OR pesan LIKE ?)';
    $lk = '%' . $qStr . '%'; array_push($p, $lk, $lk);
  }
  [$logs, $pgInfo] = q_paged('*', 'FROM audit WHERE ' . implode(' AND ', $w), 'ORDER BY id DESC', $p, $pg);
?>
  <header class="page-head">
    <div>
      <h1>Riwayat Aktivitas</h1>
      <p class="page-head-sub">Catatan aktivitas sistem terbaru hingga terdahulu.</p>
    </div>
    <span class="sec-count"><?= $pgInfo['total'] ?> catatan</span>
  </header>

  <?php search_bar([
    'id' => 'a-q-audit',
    'hidden' => ['tab' => 'audit'],
    'q' => $qStr,
    'placeholder' => 'Cari nama aktor atau keterangan aktivitas...',
    'reset' => '?tab=audit',
  ]); ?>

  <div class="table-wrap">
    <?php if ($logs): ?>
      <div class="table-scroll">
        <table class="tbl tbl-resp">
          <thead><tr><th>Waktu</th><th>Aktor</th><th>Aktivitas</th></tr></thead>
          <tbody>
            <?php foreach ($logs as $l): ?>
              <tr>
                <td data-label="Waktu" class="tnum m" style="white-space:nowrap"><?= dt($l['at']) ?></td>
                <td data-label="Aktor" class="cell-main" style="white-space:nowrap"><?= e($l['aktor']) ?></td>
                <td data-label="Aktivitas"><?= e($l['pesan']) ?></td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php render_pager($pgInfo, ['tab' => 'audit', 'q' => $qStr]); ?>
    <?php else: ?><?php empty_state($qStr !== '' ? 'Aktivitas tidak ditemukan' : 'Belum ada riwayat aktivitas', $qStr !== '' ? 'Coba kata kunci lain.' : 'Catatan aktivitas akan tampil di sini.'); ?><?php endif ?>
  </div>

<?php else:
  $filtered = array_values(array_filter($allSubmitted, function ($r) use ($qStr, $prodiFilter, $stFilter) {
    if ($prodiFilter !== '' && $r['prodi'] !== $prodiFilter) return false;
    if ($qStr !== '') {
      $hay = strtolower($r['nim'] . ' ' . $r['nama'] . ' ' . $r['prodi']);
      if (!str_contains($hay, strtolower($qStr))) return false;
    }
    if ($stFilter === 'valid' && !$r['verified_at']) return false;
    if ($stFilter === 'antrean' && $r['verified_at']) return false;
    if ($stFilter === 'menunggu_unit' && ($r['verified_at'] || $r['units_ok'])) return false;
    if ($stFilter === 'revisi' && ($r['verified_at'] || (!$r['rej'] && !in_array('held', $r['ap'], true)))) return false;
    if ($stFilter === 'siap' && ($r['verified_at'] || !$r['units_ok'] || $r['rej'])) return false;
    return true;
  }));

  $reqId = (int)($_GET['id'] ?? 0);
  if (!isset($_GET['pg']) && $reqId > 0) {
    foreach ($filtered as $idx => $cand) {
      if ((int)$cand['id'] === $reqId) { $pg = (int)floor($idx / 25) + 1; break; }
    }
  }
  $pgInfo = paginate_info(count($filtered), $pg, 25);
  $pagedRows = array_slice($filtered, $pgInfo['offset'], $pgInfo['per_page']);

  $selId = $reqId ?: (int)($pagedRows[0]['id'] ?? 0);
  $sel = null;
  foreach ($pagedRows as $cand) if ((int)$cand['id'] === $selId) { $sel = $cand; break; }
  if (!$sel && $pagedRows) { $sel = $pagedRows[0]; $selId = (int)$sel['id']; }
  $selDocRows = $sel ? doc_rows_for_pendaftaran($selId) : [];
  $selReq = $sel ? req_kinds($sel) : [];
  $keepQs = array_filter(['tab' => 'antrean', 'q' => $qStr, 'prodi' => $prodiFilter, 'st' => $stFilter], fn($v) => $v !== '');
  $pickBase = $keepQs + ($pgInfo['page'] > 1 ? ['pg' => $pgInfo['page']] : []);
?>
  <header class="page-head">
    <div>
      <h1>Verifikasi Berkas Digital</h1>
      <p class="page-head-sub">Menampilkan pendaftar yang telah mengirim pendaftaran. Pengesahan berkas baru aktif setelah ketiga unit menyetujui.</p>
    </div>
    <span class="sec-count"><?= count($filtered) ?> pendaftar</span>
  </header>

  <?php search_bar([
    'id' => 'a-q-antrean',
    'hidden' => ['tab' => 'antrean'],
    'q' => $qStr,
    'placeholder' => 'Cari NIM, nama, atau prodi...',
    'reset' => '?tab=antrean',
    'selects' => [
      ['name' => 'prodi', 'label' => 'Program Studi', 'value' => $prodiFilter, 'options' => $prodiOpts],
      ['name' => 'st', 'label' => 'Status', 'value' => $stFilter, 'options' => [
        '' => 'Semua status',
        'antrean' => 'Dalam Antrean',
        'siap' => 'Siap Disahkan (3 Unit OK)',
        'menunggu_unit' => 'Menunggu 3 Unit',
        'revisi' => 'Perlu Revisi / Tertahan',
        'valid' => 'Sudah Valid',
      ]],
    ],
  ]); ?>

  <?php if ($filtered): ?>
    <div class="master-detail">
      <div class="table-wrap">
        <div class="table-scroll">
          <table class="tbl tbl-resp">
            <thead><tr><th>NIM</th><th>Nama</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($pagedRows as $r):
                $isSel = (int)$r['id'] === $selId;
                if ($r['verified_at']) $rowSt = ['ok', 'Valid'];
                elseif (!$r['units_ok']) $rowSt = in_array('held', $r['ap'], true) ? ['held', 'Tertahan Unit'] : ['wait', 'Menunggu Unit'];
                elseif ($r['rej']) $rowSt = ['held', 'Revisi'];
                else $rowSt = ['info', 'Siap Verifikasi'];
                $pickHref = '?' . http_build_query($pickBase + ['id' => $r['id']]);
              ?>
                <tr class="<?= $isSel ? 'is-selected' : '' ?>">
                  <td data-label="NIM" class="tnum cell-main"><?= e($r['nim']) ?></td>
                  <td data-label="Nama">
                    <div class="cell-main"><?= e($r['nama']) ?></div>
                    <div class="cell-sub"><?= e($r['prodi']) ?></div>
                  </td>
                  <td data-label="Status"><span class="b <?= $rowSt[0] ?>"><?= $rowSt[1] ?></span></td>
                  <td data-label="Pilih">
                    <a class="btn <?= $isSel ? 'btn-primary' : 'btn-secondary' ?> btn-sm" href="<?= e($pickHref) ?>">Periksa</a>
                  </td>
                </tr>
              <?php endforeach ?>
            </tbody>
          </table>
        </div>
        <?php render_pager($pgInfo, $keepQs); ?>
      </div>

      <section class="detail-panel" aria-labelledby="detail-mhs-title">
        <div class="row-between mb-3" style="padding-bottom:var(--sp-3);border-bottom:1px solid var(--border)">
          <div>
            <h2 id="detail-mhs-title">Detail: <?= e($sel['nama']) ?></h2>
            <div class="m tnum"><?= e($sel['nim']) ?>, <?= e($sel['prodi']) ?></div>
          </div>
          <a class="btn btn-secondary btn-sm" href="periksa.php?id=<?= $selId ?>">Detail Penuh</a>
        </div>

        <div class="row mb-3">
          <?php foreach (UNITS as $uk => $unm): $ust = $sel['ap'][$uk] ?? 'none'; ?>
            <span class="b <?= $ust === 'ok' ? 'ok' : ($ust === 'held' ? 'held' : 'wait') ?>">
              <?= e($unm) ?>: <?= $ust === 'ok' ? 'Disetujui' : ($ust === 'held' ? 'Tertahan' : 'Diperiksa') ?>
            </span>
          <?php endforeach ?>
        </div>

        <?php if ($sel['verified_at']): ?>
          <div class="notice-box ok mb-3">
            <strong>Dinyatakan Lengkap (<?= dt($sel['verified_at']) ?>):</strong> Terdaftar sebagai yudisiawan.
          </div>
        <?php elseif (!$sel['units_ok']): ?>
          <div class="notice-box wt mb-3">
            <strong>Menunggu Persetujuan 3 Unit:</strong> Data dan berkas pendaftar sudah dapat dilihat, namun pengesahan dan penolakan terkunci sampai ketiga unit menyetujui.
          </div>
        <?php endif ?>

        <div>
          <?php $uploadedDocs = []; foreach ($selDocRows as $x):
            $k = $x['jenis'];
            if (!isset(DOCS[$k])) continue;
            $uploadedDocs[] = $x;
            $isPdf = str_ends_with($x['file'], '.pdf');
            $docLabel = doc_title($x);
          ?>
            <div class="detail-doc-row">
              <div class="detail-doc-top">
                <div>
                  <div class="cell-main"><?= e(DOCS[$k][0]) ?><?php if ($x['keterangan'] !== ''): ?> <span class="b role" style="margin-left:6px"><?= e($x['keterangan']) ?></span><?php endif ?></div>
                  <div class="cell-sub mono"><?= e($x['asli']) ?></div>
                </div>
                <?php if ($x['status'] === 'ok'): ?><span class="b ok">Sesuai</span>
                <?php elseif ($x['status'] === 'rejected'): ?><span class="b held">Ditolak</span>
                <?php else: ?><span class="b wait">Menunggu</span><?php endif ?>
              </div>

              <?php if ($x['catatan']): ?><div class="m bad-text">Catatan: <?= e($x['catatan']) ?></div><?php endif ?>

              <div class="row">
                <button type="button" class="btn btn-outline btn-sm" hidden data-preview-btn data-target="pv-m-<?= $x['id'] ?>" data-src="<?= BASE ?>/berkas.php?id=<?= $x['id'] ?>" data-type="<?= $isPdf ? 'pdf' : 'img' ?>" data-title="<?= e($docLabel) ?>" aria-expanded="false">Pratinjau</button>
                <a class="btn btn-secondary btn-sm" href="<?= BASE ?>/berkas.php?id=<?= $x['id'] ?>" target="_blank" rel="noopener">Lihat</a>
                <?php if ($x['status'] !== 'ok' && !$sel['verified_at']): ?>
                  <form method="post" style="margin:0">
                    <?= field() ?><input type="hidden" name="pid" value="<?= $selId ?>"><input type="hidden" name="bid" value="<?= $x['id'] ?>"><input type="hidden" name="back_q" value="<?= e($qStr) ?>"><input type="hidden" name="back_prodi" value="<?= e($prodiFilter) ?>"><input type="hidden" name="back_st" value="<?= e($stFilter) ?>">
                    <button name="act" value="ok" class="btn btn-approve btn-sm" <?= !$sel['units_ok'] ? 'disabled' : '' ?>>Sahkan</button>
                  </form>
                <?php endif ?>
              </div>
              <div id="pv-m-<?= $x['id'] ?>" class="preview-frame-box" hidden></div>
            </div>
          <?php endforeach ?>
        </div>

        <?php
          $haveKinds = array_unique(array_column($uploadedDocs, 'jenis'));
          $selMissing = array_values(array_diff($selReq, $haveKinds));
          $selRejected = array_values(array_filter($uploadedDocs, fn($row) => $row['status'] === 'rejected'));
          $selPending = array_values(array_filter($uploadedDocs, fn($row) => $row['status'] === 'uploaded'));
          $canBulkOk = $sel['units_ok'] && !$selMissing && !$selRejected && count($selPending) > 0;
        ?>

        <?php if ($selMissing && !$sel['verified_at']): ?>
          <div class="notice-box wt mt-3 mb-0">
            <strong>Berkas wajib belum lengkap:</strong> <?= e(implode(', ', array_map(fn($k) => DOCS[$k][0], $selMissing))) ?> belum diunggah.
          </div>
        <?php endif ?>

        <?php if (!$sel['verified_at'] && $uploadedDocs): ?>
          <?php if ($selPending): ?>
            <form method="post" class="mt-4" style="padding-top:var(--sp-3);border-top:1px solid var(--border)">
              <?= field() ?><input type="hidden" name="pid" value="<?= $selId ?>"><input type="hidden" name="back_q" value="<?= e($qStr) ?>"><input type="hidden" name="back_prodi" value="<?= e($prodiFilter) ?>"><input type="hidden" name="back_st" value="<?= e($stFilter) ?>">
              <div class="row-between">
                <span class="m"><?= count($selPending) ?> berkas menunggu pengesahan</span>
                <button name="act" value="ok_all" class="btn btn-approve" <?= !$canBulkOk ? 'disabled' : '' ?> data-confirm="Sahkan seluruh <?= count($selPending) ?> berkas menunggu milik <?= e($sel['nama']) ?>?">Berkas Valid (Sahkan Semua)</button>
              </div>
              <?php if (!$canBulkOk): ?>
                <p class="m bad-text mt-2">Pengesahan massal dinonaktifkan selama masih ada unit belum menyetujui, berkas wajib belum lengkap, atau berkas berstatus ditolak.</p>
              <?php endif ?>
            </form>
          <?php endif ?>

          <form method="post" class="mt-4" style="padding-top:var(--sp-3);border-top:1px solid var(--border)">
            <?= field() ?><input type="hidden" name="pid" value="<?= $selId ?>"><input type="hidden" name="back_q" value="<?= e($qStr) ?>"><input type="hidden" name="back_prodi" value="<?= e($prodiFilter) ?>"><input type="hidden" name="back_st" value="<?= e($stFilter) ?>">
            <div class="field mb-3">
              <label class="field-label" for="rev-bid">Berkas yang Ditolak</label>
              <select id="rev-bid" name="bid" <?= !$sel['units_ok'] ? 'disabled' : '' ?>>
                <?php foreach ($uploadedDocs as $dx): ?>
                  <option value="<?= $dx['id'] ?>"><?= e(doc_title($dx)) ?><?= $dx['jenis'] === 'pendukung' ? ' — ' . e($dx['asli']) : '' ?></option>
                <?php endforeach ?>
              </select>
            </div>
            <div class="field mb-3">
              <label class="field-label" for="rev-note">Alasan Penolakan / Catatan Revisi</label>
              <textarea id="rev-note" name="note" placeholder="Tulis alasan penolakan agar mahasiswa mengunggah ulang..." <?= !$sel['units_ok'] ? 'disabled' : 'required' ?>></textarea>
            </div>
            <button name="act" value="tolak" class="btn btn-reject" <?= !$sel['units_ok'] ? 'disabled' : '' ?>>Tolak &amp; Kirim Notifikasi Revisi</button>
          </form>
        <?php endif ?>
      </section>
    </div>
  <?php else: ?>
    <div class="panel">
      <?php empty_state($qStr !== '' || $prodiFilter !== '' || $stFilter !== '' ? 'Pendaftar tidak ditemukan' : 'Belum ada pendaftar masuk', $qStr !== '' || $prodiFilter !== '' || $stFilter !== '' ? 'Coba kata kunci atau filter lain.' : 'Pendaftar yang telah mengirim pendaftaran akan tampil pada daftar verifikasi.'); ?>
    </div>
  <?php endif ?>
<?php endif;
foot();
