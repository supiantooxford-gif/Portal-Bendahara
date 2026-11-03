<?php
/**
 * Halaman masuk PER FITUR:
 *   login.php?fitur=madrasah  -> akun Bendahara Madrasah
 *   login.php?fitur=yayasan   -> akun Bendahara Yayasan
 *   login.php?fitur=super     -> akun Super Admin (pengelola akun & setingan utama)
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

$fitur = (string) ($_GET['fitur'] ?? $_POST['fitur'] ?? '');
if ($fitur !== FITUR_SUPER && !isset(FITUR_LIST[$fitur])) {
    redirect('index.php');
}

if (current_user()) {
    $u = current_user();
    $tujuan = apakah_super($u) ? 'admin.php' : ((string) $u['fitur'] === 'yayasan' ? 'yys_dashboard.php' : 'mdr_dashboard.php');
    redirect($tujuan);
}

// Halaman tujuan setelah masuk (hanya nama berkas, tidak boleh URL luar).
$next = (string) ($_GET['next'] ?? ($_POST['next'] ?? ''));
$next = preg_replace('/[^A-Za-z0-9_\-.]/', '', basename($next));
if ($next === '' || preg_match('/\.php$/', $next) !== 1 || $next === 'login.php') {
    $next = $fitur === FITUR_SUPER ? 'admin.php' : ($fitur === 'yayasan' ? 'yys_dashboard.php' : 'mdr_dashboard.php');
}

$judul = $fitur === FITUR_SUPER ? 'Masuk Super Admin' : fitur_label($fitur);
$galat = '';
$username = '';
$baruKeluar = isset($_GET['keluar']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $username = strtolower(trim((string) ($_POST['username'] ?? '')));
    $sandi = (string) ($_POST['password'] ?? '');

    if ($username === '' || $sandi === '') {
        $galat = 'Nama pengguna dan kata sandi wajib diisi.';
    } else {
        $u = one('SELECT * FROM users WHERE username = ?', [$username]);
        if (!$u || !password_verify($sandi, (string) ($u['password_hash'] ?? ''))) {
            $galat = 'Nama pengguna atau kata sandi salah.';
        } elseif ((int) $u['aktif'] !== 1) {
            $galat = 'Akun ini sedang dinonaktifkan. Hubungi Super Admin.';
        } elseif ($fitur === FITUR_SUPER && (string) $u['role'] !== 'super') {
            $galat = 'Akun ini bukan akun Super Admin.';
        } elseif ($fitur !== FITUR_SUPER && (string) $u['role'] === 'super') {
            $galat = 'Akun Super Admin tidak dipakai untuk panel bendahara. Silakan masuk lewat halaman Super Admin.';
        } elseif ($fitur !== FITUR_SUPER && (string) $u['fitur'] !== $fitur) {
            $galat = 'Akun ini bukan pengelola ' . fitur_label($fitur) . '.';
        } else {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $u['id'];
            set_ctx_fitur(null);
            q('UPDATE users SET login_terakhir = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $u['id']]);
            flash('Selamat bekerja, ' . (string) $u['nama'] . '.');
            redirect($next);
        }
    }
}

masuk_top($judul, $fitur === FITUR_SUPER ? '' : $fitur);
?>
    <div class="card">
      <div class="card-head">
        <div>
          <h2>Masuk <?= e($fitur === FITUR_SUPER ? 'Super Admin' : $judul) ?></h2>
          <p><?= e($fitur === FITUR_SUPER
              ? 'Pengelola akun bendahara & setingan utama aplikasi.'
              : 'Khusus akun bendahara ' . str_replace('Bendahara ', '', $judul) . '.') ?></p>
        </div>
      </div>

      <?php if ($baruKeluar): ?>
        <div class="alert alert-ok"><?= ikon('check', 16) ?><span>Anda telah keluar dari aplikasi. Terima kasih.</span></div>
      <?php endif; ?>
      <?php foreach (flash_take() as $f): ?>
        <div class="alert <?= $f['tipe'] === 'ok' ? 'alert-ok' : ($f['tipe'] === 'warn' ? 'alert-warn' : 'alert-err') ?>">
          <?= ikon($f['tipe'] === 'ok' ? 'check' : 'alert', 16) ?><span><?= e($f['pesan']) ?></span>
        </div>
      <?php endforeach; ?>
      <?php if ($galat !== ''): ?>
        <div class="alert alert-err"><?= ikon('alert', 16) ?><span><?= e($galat) ?></span></div>
      <?php endif; ?>

      <form method="post" action="login.php?fitur=<?= e($fitur) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="fitur" value="<?= e($fitur) ?>">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="form-grid">
          <div>
            <label class="f" for="username">Nama Pengguna</label>
            <input type="text" id="username" name="username" required autofocus value="<?= e($username) ?>" placeholder="nama pengguna">
          </div>
          <div>
            <label class="f" for="password">Kata Sandi</label>
            <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Kata sandi">
          </div>
          <button class="btn btn-primary full" type="submit"><?= ikon('lock', 16) ?> Masuk</button>
        </div>
      </form>

    </div>
<?php
masuk_bottom($fitur === FITUR_SUPER ? '' : $fitur);
