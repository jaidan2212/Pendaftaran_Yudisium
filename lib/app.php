<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/icons.php';
date_default_timezone_set(TZ);
session_name('yds');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
if (!function_exists('mb_substr')) {  // cadangan bila ekstensi mbstring tidak aktif
  function mb_substr(string $s, int $a, ?int $l = null): string { preg_match_all('/./us', $s, $m); return implode('', array_slice($m[0], $a, $l)); }
  function mb_strlen(string $s): int { return preg_match_all('/./us', $s); }
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

$__root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
$__dr = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE', ($__dr !== '' && str_starts_with($__root, $__dr)) ? substr($__root, strlen($__dr)) : '');

const DOCS = [  // jenis => [label, ekstensi, petunjuk, wajib]
  'slta' => ['Ijazah SLTA', ['pdf'], 'Hasil pindai dokumen asli', true],
  'foto' => ['Pas foto 3x4', ['jpg', 'jpeg'], 'Foto formal latar polos', true],
  'ta' => ['Laporan TA (PDF)', ['pdf'], 'Dokumen tugas akhir lengkap', true],
  'pendukung' => ['Berkas pendukung lain', ['pdf', 'jpg', 'jpeg', 'png'], 'Bisa lebih dari 1 file dengan keterangan (opsional)', false],
];
const MAGIC = ['pdf' => "%PDF", 'jpg' => "\xff\xd8\xff", 'jpeg' => "\xff\xd8\xff", 'png' => "\x89PNG\r\n\x1a\n"];
const UNITS = ['toefl' => 'Unit TOEFL', 'pustaka' => 'Perpustakaan', 'tgg' => 'Unit bebas tanggungan'];
const ROLES = ['mahasiswa' => 'Mahasiswa', 'toefl' => 'Unit TOEFL', 'perpus' => 'Perpustakaan', 'tanggungan' => 'Unit bebas tanggungan',
               'admin' => 'Admin akademik', 'wisuda' => 'Data wisudawan'];
const BADGE = ['ok' => ['ok', 'Disetujui'], 'pending' => ['wait', 'Diperiksa'], 'held' => ['held', 'Tertahan'], 'none' => ['none', 'Belum'],
               'uploaded' => ['wait', 'Terunggah'], 'rejected' => ['held', 'Ditolak']];

// ---------- database ----------
function db(): PDO {
  static $p = null;
  return $p ??= new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
}
function q(string $sql, array $a = []): array { $s = db()->prepare($sql); $s->execute($a); return $s->fetchAll(); }
function q1(string $sql, array $a = []): ?array { return q($sql, $a)[0] ?? null; }
function ex(string $sql, array $a = []): int { $s = db()->prepare($sql); $s->execute($a); return $s->rowCount(); }

function paginate_info(int $total, int $page, int $perPage = 25): array {
  $pages = max(1, (int)ceil($total / $perPage));
  $page = max(1, min($page, $pages));
  $offset = ($page - 1) * $perPage;
  return [
    'total' => $total,
    'per_page' => $perPage,
    'page' => $page,
    'pages' => $pages,
    'offset' => $offset,
    'from' => $total > 0 ? $offset + 1 : 0,
    'to' => min($total, $offset + $perPage),
  ];
}

function q_paged(string $cols, string $fromWhere, string $orderBy, array $params, int $page, int $perPage = 25): array {
  $total = (int)q1("SELECT COUNT(*) c $fromWhere", $params)['c'];
  $pg = paginate_info($total, $page, $perPage);
  $rows = $total > 0 ? q("SELECT $cols $fromWhere $orderBy LIMIT {$pg['per_page']} OFFSET {$pg['offset']}", $params) : [];
  return [$rows, $pg];
}

function render_pager(array $pg, array $params = [], string $paramName = 'pg'): void {
  if ($pg['pages'] <= 1) return;
  $cur = $pg['page'];
  $last = $pg['pages'];
  $clean = array_filter($params, fn($v) => $v !== '' && $v !== null);
  $url = function (int $p) use ($clean, $paramName): string {
    $q = $clean;
    if ($p > 1) $q[$paramName] = $p; else unset($q[$paramName]);
    $qs = http_build_query($q);
    return $qs !== '' ? ('?' . $qs) : './';
  };
  $nums = [1];
  for ($i = max(2, $cur - 1); $i <= min($last - 1, $cur + 1); $i++) $nums[] = $i;
  if ($last > 1) $nums[] = $last;
  $nums = array_values(array_unique($nums));
  sort($nums);
  ?>
  <nav class="pager" aria-label="Navigasi halaman">
    <span class="pager-info tnum">Menampilkan <?= $pg['from'] ?>–<?= $pg['to'] ?> dari <?= $pg['total'] ?> data</span>
    <div class="pager-links">
      <?php if ($cur > 1): ?>
        <a class="pager-btn" href="<?= e($url($cur - 1)) ?>" aria-label="Halaman sebelumnya">&lsaquo; Sebelumnya</a>
      <?php else: ?>
        <span class="pager-btn is-disabled" aria-disabled="true">&lsaquo; Sebelumnya</span>
      <?php endif ?>
      <?php $prev = 0; foreach ($nums as $n):
        if ($prev && $n > $prev + 1) echo '<span class="pager-gap" aria-hidden="true">&hellip;</span>';
        $prev = $n;
        if ($n === $cur): ?>
          <span class="pager-btn is-active tnum" aria-current="page"><?= $n ?></span>
        <?php else: ?>
          <a class="pager-btn tnum" href="<?= e($url($n)) ?>"><?= $n ?></a>
        <?php endif ?>
      <?php endforeach ?>
      <?php if ($cur < $last): ?>
        <a class="pager-btn" href="<?= e($url($cur + 1)) ?>" aria-label="Halaman berikutnya">Berikutnya &rsaquo;</a>
      <?php else: ?>
        <span class="pager-btn is-disabled" aria-disabled="true">Berikutnya &rsaquo;</span>
      <?php endif ?>
    </div>
  </nav>
  <?php
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
/** Mensterilkan sel spreadsheet (CSV/Excel) dari Formula Injection dan karakter kontrol. */
function safe_cell($s): string {
  $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$s) ?? '';
  return preg_match('/^\s*[=+\-@]/u', $v) ? ("'" . $v) : $v;
}
function now(): string { return date('Y-m-d H:i:s'); }
function dt(?string $s): string { return $s ? substr($s, 0, 16) : '-'; }
function setting(string $k, string $d = ''): string { $r = q1('SELECT v FROM pengaturan WHERE k=?', [$k]); return $r ? $r['v'] : $d; }
function audit(string $aktor, string $msg): void { ex('INSERT INTO audit(at,aktor,pesan) VALUES(?,?,?)', [now(), $aktor, mb_substr($msg, 0, 400)]); }
function notify(int $uid, string $msg): void { ex('INSERT INTO notifikasi(user_id,pesan,at) VALUES(?,?,?)', [$uid, mb_substr($msg, 0, 400), now()]); }
function badge(string $st): string { [$c, $t] = BADGE[$st] ?? BADGE['none']; return "<span class=\"b $c\">$t</span>"; }
function unit_status_cell(array $r): string {
  $out = badge($r['status']);
  if ($r['status'] === 'pending' && !empty($r['at'])) {
    $out .= '<div class="mt-2"><span class="b info">Periksa ulang &middot; ' . e(dt($r['at'])) . '</span></div>';
    if (!empty($r['catatan'])) $out .= '<div class="cell-sub">Sebelumnya: ' . e($r['catatan']) . '</div>';
  }
  return $out;
}
/** Mengembalikan gelombang yang sedang dibuka pada tanggal tertentu (default hari ini), atau null jika tutup. */
function open_wave(?string $onDate = null): ?array {
  $d = $onDate ?? date('Y-m-d');
  return q1('SELECT * FROM gelombang WHERE buka<=? AND tutup>=? ORDER BY tutup LIMIT 1', [$d, $d]);
}
function active_wave(): array {
  $today = date('Y-m-d');
  return open_wave($today)
    ?? q1('SELECT * FROM gelombang WHERE buka>? ORDER BY buka LIMIT 1', [$today])
    ?? q1('SELECT * FROM gelombang ORDER BY tutup DESC LIMIT 1')
    ?? ['id' => 0, 'nama' => '-', 'buka' => $today, 'tutup' => $today, 'jadwal' => ''];
}
function req_kinds(array $p = []): array {
  return array_values(array_filter(array_keys(DOCS), fn($k) => (bool)(DOCS[$k][3] ?? false)));
}

/** Mengembalikan daftar baris berkas pendaftar berurutan (berkas wajib terlebih dulu, lalu berkas pendukung). */
function doc_rows_for_pendaftaran(int $pid): array {
  $rows = q('SELECT * FROM berkas WHERE pendaftaran_id=? ORDER BY id ASC', [$pid]);
  $order = array_flip(array_keys(DOCS));
  usort($rows, fn($a, $b) => (($order[$a['jenis']] ?? 99) <=> ($order[$b['jenis']] ?? 99)) ?: ((int)$a['id'] <=> (int)$b['id']));
  return $rows;
}

/** Label tampil berkas beserta keterangan bila ada. */
function doc_title(array $b): string {
  $base = DOCS[$b['jenis']][0] ?? (string)$b['jenis'];
  $ket = trim((string)($b['keterangan'] ?? ''));
  return $ket !== '' ? "$base ($ket)" : $base;
}

/** Memastikan ketiga unit (Unit TOEFL, Perpustakaan, Unit Bebas Tanggungan) berstatus disetujui ('ok'). */
function all_units_ok(int $pid): bool {
  $ap = array_column(q('SELECT unit,status FROM persetujuan WHERE pendaftaran_id=?', [$pid]), 'status', 'unit');
  foreach (array_keys(UNITS) as $uk) {
    if (($ap[$uk] ?? '') !== 'ok') return false;
  }
  return true;
}

/** Validasi berkas unggahan (ekstensi, ukuran, magic bytes, MIME fileinfo, dan struktur JPG/PDF). Mengembalikan [err, ext, size]. */
function validate_upload(?array $f, array $allowedExts, string $label): array {
  $fmt = strtoupper(implode('/', $allowedExts));
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return ['Pilih file terlebih dulu.', '', 0];
  $errCode = (int)($f['error'] ?? UPLOAD_ERR_OK);
  $maxMb = (int)(MAX_UPLOAD_KB / 1024);
  if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) return ["Ukuran file melebihi $maxMb MB.", '', 0];
  if ($errCode !== UPLOAD_ERR_OK) return ['Unggahan gagal, coba lagi.', '', 0];
  $tmp = (string)($f['tmp_name'] ?? '');
  if ($tmp === '' || !is_file($tmp)) return ['File unggahan tidak ditemukan.', '', 0];
  $size = (int)filesize($tmp);
  if ($size <= 0) return ['File unggahan kosong.', '', 0];
  if ($size > MAX_UPLOAD_KB * 1024) return ["Ukuran file melebihi $maxMb MB.", '', 0];
  $ext = strtolower(pathinfo((string)($f['name'] ?? ''), PATHINFO_EXTENSION));
  if (!in_array($ext, $allowedExts, true)) return ["$label harus berformat $fmt asli.", '', 0];

  $head = (string)file_get_contents($tmp, false, null, 0, 8);
  if (!str_starts_with($head, MAGIC[$ext])) return ["$label harus berformat $fmt asli.", '', 0];

  if (function_exists('finfo_open')) {
    $fi = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $fi ? (string)finfo_file($fi, $tmp) : '';
    if ($fi) finfo_close($fi);
    $allowedMimes = $ext === 'pdf'
      ? ['application/pdf', 'application/x-pdf']
      : ($ext === 'png' ? ['image/png'] : ['image/jpeg']);
    if (!in_array($mime, $allowedMimes, true)) return ["Isi file $label tidak sesuai format $fmt.", '', 0];
  }

  if ($ext === 'pdf') {
    $tail = (string)file_get_contents($tmp, false, null, max(0, $size - 2048));
    if (!str_starts_with($head, '%PDF-') || !str_contains($tail, '%%EOF')) {
      return ["Struktur file PDF $label tidak valid atau rusak.", '', 0];
    }
  } else {
    $img = @getimagesize($tmp);
    $expectedType = $ext === 'png' ? IMAGETYPE_PNG : IMAGETYPE_JPEG;
    $typeLabel = $ext === 'png' ? 'PNG' : 'JPEG';
    if (!$img || ($img[2] ?? 0) !== $expectedType || ($img[0] ?? 0) <= 0 || ($img[1] ?? 0) <= 0 || $img[0] > 10000 || $img[1] > 10000) {
      return ["File gambar $label bukan $typeLabel yang valid.", '', 0];
    }
  }
  return [null, $ext, $size];
}

