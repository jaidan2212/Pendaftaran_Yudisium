<?php
require __DIR__ . '/../lib/app.php';
$u = need('sistem');
$tab = ($_GET['tab'] ?? '') === 'audit' ? 'audit' : 'akun';
$qStr = trim((string)($_GET['q'] ?? ''));
$roleFilter = trim((string)($_GET['role'] ?? ''));
$pg = max(1, (int)($_GET['pg'] ?? 1));
$staffRoles = array_filter(ROLES, fn($k) => $k !== 'mahasiswa', ARRAY_FILTER_USE_KEY);

function rand_pw(): string { return substr(strtr(base64_encode(random_bytes(9)), '+/=', 'abc'), 0, 10); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $act = $_POST['act'] ?? '';
  if ($act === 'tambah') {
    $role = $_POST['role'] ?? ''; $nama = mb_substr(trim($_POST['nama'] ?? ''), 0, 100); $un = trim($_POST['username'] ?? ''); $pw = rand_pw();
    if (!isset($staffRoles[$role]) || $nama === '' || !preg_match('/^[A-Za-z0-9._-]{3,40}$/', $un)) {
      flash('bad', 'Peran petugas/admin, nama, dan username (3-40 huruf/angka) wajib diisi.');
    } elseif (q1('SELECT 1 FROM users WHERE username=?', [$un])) {
      flash('bad', 'Username sudah dipakai.');
    } else {
      ex('INSERT INTO users(username,pw,role,nama,must_change) VALUES(?,?,?,?,1)', [$un, password_hash($pw, PASSWORD_DEFAULT), $role, $nama]);
      audit($u['nama'], "Membuat akun $un ($role)");
      flash('ok', "Akun $un dibuat. Kata sandi awal (tampil sekali): $pw");
    }
  } elseif ($act === 'reset') {
    $id = (int)$_POST['id'];
    $t = q1("SELECT username FROM users WHERE id=? AND role!='mahasiswa'", [$id]);
    $pw = rand_pw();
    if ($t) {
      ex("UPDATE users SET pw=?,must_change=1 WHERE id=? AND role!='mahasiswa'", [password_hash($pw, PASSWORD_DEFAULT), $id]);
      audit($u['nama'], "Reset sandi {$t['username']}");
      flash('ok', "Kata sandi baru {$t['username']} (tampil sekali): $pw");
    } else {
      flash('bad', 'Akun tidak ditemukan atau bukan akun petugas/admin.');
    }
  } elseif ($act === 'aktif') {
    $id = (int)$_POST['id'];
    if ($id === (int)$u['id']) {
      flash('bad', 'Akun Anda sendiri tidak bisa dinonaktifkan.');
    } elseif (!q1("SELECT 1 FROM users WHERE id=? AND role!='mahasiswa'", [$id])) {
      flash('bad', 'Akun tidak ditemukan atau bukan akun petugas/admin.');
    } else {
      ex("UPDATE users SET aktif=1-aktif WHERE id=? AND role!='mahasiswa'", [$id]);
      audit($u['nama'], "Mengubah status akun #$id");
    }
  }
  $backPg = max(1, (int)($_POST['back_pg'] ?? 1));
  redirect('?' . http_build_query(array_filter(['tab' => $tab, 'q' => trim((string)($_POST['back_q'] ?? '')), 'role' => trim((string)($_POST['back_role'] ?? '')), 'pg' => $backPg > 1 ? $backPg : ''], fn($v) => $v !== '')));
}

$totalAccounts = (int)q1("SELECT COUNT(*) c FROM users WHERE role!='mahasiswa'")['c'];
$nav = [
  ['href' => '?tab=akun', 'label' => 'Akun Admin & Unit', 'active' => $tab === 'akun', 'count' => $totalAccounts],
  ['href' => '?tab=audit', 'label' => 'Riwayat Aktivitas', 'active' => $tab === 'audit'],
];
$titles = ['akun' => 'Kelola Akun Admin & Unit', 'audit' => 'Riwayat Aktivitas'];
head($titles[$tab], ['nav' => $nav]); ?>

<?php if ($tab === 'akun'):
  $w = ["role!='mahasiswa'"]; $p = [];
  if ($roleFilter !== '' && isset($staffRoles[$roleFilter])) { $w[] = 'role=?'; $p[] = $roleFilter; }
  if ($qStr !== '') {
    $w[] = '(username LIKE ? OR nama LIKE ?)';
    $lk = '%' . $qStr . '%'; array_push($p, $lk, $lk);
  }
  [$accounts, $pgInfo] = q_paged('*', 'FROM users WHERE ' . implode(' AND ', $w), 'ORDER BY role,username', $p, $pg);
