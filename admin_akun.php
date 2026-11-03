<?php
/**
 * KELOLA AKUN (Super Admin): akun Bendahara Madrasah, Bendahara Yayasan, dan Super Admin.
 *
 * Aksi: tambah, ubah (nama/nama pengguna/fitur/status/sandi), nonaktifkan–aktifkan,
 * tetapkan sandi acak (ditampilkan SEKALI), dan hapus.
 *
 * Aturan keamanan:
 *  - hanya Super Admin (halaman ini memakai require_super());
 *  - akun Super Admin terakhir tidak boleh dinonaktifkan/dihapus;
 *  - akun tidak boleh dipakai untuk menaikkan peran: pilihan fitur & peran dibatasi daftar sah.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

$u = require_super();

$galat = [];
$sukses = '';
$aksi = (string) ($_POST['aksi'] ?? $_GET['aksi'] ?? '');
$edit = (int) ($_GET['edit'] ?? 0);
$sandiSekali = $_SESSION['sandi_sekali'] ?? null;
unset($_SESSION['sandi_sekali']);
$tampilkanForm = false;

/** Akun yang boleh dikelola (semua akun) — helper lokal. */
function ak_target(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    return one('SELECT * FROM users WHERE id = ?', [$id]);
}

function ak_fitur_sah(string $f): bool
{
    return $f === FITUR_SUPER || isset(FITUR_LIST[$f]);
}

function ak_peran_untuk(string $fitur): string
{
    return $fitur === FITUR_SUPER ? 'super' : 'bendahara';
}

function ak_username_sah(string $s): bool
{
    return preg_match('/^[a-z0-9._-]{3,32}$/', $s) === 1;
}

function ak_sandi_acak(): string
{
    $abjad = 'abcdefghjkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < 8; $i++) {
        $s .= $abjad[random_int(0, strlen($abjad) - 1)];
    }
    return $s;
}

/** Berapa akun Super Admin yang masih AKTIF (penjaga akun terakhir). */
function ak_super_aktif(): int
{
    return (int) val('SELECT COUNT(*) FROM users WHERE role = \'super\' AND aktif = 1');
}