// ---------- sesi, hak akses, CSRF ----------
function redirect(string $to): never { header('Location: ' . $to); exit; }
function csrf(): string { return $_SESSION['t'] ??= bin2hex(random_bytes(16)); }
function field(): string { return '<input type="hidden" name="_t" value="' . csrf() . '">'; }
function flash(string $type, string $msg): void { $_SESSION['f'][] = [$type, $msg]; }

/** Proses login portal ('mahasiswa'|'petugas') dengan rate limit IP+username dan pembersihan catatan kedaluwarsa. */
function attempt_login(string $portal, string $username, string $password): array {
  $un = trim($username);
  $ip = $_SERVER['REMOTE_ADDR'] ?? '-';
  $cutoff = date('Y-m-d H:i:s', time() - 600);
  ex('DELETE FROM gagal_login WHERE at<?', [$cutoff]);

  $userKey = 'u:' . substr(hash('sha256', $portal . '|' . $ip . '|' . strtolower($un)), 0, 40);
  $ipKey = 'ip:' . substr(hash('sha256', $portal . '|' . $ip), 0, 40);
  $userFails = (int)q1('SELECT COUNT(*) c FROM gagal_login WHERE ip=? AND at>=?', [$userKey, $cutoff])['c'];
  $ipFails = (int)q1('SELECT COUNT(*) c FROM gagal_login WHERE ip=? AND at>=?', [$ipKey, $cutoff])['c'];
  if ($userFails >= 5 || $ipFails >= 25) {
    return [null, 'Terlalu banyak percobaan gagal. Coba lagi dalam 10 menit.'];
  }

  $roleCond = $portal === 'mahasiswa' ? "role='mahasiswa'" : "role!='mahasiswa'";
  $u = $un !== '' ? q1("SELECT * FROM users WHERE username=? AND $roleCond AND aktif=1", [$un]) : null;
  if ($u && password_verify($password, $u['pw'])) {
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int)$u['id']];
    ex('DELETE FROM gagal_login WHERE ip=?', [$userKey]);
    return [$u, null];
  }

  $ts = now();
  ex('INSERT INTO gagal_login(ip,at) VALUES(?,?),(?,?)', [$userKey, $ts, $ipKey, $ts]);
  return [null, $portal === 'mahasiswa' ? 'NIM atau kata sandi salah.' : 'Username petugas/admin atau kata sandi salah.'];
}
function me(): ?array {
  static $u = false;
  if ($u === false) $u = isset($_SESSION['uid']) ? q1('SELECT u.*,m.nim,m.prodi,m.email FROM users u LEFT JOIN mahasiswa m ON m.user_id=u.id WHERE u.id=? AND u.aktif=1', [$_SESSION['uid']]) : null;
  return $u;
}
function home_of(string $role): string { return BASE . '/' . $role . '/'; }

