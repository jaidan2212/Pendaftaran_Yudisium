<?php
/** Halaman bersama untuk unit yang mengelola daftar kewajiban mahasiswa (Perpustakaan, Unit bebas tanggungan). */
function unit_page(array $u, string $unit, array $c): void {
  $view = in_array($_GET['view'] ?? '', ['pengajuan', 'catat', 'riwayat'], true) ? $_GET['view'] : 'pengajuan';
  $qStr = trim((string)($_GET['q'] ?? ''));
  $allowedSt = $view === 'riwayat' ? ['ok', 'held'] : ['pending', 'held', 'recheck'];
  $stFilter = in_array($_GET['st'] ?? '', $allowedSt, true) ? $_GET['st'] : '';
  $pg = max(1, (int)($_GET['pg'] ?? 1));
  $isPerpus = ($unit === 'pustaka');

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $defaultBack = in_array($act, ['tambah', 'selesai'], true) ? 'catat' : 'pengajuan';
    $backView = in_array($_POST['back'] ?? '', ['pengajuan', 'catat', 'riwayat'], true) ? $_POST['back'] : $defaultBack;
    $backPg = max(1, (int)($_POST['back_pg'] ?? 1));
    $backQs = array_filter([
      'view' => $backView,
      'q' => trim((string)($_POST['back_q'] ?? '')),
      'st' => trim((string)($_POST['back_st'] ?? '')),
      'pg' => $backPg > 1 ? $backPg : '',
    ], fn($v) => $v !== '');

    if ($act === 'tambah') {
      $m = mhs_by_nim($_POST['nim'] ?? ''); $d = trim(($c['jenis'] ? ($_POST['jenis'] ?? '') . ': ' : '') . ($_POST['deskripsi'] ?? ''));
      if (!$m) flash('bad', 'NIM tidak ditemukan.'); elseif (mb_strlen($d) < 4) flash('bad', 'Isi keterangan.');
      else { ex('INSERT INTO kewajiban(mhs_id,unit,deskripsi,at) VALUES(?,?,?,?)', [$m['user_id'], $unit, mb_substr($d, 0, 200), now()]); audit(UNITS[$unit], "Mencatat untuk {$m['nama']}: $d"); flash('ok', 'Tercatat.'); }
    } elseif ($act === 'selesai') {
      ex('UPDATE kewajiban SET selesai=1,done_at=? WHERE id=? AND unit=?', [now(), (int)$_POST['id'], $unit]); flash('ok', 'Ditandai selesai.');
    } elseif ($act === 'ok' || $act === 'tahan') {
      $s = q1('SELECT p.id,p.mhs_id,us.nama FROM persetujuan s JOIN pendaftaran p ON p.id=s.pendaftaran_id JOIN users us ON us.id=p.mhs_id WHERE s.unit=? AND p.id=? AND p.verified_at IS NULL', [$unit, (int)$_POST['pid']]);
      if (!$s) { http_response_code(404); exit; }
      $aktifList = array_column(q('SELECT deskripsi FROM kewajiban WHERE mhs_id=? AND unit=? AND selesai=0', [$s['mhs_id'], $unit]), 'deskripsi');
      if ($act === 'ok') {
        if ($aktifList) flash('bad', 'Masih ada yang belum selesai: ' . implode('; ', $aktifList) . '. Tandai selesai dulu atau tolak.');
        else { ex("UPDATE persetujuan SET status='ok',catatan='',oleh=?,at=? WHERE pendaftaran_id=? AND unit=?", [$u['id'], now(), $s['id'], $unit]); notify((int)$s['mhs_id'], UNITS[$unit] . ' menyetujui.'); audit(UNITS[$unit], "Menyetujui {$s['nama']}"); finalize((int)$s['id']); flash('ok', "Persetujuan untuk {$s['nama']} disimpan."); }
      } else {
        $note = trim($_POST['note'] ?? '') ?: implode('; ', $aktifList);
        if ($note === '') flash('bad', 'Tulis alasan agar mahasiswa tahu yang harus diselesaikan.');
        else { ex("UPDATE persetujuan SET status='held',catatan=?,oleh=?,at=? WHERE pendaftaran_id=? AND unit=?", [mb_substr($note, 0, 300), $u['id'], now(), $s['id'], $unit]); notify((int)$s['mhs_id'], UNITS[$unit] . " menahan: $note"); audit(UNITS[$unit], "Menahan {$s['nama']}: $note"); flash('ok', "Pengajuan {$s['nama']} ditolak/ditahan."); }
      }
    }
    redirect($_SERVER['SCRIPT_NAME'] . '?' . http_build_query($backQs));
  }

  $totalQueue = (int)q1("SELECT COUNT(*) c FROM persetujuan s JOIN pendaftaran p ON p.id=s.pendaftaran_id WHERE s.unit=? AND p.verified_at IS NULL AND s.status IN ('pending','held')", [$unit])['c'];
  $totalAktif = (int)q1('SELECT COUNT(*) c FROM kewajiban WHERE unit=? AND selesai=0', [$unit])['c'];

  $rows = []; $aktif = []; $history = []; $by = [];
  $pgInfo = paginate_info(0, $pg);
  if ($view === 'pengajuan') {
    $w = ['s.unit=?', 'p.verified_at IS NULL']; $p = [$unit];
    if ($stFilter === 'recheck') { $w[] = "s.status='pending'"; $w[] = 's.at IS NOT NULL'; }
    elseif (in_array($stFilter, ['pending', 'held'], true)) { $w[] = 's.status=?'; $p[] = $stFilter; }
    else { $w[] = "s.status IN ('pending','held')"; }
    if ($qStr !== '') {
      $w[] = '(m.nim LIKE ? OR us.nama LIKE ? OR m.prodi LIKE ?)';
      $lk = '%' . $qStr . '%'; array_push($p, $lk, $lk, $lk);
    }
    [$rows, $pgInfo] = q_paged('p.id,p.mhs_id,us.nama,m.nim,m.prodi,s.status,s.catatan,s.at',
      'FROM persetujuan s JOIN pendaftaran p ON p.id=s.pendaftaran_id JOIN users us ON us.id=p.mhs_id JOIN mahasiswa m ON m.user_id=p.mhs_id WHERE ' . implode(' AND ', $w),
      "ORDER BY (s.status='pending' AND s.at IS NOT NULL) DESC, s.at ASC, p.submitted_at ASC", $p, $pg);
    foreach (q('SELECT mhs_id,deskripsi FROM kewajiban WHERE unit=? AND selesai=0', [$unit]) as $k) {
      $by[$k['mhs_id']][] = $k['deskripsi'];
    }
  } elseif ($view === 'catat') {
    $w = ['k.unit=?', 'k.selesai=0']; $p = [$unit];
    if ($qStr !== '') {
      $w[] = '(m.nim LIKE ? OR us.nama LIKE ? OR k.deskripsi LIKE ?)';
      $lk = '%' . $qStr . '%'; array_push($p, $lk, $lk, $lk);
    }
    [$aktif, $pgInfo] = q_paged('k.*,us.nama,m.nim,m.prodi',
      'FROM kewajiban k JOIN users us ON us.id=k.mhs_id JOIN mahasiswa m ON m.user_id=k.mhs_id WHERE ' . implode(' AND ', $w),
      'ORDER BY k.at DESC', $p, $pg);
  } else {
    $w = ['s.unit=?']; $p = [$unit];
    if (in_array($stFilter, ['ok', 'held'], true)) { $w[] = 's.status=?'; $p[] = $stFilter; }
    else { $w[] = "s.status IN ('ok','held')"; }
    if ($qStr !== '') {
      $w[] = '(m.nim LIKE ? OR us.nama LIKE ? OR m.prodi LIKE ? OR s.catatan LIKE ?)';
      $lk = '%' . $qStr . '%'; array_push($p, $lk, $lk, $lk, $lk);
    }
    [$history, $pgInfo] = q_paged('p.id,us.nama,m.nim,m.prodi,s.status,s.catatan,s.at',
      'FROM persetujuan s JOIN pendaftaran p ON p.id=s.pendaftaran_id JOIN users us ON us.id=p.mhs_id JOIN mahasiswa m ON m.user_id=p.mhs_id WHERE ' . implode(' AND ', $w),
      'ORDER BY s.at DESC', $p, $pg);
  }

  $catatLabel = $isPerpus ? 'Catat Pinjaman' : 'Catat Tanggungan';
  $nav = [
    ['href' => '?view=pengajuan', 'label' => 'Daftar Pengajuan', 'active' => $view === 'pengajuan', 'count' => $totalQueue ?: null],
    ['href' => '?view=catat', 'label' => $catatLabel, 'active' => $view === 'catat', 'count' => $totalAktif ?: null],
    ['href' => '?view=riwayat', 'label' => 'Riwayat Persetujuan', 'active' => $view === 'riwayat'],
  ];
  $unitHeading = $isPerpus ? 'Perpustakaan' : 'Unit Penandatangan Bebas Tanggungan';
  $pageTitles = [
    'pengajuan' => 'Persetujuan Digital ' . $unitHeading,
    'catat' => $catatLabel . ' ' . UNITS[$unit],
    'riwayat' => 'Riwayat Persetujuan ' . UNITS[$unit],
  ];
  head($pageTitles[$view], ['nav' => $nav]);

  if ($view === 'riwayat'): ?>
    <header class="page-head">
      <div>
        <h1>Riwayat Persetujuan <?= e(UNITS[$unit]) ?></h1>
        <p class="page-head-sub">Rekam persetujuan dan penahanan syarat bebas <?= e(strtolower($c['label'])) ?>.</p>
      </div>
      <span class="sec-count"><?= $pgInfo['total'] ?> data</span>
    </header>

    <?php search_bar([
      'id' => 'u-q-riwayat',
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
            <thead><tr><th>NIM</th><th>Nama</th><th>Program Studi</th><th>Status</th><th>Catatan</th><th>Waktu</th></tr></thead>
            <tbody>
              <?php foreach ($history as $h): ?>
                <tr>
                  <td data-label="NIM" class="tnum cell-main"><?= e($h['nim']) ?></td>
                  <td data-label="Nama" class="cell-main"><?= e($h['nama']) ?></td>
                  <td data-label="Prodi"><?= e($h['prodi']) ?></td>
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
        <?php empty_state($qStr !== '' || $stFilter !== '' ? 'Riwayat tidak ditemukan' : 'Belum ada riwayat persetujuan', $qStr !== '' || $stFilter !== '' ? 'Coba kata kunci pencarian lain.' : 'Riwayat persetujuan dan penahanan akan tampil di sini.'); ?>
      <?php endif ?>
    </div>

  <?php elseif ($view === 'catat'): ?>
    <header class="page-head">
      <div>
        <h1><?= e($isPerpus ? 'Pencatatan & Pinjaman Pustaka Aktif' : 'Pencatatan & Tanggungan Unit Aktif') ?></h1>
        <p class="page-head-sub"><?= e($isPerpus ? 'Catat dan tandai selesai pinjaman buku, repositori TA, atau denda mahasiswa.' : 'Catat dan tandai selesai tanggungan laboratorium, alat, atau administrasi mahasiswa.') ?></p>
      </div>
    </header>

    <div class="grid-tgg-desk">
      <aside class="panel panel-pad sticky-col" style="border-top:3px solid var(--role)" aria-labelledby="unit-add-title">
        <h2 id="unit-add-title" class="mb-3"><?= e($catatLabel) ?></h2>
        <form method="post" class="stack-form" style="gap:var(--sp-3)">
          <?= field() ?><input type="hidden" name="act" value="tambah"><input type="hidden" name="back" value="catat"><input type="hidden" name="back_q" value="<?= e($qStr) ?>">
          <div class="field"><label class="field-label" for="unit-nim">NIM Mahasiswa</label><input id="unit-nim" class="tnum" type="text" name="nim" placeholder="240411100144" required></div>
          <?php if ($c['jenis']): ?>
            <div class="field"><label class="field-label" for="unit-jenis">Jenis</label><select id="unit-jenis" name="jenis"><?php foreach ($c['jenis'] as $j) echo '<option value="' . e($j) . '">' . e($j) . '</option>'; ?></select></div>
          <?php endif ?>
          <div class="field"><label class="field-label" for="unit-desc">Keterangan</label><input id="unit-desc" type="text" name="deskripsi" placeholder="<?= e($c['ph']) ?>" required></div>
          <button class="btn btn-primary btn-block">Catat</button>
        </form>
      </aside>

      <div>
        <?php search_bar([
          'id' => 'u-q-catat',
          'hidden' => ['view' => 'catat'],
          'q' => $qStr,
          'placeholder' => 'Cari NIM, nama, atau keterangan...',
          'reset' => '?view=catat',
        ]); ?>

        <div class="sec-head" style="margin-top:0">
          <h2 class="sec-title"><?= e($isPerpus ? 'Daftar Pinjaman Aktif' : 'Daftar Tanggungan Aktif') ?></h2>
          <span class="sec-count"><?= $pgInfo['total'] ?> data</span>
        </div>
        <div class="table-wrap">
          <?php if ($aktif): ?>
            <div class="table-scroll">
              <table class="tbl tbl-resp">
                <thead><tr><th>NIM</th><th>Nama</th><th><?= $c['jenis'] ? 'Jenis &amp; Keterangan' : 'Keterangan' ?></th><th>Dicatat</th><th></th></tr></thead>
                <tbody>
                  <?php foreach ($aktif as $k):
                    $parts = explode(':', $k['deskripsi'], 2);
                    $hasCat = $c['jenis'] && count($parts) === 2 && in_array(trim($parts[0]), $c['jenis'], true);
                  ?>
                    <tr>
                      <td data-label="NIM" class="tnum cell-main"><?= e($k['nim']) ?></td>
                      <td data-label="Nama">
                        <div class="cell-main"><?= e($k['nama']) ?></div>
                        <div class="cell-sub"><?= e($k['prodi']) ?></div>
                      </td>
                      <td data-label="Keterangan"><?= $hasCat ? '<span class="b role" style="margin-right:6px">' . e(trim($parts[0])) . '</span>' . e(trim($parts[1])) : e($k['deskripsi']) ?></td>
                      <td data-label="Dicatat" class="tnum m"><?= dt($k['at']) ?></td>
                      <td data-label="Aksi">
                        <form method="post" style="margin:0">
                          <?= field() ?><input type="hidden" name="act" value="selesai"><input type="hidden" name="id" value="<?= $k['id'] ?>"><input type="hidden" name="back" value="catat"><input type="hidden" name="back_q" value="<?= e($qStr) ?>"><input type="hidden" name="back_pg" value="<?= $pgInfo['page'] ?>">
                          <button class="btn btn-secondary btn-sm">Tandai Selesai</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach ?>
                </tbody>
              </table>
            </div>
            <?php render_pager($pgInfo, ['view' => 'catat', 'q' => $qStr]); ?>
          <?php else: ?>
            <?php empty_state($qStr !== '' ? 'Catatan aktif tidak ditemukan' : ($isPerpus ? 'Tidak ada pinjaman aktif' : 'Tidak ada tanggungan aktif'), $qStr !== '' ? 'Coba kata kunci NIM atau nama lain.' : 'Belum ada catatan aktif.'); ?>
          <?php endif ?>
        </div>
      </div>
    </div>

  <?php else: ?>
    <header class="page-head">
      <div>
        <h1>Persetujuan Digital <?= e($unitHeading) ?></h1>
        <p class="page-head-sub"><?= e($isPerpus ? 'Pemeriksaan pinjaman pustaka dan persetujuan bebas pinjam secara digital tanpa surat kertas.' : 'Pemeriksaan tanggungan unit secara digital tanpa pengurusan surat kertas.') ?></p>
      </div>
    </header>

    <?php search_bar([
      'id' => 'u-q-pengajuan',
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
            <thead><tr><th>NIM</th><th>Nama</th><th><?= e($isPerpus ? 'Pinjaman Aktif' : 'Tanggungan Aktif') ?></th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $r): $l = $by[$r['mhs_id']] ?? []; ?>
                <tr>
                  <td data-label="NIM" class="tnum cell-main"><?= e($r['nim']) ?></td>
                  <td data-label="Nama"><div class="cell-main"><?= e($r['nama']) ?></div><div class="cell-sub"><?= e($r['prodi']) ?></div></td>
                  <td data-label="Catatan"><?= $l ? '<span class="bad-text">' . e(implode('; ', $l)) . '</span>' : '<span class="m">Tidak ada</span>' ?></td>
                  <td data-label="Status"><?= unit_status_cell($r) ?></td>
                  <td data-label="Aksi">
                    <form method="post" class="row">
                      <?= field() ?><input type="hidden" name="pid" value="<?= $r['id'] ?>"><input type="hidden" name="back" value="pengajuan"><input type="hidden" name="back_q" value="<?= e($qStr) ?>"><input type="hidden" name="back_st" value="<?= e($stFilter) ?>"><input type="hidden" name="back_pg" value="<?= $pgInfo['page'] ?>">
                      <input type="text" name="note" placeholder="<?= e($isPerpus ? 'Alasan (kosong = dari catatan)' : 'Alasan penahanan') ?>" value="<?= e($r['status'] === 'held' ? $r['catatan'] : '') ?>" style="flex:1 1 170px;min-width:140px">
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
        <?php empty_state($qStr !== '' || $stFilter !== '' ? 'Pengajuan tidak ditemukan' : 'Tidak ada pengajuan menunggu', $qStr !== '' || $stFilter !== '' ? 'Coba kata kunci NIM atau nama lain.' : 'Semua pengajuan pada unit ini sudah diproses.'); ?>
      <?php endif ?>
    </div>

    <div class="notice-box info">
      Data diambil dari basis data sistem, petugas cukup memeriksa lalu menyetujui secara digital tanpa surat kertas. Catat pinjaman atau tanggungan mahasiswa di menu <strong><?= e($catatLabel) ?></strong>.
    </div>
  <?php endif;

  foot();
}
