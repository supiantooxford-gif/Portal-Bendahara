<?php
/**
 * Bendahara Yayasan — TAMBAH / UBAH DATA SISWA.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('yayasan');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$lama = $id > 0 ? yys_siswa_by_id($id) : null;
if ($id > 0 && !$lama) {
    flash('Data siswa itu tidak ditemukan.', 'warn');
    redirect('yys_siswa.php');
}
$ubah = $lama !== null;
$galat = [];

$tahunSemua = yys_tahun_list();
$kelasSemua = yys_kelas_list();

/** Baca isian formulir (atau nilai awal dari data lama). */
function ys_isian(?array $lama): array
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        return [
            'nis'           => trim((string) ($_POST['nis'] ?? '')),
            'nisn'          => trim((string) ($_POST['nisn'] ?? '')),
            'nama'          => trim((string) ($_POST['nama'] ?? '')),
            'jenis_kelamin' => trim((string) ($_POST['jenis_kelamin'] ?? '')),
            'kelas_id'      => (int) ($_POST['kelas_id'] ?? 0),
            'tempat_lahir'  => trim((string) ($_POST['tempat_lahir'] ?? '')),
            'tanggal_lahir' => trim((string) ($_POST['tanggal_lahir'] ?? '')),
            'nama_ayah'     => trim((string) ($_POST['nama_ayah'] ?? '')),
            'nama_ibu'      => trim((string) ($_POST['nama_ibu'] ?? '')),
            'nama_wali'     => trim((string) ($_POST['nama_wali'] ?? '')),
            'telepon'       => trim((string) ($_POST['telepon'] ?? '')),
            'alamat'        => trim((string) ($_POST['alamat'] ?? '')),
            'tahun_id'      => (int) ($_POST['tahun_id'] ?? 0),
            'status'        => trim((string) ($_POST['status'] ?? 'aktif')),
            'aktif'         => (int) ($_POST['aktif'] ?? 1),
        ];
    }
    return [
        'nis'           => (string) ($lama['nis'] ?? ''),
        'nisn'          => (string) ($lama['nisn'] ?? ''),
        'nama'          => (string) ($lama['nama'] ?? ''),
        'jenis_kelamin' => (string) ($lama['jenis_kelamin'] ?? ''),
        'kelas_id'      => (int) ($lama['kelas_id'] ?? 0),
        'tempat_lahir'  => (string) ($lama['tempat_lahir'] ?? ''),
        'tanggal_lahir' => (string) ($lama['tanggal_lahir'] ?? ''),
        'nama_ayah'     => (string) ($lama['nama_ayah'] ?? ''),
        'nama_ibu'      => (string) ($lama['nama_ibu'] ?? ''),
        'nama_wali'     => (string) ($lama['nama_wali'] ?? ''),
        'telepon'       => (string) ($lama['telepon'] ?? ''),
        'alamat'        => (string) ($lama['alamat'] ?? ''),
        'tahun_id'      => (int) ($lama['tahun_id'] ?? 0),
        'status'        => (string) ($lama['status'] ?? 'aktif'),
        'aktif'         => (int) ($lama['aktif'] ?? 1),
    ];
}

