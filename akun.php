<?php
/**
 * Akun Saya: profil pengguna (nama, nama pengguna, telepon), foto profil, dan ganti kata sandi.
 * Dipakai SEMUA peran (Super Admin, Bendahara Madrasah, Bendahara Yayasan).
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

$u = require_login();

$galat = [];
$galatSandi = [];
$aksi = (string) ($_POST['aksi'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();

    // ---------------- profil ----------------
    if ($aksi === 'profil') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $telepon = trim((string) ($_POST['telepon'] ?? ''));
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        if ($nama === '') {
            $galat[] = 'Nama lengkap wajib diisi.';
        }
        if ($username === '' || preg_match('/^[a-z0-9._-]{3,32}$/', $username) !== 1) {
            $galat[] = 'Nama pengguna wajib 3-32 karakter (huruf kecil, angka, titik, garis bawah, atau tanda hubung).';
        } elseif (one('SELECT id FROM users WHERE username = ? AND id <> ?', [$username, (int) $u['id']]) !== null) {
            $galat[] = 'Nama pengguna itu sudah dipakai.';
        }
        if (function_exists('mb_substr')) {
            $telepon = mb_substr($telepon, 0, 30);
        } else {
            $telepon = substr($telepon, 0, 30);
        }
        if (!$galat) {
            q('UPDATE users SET nama = ?, username = ?, telepon = ?, diubah = ? WHERE id = ?',
                [$nama, $username, $telepon, date('Y-m-d H:i:s'), (int) $u['id']]);
            flash('Profil berhasil diperbarui.', 'ok');
            redirect('akun.php');
        }
    }

    // ---------------- ganti kata sandi ----------------
    if ($aksi === 'sandi') {
        $lama = (string) ($_POST['sandi_lama'] ?? '');
        $baru = (string) ($_POST['sandi_baru'] ?? '');
        $ulang = (string) ($_POST['sandi_ulang'] ?? '');
        if (!password_verify($lama, (string) $u['password_hash'])) {
            $galatSandi[] = 'Kata sandi lama tidak cocok.';
        }
        if (strlen($baru) < 6) {
            $galatSandi[] = 'Kata sandi baru minimal 6 karakter.';
        }
        if ($baru !== $ulang) {
            $galatSandi[] = 'Ulangi kata sandi baru dengan tulisan yang sama.';
        }
        if ($baru !== '' && $baru === $lama) {
            $galatSandi[] = 'Kata sandi baru masih sama dengan kata sandi lama.';
        }
        if (!$galatSandi) {
            q('UPDATE users SET password_hash = ?, diubah = ? WHERE id = ?',
                [password_hash($baru, PASSWORD_DEFAULT), date('Y-m-d H:i:s'), (int) $u['id']]);
            flash('Kata sandi berhasil diganti. Gunakan kata sandi baru pada saat masuk berikutnya.', 'ok');
            redirect('akun.php');
        }
    }
}

$u = current_user();
$fitur = fitur_aktif();

// ringkasan pemakaian sesuai fitur yang dibuka
$mini = [];
if ($fitur === 'madrasah') {
    $mini = [
        [(string) (int) val('SELECT COUNT(*) FROM mdr_transaksi'), 'Transaksi'],
        [(string) (int) val('SELECT COUNT(*) FROM mdr_hutang'), 'Hutang & Piutang'],
        [rp(saldo_kas()), 'Saldo kas'],
    ];
} elseif ($fitur === 'yayasan') {
    $mini = [
        [(string) yys_siswa_aktif_jumlah(), 'Siswa aktif'],
        [(string) (int) val('SELECT COUNT(*) FROM yys_pembayaran'), 'Transaksi pembayaran'],
        [rp(yys_saldo()), 'Saldo bendahara'],
    ];
} else {
    $mini = [
        [(string) (int) val('SELECT COUNT(*) FROM users'), 'Akun pengguna'],
        [(string) (int) val('SELECT COUNT(*) FROM users WHERE aktif = 1'), 'Akun aktif'],
        [(string) count(FITUR_LIST), 'Panel bendahara'],
    ];
}

page_top('Akun Saya', 'Profil & keamanan akun');
?>
<div class="grid g2">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Profil Pengguna</h2>
        <p>Nama ini tampil pada sidebar dan lembar cetak (tanda tangan bendahara).</p>
      </div>
    </div>

    <?php if ($galat): ?>
      <div class="alert alert-err">
        <?= ikon('alert', 16) ?>
        <span><ul class="list-ok" style="margin:0">
          <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
        </ul></span>
      </div>
    <?php endif; ?>

    <form method="post" action="akun.php">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="profil">
      <div class="form-grid">
        <div>
          <label class="f" for="nama">Nama Lengkap</label>
          <input type="text" id="nama" name="nama" required maxlength="100" value="<?= e((string) $u['nama']) ?>">
        </div>
        <div>
          <label class="f" for="username">Nama Pengguna</label>
          <input type="text" id="username" name="username" required maxlength="32" value="<?= e((string) $u['username']) ?>">
          <p class="hint">Dipakai untuk masuk. Huruf kecil, angka, titik, garis bawah, atau tanda hubung.</p>
        </div>
        <div>
          <label class="f" for="telepon">Telepon / WhatsApp</label>
          <input type="text" id="telepon" name="telepon" maxlength="30" value="<?= e((string) ($u['telepon'] ?? '')) ?>" placeholder="mis. 0812xxxxxxx">
        </div>
        <div>
          <label class="f">Peran</label>
          <input type="text" value="<?= e(role_label($u)) ?>" disabled>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> Simpan Profil</button>
        </div>
      </div>
    </form>

    <div class="divider"></div>
    <p class="sm mut mb0">Terakhir masuk: <b><?= e(waktu_id((string) ($u['login_terakhir'] ?? ''))) ?></b></p>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h2>Foto Profil</h2>
        <p>Foto tampil pada sidebar dan menu akun.</p>
      </div>
    </div>

    <div class="foto-baris">
      <div class="foto-sisi">
        <?php if (foto_user($u)): ?>
          <div class="foto-preview" id="fotoPreview"><img src="<?= e((string) foto_user($u)) ?>" alt="Foto profil"></div>
        <?php else: ?>
          <div class="foto-preview" id="fotoPreview"><?= avatar_user($u, 60, 'avatar') ?></div>
        <?php endif; ?>
        <span class="xs mut"><?= foto_user($u) ? 'Foto tersimpan' : 'Belum ada foto' ?></span>
      </div>

      <div class="foto-form">
        <form method="post" action="upload_foto.php" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="unggah">
          <label class="f" for="fotoBerkas">Unggah / Ganti Foto</label>
          <input type="file" id="fotoBerkas" name="foto" accept="image/*">
          <p class="hint">Format JPG, PNG, GIF, WEBP, atau SVG. Maksimal 15 MB.</p>
          <p class="hint" id="fotoStatus"></p>
          <div class="form-actions">
            <button class="btn btn-primary btn-sm" type="submit" id="btnFoto"><?= ikon('upload', 15) ?> Unggah Foto</button>
          </div>
        </form>

        <?php if (foto_user($u)): ?>
          <div class="divider"></div>
          <form method="post" action="upload_foto.php" data-confirm="Hapus foto profil?">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="hapus">
            <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 15) ?> Hapus Foto</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h2>Ganti Kata Sandi</h2>
        <p>Gunakan kata sandi yang kuat dan hanya Anda yang tahu.</p>
      </div>
    </div>

    <?php if ($galatSandi): ?>
      <div class="alert alert-err">
        <?= ikon('alert', 16) ?>
        <span><ul class="list-ok" style="margin:0">
          <?php foreach ($galatSandi as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
        </ul></span>
      </div>
    <?php endif; ?>

    <form method="post" action="akun.php">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="sandi">
      <div class="form-grid">
        <div>
          <label class="f" for="sandi_lama">Kata Sandi Lama</label>
          <input type="password" id="sandi_lama" name="sandi_lama" required autocomplete="current-password">
        </div>
        <div class="grid g2">
          <div>
            <label class="f" for="sandi_baru">Kata Sandi Baru</label>
            <input type="password" id="sandi_baru" name="sandi_baru" required minlength="6" autocomplete="new-password">
          </div>
          <div>
            <label class="f" for="sandi_ulang">Ulangi Kata Sandi Baru</label>
            <input type="password" id="sandi_ulang" name="sandi_ulang" required minlength="6" autocomplete="new-password">
          </div>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit"><?= ikon('key', 16) ?> Ganti Kata Sandi</button>
        </div>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h2>Informasi Aplikasi</h2>
        <p>Ringkasan pemakaian aplikasi<?= $fitur !== null ? ' pada panel ' . e(fitur_label()) : '' ?>.</p>
      </div>
    </div>
    <div class="stat-mini">
      <?php foreach ($mini as $m): ?>
        <div><b><?= e((string) $m[0]) ?></b><span><?= e((string) $m[1]) ?></span></div>
      <?php endforeach; ?>
    </div>
    <div class="divider"></div>
    <p class="sm mut mb0"><?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?> - <?= e(APP_SUB) ?><br>
      Dikembangkan oleh <?= e(APP_AUTHOR) ?> (<?= e(APP_AUTHOR_JABATAN) ?>).</p>
  </div>
</div>
<?php
page_bottom();