/** Halaman tiap peran memanggil need('peran'). Peran lain ditolak (403). */
function need(string $role): array {
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf(), (string)($_POST['_t'] ?? ''))) { http_response_code(400); exit('Token tidak valid. Muat ulang halaman.'); }
  $u = me();
  if (!$u) redirect(BASE . ($role === 'mahasiswa' ? '/index.php' : '/petugas.php'));
  if ($u['must_change'] && basename($_SERVER['SCRIPT_NAME']) !== 'ganti-sandi.php') redirect(BASE . '/ganti-sandi.php');
  if ($u['role'] !== $role) {
    http_response_code(403);
    head('Akses ditolak');
    ?>
    <section class="err-panel" aria-labelledby="err-title">
      <div class="err-code">AKSES DITOLAK</div>
      <h1 id="err-title">Anda tidak memiliki izin untuk mengakses halaman ini</h1>
      <p class="m mt-3">
        Halaman ini khusus <strong><?= e(ROLES[$role]) ?></strong>. Akun Anda terdaftar sebagai <strong><?= e(ROLES[$u['role']]) ?></strong>.
      </p>
      <div class="mt-5">
        <a class="btn btn-primary" href="<?= e(home_of($u['role'])) ?>">Kembali ke Dashboard Saya</a>
      </div>
    </section>
    <?php
    foot();
    exit;
  }
  return $u;
}

