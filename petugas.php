<?php
require __DIR__ . '/lib/app.php';
if (me()) redirect(home_of(me()['role']));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals(csrf(), (string)($_POST['_t'] ?? ''))) { http_response_code(400); exit('Token tidak valid.'); }
  $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
  if ((int)q1('SELECT COUNT(*) c FROM gagal_login WHERE ip=? AND at>?', [$ip, date('Y-m-d H:i:s', time() - 600)])['c'] >= 5) {
    flash('bad', 'Terlalu banyak percobaan gagal. Coba lagi dalam 10 menit.');
  } else {
    $u = q1("SELECT * FROM users WHERE username=? AND role!='mahasiswa' AND aktif=1", [trim($_POST['username'] ?? '')]);
    if ($u && password_verify($_POST['password'] ?? '', $u['pw'])) {
      session_regenerate_id(true); $_SESSION = ['uid' => (int)$u['id']];
      ex('DELETE FROM gagal_login WHERE ip=?', [$ip]); redirect(home_of($u['role']));
    }
    ex('INSERT INTO gagal_login(ip,at) VALUES(?,?)', [$ip, now()]);
    flash('bad', 'Username petugas/admin atau kata sandi salah.');
  }
  redirect(BASE . '/petugas.php');
}

head('Portal Petugas & Admin', ['layout' => 'auth', 'role' => 'admin']); ?>
<main id="main-content" class="login-shell login-portal-petugas">
  <div class="login-frame">
    <section class="login-editorial" aria-label="Portal Petugas & Admin FT UTM">
      <div>
        <div class="login-brand-bar">
          <span class="login-brand-sq"><?= ft_logo(28) ?></span>
          <span class="login-brand-text">
            <strong>SISRI Yudisium</strong>
            <small>Fakultas Teknik UTM</small>
          </span>
        </div>
        <h1>Portal Petugas Unit &amp; Admin Akademik</h1>
        
        <p class="login-editorial-lead">
          Akses khusus petugas Unit TOEFL, Perpustakaan, Unit Bebas Tanggungan, Admin Akademik Fakultas, Bagian Data Wisudawan, dan Admin SISRI.
        </p>
      </div>
      <div class="login-editorial-foot">
        Fakultas Teknik, Universitas Trunodjoyo Madura
      </div>
    </section>

    <section class="login-card" style="justify-content:center">
      <div class="login-card-head">
        <h2>Masuk Petugas / Admin</h2>
        <p>Gunakan akun staf yang terdaftar di SISRI.</p>
      </div>

      <?php render_flashes(); ?>

      <form method="post" class="stack-form">
        <?= field() ?>
        <div class="field">
          <label class="field-label" for="login-username">Username Petugas / Admin</label>
          <div class="input-icon-wrap">
            <span class="input-leading"><?= icon('user', 16) ?></span>
            <input id="login-username" class="has-leading" type="text" name="username" autocomplete="username" placeholder="Contoh: admin atau toefl" required autofocus>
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
            <span>Akun contoh petugas/admin (sandi: <b>yudisium123</b>)</span>
            <?= icon('chevron-down', 15) ?>
          </summary>
          <div class="demo-list">
            <div class="demo-chips">
              <button type="button" class="demo-chip" data-demo-user="toefl">toefl</button>
              <button type="button" class="demo-chip" data-demo-user="perpus">perpus</button>
              <button type="button" class="demo-chip" data-demo-user="tanggungan">tanggungan</button>
              <button type="button" class="demo-chip" data-demo-user="admin">admin</button>
              <button type="button" class="demo-chip" data-demo-user="wisuda">wisuda</button>
              <button type="button" class="demo-chip" data-demo-user="sistem">sistem</button>
            </div>
          </div>
        </details>
      <?php endif ?>

      <div class="auth-portal-link">
        Anda mahasiswa? <a href="<?= BASE ?>/index.php">Kembali ke Portal Login Mahasiswa</a>
      </div>
    </section>
  </div>
</main>
<?php foot();