$v = ys_isian($lama);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    if ($v['nama'] === '') {
        $galat[] = 'Nama lengkap siswa wajib diisi.';
    }
    if ($v['jenis_kelamin'] !== '' && !isset(YYS_JK[$v['jenis_kelamin']])) {
        $galat[] = 'Jenis kelamin hanya boleh L (Laki-laki) atau P (Perempuan).';
    }
    if ($v['kelas_id'] > 0 && !yys_kelas_by_id($v['kelas_id'])) {
        $galat[] = 'Kelas yang dipilih tidak sah.';
    }
    if ($v['tahun_id'] > 0 && !yys_tahun_by_id($v['tahun_id'])) {
        $galat[] = 'Tahun ajaran yang dipilih tidak sah.';
    }
    if (!isset(YYS_STATUS_SISWA[$v['status']])) {
        $galat[] = 'Status siswa tidak sah.';
    }
    $tanggal = null;
    if ($v['tanggal_lahir'] !== '') {
        $tanggal = tgl_ok($v['tanggal_lahir']);
        if ($tanggal === null) {
            $galat[] = 'Tanggal lahir harus dalam bentuk tanggal yang benar.';
        }
    }
    $pemakai = yys_nis_terpakai($v['nis'], $id);
    if ($pemakai !== null) {
        $galat[] = 'NIS itu sudah dipakai siswa lain.';
    }
    foreach (['nama', 'tempat_lahir', 'nama_ayah', 'nama_ibu', 'nama_wali'] as $k) {
        if (function_exists('mb_substr')) {
            $v[$k] = mb_substr((string) $v[$k], 0, ($k === 'nama' ? 100 : 80));
        } else {
            $v[$k] = substr((string) $v[$k], 0, ($k === 'nama' ? 100 : 80));
        }
    }

    if (!$galat) {
        $aktif = ($v['status'] === 'aktif' && $v['aktif'] === 1) ? 1 : 0;
        $now = date('Y-m-d H:i:s');
        $param = [
            $v['nis'] !== '' ? $v['nis'] : null,
            $v['nisn'] !== '' ? $v['nisn'] : null,
            $v['nama'],
            $v['jenis_kelamin'] !== '' ? $v['jenis_kelamin'] : null,
            $v['kelas_id'] > 0 ? $v['kelas_id'] : null,
            $v['tempat_lahir'] !== '' ? $v['tempat_lahir'] : null,
            $tanggal,
            $v['nama_ayah'] !== '' ? $v['nama_ayah'] : null,
            $v['nama_ibu'] !== '' ? $v['nama_ibu'] : null,
            $v['nama_wali'] !== '' ? $v['nama_wali'] : null,
            $v['telepon'] !== '' ? $v['telepon'] : null,
            $v['alamat'] !== '' ? $v['alamat'] : null,
            $v['tahun_id'] > 0 ? $v['tahun_id'] : null,
            $v['status'],
            $aktif,
        ];
        if ($ubah) {
            q('UPDATE yys_siswa SET nis = ?, nisn = ?, nama = ?, jenis_kelamin = ?, kelas_id = ?,
               tempat_lahir = ?, tanggal_lahir = ?, nama_ayah = ?, nama_ibu = ?, nama_wali = ?,
               telepon = ?, alamat = ?, tahun_id = ?, status = ?, aktif = ?, diubah = ? WHERE id = ?',
                array_merge($param, [$now, $id]));
            flash('Data siswa ' . $v['nama'] . ' berhasil diperbarui.', 'ok');
            redirect('yys_siswa_tagihan.php?id=' . $id);
        }
        q('INSERT INTO yys_siswa (nis, nisn, nama, jenis_kelamin, kelas_id, tempat_lahir, tanggal_lahir,
           nama_ayah, nama_ibu, nama_wali, telepon, alamat, tahun_id, status, aktif, dibuat, diubah)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($param, [$now, $now]));
        $baru = (int) val('SELECT MAX(id) FROM yys_siswa');
        flash('Siswa ' . $v['nama'] . ' berhasil ditambahkan. Periksa tagihannya pada halaman tagihan siswa.', 'ok');
        redirect('yys_siswa_tagihan.php?id=' . $baru);
    }
}