function mhs_by_nim(string $nim): ?array { return q1('SELECT m.*,u.nama FROM mahasiswa m JOIN users u ON u.id=m.user_id WHERE m.nim=?', [trim($nim)]); }
function my_pendaftaran(array $u): array {
  $p = q1('SELECT * FROM pendaftaran WHERE mhs_id=?', [$u['id']]);
  if (!$p) { ex('INSERT INTO pendaftaran(mhs_id) VALUES(?)', [$u['id']]); $p = q1('SELECT * FROM pendaftaran WHERE mhs_id=?', [$u['id']]); }
  return $p;
}

// ---------- tampilan ----------
function render_flashes(): void {
  foreach ($_SESSION['f'] ?? [] as [$t, $m]) {
    $ic = $t === 'ok' ? 'check-circle' : ($t === 'wt' ? 'alert-triangle' : 'alert-circle');
    echo '<div class="fl ' . e($t) . '" role="status">'
      . icon($ic, 17)
      . '<div class="fl-msg">' . e($m) . '</div>'
      . '<button type="button" class="fl-close" data-dismiss-flash hidden aria-label="Tutup pesan">' . icon('x', 15) . '</button>'
      . '</div>';
  }
  unset($_SESSION['f']);
}

function empty_state(string $title, string $desc = ''): void {
  echo '<div class="empty-state"><div class="empty-title">' . e($title) . '</div>'
    . ($desc !== '' ? '<div class="empty-desc">' . e($desc) . '</div>' : '')
    . '</div>';
}