// ------------------------------------------------------------------ isian formulir
function ak_isian(): array
{
    $fitur = strtolower(trim((string) ($_POST['fitur'] ?? 'madrasah')));
    if (!ak_fitur_sah($fitur)) {
        $fitur = 'madrasah';
    }
    return [
        'id'       => (int) ($_POST['id'] ?? 0),
        'fitur'    => $fitur,
        'nama'     => trim((string) ($_POST['nama'] ?? '')),
        'username' => strtolower(trim((string) ($_POST['username'] ?? ''))),
        'telepon'  => trim((string) ($_POST['telepon'] ?? '')),
        'sandi'    => (string) ($_POST['sandi'] ?? ''),
        'aktif'    => (int) ($_POST['aktif'] ?? 1) === 1 ? 1 : 0,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $isian = ak_isian();
    $id = $isian['id'];
    $target = $id > 0 ? ak_target($id) : null;

    if ($aksi === 'tambah' || $aksi === 'ubah') {
        $ubah = $aksi === 'ubah';
        if ($ubah && !$target) {
            $galat[] = 'Akun yang ingin diubah tidak ditemukan (mungkin sudah dihapus).';
            $tampilkanForm = true;
        } else {
            if ($isian['nama'] === '') {
                $galat[] = 'Nama lengkap wajib diisi.';
            }
            if (!ak_username_sah($isian['username'])) {
                $galat[] = 'Nama pengguna wajib 3-32 karakter (huruf kecil, angka, titik, garis bawah, atau tanda hubung).';
            } elseif (one('SELECT id FROM users WHERE username = ? AND id <> ?', [$isian['username'], $id]) !== null) {
                $galat[] = 'Nama pengguna itu sudah dipakai akun lain.';
            }
            // Sandi: wajib saat menambah; bila diisi saat mengubah berarti mengganti sandi.
            if (!$ubah && strlen($isian['sandi']) < 6) {
                $galat[] = 'Kata sandi akun baru minimal 6 karakter.';
            }
            if ($ubah && $isian['sandi'] !== '' && strlen($isian['sandi']) < 6) {
                $galat[] = 'Kata sandi baru minimal 6 karakter (atau biarkan kosong bila tidak diganti).';
            }
            // Penjaga akun Super Admin terakhir.
            if ($ubah && $target && (string) $target['role'] === 'super') {
                $akanTurun = $isian['fitur'] !== FITUR_SUPER || $isian['aktif'] !== 1;
                if ($akanTurun && ak_super_aktif() <= 1) {
                    $galat[] = 'Ini satu-satunya akun Super Admin yang aktif — tidak boleh dinonaktifkan atau diubah fiturnya.';
                }
            }
            if (function_exists('mb_substr')) {
                $isian['telepon'] = mb_substr($isian['telepon'], 0, 30);
            } else {
                $isian['telepon'] = substr($isian['telepon'], 0, 30);
            }

            if (!$galat) {
                $peran = ak_peran_untuk($isian['fitur']);
                $now = date('Y-m-d H:i:s');
                if ($ubah) {
                    q('UPDATE users SET fitur = ?, role = ?, nama = ?, username = ?, telepon = ?, aktif = ?, diubah = ? WHERE id = ?',
                        [$isian['fitur'], $peran, $isian['nama'], $isian['username'], $isian['telepon'], $isian['aktif'], $now, $id]);
                    if ($isian['sandi'] !== '') {
                        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($isian['sandi'], PASSWORD_DEFAULT), $id]);
                    }
                    // Akun yang diubah: bila sedang masuk, sesinya tetap sah (data dibaca ulang tiap request).
                    flash('Akun ' . $isian['nama'] . ' berhasil diperbarui' . ($isian['sandi'] !== '' ? ' beserta kata sandinya.' : '.'), 'ok');
                } else {
                    q('INSERT INTO users (fitur, role, username, password_hash, nama, telepon, aktif, dibuat, diubah)
                       VALUES (?,?,?,?,?,?,?,?,?)',
                        [$isian['fitur'], $peran, $isian['username'], password_hash($isian['sandi'], PASSWORD_DEFAULT),
                         $isian['nama'], $isian['telepon'], $isian['aktif'], $now, $now]);
                    flash('Akun ' . $isian['nama'] . ' (' . fitur_label($isian['fitur']) . ') berhasil dibuat.', 'ok');
                }
                redirect('admin_akun.php');
            }
            $tampilkanForm = true;
            $edit = $ubah ? $id : 0;
        }
    }

    if ($aksi === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $target = ak_target($id);
        if (!$target) {
            flash('Akun itu tidak ditemukan.', 'warn');
        } elseif ((string) $target['role'] === 'super' && (int) $target['aktif'] === 1 && ak_super_aktif() <= 1) {
            flash('Ini satu-satunya akun Super Admin yang aktif — tidak boleh dinonaktifkan.', 'err');
        } else {
            $baru = (int) $target['aktif'] === 1 ? 0 : 1;
            q('UPDATE users SET aktif = ?, diubah = ? WHERE id = ?', [$baru, date('Y-m-d H:i:s'), $id]);
            flash('Akun ' . $target['nama'] . ' sekarang ' . ($baru === 1 ? 'AKTIF.' : 'NONAKTIF.'), 'ok');
        }
        redirect('admin_akun.php');
    }

    if ($aksi === 'reset') {
        $id = (int) ($_POST['id'] ?? 0);
        $target = ak_target($id);
        if (!$target) {
            flash('Akun itu tidak ditemukan.', 'warn');
        } else {
            $sandi = ak_sandi_acak();
            q('UPDATE users SET password_hash = ?, diubah = ? WHERE id = ?',
                [password_hash($sandi, PASSWORD_DEFAULT), date('Y-m-d H:i:s'), $id]);
            $_SESSION['sandi_sekali'] = ['nama' => (string) $target['nama'], 'username' => (string) $target['username'], 'sandi' => $sandi];
            flash('Kata sandi akun ' . $target['nama'] . ' sudah diganti. Salin sandi barunya pada kotak yang muncul (hanya tampil sekali).', 'ok');
        }
        redirect('admin_akun.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $target = ak_target($id);
        if (!$target) {
            flash('Akun itu tidak ditemukan (mungkin sudah dihapus).', 'warn');
        } elseif ((int) $target['id'] === (int) $u['id']) {
            flash('Akun yang sedang Anda pakai tidak dapat dihapus.', 'err');
        } elseif ((string) $target['role'] === 'super' && ak_super_aktif() <= 1) {
            flash('Ini satu-satunya akun Super Admin yang aktif — tidak boleh dihapus.', 'err');
        } else {
            q('DELETE FROM users WHERE id = ?', [$id]);
            flash('Akun ' . $target['nama'] . ' sudah dihapus.', 'ok');
        }
        redirect('admin_akun.php');
    }
}

