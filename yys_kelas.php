<?php
/**
 * Bendahara Yayasan — KELAS.
 * Dipakai sebagai dasar nominal tagihan per kelas dan pengelompokan siswa.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('yayasan');

$galat = [];
$edit = (int) ($_GET['edit'] ?? 0);
$aksi = (string) ($_POST['aksi'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();

    if ($aksi === 'simpan') {
        $id = (int) ($_POST['id'] ?? 0);
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $tingkat = trim((string) ($_POST['tingkat'] ?? ''));
        $aktif = (int) ($_POST['aktif'] ?? 1) === 1 ? 1 : 0;
        if ($nama === '') {
            $galat[] = 'Nama kelas wajib diisi.';
        }
        if (function_exists('mb_substr')) {
            $nama = mb_substr($nama, 0, 60);
            $tingkat = mb_substr($tingkat, 0, 20);
        } else {
            $nama = substr($nama, 0, 60);
            $tingkat = substr($tingkat, 0, 20);
        }
        $ganda = one('SELECT id FROM yys_kelas WHERE lower(nama) = lower(?) AND id <> ?', [$nama, $id]);
        if ($ganda) {
            $galat[] = 'Kelas dengan nama itu sudah ada.';
        }
        if (!$galat) {
            $now = date('Y-m-d H:i:s');
            if ($id > 0) {
                $lama = yys_kelas_by_id($id);
                if (!$lama) {
                    flash('Kelas itu tidak ditemukan.', 'warn');
                    redirect('yys_kelas.php');
                }
                q('UPDATE yys_kelas SET nama = ?, tingkat = ?, aktif = ?, diubah = ? WHERE id = ?',
                    [$nama, $tingkat, $aktif, $now, $id]);
                flash('Kelas ' . $nama . ' berhasil diperbarui.', 'ok');
            } else {
                $urut = yys_urutan_baru('yys_kelas');
                q('INSERT INTO yys_kelas (nama, tingkat, urutan, aktif, dibuat, diubah) VALUES (?,?,?,?,?,?)',
                    [$nama, $tingkat, $urut, $aktif, $now, $now]);
                flash('Kelas ' . $nama . ' berhasil ditambahkan.', 'ok');
            }
            redirect('yys_kelas.php');
        }
    }

    if ($aksi === 'aktif') {
        $id = (int) ($_POST['id'] ?? 0);
        $k = yys_kelas_by_id($id);
        if (!$k) {
            flash('Kelas itu tidak ditemukan.', 'warn');
        } else {
            $baru = (int) $k['aktif'] === 1 ? 0 : 1;
            q('UPDATE yys_kelas SET aktif = ?, diubah = ? WHERE id = ?', [$baru, date('Y-m-d H:i:s'), $id]);
            flash('Kelas ' . (string) $k['nama'] . ' sekarang ' . ($baru === 1 ? 'AKTIF' : 'NONAKTIF') . '.', 'ok');
        }
        redirect('yys_kelas.php');
    }

    if ($aksi === 'geser') {
        yys_geser('yys_kelas', (int) ($_POST['id'] ?? 0), (string) ($_POST['arah'] ?? 'naik'));
        redirect('yys_kelas.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $k = yys_kelas_by_id($id);
        if (!$k) {
            flash('Kelas itu tidak ditemukan.', 'warn');
        } else {
            $jml = (int) val('SELECT COUNT(*) FROM yys_siswa WHERE kelas_id = ?', [$id]);
            if ($jml > 0) {
                flash('Kelas ' . (string) $k['nama'] . ' masih memiliki ' . $jml
                    . ' siswa. Pindahkan siswanya terlebih dahulu sebelum menghapus kelas.', 'err');
            } else {
                q('DELETE FROM yys_kelas WHERE id = ?', [$id]);
                flash('Kelas ' . (string) $k['nama'] . ' sudah dihapus beserta setingan nominalnya.', 'ok');
            }
        }
        redirect('yys_kelas.php');
    }
}

$daftar = all('SELECT k.*, (SELECT COUNT(*) FROM yys_siswa s WHERE s.kelas_id = k.id) AS jml_siswa,
                      (SELECT COUNT(*) FROM yys_tagihan_kelas tk WHERE tk.kelas_id = k.id AND tk.nominal > 0) AS jml_nominal
               FROM yys_kelas k ORDER BY k.urutan ASC, k.nama ASC, k.id ASC');

$editRow = ($edit > 0 && !$galat) ? yys_kelas_by_id($edit) : null;
$isian = $galat ? [
    'id' => (int) ($_POST['id'] ?? 0),
    'nama' => (string) ($_POST['nama'] ?? ''),
    'tingkat' => (string) ($_POST['tingkat'] ?? ''),
    'aktif' => (int) ($_POST['aktif'] ?? 1),
] : [
    'id' => (int) ($editRow['id'] ?? 0),
    'nama' => (string) ($editRow['nama'] ?? ''),
    'tingkat' => (string) ($editRow['tingkat'] ?? ''),
    'aktif' => (int) ($editRow['aktif'] ?? 1),
];

page_top('Kelas', 'Daftar kelas Bendahara Yayasan');
?>
<div class="grid g21">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Daftar Kelas</h2>
        <p><?= count($daftar) ?> kelas. Nominal tagihan diatur per kelas pada menu Jenis Tagihan.</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="yys_tagihan.php"><?= ikon('tag', 15) ?> Jenis Tagihan</a>
    </div>

    <?php if (!$daftar): ?>
      <div class="empty">
        <?= ikon('box', 40) ?>
        <h3>Belum ada kelas</h3>
        <p>Tambahkan kelas terlebih dahulu (mis. Kelas X, XI, XII) supaya siswa dan tagihan dapat dikelompokkan.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl" id="tblKelas">
          <thead>
            <tr>
              <th style="width:52px">No</th>
              <th>Nama Kelas</th>
              <th>Tingkat</th>
              <th class="num">Siswa</th>
              <th class="num">Tagihan Berisi Nominal</th>
              <th>Status</th>
              <th class="right" style="width:230px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftar as $i => $k): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td><b><?= e((string) $k['nama']) ?></b></td>
                <td><?= e((string) ($k['tingkat'] ?? '') !== '' ? (string) $k['tingkat'] : '-') ?></td>
                <td class="num"><?= (int) $k['jml_siswa'] ?></td>
                <td class="num"><?= (int) $k['jml_nominal'] ?></td>
                <td><span class="pill <?= (int) $k['aktif'] === 1 ? 'pill-ok' : 'pill-gray' ?>"><?= (int) $k['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                <td>
                  <div class="row-actions">
                    <form method="post" action="yys_kelas.php">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="geser">
                      <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                      <button class="btn btn-ghost btn-sm" type="submit" name="arah" value="naik" title="Naikkan"><?= ikon('up', 14) ?></button>
                      <button class="btn btn-ghost btn-sm" type="submit" name="arah" value="turun" title="Turunkan"><?= ikon('down', 14) ?></button>
                    </form>
                    <a class="btn btn-ghost btn-sm" href="yys_kelas.php?edit=<?= (int) $k['id'] ?>#formKelas"><?= ikon('edit', 14) ?> Ubah</a>
                    <form method="post" action="yys_kelas.php">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="aktif">
                      <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                      <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $k['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                    <form method="post" action="yys_kelas.php" data-confirm="Hapus kelas <?= e((string) $k['nama']) ?>? Setingan nominal tagihan kelas ini ikut terhapus.">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="hapus">
                      <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                      <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 14) ?> Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="3">JUMLAH</td>
              <td class="num"><?= array_sum(array_map(static fn($x) => (int) $x['jml_siswa'], $daftar)) ?></td>
              <td colspan="3"></td>
            </tr>
          </tfoot>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card" id="formKelas">
    <div class="card-head">
      <div>
        <h2><?= (int) $isian['id'] > 0 ? 'Ubah Kelas' : 'Tambah Kelas' ?></h2>
        <p>Nama kelas dipakai pada tagihan, kwitansi, dan laporan.</p>
      </div>
      <?php if ((int) $isian['id'] > 0): ?>
        <a class="btn btn-ghost btn-sm" href="yys_kelas.php"><?= ikon('plus', 15) ?> Baru</a>
      <?php endif; ?>
    </div>

    <?php if ($galat): ?>
      <div class="alert alert-err">
        <?= ikon('alert', 16) ?>
        <span><ul class="list-ok" style="margin:0">
          <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
        </ul></span>
      </div>
    <?php endif; ?>

    <form method="post" action="yys_kelas.php" id="formKelasSimpan">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <input type="hidden" name="id" value="<?= (int) $isian['id'] ?>">
      <div class="form-grid">
        <div>
          <label class="f" for="nama">Nama Kelas *</label>
          <input type="text" id="nama" name="nama" required maxlength="60" value="<?= e((string) $isian['nama']) ?>" placeholder="mis. Kelas X">
        </div>
        <div>
          <label class="f" for="tingkat">Tingkat</label>
          <input type="text" id="tingkat" name="tingkat" maxlength="20" value="<?= e((string) $isian['tingkat']) ?>" placeholder="mis. X">
        </div>
        <div>
          <label class="f">Status</label>
          <div class="radio-baris">
            <label><input type="radio" name="aktif" value="1" <?= (int) $isian['aktif'] === 1 ? 'checked' : '' ?>> Aktif</label>
            <label><input type="radio" name="aktif" value="0" <?= (int) $isian['aktif'] === 0 ? 'checked' : '' ?>> Nonaktif</label>
          </div>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> <?= (int) $isian['id'] > 0 ? 'Simpan Perubahan' : 'Tambah Kelas' ?></button>
        </div>
      </div>
    </form>
  </div>
</div>
<?php
page_bottom();
