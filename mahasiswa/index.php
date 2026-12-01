<?php
require __DIR__ . '/../lib/app.php';
$u = need('mahasiswa'); $p = my_pendaftaran($u); $self = BASE . '/mahasiswa/';
$lock = (bool)$p['submitted_at']; $act = $_POST['act'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $back = in_array($_POST['back'] ?? '', ['daftar', 'status', 'bukti'], true) ? '?page=' . $_POST['back'] : '';
  if ($act === 'unggah') {
    $k = $_POST['jenis'] ?? '';
    $bid = (int)($_POST['bid'] ?? 0);
    $ket = mb_substr(trim((string)($_POST['keterangan'] ?? '')), 0, 200);
    if (!isset(DOCS[$k]) || $p['verified_at']) { http_response_code(400); exit('Tidak diizinkan.'); }

    if ($k === 'pendukung') {
      $old = $bid > 0 ? q1("SELECT * FROM berkas WHERE id=? AND pendaftaran_id=? AND jenis='pendukung'", [$bid, $p['id']]) : null;
      if ($bid > 0 && (!$old || ($lock && $old['status'] !== 'rejected'))) { http_response_code(400); exit('Tidak diizinkan.'); }
    } else {
      $old = q1('SELECT * FROM berkas WHERE pendaftaran_id=? AND jenis=?', [$p['id'], $k]);
      if ($lock && !($old && $old['status'] === 'rejected')) { http_response_code(400); exit('Tidak diizinkan.'); }
      $ket = '';
    }

    [$label, $exts] = DOCS[$k];
    [$err, $ext, $size] = validate_upload($_FILES['file'] ?? null, $exts, $label);
    if ($err) flash('bad', $err);
    else {
      $dir = STORAGE_DIR . '/berkas';
      if (!is_dir($dir)) @mkdir($dir, 0755, true);
      $name = bin2hex(random_bytes(16)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
      $asli = mb_substr(preg_replace('/[^A-Za-z0-9._ -]/', '_', basename((string)$_FILES['file']['name'])), 0, 150);
      if (!move_uploaded_file($_FILES['file']['tmp_name'], $dir . '/' . $name)) { flash('bad', 'Gagal menyimpan file.'); redirect($self . $back); }
      if ($old) {
        @unlink($dir . '/' . basename($old['file']));
        $newKet = $k === 'pendukung' ? ($ket !== '' ? $ket : $old['keterangan']) : '';
        ex("UPDATE berkas SET keterangan=?,file=?,asli=?,ukuran=?,status='uploaded',catatan='',at=? WHERE id=?", [$newKet, $name, $asli, $size, now(), $old['id']]);
        if ($old['status'] === 'rejected') { ex('UPDATE pendaftaran SET reworks=reworks+1 WHERE id=?', [$p['id']]); audit($u['nama'], "Mengunggah ulang $label" . ($newKet !== '' ? " ($newKet)" : '')); }
      } else {
        ex('INSERT INTO berkas(pendaftaran_id,jenis,keterangan,file,asli,ukuran,at) VALUES(?,?,?,?,?,?,?)', [$p['id'], $k, $ket, $name, $asli, $size, now()]);
        if ($lock && $k === 'pendukung') audit($u['nama'], "Menambahkan $label" . ($ket !== '' ? " ($ket)" : ''));
      }
      flash('ok', "$label terunggah (format valid).");
    }
  } elseif ($act === 'hapus_pendukung' && !$lock) {
    $bid = (int)($_POST['bid'] ?? 0);
    $old = q1("SELECT * FROM berkas WHERE id=? AND pendaftaran_id=? AND jenis='pendukung'", [$bid, $p['id']]);
    if ($old) {
      @unlink(STORAGE_DIR . '/berkas/' . basename($old['file']));
      ex('DELETE FROM berkas WHERE id=?', [$old['id']]);
      flash('ok', 'Berkas pendukung dihapus.');
    }
  } elseif ($act === 'kirim' && !$lock) {
    $open = open_wave();
    $have = array_column(q('SELECT jenis FROM berkas WHERE pendaftaran_id=?', [$p['id']]), 'jenis');
    $miss = array_map(fn($k) => DOCS[$k][0], array_diff(req_kinds($p), $have));
    if (!$open) {
      $nw = active_wave();
      if ($nw['id'] > 0 && $nw['buka'] > date('Y-m-d')) flash('bad', "Pendaftaran belum dibuka. {$nw['nama']} dibuka pada {$nw['buka']} s.d. {$nw['tutup']}.");
      elseif ($nw['id'] > 0 && $nw['tutup'] < date('Y-m-d')) flash('bad', "Periode pendaftaran {$nw['nama']} sudah ditutup pada {$nw['tutup']}.");
      else flash('bad', 'Belum ada gelombang pendaftaran yudisium yang sedang dibuka.');
    } elseif ($miss) flash('bad', 'Belum ada: ' . implode(', ', $miss));
    elseif (!isset($_POST['setuju'])) flash('bad', 'Centang pernyataan kebenaran data.');
    else {
      ex('UPDATE pendaftaran SET submitted_at=? WHERE id=?', [now(), $p['id']]);
      foreach (array_keys(UNITS) as $un) ex("REPLACE INTO persetujuan(pendaftaran_id,unit,status) VALUES(?,?,'pending')", [$p['id'], $un]);
      notify((int)$u['id'], 'Pendaftaran diterima. Permohonan dikirim ke Unit TOEFL, Perpustakaan, dan Unit bebas tanggungan secara bersamaan.');
      audit($u['nama'], 'Mengirim pendaftaran yudisium'); flash('ok', 'Pendaftaran terkirim.');
      redirect($self . '?page=status');
    }
  } elseif ($act === 'periksa_ulang' && $lock && !$p['verified_at'] && isset(UNITS[$_POST['unit'] ?? ''])) {
    $unitKey = $_POST['unit'];
    if (ex("UPDATE persetujuan SET status='pending',at=? WHERE pendaftaran_id=? AND unit=? AND status='held'", [now(), $p['id'], $unitKey]) > 0) {
      notify((int)$u['id'], 'Permintaan periksa ulang dikirim ke ' . UNITS[$unitKey] . '.');
      audit($u['nama'], 'Meminta ' . UNITS[$unitKey] . ' memeriksa ulang');
      flash('ok', 'Permintaan periksa ulang dikirim ke ' . UNITS[$unitKey] . '.');
    } else {
      flash('wt', 'Pengajuan pada ' . UNITS[$unitKey] . ' tidak dalam status tertahan.');
    }
  }
  redirect($self . $back);
}

$allBerkas = q('SELECT * FROM berkas WHERE pendaftaran_id=? ORDER BY id ASC', [$p['id']]);
$docs = [];
$pendukungDocs = [];
foreach ($allBerkas as $row) {
  if ($row['jenis'] === 'pendukung') $pendukungDocs[] = $row;
  else $docs[$row['jenis']] = $row;
}
$ap = array_column(q('SELECT * FROM persetujuan WHERE pendaftaran_id=?', [$p['id']]), null, 'unit');
$req = req_kinds($p); $today = date('Y-m-d'); $openWave = open_wave($today); $w = $openWave ?? active_wave(); $left = (int)((strtotime($w['tutup']) - strtotime($today)) / 86400);
$rej = array_values(array_map(
  'doc_title',
  array_filter($allBerkas, fn($row) => isset(DOCS[$row['jenis']]) && $row['status'] === 'rejected')
));
$held = array_map(fn($k) => UNITS[$k], array_keys(array_filter($ap, fn($a) => $a['status'] === 'held')));
$allok = $ap && count(array_filter($ap, fn($a) => $a['status'] === 'ok')) === 3;
$ready = count(array_filter($req, fn($k) => isset($docs[$k])));
$vw = $p['verified_at'] ? q1('SELECT * FROM gelombang WHERE id=?', [$p['gelombang_id']]) : null;

if (isset($_GET['pdf']) && $lock && $allok) {
  require_once __DIR__ . '/../lib/pdf.php';
  output_bukti_pdf([
    'no' => 'YDS/' . ($vw ? $vw['id'] : $w['id']) . '/' . $u['nim'],
    'nim' => $u['nim'],
    'nama' => $u['nama'],
    'prodi' => $u['prodi'],
    'wave' => $vw ? $vw['nama'] : $w['nama'],
    'submitted' => dt($p['submitted_at']),
    'status' => $p['verified_at'] ? 'Terdaftar yudisium' : 'Semua persyaratan unit terpenuhi',
    'jadwal' => $vw ? ($vw['jadwal'] ?? '') : '',
  ]);
}

$defaultPage = $p['verified_at'] ? 'bukti' : ($lock && !$rej ? 'status' : 'daftar');
$page = in_array($_GET['page'] ?? '', ['daftar', 'status', 'bukti'], true) ? $_GET['page'] : $defaultPage;
$notif = q('SELECT * FROM notifikasi WHERE user_id=? ORDER BY id DESC LIMIT 15', [$u['id']]);

$nav = [
  ['href' => '?page=daftar', 'label' => 'Pendaftaran Yudisium', 'active' => $page === 'daftar'],
  ['href' => '?page=status', 'label' => 'Status Persyaratan', 'active' => $page === 'status', 'count' => ($rej || $held) ? (count($rej) + count($held)) : null],
  ['href' => '?page=bukti', 'label' => 'Bukti & Notifikasi', 'active' => $page === 'bukti', 'count' => count($notif) ?: null],
];
$titles = [
  'daftar' => 'Pendaftaran Yudisium Terpadu',
  'status' => 'Status Persyaratan Yudisium',
  'bukti' => 'Bukti Pendaftaran & Notifikasi',
];
head($titles[$page], ['nav' => $nav]); ?>

<?php if ($page === 'daftar'): ?>
  <header class="page-head">
    <div>
      <h1>Pendaftaran Yudisium Terpadu</h1>
      <p class="page-head-sub">Periksa profil dan unggah semua berkas persyaratan dalam satu halaman.</p>
    </div>
    <?php if ($lock): ?><span class="b info">Terkirim</span><?php endif ?>
  </header>

  <?php if (!$lock): ?>
    <div class="notice-box <?= $openWave ? ($left <= 3 ? 'wt' : 'info') : 'wt' ?> mb-4">
      <?php if ($openWave): ?>
        <strong><?= e($openWave['nama']) ?> sedang dibuka:</strong> Batas pengiriman pendaftaran sampai <strong><?= e($openWave['tutup']) ?></strong><?= $left === 0 ? ' (hari ini terakhir)' : ($left <= 3 ? " ($left hari lagi)" : '') ?>.
      <?php elseif ($w['id'] > 0 && $w['buka'] > $today): ?>
        <strong>Pendaftaran belum dibuka:</strong> Anda dapat melengkapi berkas terlebih dulu, namun pengiriman pendaftaran baru dibuka pada <strong><?= e($w['buka']) ?></strong> (<?= e($w['nama']) ?>).
      <?php elseif ($w['id'] > 0): ?>
        <strong>Pendaftaran ditutup:</strong> <?= e($w['nama']) ?> telah ditutup pada <strong><?= e($w['tutup']) ?></strong>. Menunggu gelombang berikutnya dibuka.
      <?php else: ?>
        <strong>Pendaftaran belum tersedia:</strong> Belum ada gelombang pendaftaran yudisium yang dijadwalkan.
      <?php endif ?>
    </div>
  <?php endif ?>

  <section class="panel panel-pad mb-4" aria-label="Profil Mahasiswa">
    <div class="form-grid-3">
      <div class="field"><label class="field-label" for="mhs-nim">NIM</label><input id="mhs-nim" class="tnum" type="text" value="<?= e($u['nim']) ?>" readonly></div>
      <div class="field"><label class="field-label" for="mhs-nama">Nama Lengkap</label><input id="mhs-nama" type="text" value="<?= e($u['nama']) ?>" readonly></div>
      <div class="field"><label class="field-label" for="mhs-prodi">Program Studi</label><input id="mhs-prodi" type="text" value="<?= e($u['prodi']) ?>" readonly></div>
    </div>
  </section>

  <div class="sec-head">
    <h2 class="sec-title">Berkas Persyaratan Wajib</h2>
    <span class="sec-count tnum"><?= $ready ?> dari <?= count($req) ?> berkas wajib terunggah (maks. 2 MB/file)</span>
  </div>
  <div class="table-wrap mb-4">
    <div class="table-scroll">
      <table class="tbl tbl-resp">
        <thead><tr><th>Berkas</th><th>File</th><th>Status Validasi</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($req as $k):
            $x = $docs[$k] ?? null;
            $st = $x['status'] ?? 'none';
            $canUpload = !$p['verified_at'] && (!$lock || ($x && $x['status'] === 'rejected'));
          ?>
            <tr>
              <td data-label="Berkas">
                <div class="cell-main">
                  <?= e(DOCS[$k][0]) ?>
                  <span class="b info" style="margin-left:6px">Wajib</span>
                </div>
                <div class="cell-sub"><?= e(DOCS[$k][2]) ?> (<?= e(strtoupper(implode('/', DOCS[$k][1]))) ?>)</div>
              </td>
              <td data-label="File">
                <?= $x ? '<span class="mono" style="font-size:0.82rem">' . e($x['asli']) . '</span>' : '<span class="m">Belum ada</span>' ?>
              </td>
              <td data-label="Status Validasi">
                <?php if (!$x): ?>
                  <span class="b wait">Belum diunggah</span>
                <?php elseif ($st === 'ok'): ?>
                  <span class="b ok">Valid</span>
                <?php elseif ($st === 'rejected'): ?>
                  <span class="b held">Ditolak<?= $x['catatan'] ? ': ' . e($x['catatan']) : '' ?></span>
                <?php else: ?>
                  <span class="b ok">Terunggah (Format Valid)</span>
                <?php endif ?>
              </td>
              <td data-label="Aksi">
                <div class="row">
                  <?php if ($x): ?><a class="btn btn-secondary btn-sm" href="<?= BASE ?>/berkas.php?id=<?= $x['id'] ?>" target="_blank" rel="noopener">Lihat</a><?php endif ?>
                  <?php if ($canUpload): ?>
                    <form method="post" enctype="multipart/form-data" class="doc-upload-form">
                      <?= field() ?><input type="hidden" name="act" value="unggah"><input type="hidden" name="back" value="daftar"><input type="hidden" name="jenis" value="<?= $k ?>">
                      <input type="file" name="file" accept=".<?= implode(',.', DOCS[$k][1]) ?>" aria-label="Pilih file <?= e(DOCS[$k][0]) ?>" required>
                      <button class="btn <?= $st === 'rejected' ? 'btn-primary' : 'btn-secondary' ?> btn-sm"><?= $st === 'rejected' ? 'Unggah ulang' : ($x ? 'Ganti' : 'Unggah') ?></button>
                    </form>
                  <?php endif ?>
                </div>
              </td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="sec-head">
    <h2 class="sec-title">Berkas Pendukung Lain <span class="b none" style="margin-left:6px">Opsional</span></h2>
    <span class="sec-count tnum"><?= count($pendukungDocs) ?> file terunggah (PDF/JPG/PNG, maks. 2 MB/file)</span>
  </div>
  <section class="panel panel-pad mb-4" aria-label="Berkas Pendukung Lain">
    <p class="m mb-3">
      Anda dapat mengunggah lebih dari satu berkas pendukung beserta keterangannya (format PDF, JPG, atau PNG). Penambahan berkas pendukung tetap dibuka meskipun pendaftaran sudah dikirim.
    </p>

    <?php if ($pendukungDocs): ?>
      <div class="table-wrap mb-4">
        <div class="table-scroll">
          <table class="tbl tbl-resp">
            <thead><tr><th>Keterangan</th><th>File</th><th>Status Validasi</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($pendukungDocs as $px):
                $pst = $px['status'] ?? 'uploaded';
                $canReplace = !$p['verified_at'] && (!$lock || $pst === 'rejected');
              ?>
                <tr>
                  <td data-label="Keterangan">
                    <div class="cell-main"><?= $px['keterangan'] !== '' ? e($px['keterangan']) : '<span class="m">Tanpa keterangan</span>' ?></div>
                    <div class="cell-sub">Berkas pendukung lain</div>
                  </td>
                  <td data-label="File">
                    <span class="mono" style="font-size:0.82rem"><?= e($px['asli']) ?></span>
                  </td>
                  <td data-label="Status Validasi">
                    <?php if ($pst === 'ok'): ?>
                      <span class="b ok">Valid</span>
                    <?php elseif ($pst === 'rejected'): ?>
                      <span class="b held">Ditolak<?= $px['catatan'] ? ': ' . e($px['catatan']) : '' ?></span>
                    <?php else: ?>
                      <span class="b ok">Terunggah (Format Valid)</span>
                    <?php endif ?>
                  </td>
                  <td data-label="Aksi">
                    <div class="row">
                      <a class="btn btn-secondary btn-sm" href="<?= BASE ?>/berkas.php?id=<?= $px['id'] ?>" target="_blank" rel="noopener">Lihat</a>
                      <?php if ($canReplace): ?>
                        <form method="post" enctype="multipart/form-data" class="doc-upload-form">
                          <?= field() ?><input type="hidden" name="act" value="unggah"><input type="hidden" name="back" value="daftar"><input type="hidden" name="jenis" value="pendukung"><input type="hidden" name="bid" value="<?= $px['id'] ?>">
                          <input type="text" name="keterangan" value="<?= e($px['keterangan']) ?>" maxlength="200" placeholder="Keterangan berkas" aria-label="Keterangan berkas pendukung" style="max-width:170px">
                          <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" aria-label="Pilih file pengganti berkas pendukung" required>
                          <button class="btn <?= $pst === 'rejected' ? 'btn-primary' : 'btn-secondary' ?> btn-sm"><?= $pst === 'rejected' ? 'Unggah ulang' : 'Ganti' ?></button>
                        </form>
                      <?php endif ?>
                      <?php if (!$lock): ?>
                        <form method="post" style="margin:0">
                          <?= field() ?><input type="hidden" name="act" value="hapus_pendukung"><input type="hidden" name="back" value="daftar"><input type="hidden" name="bid" value="<?= $px['id'] ?>">
                          <button class="btn btn-danger btn-sm" data-confirm="Hapus berkas pendukung ini?">Hapus</button>
                        </form>
                      <?php endif ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif ?>

    <?php if (!$p['verified_at']): ?>
      <form method="post" enctype="multipart/form-data" class="action-strip" style="margin:0">
        <?= field() ?>
        <input type="hidden" name="act" value="unggah">
        <input type="hidden" name="back" value="daftar">
        <input type="hidden" name="jenis" value="pendukung">
        <div class="field" style="flex:1 1 240px">
          <label class="field-label" for="pendukung-ket">Keterangan Berkas</label>
          <input id="pendukung-ket" type="text" name="keterangan" maxlength="200" placeholder="Mis. Sertifikat prestasi, surat keterangan, dll.">
        </div>
        <div class="field" style="flex:1 1 220px">
          <label class="field-label" for="pendukung-file">Pilih File (PDF/JPG/PNG)</label>
          <input id="pendukung-file" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required>
        </div>
        <button class="btn btn-primary">Tambah Berkas Pendukung</button>
      </form>
    <?php endif ?>
  </section>

  <div class="notice-box info">
    Tipe, format, dan ukuran berkas diperiksa otomatis oleh sistem saat berkas diunggah.
  </div>

  <?php if (!$lock): ?>
    <form method="post" class="panel panel-pad">
      <?= field() ?><input type="hidden" name="act" value="kirim"><input type="hidden" name="back" value="daftar">
      <label class="check-row mb-3">
        <input type="checkbox" name="setuju" <?= !$openWave ? 'disabled' : '' ?>>
        <span>Saya menyatakan data dan berkas di atas benar dan sesuai aslinya. Tanpa pengumpulan berkas fisik maupun surat bebas tanggungan kertas.</span>
      </label>
      <button class="btn btn-primary btn-lg" <?= !$openWave ? 'disabled' : '' ?>>Kirim Pendaftaran</button>
      <?php if (!$openWave): ?>
        <p class="m mt-2">Tombol kirim aktif saat periode gelombang pendaftaran sedang dibuka.</p>
      <?php endif ?>
    </form>
  <?php endif ?>

<?php elseif ($page === 'status'): ?>
  <header class="page-head">
    <div>
      <h1>Status Persyaratan Yudisium</h1>
      <p class="page-head-sub">Persetujuan dari unit terkait dapat dipantau langsung tanpa mendatangi unit.</p>
    </div>
  </header>

  <div class="notice-box <?= $p['verified_at'] ? 'ok' : (!$openWave ? ($w['id'] > 0 && $w['buka'] > $today ? 'info' : 'wt') : ($left <= 3 ? 'wt' : 'info')) ?>">
    <?php if ($p['verified_at']): ?>
      <strong>Terdaftar yudisium (<?= e($vw['nama']) ?>):</strong> Seluruh persyaratan dan berkas telah dinyatakan valid.
    <?php elseif (!$w['id']): ?>
      <strong>Pengingat gelombang:</strong> Belum ada jadwal gelombang yudisium yang ditetapkan.
    <?php elseif ($w['buka'] > $today): ?>
      <strong>Pengingat gelombang:</strong> <?= e($w['nama']) ?> dibuka pada <strong><?= e($w['buka']) ?></strong> s.d. <strong><?= e($w['tutup']) ?></strong>.
    <?php elseif ($w['tutup'] < $today): ?>
      <strong>Pengingat gelombang:</strong> <?= e($w['nama']) ?> telah ditutup pada <strong><?= e($w['tutup']) ?></strong>.
    <?php else: ?>
      <strong>Pengingat gelombang:</strong> <?= e($w['nama']) ?> ditutup pada <strong><?= e($w['tutup']) ?></strong><?= $left === 0 ? ' (hari ini)' : ($left <= 3 ? " ($left hari lagi)" : '') ?>. Segera selesaikan persyaratan yang masih tertahan.
    <?php endif ?>
  </div>

  <?php
  $syaratRows = [
    ['unit' => 'toefl', 'judul' => 'Skor TOEFL memenuhi ketentuan', 'unitNama' => 'Unit Penyelenggara TOEFL'],
    ['unit' => 'pustaka', 'judul' => 'Bebas pinjam perpustakaan', 'unitNama' => 'Perpustakaan'],
    ['unit' => 'tgg', 'judul' => 'Bebas tanggungan unit', 'unitNama' => 'Unit Penandatangan Bebas Tanggungan'],
  ];
  ?>

  <div class="table-wrap mb-4">
    <div class="table-scroll">
      <table class="tbl tbl-resp">
        <thead><tr><th>Persyaratan</th><th>Unit yang Menyetujui</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($syaratRows as $sr):
            $a = $lock ? ($ap[$sr['unit']] ?? ['status' => 'pending', 'catatan' => '']) : ['status' => 'none', 'catatan' => ''];
          ?>
            <tr>
              <td data-label="Persyaratan" class="cell-main"><?= e($sr['judul']) ?></td>
              <td data-label="Unit yang Menyetujui"><?= e($sr['unitNama']) ?></td>
              <td data-label="Status">
                <?php if (!$lock): ?><span class="b none">Belum diajukan</span>
                <?php elseif ($a['status'] === 'ok'): ?><span class="b ok">Disetujui</span>
                <?php elseif ($a['status'] === 'held'): ?><span class="b held">Belum disetujui</span>
                <?php elseif (!empty($a['at'])): ?><span class="b wait">Menunggu periksa ulang</span><div class="cell-sub tnum">Diajukan <?= dt($a['at']) ?></div>
                <?php else: ?><span class="b wait">Diperiksa</span><?php endif ?>
              </td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
  </div>

  <section class="panel panel-pad" aria-labelledby="chk-title">
    <h2 id="chk-title" class="mb-3">Checklist Kekurangan</h2>
    <?php
    $issues = [];
    if (!$lock) {
      $missingDocs = array_diff($req, array_keys($docs));
      if ($missingDocs) $issues[] = ['text' => 'Unggah berkas yang belum lengkap: ' . implode(', ', array_map(fn($k) => DOCS[$k][0], $missingDocs)) . '.', 'unit' => null];
      $issues[] = ['text' => 'Kirim pendaftaran pada menu Pendaftaran Yudisium untuk memulai pemeriksaan oleh unit terkait.', 'unit' => null, 'href' => '?page=daftar'];
    } else {
      foreach ($syaratRows as $sr) {
        $a = $ap[$sr['unit']] ?? ['status' => 'pending', 'catatan' => ''];
        if ($a['status'] === 'held') {
          $issues[] = ['text' => $sr['judul'] . ': ' . ($a['catatan'] ?: 'Selesaikan administrasi pada ' . $sr['unitNama']) . ', lalu ajukan kembali persetujuan.', 'unit' => $sr['unit']];
        } elseif ($a['status'] !== 'ok') {
          $recheckNote = !empty($a['at']) ? 'Menunggu pemeriksaan ulang oleh ' . $sr['unitNama'] . ' (diajukan ' . dt($a['at']) . ').' : 'Menunggu pemeriksaan oleh ' . $sr['unitNama'] . '.';
          $issues[] = ['text' => $sr['judul'] . ': ' . $recheckNote, 'unit' => null];
        }
      }
      foreach ($allBerkas as $row) {
        if ($row['status'] === 'rejected' && isset(DOCS[$row['jenis']])) {
          $issues[] = ['text' => 'Berkas ' . doc_title($row) . ' ditolak (' . ($row['catatan'] ?: 'perlu perbaikan') . ').', 'unit' => null, 'href' => '?page=daftar'];
        }
      }
    }
    ?>

    <?php if ($issues): ?>
      <ul class="checklist-list">
        <?php foreach ($issues as $it): ?>
          <li class="checklist-item">
            <span>&#9744; <?= e($it['text']) ?></span>
            <?php if (!empty($it['unit'])): ?>
              <form method="post" style="margin:0">
                <?= field() ?><input type="hidden" name="act" value="periksa_ulang"><input type="hidden" name="back" value="status"><input type="hidden" name="unit" value="<?= e($it['unit']) ?>">
                <button class="btn btn-primary btn-sm">Minta Periksa Ulang</button>
              </form>
            <?php elseif (!empty($it['href'])): ?>
              <a class="btn btn-secondary btn-sm" href="<?= e($it['href']) ?>">Buka Pendaftaran</a>
            <?php endif ?>
          </li>
        <?php endforeach ?>
      </ul>
    <?php else: ?>
      <div class="m ok-text">Semua persyaratan unit telah disetujui<?= $p['verified_at'] ? ' dan berkas telah dinyatakan valid.' : '. Menunggu verifikasi berkas oleh Admin Akademik.' ?></div>
    <?php endif ?>
  </section>

<?php else: ?>
  <header class="page-head">
    <div>
      <h1>Bukti Pendaftaran &amp; Notifikasi</h1>
      <p class="page-head-sub">Bukti pendaftaran terbit otomatis dalam bentuk digital sehingga tidak perlu dicetak.</p>
    </div>
  </header>

  <section class="panel panel-pad mb-4" aria-labelledby="bukti-title">
    <div class="row-between mb-3">
      <h2 id="bukti-title">Bukti Pendaftaran Yudisium (Digital)</h2>
      <?php if ($lock && $allok): ?>
        <a class="btn btn-primary btn-sm" href="?page=bukti&pdf=1"><?= icon('download', 15) ?> Unduh PDF</a>
      <?php endif ?>
    </div>

    <?php if ($lock && $allok): ?>
      <dl class="dl-list">
        <div class="dl-row"><dt>No. Pendaftaran</dt><dd class="mono tnum"><strong>YDS/<?= e($vw ? $vw['id'] : $w['id']) ?>/<?= e($u['nim']) ?></strong></dd></div>
        <div class="dl-row"><dt>NIM / Nama</dt><dd><?= e($u['nim']) ?> / <?= e($u['nama']) ?></dd></div>
        <div class="dl-row"><dt>Program Studi</dt><dd><?= e($u['prodi']) ?></dd></div>
        <div class="dl-row">
          <dt>Status</dt>
          <dd><?= $p['verified_at'] ? '<span class="b ok">Terdaftar yudisium</span>' : '<span class="b info">Persyaratan unit terpenuhi</span>' ?></dd>
        </div>
        <?php if ($vw && $vw['jadwal']): ?>
          <div class="dl-row"><dt>Jadwal Pagelaran Yudisium</dt><dd><strong><?= e($vw['jadwal']) ?></strong></dd></div>
        <?php endif ?>
      </dl>
    <?php else: ?>
      <div class="notice-box info mb-0">
        Bukti pendaftaran digital diterbitkan otomatis setelah pendaftaran dikirim dan ketiga unit terkait menyetujui persyaratan Anda.
      </div>
    <?php endif ?>
  </section>

  <section class="panel panel-pad" aria-labelledby="notif-title">
    <h2 id="notif-title" class="mb-3">Notifikasi</h2>
    <?php if ($notif): ?>
      <ul class="feed-list">
        <?php foreach ($notif as $x): ?>
          <li><div class="m tnum"><?= dt($x['at']) ?></div><div><?= e($x['pesan']) ?></div></li>
        <?php endforeach ?>
      </ul>
    <?php else: ?>
      <div class="m">Belum ada notifikasi.</div>
    <?php endif ?>
  </section>
<?php endif;
foot();