// ------------------------------------------------------------------ data tampilan
$fFitur = strtolower(trim((string) ($_GET['fitur'] ?? '')));
if ($fFitur !== '' && !ak_fitur_sah($fFitur)) {
    $fFitur = '';
}
$fCari = trim((string) ($_GET['cari'] ?? ''));
if (function_exists('mb_substr')) {
    $fCari = mb_substr($fCari, 0, 60);
} else {
    $fCari = substr($fCari, 0, 60);
}

$w = ['1 = 1'];
$p = [];
if ($fFitur !== '') {
    $w[] = 'fitur = ?';
    $p[] = $fFitur;
}
if ($fCari !== '') {
    $w[] = '(nama LIKE ? OR username LIKE ? OR telepon LIKE ?)';
    $k = '%' . $fCari . '%';
    array_push($p, $k, $k, $k);
}
$daftar = all('SELECT * FROM users WHERE ' . implode(' AND ', $w) . '
               ORDER BY CASE fitur WHEN \'super\' THEN 1 WHEN \'madrasah\' THEN 2 ELSE 3 END,
                        aktif DESC, nama ASC, id ASC', $p);

$editRow = null;
if ($tampilkanForm) {
    $isian = ak_isian();
    $editRow = [
        'id' => (int) $isian['id'], 'fitur' => $isian['fitur'], 'nama' => $isian['nama'],
        'username' => $isian['username'], 'telepon' => $isian['telepon'], 'aktif' => $isian['aktif'],
    ];
} elseif ($edit > 0) {
    $editRow = ak_target($edit);
    if ($editRow) {
        $editRow['aktif'] = (int) $editRow['aktif'];
    }
}

page_top('Akun Bendahara', 'Akun pengguna tiap fitur — dibuat & diatur Super Admin');
?>
<?php if ($sandiSekali): ?>
  <div class="card card-sandi">
    <div class="card-head">
      <div>
        <h2><?= ikon('key', 18) ?> Kata Sandi Baru (hanya tampil sekali)</h2>
        <p>Salin sekarang dan serahkan kepada pemilik akun. Aplikasi tidak menyimpan sandi dalam bentuk teks.</p>
      </div>
    </div>
    <div class="kredensial">
      <div><b>Nama</b><span><?= e((string) $sandiSekali['nama']) ?></span></div>
      <div><b>Nama Pengguna</b><span class="mono"><?= e((string) $sandiSekali['username']) ?></span></div>
      <div><b>Kata Sandi Baru</b><span class="mono"><?= e((string) $sandiSekali['sandi']) ?></span></div>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-head">
    <div>
      <h2><?= $editRow && (int) $editRow['id'] > 0 ? 'Ubah Akun' : 'Tambah Akun Bendahara' ?></h2>
      <p><?= $editRow && (int) $editRow['id'] > 0
            ? 'Perbarui nama, nama pengguna, fitur, status, atau kata sandi akun.'
            : 'Buat akun untuk Bendahara Madrasah, Bendahara Yayasan, atau Super Admin lain.' ?></p>
    </div>
    <?php if ($editRow): ?>
      <a class="btn btn-ghost btn-sm" href="admin_akun.php"><?= ikon('plus', 15) ?> Akun Baru</a>
    <?php endif; ?>
  </div>

  <?php if ($galat): ?>
    <div class="alert alert-err">
      <?= ikon('alert', 16) ?>
      <span><b>Periksa isian berikut:</b>
        <ul class="list-ok" style="margin-top:6px">
          <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
        </ul>
      </span>
    </div>
  <?php endif; ?>

  <form method="post" action="admin_akun.php" id="formAkun">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="<?= $editRow && (int) $editRow['id'] > 0 ? 'ubah' : 'tambah' ?>">
    <input type="hidden" name="id" value="<?= (int) ($editRow['id'] ?? 0) ?>">
    <div class="form-grid">
      <div>
        <label class="f" for="fitur">Fitur / Peran *</label>
        <select id="fitur" name="fitur" required>
          <?php foreach (array_merge([FITUR_SUPER => 'Super Admin (setingan utama)'], FITUR_LIST) as $k => $lbl): ?>
            <option value="<?= e($k) ?>" <?= (string) ($editRow['fitur'] ?? 'madrasah') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
        <p class="hint">Akun hanya bisa masuk pada panel fiturnya masing-masing.</p>
      </div>
      <div>
        <label class="f" for="nama">Nama Lengkap *</label>
        <input type="text" id="nama" name="nama" required maxlength="100" value="<?= e((string) ($editRow['nama'] ?? '')) ?>">
      </div>
      <div>
        <label class="f" for="username">Nama Pengguna *</label>
        <input type="text" id="username" name="username" required maxlength="32" value="<?= e((string) ($editRow['username'] ?? '')) ?>">
        <p class="hint">Huruf kecil, angka, titik, garis bawah, atau tanda hubung (3-32 karakter).</p>
      </div>
      <div>
        <label class="f" for="telepon">Telepon / WhatsApp</label>
        <input type="text" id="telepon" name="telepon" maxlength="30" value="<?= e((string) ($editRow['telepon'] ?? '')) ?>">
      </div>
      <div>
        <label class="f" for="sandi">Kata Sandi <?= $editRow && (int) $editRow['id'] > 0 ? '(biarkan kosong bila tidak diganti)' : '*' ?></label>
        <input type="text" id="sandi" name="sandi" <?= $editRow && (int) $editRow['id'] > 0 ? '' : 'required' ?> minlength="6" autocomplete="new-password">
        <p class="hint">Minimal 6 karakter. Sampaikan kepada pemilik akun, lalu minta segera diganti.</p>
      </div>
      <div>
        <label class="f">Status Akun</label>
        <div class="radio-baris">
          <label><input type="radio" name="aktif" value="1" <?= (int) ($editRow['aktif'] ?? 1) === 1 ? 'checked' : '' ?>> Aktif</label>
          <label><input type="radio" name="aktif" value="0" <?= (int) ($editRow['aktif'] ?? 1) === 0 ? 'checked' : '' ?>> Nonaktif</label>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> <?= $editRow && (int) $editRow['id'] > 0 ? 'Simpan Perubahan' : 'Buat Akun' ?></button>
        <?php if ($editRow): ?>
          <a class="btn btn-ghost" href="admin_akun.php">Batal</a>
        <?php endif; ?>
      </div>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Daftar Akun</h2>
      <p><?= count($daftar) ?> akun ditampilkan.</p>
    </div>
  </div>

  <form class="filterbar mb16" method="get" action="admin_akun.php">
    <div>
      <label class="f" for="fFitur">Fitur</label>
      <select id="fFitur" name="fitur" data-auto>
        <option value="">Semua fitur</option>
        <?php foreach (array_merge([FITUR_SUPER => 'Super Admin'], FITUR_LIST) as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $fFitur === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="f" for="fCari">Cari</label>
      <input type="search" id="fCari" name="cari" value="<?= e($fCari) ?>" placeholder="nama / nama pengguna / telepon">
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
      <?php if ($fFitur !== '' || $fCari !== ''): ?>
        <a class="btn btn-ghost btn-sm" href="admin_akun.php">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (!$daftar): ?>
    <div class="empty">
      <?= ikon('key', 40) ?>
      <h3>Belum ada akun yang cocok</h3>
      <p>Ubah saringan di atas, atau buat akun baru lewat formulir di halaman ini.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl" id="tblAkun">
        <thead>
          <tr>
            <th style="width:52px">No</th>
            <th>Nama</th>
            <th>Nama Pengguna</th>
            <th>Fitur</th>
            <th>Status</th>
            <th>Terakhir Masuk</th>
            <th class="right" style="width:250px">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftar as $i => $a): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td>
                <b><?= e((string) $a['nama']) ?></b>
                <?php if ((string) ($a['telepon'] ?? '') !== ''): ?>
                  <span class="tbl-sub"><?= e((string) $a['telepon']) ?></span>
                <?php endif; ?>
              </td>
              <td class="mono"><?= e((string) $a['username']) ?></td>
              <td><span class="pill <?= (string) $a['role'] === 'super' ? 'pill-gold' : 'pill-gray' ?>"><?= e(role_label($a)) ?></span></td>
              <td><span class="pill <?= (int) $a['aktif'] === 1 ? 'pill-ok' : 'pill-gray' ?>"><?= (int) $a['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
              <td class="nowrap"><?= e((string) ($a['login_terakhir'] ?? '') !== '' ? waktu_id((string) $a['login_terakhir']) : '-') ?></td>
              <td>
                <div class="row-actions">
                  <a class="btn btn-ghost btn-sm" href="admin_akun.php?edit=<?= (int) $a['id'] ?>#"><?= ikon('edit', 14) ?> Ubah</a>
                  <form method="post" action="admin_akun.php" data-confirm="Tetapkan kata sandi BARU (acak) untuk akun <?= e((string) $a['nama']) ?>? Sandi lama tidak dapat dilihat.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="reset">
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <button class="btn btn-ghost btn-sm" type="submit"><?= ikon('key', 14) ?> Sandi</button>
                  </form>
                  <form method="post" action="admin_akun.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="toggle">
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <button class="btn btn-ghost btn-sm" type="submit"><?= ikon((int) $a['aktif'] === 1 ? 'lock' : 'check', 14) ?> <?= (int) $a['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                  </form>
                  <?php if ((int) $a['id'] !== (int) $u['id']): ?>
                    <form method="post" action="admin_akun.php" data-confirm="Hapus akun <?= e((string) $a['nama']) ?>? Akun ini tidak akan bisa masuk lagi.">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="hapus">
                      <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                      <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 14) ?> Hapus</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="3">JUMLAH</td>
            <td colspan="4"><?= count($daftar) ?> akun
              (<?= count(array_filter($daftar, static fn($x) => (int) $x['aktif'] === 1)) ?> aktif)</td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card card-tight">
  <div class="card-head">
    <div>
      <h2>Catatan</h2>
      <p class="mb0">Satu akun hanya bisa dibuka pada panel fiturnya. Yang mengisi transaksi adalah akun
        bendahara; Super Admin memakai akunnya untuk setingan utama. Aplikasi tidak pernah menyimpan
        kata sandi dalam bentuk teks — sandi baru hanya bisa ditetapkan, bukan dibaca.</p>
    </div>
  </div>
</div>
<?php
page_bottom();
