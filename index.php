<?php
require __DIR__ . '/lib/app.php';
if (me()) redirect(home_of(me()['role']));
$mode = ($_GET['mode'] ?? '') === 'daftar' ? 'daftar' : 'masuk';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals(csrf(), (string)($_POST['_t'] ?? ''))) { http_response_code(400); exit('Token tidak valid.'); }
  $act = $_POST['act'] ?? 'masuk';
  if ($act === 'daftar') {
    $nim = trim($_POST['nim'] ?? '');
    $nama = mb_substr(trim($_POST['nama'] ?? ''), 0, 100);
    $prodi = mb_substr(trim($_POST['prodi'] ?? ''), 0, 80);
    $pw = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password2'] ?? '');

    if (!preg_match('/^\d{6,20}$/', $nim)) {
      flash('bad', 'NIM wajib berupa 6 sampai 20 digit angka.');
    } elseif ($nama === '' || $prodi === '') {
      flash('bad', 'Nama lengkap dan program studi wajib diisi.');
    } elseif (strlen($pw) < 8) {
      flash('bad', 'Kata sandi minimal 8 karakter.');
    } elseif ($pw !== $pw2) {
      flash('bad', 'Konfirmasi kata sandi tidak sama.');
    } elseif (q1('SELECT 1 FROM users WHERE username=?', [$nim]) || q1('SELECT 1 FROM mahasiswa WHERE nim=?', [$nim])) {
      flash('bad', 'NIM sudah terdaftar. Silakan masuk.');
    } else {
      ex("INSERT INTO users(username,pw,role,nama,aktif,must_change) VALUES(?,?,'mahasiswa',?,1,0)", [$nim, password_hash($pw, PASSWORD_DEFAULT), $nama]);
      ex('INSERT INTO mahasiswa(user_id,nim,prodi,email,hp) VALUES(?,?,?,?,?)', [db()->lastInsertId(), $nim, $prodi, '', '']);
      audit($nama, "Mendaftar akun mahasiswa ($nim)");
      flash('ok', 'Akun mahasiswa berhasil dibuat. Silakan masuk dengan NIM Anda.');
      redirect(BASE . '/index.php');
    }
    redirect(BASE . '/index.php?mode=daftar');
  } else {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
    if ((int)q1('SELECT COUNT(*) c FROM gagal_login WHERE ip=? AND at>?', [$ip, date('Y-m-d H:i:s', time() - 600)])['c'] >= 5) {
      flash('bad', 'Terlalu banyak percobaan gagal. Coba lagi dalam 10 menit.');
    } else {
      $u = q1("SELECT * FROM users WHERE username=? AND role='mahasiswa' AND aktif=1", [trim($_POST['username'] ?? '')]);
      if ($u && password_verify($_POST['password'] ?? '', $u['pw'])) {
        session_regenerate_id(true); $_SESSION = ['uid' => (int)$u['id']];
        ex('DELETE FROM gagal_login WHERE ip=?', [$ip]); redirect(home_of($u['role']));
      }
      ex('INSERT INTO gagal_login(ip,at) VALUES(?,?)', [$ip, now()]);
      flash('bad', 'NIM atau kata sandi salah.');
    }
    redirect(BASE . '/index.php');
  }
}

