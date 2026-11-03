<?php
/**
 * Bendahara Yayasan — TAHUN AJARAN.
 * Menentukan periode tagihan: nominal tagihan per kelas & pembayaran dihitung per tahun ajaran.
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
        $aktif = (int) ($_POST['aktif'] ?? 1) === 1 ? 1 : 0;
        if (function_exists('mb_substr')) {
            $nama = mb_substr($nama, 0, 20);
        } else {
            $nama = substr($nama, 0, 20);
        }
        if (preg_match('#^\d{4}/\d{4}$#', $nama) !== 1) {
            $galat[] = 'Tahun ajaran ditulis dengan bentuk YYYY/YYYY, mis. 2025/2026.';
        }
        $ganda = one('SELECT id FROM yys_tahun WHERE nama = ? AND id <> ?', [$nama, $id]);
        if ($ganda) {
            $galat[] = 'Tahun ajaran itu sudah ada.';
        }
        if (!$galat) {
            $now = date('Y-m-d H:i:s');
            if ($id > 0) {
                if (!yys_tahun_by_id($id)) {
                    flash('Tahun ajaran itu tidak ditemukan.', 'warn');
                    redirect('yys_tahun.php');
                }
                q('UPDATE yys_tahun SET nama = ?, aktif = ?, diubah = ? WHERE id = ?', [$nama, $aktif, $now, $id]);
                flash('Tahun ajaran ' . $nama . ' berhasil diperbarui.', 'ok');
            } else {
                q('INSERT INTO yys_tahun (nama, urutan, aktif, dibuat, diubah) VALUES (?,?,?,?,?)',
                    [$nama, yys_urutan_baru('yys_tahun'), $aktif, $now, $now]);
                flash('Tahun ajaran ' . $nama . ' berhasil ditambahkan.', 'ok');
            }
            redirect('yys_tahun.php');
        }
    }

    if ($aksi === 'aktif') {
        $id = (int) ($_POST['id'] ?? 0);
        $t = yys_tahun_by_id($id);
        if (!$t) {
            flash('Tahun ajaran itu tidak ditemukan.', 'warn');
        } else {
            q('UPDATE yys_tahun SET aktif = 1, diubah = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
            flash('Tahun ajaran ' . (string) $t['nama'] . ' dijadikan tahun ajaran AKTIF.', 'ok');
        }
        redirect('yys_tahun.php');
    }

    if ($aksi === 'geser') {
        yys_geser('yys_tahun', (int) ($_POST['id'] ?? 0), (string) ($_POST['arah'] ?? 'naik'));
        redirect('yys_tahun.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $t = yys_tahun_by_id($id);
        $jmlBayar = (int) val('SELECT COUNT(*) FROM yys_pembayaran WHERE tahun_id = ?', [$id]);
        $jmlNominal = (int) val('SELECT COUNT(*) FROM yys_tagihan_kelas WHERE tahun_id = ?', [$id]);
        if (!$t) {
            flash('Tahun ajaran itu tidak ditemukan.', 'warn');
        } elseif ($jmlBayar > 0 || $jmlNominal > 0) {
            flash('Tahun ajaran ' . (string) $t['nama'] . ' masih dipakai (' . $jmlBayar
                . ' pembayaran, ' . $jmlNominal . ' setingan nominal). Hapus isinya terlebih dahulu.', 'err');
        } else {
            q('DELETE FROM yys_tahun WHERE id = ?', [$id]);
            flash('Tahun ajaran ' . (string) $t['nama'] . ' sudah dihapus.', 'ok');
        }
        redirect('yys_tahun.php');
    }
}

$daftar = all('SELECT t.*,
                      (SELECT COUNT(*) FROM yys_pembayaran p WHERE p.tahun_id = t.id) AS jml_bayar,
                      (SELECT COUNT(*) FROM yys_tagihan_kelas tk WHERE tk.tahun_id = t.id AND tk.nominal > 0) AS jml_nominal
               FROM yys_tahun t ORDER BY t.urutan ASC, t.nama ASC, t.id ASC');

$editRow = ($edit > 0 && !$galat) ? yys_tahun_by_id($edit) : null;
$isian = $galat ? [
    'id' => (int) ($_POST['id'] ?? 0),
    'nama' => (string) ($_POST['nama'] ?? ''),
    'aktif' => (int) ($_POST['aktif'] ?? 1),
] : [
    'id' => (int) ($editRow['id'] ?? 0),
    'nama' => (string) ($editRow['nama'] ?? ''),
    'aktif' => (int) ($editRow['aktif'] ?? 1),
];

page_top('Tahun Ajaran', 'Periode tagihan & pembayaran Bendahara Yayasan');
?>
<div class="grid g21">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Daftar Tahun Ajaran</h2>
        <p><?= count($daftar) ?> tahun ajaran. Yang ditandai AKTIF dipakai sebagai pilihan bawaan.</p>
      </div>
    </div>

    <?php if (!$daftar): ?>
      <div class="empty">
        <?= ikon('calendar', 40) ?>
        <h3>Belum ada tahun ajaran</h3>
        <p>Tambahkan tahun ajaran (mis. 2025/2026) sebelum mengatur nominal tagihan.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl" id="tblTahun">
          <thead>
            <tr>
              <th style="width:52px">No</th>
              <th>Tahun Ajaran</th>
              <th class="num">Setingan Nominal</th>
              <th class="num">Pembayaran</th>
              <th>Status</th>
              <th class="right" style="width:230px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftar as $i => $t): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td><b><?= e((string) $t['nama']) ?></b></td>
                <td class="num"><?= (int) $t['jml_nominal'] ?></td>
                <td class="num"><?= (int) $t['jml_bayar'] ?></td>
                <td><?php if ((int) $t['aktif'] === 1): ?><span class="pill pill-ok">Aktif</span><?php else: ?><span class="pill pill-gray">Tidak aktif</span><?php endif; ?></td>
                <td>
                  <div class="row-actions">
                    <form method="post" action="yys_tahun.php">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="geser">
                      <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                      <button class="btn btn-ghost btn-sm" type="submit" name="arah" value="naik" title="Naikkan"><?= ikon('up', 14) ?></button>
                      <button class="btn btn-ghost btn-sm" type="submit" name="arah" value="turun" title="Turunkan"><?= ikon('down', 14) ?></button>
                    </form>
                    <a class="btn btn-ghost btn-sm" href="yys_tahun.php?edit=<?= (int) $t['id'] ?>#formTahun"><?= ikon('edit', 14) ?> Ubah</a>
                    <?php if ((int) $t['aktif'] !== 1): ?>
                      <form method="post" action="yys_tahun.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="aktif">
                        <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                        <button class="btn btn-ghost btn-sm" type="submit"><?= ikon('check', 14) ?> Jadikan Aktif</button>
                      </form>
                    <?php endif; ?>
                    <form method="post" action="yys_tahun.php" data-confirm="Hapus tahun ajaran <?= e((string) $t['nama']) ?>?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="hapus">
                      <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                      <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 14) ?> Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card" id="formTahun">
    <div class="card-head">
      <div>
        <h2><?= (int) $isian['id'] > 0 ? 'Ubah Tahun Ajaran' : 'Tambah Tahun Ajaran' ?></h2>
        <p>Bentuk penulisan: YYYY/YYYY (mis. 2025/2026).</p>
      </div>
      <?php if ((int) $isian['id'] > 0): ?>
        <a class="btn btn-ghost btn-sm" href="yys_tahun.php"><?= ikon('plus', 15) ?> Baru</a>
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

    <form method="post" action="yys_tahun.php" id="formTahunSimpan">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <input type="hidden" name="id" value="<?= (int) $isian['id'] ?>">
      <div class="form-grid">
        <div>
          <label class="f" for="nama">Tahun Ajaran *</label>
          <input type="text" id="nama" name="nama" required maxlength="20" value="<?= e((string) $isian['nama']) ?>" placeholder="2025/2026">
        </div>
        <div>
          <label class="f">Status</label>
          <div class="radio-baris">
            <label><input type="radio" name="aktif" value="1" <?= (int) $isian['aktif'] === 1 ? 'checked' : '' ?>> Aktif</label>
            <label><input type="radio" name="aktif" value="0" <?= (int) $isian['aktif'] === 0 ? 'checked' : '' ?>> Tidak aktif</label>
          </div>
          <p class="hint">Hanya satu tahun ajaran sebaiknya ditandai aktif.</p>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> <?= (int) $isian['id'] > 0 ? 'Simpan Perubahan' : 'Tambah Tahun Ajaran' ?></button>
        </div>
      </div>
    </form>
  </div>
</div>
<?php
page_bottom();