?>
  <header class="page-head">
    <div>
      <h1>Kelola Akun Admin &amp; Unit</h1>
      <p class="page-head-sub">Menambah dan mengelola akun admin akademik, unit verifikasi, bagian wisudawan, dan admin SISRI. Pendaftaran akun mahasiswa dilakukan mandiri melalui halaman login.</p>
    </div>
  </header>

  <div class="sec-head" style="margin-top:0">
    <h2 class="sec-title">Tambah Akun Admin / Peran Lain</h2>
    <span class="sec-count">Kata sandi awal acak tampil satu kali</span>
  </div>
  <form method="post" class="panel panel-pad mb-5">
    <?= field() ?><input type="hidden" name="act" value="tambah">
    <div class="form-grid-3">
      <div class="field">
        <label class="field-label" for="sisri-role">Peran</label>
        <select id="sisri-role" name="role">
          <?php foreach ($staffRoles as $k => $l) echo "<option value=\"$k\">" . e($l) . '</option>'; ?>
        </select>
      </div>
      <div class="field">
        <label class="field-label" for="sisri-un">Username</label>
        <input id="sisri-un" type="text" name="username" placeholder="Mis. toefl2 atau admin2" required>
      </div>
      <div class="field">
        <label class="field-label" for="sisri-nama">Nama</label>
        <input id="sisri-nama" type="text" name="nama" placeholder="Nama lengkap petugas" required>
      </div>
      <div class="field field-full"><div><button class="btn btn-primary">Buat Akun</button></div></div>
    </div>
  </form>

  <?php search_bar([
    'id' => 's-q-akun',
    'hidden' => ['tab' => 'akun'],
    'q' => $qStr,
    'placeholder' => 'Cari username atau nama petugas...',
    'reset' => '?tab=akun',
    'selects' => [[
      'name' => 'role',
      'label' => 'Peran',
      'value' => $roleFilter,
      'options' => ['' => 'Semua peran'] + $staffRoles,
    ]],
  ]); ?>

  <div class="sec-head" style="margin-top:0"><h2 class="sec-title">Daftar Akun Admin &amp; Unit</h2><span class="sec-count"><?= $pgInfo['total'] ?></span></div>
  <div class="table-wrap">
    <?php if ($accounts): ?>
      <div class="table-scroll">
        <table class="tbl tbl-resp">
          <thead><tr><th>Username</th><th>Nama</th><th>Peran</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($accounts as $r): $isAktif = (int)$r['aktif'] === 1; ?>
              <tr style="<?= $isAktif ? '' : 'opacity:0.72' ?>">
                <td data-label="Username" class="mono cell-main"><?= e($r['username']) ?></td>
                <td data-label="Nama" class="cell-main"><?= e($r['nama']) ?></td>
                <td data-label="Peran"><span class="b role"><?= e(ROLES[$r['role']]) ?></span></td>
                <td data-label="Status"><?= $isAktif ? '<span class="b ok">Aktif</span>' : '<span class="b held">Nonaktif</span>' ?></td>
                <td data-label="Aksi">
                  <form method="post" class="row">
                    <?= field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="back_q" value="<?= e($qStr) ?>"><input type="hidden" name="back_role" value="<?= e($roleFilter) ?>"><input type="hidden" name="back_pg" value="<?= $pgInfo['page'] ?>">
                    <button name="act" value="reset" class="btn btn-secondary btn-sm">Reset Sandi</button>
                    <button name="act" value="aktif" class="btn <?= $isAktif ? 'btn-danger' : 'btn-outline' ?> btn-sm"><?= $isAktif ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach ?>
          </tbody>
        </table>
      </div>
      <?php render_pager($pgInfo, ['tab' => 'akun', 'q' => $qStr, 'role' => $roleFilter]); ?>
    <?php else: ?><?php empty_state($qStr !== '' || $roleFilter !== '' ? 'Akun tidak ditemukan' : 'Belum ada akun petugas/admin', $qStr !== '' || $roleFilter !== '' ? 'Coba kata kunci atau peran lain.' : 'Tambahkan akun baru pada form di atas.'); ?><?php endif ?>
  </div>

<?php else:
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
    'id' => 's-q-audit',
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
<?php endif;
foot();