function initials_of(string $name): string {
  $parts = preg_split('/\s+/', trim($name)) ?: [];
  $res = '';
  foreach (array_slice($parts, 0, 2) as $p) $res .= strtoupper(mb_substr($p, 0, 1));
  return $res ?: 'U';
}

function nav_icon_for(string $label): string {
  $l = strtolower($label);
  if (str_contains($l, 'pendaftaran')) return 'file-text';
  if (str_contains($l, 'status')) return 'clipboard-check';
  if (str_contains($l, 'bukti')) return 'bell';
  if (str_contains($l, 'pengajuan')) return 'inbox';
  if (str_contains($l, 'catat') || str_contains($l, 'pengaturan')) return 'sliders';
  if (str_contains($l, 'riwayat')) return 'history';
  if (str_contains($l, 'verifikasi')) return 'file-check';
  if (str_contains($l, 'yudisiawan')) return 'badge-check';
  if (str_contains($l, 'gelombang')) return 'calendar';
  if (str_contains($l, 'akun')) return 'users';
  if (str_contains($l, 'impor')) return 'file-spreadsheet';
  return 'file-text';
}

/**
 * Render bar pencarian dan filter seragam (GET) untuk daftar data tiap peran.
 */
function search_bar(array $cfg): void {
  $hidden = $cfg['hidden'] ?? [];
  $q = (string)($cfg['q'] ?? '');
  $ph = (string)($cfg['placeholder'] ?? 'Cari NIM atau nama...');
  $selects = $cfg['selects'] ?? [];
  $resetHref = (string)($cfg['reset'] ?? './');
  $hasActive = $q !== '';
  foreach ($selects as $sel) if ((string)($sel['value'] ?? '') !== '' && (string)($sel['value'] ?? '') !== '0') $hasActive = true;
  ?>
  <form method="get" class="action-strip mb-4" aria-label="Pencarian dan penyaringan data">
    <?php foreach ($hidden as $hk => $hv): ?>
      <input type="hidden" name="<?= e($hk) ?>" value="<?= e($hv) ?>">
    <?php endforeach ?>
    <div class="field" style="flex:1 1 240px">
      <label class="field-label" for="<?= e($cfg['id'] ?? 'f-q') ?>">Cari</label>
      <div class="input-icon-wrap">
        <span class="input-leading"><?= icon('search', 16) ?></span>
        <input id="<?= e($cfg['id'] ?? 'f-q') ?>" class="has-leading" type="text" name="q" value="<?= e($q) ?>" placeholder="<?= e($ph) ?>">
      </div>
    </div>
    <?php foreach ($selects as $sel):
      $sid = 'f-' . $sel['name'];
    ?>
      <div class="field" style="flex:0 1 190px;min-width:155px">
        <label class="field-label" for="<?= e($sid) ?>"><?= e($sel['label']) ?></label>
        <select id="<?= e($sid) ?>" name="<?= e($sel['name']) ?>" onchange="this.form.submit()">
          <?php foreach ($sel['options'] as $ov => $ol): ?>
            <option value="<?= e($ov) ?>"<?= (string)($sel['value'] ?? '') === (string)$ov ? ' selected' : '' ?>><?= e($ol) ?></option>
          <?php endforeach ?>
        </select>
      </div>
    <?php endforeach ?>
    <button type="submit" class="btn btn-primary"><?= icon('search', 15) ?> Cari</button>
    <?php if ($hasActive): ?>
      <a class="btn btn-secondary" href="<?= e($resetHref) ?>">Reset</a>
    <?php endif ?>
    <?php if (!empty($cfg['extraHtml'])) echo $cfg['extraHtml']; ?>
  </form>
  <?php
}