page_top($ubah ? 'Ubah Data Siswa' : 'Tambah Data Siswa', 'Data siswa Bendahara Yayasan');
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2><?= $ubah ? 'Ubah Data Siswa' : 'Tambah Data Siswa' ?></h2>
      <p><?= $ubah
            ? 'Memperbarui data ' . e((string) $lama['nama']) . '. Perubahan kelas mempengaruhi nominal tagihannya.'
            : 'Data yang dibutuhkan untuk menghitung tagihan: nama, kelas, dan tahun ajaran.' ?></p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="yys_siswa_import.php"><?= ikon('upload', 15) ?> Impor</a>
      <a class="btn btn-ghost btn-sm" href="yys_siswa.php"><?= ikon('users', 15) ?> Daftar Siswa</a>
    </div>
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

  <form method="post" action="yys_siswa_edit.php<?= $ubah ? '?id=' . (int) $id : '' ?>" id="formSiswa">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">

    <p class="section-title">Identitas Siswa</p>
    <div class="form-grid">
      <div>
        <label class="f" for="nama">Nama Lengkap *</label>
        <input type="text" id="nama" name="nama" required maxlength="100" value="<?= e($v['nama']) ?>">
      </div>
      <div class="grid g2">
        <div>
          <label class="f" for="nis">NIS</label>
          <input type="text" id="nis" name="nis" maxlength="30" value="<?= e($v['nis']) ?>">
        </div>
        <div>
          <label class="f" for="nisn">NISN</label>
          <input type="text" id="nisn" name="nisn" maxlength="30" value="<?= e($v['nisn']) ?>">
        </div>
      </div>
      <div class="grid g2">
        <div>
          <label class="f" for="jenis_kelamin">Jenis Kelamin</label>
          <select id="jenis_kelamin" name="jenis_kelamin">
            <option value="">— belum diisi —</option>
            <?php foreach (YYS_JK as $k => $lbl): ?>
              <option value="<?= e($k) ?>" <?= $v['jenis_kelamin'] === $k ? 'selected' : '' ?>><?= e($k) ?> - <?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="f" for="kelas_id">Kelas *</label>
          <select id="kelas_id" name="kelas_id">
            <option value="0">— belum ditentukan —</option>
            <?php foreach ($kelasSemua as $k): ?>
              <option value="<?= (int) $k['id'] ?>" <?= $v['kelas_id'] === (int) $k['id'] ? 'selected' : '' ?>>
                <?= e((string) $k['nama']) ?><?= (int) $k['aktif'] !== 1 ? ' (nonaktif)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <p class="hint">Nominal tagihan mengikuti kelas ini.</p>
        </div>
      </div>
      <div class="grid g2">
        <div>
          <label class="f" for="tempat_lahir">Tempat Lahir</label>
          <input type="text" id="tempat_lahir" name="tempat_lahir" maxlength="80" value="<?= e($v['tempat_lahir']) ?>">
        </div>
        <div>
          <label class="f" for="tanggal_lahir">Tanggal Lahir</label>
          <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= e($v['tanggal_lahir']) ?>">
        </div>
      </div>

      <p class="section-title">Orang Tua / Wali &amp; Kontak</p>
      <div class="grid g2">
        <div>
          <label class="f" for="nama_ayah">Nama Ayah</label>
          <input type="text" id="nama_ayah" name="nama_ayah" maxlength="80" value="<?= e($v['nama_ayah']) ?>">
        </div>
        <div>
          <label class="f" for="nama_ibu">Nama Ibu</label>
          <input type="text" id="nama_ibu" name="nama_ibu" maxlength="80" value="<?= e($v['nama_ibu']) ?>">
        </div>
      </div>
      <div class="grid g2">
        <div>
          <label class="f" for="nama_wali">Nama Wali</label>
          <input type="text" id="nama_wali" name="nama_wali" maxlength="80" value="<?= e($v['nama_wali']) ?>">
        </div>
        <div>
          <label class="f" for="telepon">Nomor Telepon (HP)</label>
          <input type="text" id="telepon" name="telepon" maxlength="30" value="<?= e($v['telepon']) ?>">
        </div>
      </div>
      <div>
        <label class="f" for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" rows="2" maxlength="255"><?= e($v['alamat']) ?></textarea>
      </div>

      <p class="section-title">Status</p>
      <div class="grid g3">
        <div>
          <label class="f" for="tahun_id">Tahun Ajaran Masuk</label>
          <select id="tahun_id" name="tahun_id">
            <option value="0">— belum ditentukan —</option>
            <?php foreach ($tahunSemua as $t): ?>
              <option value="<?= (int) $t['id'] ?>" <?= $v['tahun_id'] === (int) $t['id'] ? 'selected' : '' ?>><?= e((string) $t['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="f" for="status">Status Siswa</label>
          <select id="status" name="status">
            <?php foreach (YYS_STATUS_SISWA as $k => $lbl): ?>
              <option value="<?= e($k) ?>" <?= $v['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="f">Keaktifan</label>
          <div class="radio-baris">
            <label><input type="radio" name="aktif" value="1" <?= $v['aktif'] === 1 ? 'checked' : '' ?>> Aktif</label>
            <label><input type="radio" name="aktif" value="0" <?= $v['aktif'] === 0 ? 'checked' : '' ?>> Nonaktif</label>
          </div>
          <p class="hint">Siswa nonaktif/lulus tidak dihitung pada potensi tagihan.</p>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> <?= $ubah ? 'Simpan Perubahan' : 'Simpan Siswa' ?></button>
        <a class="btn btn-ghost" href="yys_siswa.php">Batal</a>
      </div>
    </div>
  </form>
</div>
<?php
page_bottom();
