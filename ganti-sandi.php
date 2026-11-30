<?php
require __DIR__ . '/lib/app.php';
$u = me(); if (!$u) redirect(BASE . '/index.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals(csrf(), (string)($_POST['_t'] ?? ''))) { http_response_code(400); exit('Token tidak valid.'); }
  $row = q1('SELECT pw FROM users WHERE id=?', [$u['id']]); $n = $_POST['baru'] ?? '';
  if (!password_verify($_POST['lama'] ?? '', $row['pw'])) flash('bad', 'Kata sandi lama salah.');
  elseif (strlen($n) < 8) flash('bad', 'Kata sandi baru minimal 8 karakter.');
  elseif ($n !== ($_POST['ulang'] ?? '')) flash('bad', 'Pengulangan kata sandi tidak sama.');
  else { ex('UPDATE users SET pw=?,must_change=0 WHERE id=?', [password_hash($n, PASSWORD_DEFAULT), $u['id']]); audit($u['nama'], 'Mengganti kata sandi'); flash('ok', 'Kata sandi diganti.'); redirect(home_of($u['role'])); }
  redirect(BASE . '/ganti-sandi.php');
}
head('Perbarui Kata Sandi', ['layout' => 'center']); ?>
<section class="pw-card" aria-labelledby="pw-title">
  <div class="pw-brand">
    <span class="login-brand-sq pw-brand-sq"><?= ft_logo(26) ?></span>
    <span class="pw-brand-text">
      <strong>SISRI Yudisium</strong>
      <small>Fakultas Teknik UTM</small>
    </span>
  </div>
  <h1 id="pw-title" style="font-size:1.25rem" class="mb-3">Perbarui Kata Sandi</h1>

  <?php if ($u['must_change']): ?>
    <div class="fl wt mb-4" role="alert">
      <?= icon('alert-triangle', 17) ?>
      <div class="fl-msg">Anda wajib mengganti kata sandi awal sebelum melanjutkan.</div>
    </div>
  <?php endif ?>

  <?php render_flashes(); ?>

  <form method="post" class="stack-form">
    <?= field() ?>
    <div class="field">
      <label class="field-label" for="pw-lama">Kata Sandi Lama</label>
      <div class="input-icon-wrap">
        <span class="input-leading"><?= icon('lock', 16) ?></span>
        <input id="pw-lama" class="has-leading has-trailing" type="password" name="lama" autocomplete="current-password" required autofocus>
        <button type="button" class="input-trailing-btn" data-toggle-pw="pw-lama" hidden aria-label="Tampilkan kata sandi lama" aria-pressed="false">
          <span data-ic="eye"><?= icon('eye', 16) ?></span>
          <span data-ic="eye-off" style="display:none"><?= icon('eye-off', 16) ?></span>
        </button>
      </div>
    </div>

    <div class="field">
      <label class="field-label" for="pw-baru">Kata Sandi Baru (minimal 8 karakter)</label>
      <div class="input-icon-wrap">
        <span class="input-leading"><?= icon('key-round', 16) ?></span>
        <input id="pw-baru" class="has-leading has-trailing" type="password" name="baru" minlength="8" autocomplete="new-password" required>
        <button type="button" class="input-trailing-btn" data-toggle-pw="pw-baru" hidden aria-label="Tampilkan kata sandi baru" aria-pressed="false">
          <span data-ic="eye"><?= icon('eye', 16) ?></span>
          <span data-ic="eye-off" style="display:none"><?= icon('eye-off', 16) ?></span>
        </button>
      </div>
    </div>

    <div class="field">
      <label class="field-label" for="pw-ulang">Ulangi Kata Sandi Baru</label>
      <div class="input-icon-wrap">
        <span class="input-leading"><?= icon('key-round', 16) ?></span>
        <input id="pw-ulang" class="has-leading has-trailing" type="password" name="ulang" minlength="8" autocomplete="new-password" required>
        <button type="button" class="input-trailing-btn" data-toggle-pw="pw-ulang" hidden aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false">
          <span data-ic="eye"><?= icon('eye', 16) ?></span>
          <span data-ic="eye-off" style="display:none"><?= icon('eye-off', 16) ?></span>
        </button>
      </div>
    </div>

    <button class="btn btn-primary btn-lg btn-block">Simpan</button>
  </form>

  <?php if (!$u['must_change']): ?>
    <div class="mt-4" style="text-align:center">
      <a class="m" href="<?= e(home_of($u['role'])) ?>">Kembali ke Dashboard</a>
    </div>
  <?php endif ?>
</section>
<?php foot();
