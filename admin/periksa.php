<?php
require __DIR__ . '/../lib/app.php';
$u = need('admin'); $id = (int)($_GET['id'] ?? $_POST['pid'] ?? 0);
$p = q1('SELECT p.*,us.nama,m.nim,m.prodi,m.email FROM pendaftaran p JOIN users us ON us.id=p.mhs_id JOIN mahasiswa m ON m.user_id=p.mhs_id WHERE p.id=? AND p.submitted_at IS NOT NULL', [$id]);
if (!$p) { http_response_code(404); exit('Tidak ditemukan.'); }
$unitsOk = all_units_ok($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!$unitsOk) {
    flash('bad', 'Verifikasi berkas belum dapat dilakukan karena ketiga unit (Unit TOEFL, Perpustakaan, dan Unit Bebas Tanggungan) belum semuanya menyetujui.');
  } elseif (!$p['verified_at']) {
    $act = $_POST['act'] ?? '';
    $b = q1("SELECT * FROM berkas WHERE id=? AND pendaftaran_id=?", [(int)($_POST['bid'] ?? 0), $id]);
    if ($b && isset(DOCS[$b['jenis']])) {
      $label = doc_title($b); $note = mb_substr(trim($_POST['note'] ?? ''), 0, 300);
      if ($act === 'ok') {
        ex("UPDATE berkas SET status='ok',catatan='' WHERE id=?", [$b['id']]);
        audit($u['nama'], "Mengesahkan $label {$p['nama']}");
        flash('ok', "$label disahkan.");
      } elseif ($act === 'tolak') {
        if ($note === '') flash('bad', 'Tulis alasan penolakan.');
        else {
          ex("UPDATE berkas SET status='rejected',catatan=? WHERE id=?", [$note, $b['id']]);
          notify((int)$p['mhs_id'], "$label ditolak: $note Cukup unggah ulang berkas ini.");
          audit($u['nama'], "Menolak $label {$p['nama']}: $note");
          flash('ok', "Notifikasi revisi dikirim.");
        }
      }
      finalize($id);
    }
  } else {
    flash('wt', "Pendaftaran {$p['nama']} sudah dinyatakan lengkap.");
  }
  redirect('periksa.php?id=' . $id);
}

$docRows = doc_rows_for_pendaftaran($id);
$ap = array_column(q('SELECT * FROM persetujuan WHERE pendaftaran_id=?', [$id]), null, 'unit');
$p = q1('SELECT * FROM pendaftaran WHERE id=?', [$id]) + $p;
$nav = [
  ['href' => './?tab=antrean', 'label' => 'Verifikasi Berkas', 'active' => true],
  ['href' => './?tab=yudisiawan', 'label' => 'Daftar Yudisiawan', 'active' => false],
  ['href' => './?tab=gelombang', 'label' => 'Gelombang', 'active' => false],
  ['href' => './?tab=audit', 'label' => 'Riwayat Aktivitas', 'active' => false],
];
head('Periksa berkas', ['nav' => $nav, 'container' => 'wide']); ?>

<div class="mb-4">
  <a class="btn btn-secondary btn-sm" href="./?tab=antrean&id=<?= $id ?>"><?= icon('arrow-left', 15) ?> Kembali ke Antrean</a>
</div>

<?php if ($p['verified_at']): ?>
  <div class="notice-box ok mb-4">
    <strong>Dinyatakan Lengkap (<?= dt($p['verified_at']) ?>):</strong> Mahasiswa masuk daftar yudisiawan.
  </div>
<?php elseif (!$unitsOk): ?>
  <div class="notice-box wt mb-4">
    <strong>Menunggu Persetujuan 3 Unit:</strong> Berkas pendaftar ini belum dapat disahkan atau ditolak oleh Admin Akademik sebelum Unit TOEFL, Perpustakaan, dan Unit Bebas Tanggungan semuanya berstatus Disetujui.
  </div>
<?php endif ?>