head($mode === 'daftar' ? 'Daftar Akun Mahasiswa' : 'Portal Mahasiswa', ['layout' => 'auth', 'role' => 'mahasiswa']); ?>
<main id="main-content" class="login-shell login-portal-mahasiswa">
  <div class="login-frame">
    <section class="login-editorial" aria-label="Portal Mahasiswa FT UTM">
      <div>
        <div class="login-brand-bar">
          <span class="login-brand-sq"><?= ft_logo(28) ?></span>
          <span class="login-brand-text">
            <strong>SISRI Yudisium</strong>
            <small>Fakultas Teknik UTM</small>
          </span>
        </div>
        <h1>Pendaftaran Yudisium Mahasiswa</h1>
        <p class="login-editorial-lead">
          Masuk menggunakan NIM atau daftarkan akun mahasiswa baru untuk mengunggah berkas yudisium secara digital tanpa pengurusan berkas fisik.
        </p>
      </div>
      <div class="login-editorial-foot">
        Fakultas Teknik, Universitas Trunodjoyo Madura
      </div>
    </section>

    <section class="login-card">
      <nav class="auth-switch" aria-label="Pilih mode akses">
        <a class="<?= $mode === 'masuk' ? 'on' : '' ?>" href="?mode=masuk">Masuk</a>
        <a class="<?= $mode === 'daftar' ? 'on' : '' ?>" href="?mode=daftar">Daftar Akun</a>
      </nav>

      <?php if ($mode === 'daftar'): ?>
        <div class="login-card-head">
          <h2>Daftar Akun Mahasiswa</h2>
          <p>Buat akun baru menggunakan NIM untuk mendaftar yudisium.</p>
        </div>

        <?php render_flashes(); ?>

        <form method="post" class="stack-form" style="gap:var(--sp-3)">
          <?= field() ?><input type="hidden" name="act" value="daftar">
          <div class="field">
            <label class="field-label" for="reg-nim">NIM</label>
            <input id="reg-nim" class="tnum" type="text" name="nim" placeholder="Contoh: 240411100150" pattern="\d{6,20}" required autofocus>
          </div>
          <div class="field">
            <label class="field-label" for="reg-nama">Nama Lengkap</label>
            <input id="reg-nama" type="text" name="nama" placeholder="Nama lengkap sesuai SIAKAD" required>
          </div>
          <div class="field">
            <label class="field-label" for="reg-prodi">Program Studi</label>
            <input id="reg-prodi" type="text" name="prodi" list="prodi-list" placeholder="Pilih atau ketik program studi" required>
            <datalist id="prodi-list">
              <option value="Teknik Informatika">
              <option value="Sistem Informasi">
              <option value="Teknik Industri">
              <option value="Teknik Mesin">
              <option value="Teknik Elektro">
              <option value="Teknik Mekatronika">
            </datalist>
          </div>
          <div class="field">
            <label class="field-label" for="reg-pw">Kata Sandi (minimal 8 karakter)</label>
            <div class="input-icon-wrap">
              <span class="input-leading"><?= icon('lock', 16) ?></span>
              <input id="reg-pw" class="has-leading has-trailing" type="password" name="password" minlength="8" autocomplete="new-password" required>
              <button type="button" class="input-trailing-btn" data-toggle-pw="reg-pw" hidden aria-label="Tampilkan kata sandi" aria-pressed="false">
                <span data-ic="eye"><?= icon('eye', 16) ?></span>
                <span data-ic="eye-off" style="display:none"><?= icon('eye-off', 16) ?></span>
              </button>
            </div>
          </div>
          <div class="field">
            <label class="field-label" for="reg-pw2">Ulangi Kata Sandi</label>
            <input id="reg-pw2" type="password" name="password2" minlength="8" autocomplete="new-password" required>
          </div>

          <button class="btn btn-primary btn-lg btn-block mt-2">Daftar Akun</button>
        </form>

      <?php else: ?>
        <div class="login-card-head">
          <h2>Masuk Portal Mahasiswa</h2>
          <p>Gunakan NIM dan kata sandi akun mahasiswa Anda.</p>
        </div>

        <?php render_flashes(); ?>

        <form method="post" class="stack-form">
          <?= field() ?><input type="hidden" name="act" value="masuk">
          <div class="field">
            <label class="field-label" for="login-username">NIM Mahasiswa</label>
            <div class="input-icon-wrap">
              <span class="input-leading"><?= icon('user', 16) ?></span>
              <input id="login-username" class="has-leading tnum" type="text" name="username" autocomplete="username" placeholder="Contoh: 240411100112" required autofocus>
            </div>
          </div>

          <div class="field">
            <label class="field-label" for="login-password">Kata Sandi</label>
            <div class="input-icon-wrap">
              <span class="input-leading"><?= icon('lock', 16) ?></span>
              <input id="login-password" class="has-leading has-trailing" type="password" name="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
              <button type="button" class="input-trailing-btn" data-toggle-pw="login-password" hidden aria-label="Tampilkan kata sandi" aria-pressed="false">
                <span data-ic="eye"><?= icon('eye', 16) ?></span>
                <span data-ic="eye-off" style="display:none"><?= icon('eye-off', 16) ?></span>
              </button>
            </div>
          </div>

          <button class="btn btn-primary btn-lg btn-block">Masuk</button>
        </form>

        <?php if (SHOW_DEMO): ?>
          <details class="demo-box">
            <summary>
              <span>Akun contoh mahasiswa (sandi: <b>yudisium123</b>)</span>
              <?= icon('chevron-down', 15) ?>
            </summary>
            <div class="demo-list">
              <div class="demo-chips">
                <button type="button" class="demo-chip" data-demo-user="240411100112">240411100112</button>
                <button type="button" class="demo-chip" data-demo-user="240411100123">240411100123</button>
              </div>
            </div>
          </details>
        <?php endif ?>
      <?php endif ?>

      <div class="auth-portal-link">
        Petugas Unit atau Admin? <a href="<?= BASE ?>/petugas.php">Masuk lewat Portal Petugas &amp; Admin</a>
      </div>
    </section>
  </div>
</main>
<?php foot();