function ft_logo(int $size = 26, string $alt = 'Logo Fakultas Teknik UTM'): string {
  $v = @filemtime(__DIR__ . '/../assets/logo-ft.png') ?: 1;
  return '<img src="' . BASE . '/assets/logo-ft.png?v=' . $v . '" alt="' . e($alt) . '" width="' . $size . '" height="' . $size . '" class="ft-logo-img">';
}

function head(string $title, array $opts = []): void {
  $u = me();
  $role = $opts['role'] ?? ($u['role'] ?? 'admin');
  $layout = $opts['layout'] ?? 'app'; // 'app' | 'auth' | 'center'
  $nav = $opts['nav'] ?? null;
  $cssVer = @filemtime(__DIR__ . '/../assets/style.css') ?: 1;
  $logoVer = @filemtime(__DIR__ . '/../assets/logo-ft.png') ?: 1;
  $GLOBALS['__yds_layout'] = $layout;
  $GLOBALS['__yds_has_nav'] = is_array($nav) && count($nav) > 0;
  ?><!doctype html>
<html lang="id" data-role="<?= e($role) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($title) ?> | SISRI Yudisium FT UTM</title>
  <link rel="icon" type="image/png" href="<?= BASE ?>/assets/logo-ft.png?v=<?= $logoVer ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap">
  <link rel="stylesheet" href="<?= BASE ?>/assets/style.css?v=<?= $cssVer ?>">
</head>
<body>
<a class="skip-link" href="#main-content">Lewati ke konten utama</a>
<?php if ($layout === 'auth'): ?>
<?php elseif ($layout === 'center'): ?>
  <main id="main-content" class="center-wrap">
<?php elseif ($GLOBALS['__yds_has_nav']): ?>
  <div class="shell-outer">
    <div class="app-shell">
      <aside class="sidebar" aria-label="Menu navigasi">
        <a class="sidebar-brand" href="<?= e($u ? home_of($u['role']) : BASE . '/index.php') ?>">
          <span class="sidebar-brand-ic"><?= ft_logo(26) ?></span>
          <span class="sidebar-brand-text">
            <strong>SISRI Yudisium</strong>
            <small>Fakultas Teknik UTM</small>
          </span>
        </a>
        <nav class="sidebar-nav">
          <?php foreach ($nav as $item): ?>
            <a class="sidebar-link <?= !empty($item['active']) ? 'on' : '' ?>" href="<?= e($item['href']) ?>">
              <span class="sidebar-link-in">
                <?= icon(nav_icon_for($item['label']), 18) ?>
                <span><?= e($item['label']) ?></span>
              </span>
              <?php if (isset($item['count'])): ?>
                <span class="sidebar-count"><?= (int)$item['count'] ?></span>
              <?php endif ?>
            </a>
          <?php endforeach ?>
        </nav>
        <?php if ($u): ?>
          <div class="sidebar-foot">
            <a class="sidebar-link <?= basename($_SERVER['SCRIPT_NAME']) === 'ganti-sandi.php' ? 'on' : '' ?>" href="<?= BASE ?>/ganti-sandi.php">
              <span class="sidebar-link-in"><?= icon('key-round', 18) ?> <span>Ganti Sandi</span></span>
            </a>
            <form method="post" action="<?= BASE ?>/logout.php">
              <?= field() ?>
              <button class="sidebar-logout"><?= icon('log-out', 18) ?> <span>Keluar</span></button>
            </form>
          </div>
        <?php endif ?>
      </aside>
      <main id="main-content" class="main-sheet">
        <header class="sheet-top">
          <div></div>
          <?php if ($u): ?>
            <div class="sheet-user">
              <span class="sheet-user-name"><?= e($u['nama']) ?></span>
              <span class="avatar-circle" aria-hidden="true"><?= e(initials_of($u['nama'])) ?></span>
              <?php if ($u['role'] === 'mahasiswa'): ?>
                <a class="bell-btn" href="<?= BASE ?>/mahasiswa/?page=bukti#notif-title" aria-label="Notifikasi" title="Notifikasi">
                  <?= icon('bell', 18) ?>
                  <?php if (q1('SELECT 1 FROM notifikasi WHERE user_id=? LIMIT 1', [$u['id']])): ?>
                    <span class="bell-dot" aria-hidden="true"></span>
                  <?php endif ?>
                </a>
              <?php endif ?>
            </div>
          <?php endif ?>
        </header>
        <div class="sheet-body">
          <?php render_flashes(); ?>
<?php else: ?>
  <main id="main-content" class="page-wrap">
  <?php render_flashes(); ?>
<?php endif;
}