<div class="master-detail">
  <aside style="display:grid;gap:var(--sp-4)">
    <section class="panel panel-pad">
      <h1 style="font-size:1.2rem" class="mb-3"><?= e($p['nama']) ?></h1>
      <dl class="dl-list">
        <div class="dl-row"><dt>NIM</dt><dd class="tnum"><?= e($p['nim']) ?></dd></div>
        <div class="dl-row"><dt>Program Studi</dt><dd><?= e($p['prodi']) ?></dd></div>
        <?php if ($p['email'] !== ''): ?><div class="dl-row"><dt>Email</dt><dd><?= e($p['email']) ?></dd></div><?php endif ?>
        <div class="dl-row"><dt>Dikirim</dt><dd class="tnum"><?= dt($p['submitted_at']) ?></dd></div>
      </dl>
    </section>

    <section class="panel panel-pad">
      <h2 class="mb-3">Persetujuan Unit</h2>
      <dl class="dl-list">
        <?php foreach (UNITS as $k => $n): $a = $ap[$k] ?? ['status' => 'none', 'catatan' => '']; ?>
          <div class="dl-row">
            <dt><?= e($n) ?></dt>
            <dd><?= badge($a['status']) ?><?= !empty($a['catatan']) ? '<div class="m bad-text mt-2">' . e($a['catatan']) . '</div>' : '' ?></dd>
          </div>
        <?php endforeach ?>
      </dl>
    </section>
  </aside>

  <section class="panel panel-pad">
    <h2 class="mb-3">Daftar Dokumen</h2>
    <?php foreach ($docRows as $x):
      $k = $x['jenis'];
      if (!isset(DOCS[$k])) continue;
      $isPdf = str_ends_with($x['file'], '.pdf');
      $docLabel = doc_title($x);
    ?>
      <div class="detail-doc-row">
        <div class="detail-doc-top">
          <div>
            <div class="cell-main"><?= e(DOCS[$k][0]) ?><?php if ($x['keterangan'] !== ''): ?> <span class="b role" style="margin-left:6px"><?= e($x['keterangan']) ?></span><?php endif ?></div>
            <div class="cell-sub mono"><?= e($x['asli']) ?> (<?= round($x['ukuran'] / 1024) ?> KB)</div>
          </div>
          <?= badge($x['status']) ?>
        </div>
        <?php if ($x['catatan']): ?><div class="m bad-text">Alasan penolakan: <?= e($x['catatan']) ?></div><?php endif ?>
        <div class="row">
          <button type="button" class="btn btn-outline btn-sm" hidden data-preview-btn data-target="pv-<?= $x['id'] ?>" data-src="<?= BASE ?>/berkas.php?id=<?= $x['id'] ?>" data-type="<?= $isPdf ? 'pdf' : 'img' ?>" data-title="<?= e($docLabel) ?>" aria-expanded="false">Pratinjau</button>
          <a class="btn btn-secondary btn-sm" href="<?= BASE ?>/berkas.php?id=<?= $x['id'] ?>" target="_blank" rel="noopener">Lihat</a>
        </div>
        <div id="pv-<?= $x['id'] ?>" class="preview-frame-box" hidden></div>
        <?php if ($x['status'] !== 'ok' && !$p['verified_at']): ?>
          <?php if ($unitsOk): ?>
            <form method="post" class="row mt-2">
              <?= field() ?><input type="hidden" name="pid" value="<?= $id ?>"><input type="hidden" name="bid" value="<?= $x['id'] ?>">
              <input type="text" name="note" placeholder="Alasan jika ditolak" style="flex:1 1 200px">
              <button name="act" value="ok" class="btn btn-approve btn-sm">Sahkan</button>
              <button name="act" value="tolak" class="btn btn-reject btn-sm">Tolak</button>
            </form>
          <?php else: ?>
            <div class="row mt-2">
              <button type="button" class="btn btn-approve btn-sm" disabled>Sahkan</button>
              <button type="button" class="btn btn-reject btn-sm" disabled>Tolak</button>
              <span class="m">Terkunci sampai 3 unit menyetujui</span>
            </div>
          <?php endif ?>
        <?php endif ?>
      </div>
    <?php endforeach ?>
  </section>
</div>
<?php foot();