function foot(): void {
  $layout = $GLOBALS['__yds_layout'] ?? 'app';
  $hasNav = $GLOBALS['__yds_has_nav'] ?? false;
  $jsVer = @filemtime(__DIR__ . '/../assets/app.js') ?: 1;
  if ($layout === 'center'): ?>
    </main>
  <?php elseif ($hasNav): ?>
        </div>
      </main>
    </div>
  </div>
  <?php elseif ($layout !== 'auth'): ?>
    </main>
  <?php endif ?>
  <script src="<?= BASE ?>/assets/app.js?v=<?= $jsVer ?>" defer></script>
</body>
</html>
<?php }

// ---------- aturan proses (T13): daftar yudisiawan tersusun otomatis ----------
function finalize(int $pid): void {
  $p = q1('SELECT p.*,u.nama FROM pendaftaran p JOIN users u ON u.id=p.mhs_id WHERE p.id=?', [$pid]);
  if (!$p || !$p['submitted_at'] || $p['verified_at']) return;
  $allDocs = q('SELECT jenis,status FROM berkas WHERE pendaftaran_id=?', [$pid]);
  $okKinds = [];
  foreach ($allDocs as $row) {
    if (isset(DOCS[$row['jenis']]) && $row['status'] !== 'ok') return;
    if ($row['status'] === 'ok') $okKinds[$row['jenis']] = true;
  }
  foreach (req_kinds($p) as $k) if (empty($okKinds[$k])) return;
  if (!all_units_ok($pid)) return;
  $subDate = $p['submitted_at'] ? substr((string)$p['submitted_at'], 0, 10) : null;
  $w = open_wave() ?? ($subDate ? open_wave($subDate) : null) ?? active_wave();
  $gid = $w['id'] > 0 ? $w['id'] : null;
  ex('UPDATE pendaftaran SET verified_at=?,gelombang_id=? WHERE id=?', [now(), $gid, $pid]);
  notify((int)$p['mhs_id'], "Berkas dinyatakan lengkap. Anda terdaftar sebagai yudisiawan {$w['nama']}. " . ($w['jadwal'] ?: 'Jadwal yudisium akan diinformasikan lewat notifikasi.'));
  audit('Sistem', "{$p['nama']} masuk daftar yudisiawan {$w['nama']}");
}
