<?php
/**
 * Bendahara Yayasan — DATA SISWA.
 * Daftar siswa beserta kelas & tagihannya. Data dapat diisi manual atau diimpor dari
 * berkas Excel/CSV hasil ekspor aplikasi e-GURU.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('yayasan');

$aksi = (string) ($_POST['aksi'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $aksi === 'hapus') {
    csrf_guard();
    $id = (int) ($_POST['id'] ?? 0);
    $s = yys_siswa_by_id($id);
    if (!$s) {
        flash('Data siswa itu tidak ditemukan (mungkin sudah dihapus).', 'warn');
        redirect('yys_siswa.php');
    }
    $jmlBayar = (int) val('SELECT COUNT(*) FROM yys_pembayaran WHERE siswa_id = ?', [$id]);
    q('DELETE FROM yys_siswa WHERE id = ?', [$id]);
    flash('Siswa ' . (string) $s['nama'] . ' sudah dihapus'
        . ($jmlBayar > 0 ? ' beserta ' . $jmlBayar . ' catatan pembayarannya.' : '.'), 'ok');
    redirect('yys_siswa.php');
}

$f = yys_siswa_filter();
$daftar = yys_siswa_list($f, 500);
$ringkas = yys_siswa_ringkas($f);
$taId = yys_tahun_id_aktif();
$taNama = yys_tahun_nama($taId);

// Saringan tagihan: hanya siswa yang masih punya sisa pada tagihan itu (dilakukan SEBELUM
// ringkasan dihitung supaya angka pada kartu sama dengan isi tabel).
if ((int) $f['tagihan'] > 0) {
    $saring = [];
    foreach ($daftar as $s) {
        $sisa = 0;
        foreach (yys_tagihan_siswa($s, $taId) as $t) {
            if ((int) $t['tagihan_id'] === (int) $f['tagihan'] && $t['ada']) {
                $sisa = (int) $t['sisa'];
            }
        }
        if ($sisa > 0) {
            $saring[] = $s;
        }
    }
    $daftar = $saring;
}

// Ringkasan tagihan (dihitung untuk siswa yang tampil saja, agar tidak membebani halaman).
$totalNominal = 0;
$totalBayar = 0;
foreach ($daftar as $s) {
    $r = yys_siswa_tagihan_ringkas($s, $taId);
    $totalNominal += (int) $r['nominal'];
    $totalBayar += (int) $r['terbayar'];
}

$qsCetak = $f;
page_top('Data Siswa', 'Siswa Bendahara Yayasan & tagihannya (T.A. ' . $taNama . ')');
?>
<div class="grid g4">
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic g"><?= ikon('users', 22) ?></div>
      <div>
        <div class="stat-num"><?= (int) $ringkas['aktif'] ?> siswa</div>
        <div class="stat-lbl">Siswa aktif pada daftar ini</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic s"><?= ikon('tag', 22) ?></div>
      <div>
        <div class="stat-num"><?= e(rp($totalNominal)) ?></div>
        <div class="stat-lbl">Total tagihan siswa yang tampil</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic p"><?= ikon('in', 22) ?></div>
      <div>
        <div class="stat-num"><?= e(rp($totalBayar)) ?></div>
        <div class="stat-lbl">Sudah dibayar</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic p"><?= ikon('alert', 22) ?></div>
      <div>
        <div class="stat-num"><?= e(rp(max(0, $totalNominal - $totalBayar))) ?></div>
        <div class="stat-lbl">Sisa tagihan</div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Daftar Siswa</h2>
      <p><?= count($daftar) ?> siswa ditampilkan
        (<?= (int) $ringkas['laki'] ?> laki-laki, <?= (int) $ringkas['perempuan'] ?> perempuan).
        Tagihan dihitung dari nominal kelas tiap siswa pada T.A. <?= e($taNama) ?>.</p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="yys_siswa_import.php"><?= ikon('upload', 15) ?> Impor dari e-GURU</a>
      <a class="btn btn-primary btn-sm" href="yys_siswa_edit.php"><?= ikon('plus', 15) ?> Tambah Siswa</a>
    </div>
  </div>

  <form class="filterbar mb16" method="get" action="yys_siswa.php">
    <div>
      <label class="f" for="fKelas">Kelas</label>
      <select id="fKelas" name="kelas" data-auto>
        <option value="">Semua kelas</option>
        <?php foreach (yys_kelas_list() as $k): ?>
          <option value="<?= (int) $k['id'] ?>" <?= (int) $f['kelas'] === (int) $k['id'] ? 'selected' : '' ?>><?= e((string) $k['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="f" for="fStatus">Status</label>
      <select id="fStatus" name="status" data-auto>
        <option value="">Semua status</option>
        <?php foreach (YYS_STATUS_SISWA as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="f" for="fTagihan">Saringan Tagihan</label>
      <select id="fTagihan" name="tagihan" data-auto>
        <option value="">Semua tagihan</option>
        <?php foreach (yys_tagihan_list(true) as $t): ?>
          <option value="<?= (int) $t['id'] ?>" <?= (int) $f['tagihan'] === (int) $t['id'] ? 'selected' : '' ?>><?= e((string) $t['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <p class="hint">Menampilkan hanya siswa yang masih memiliki sisa pada tagihan itu.</p>
    </div>
    <div>
      <label class="f" for="fCari">Cari</label>
      <input type="search" id="fCari" name="cari" value="<?= e($f['cari']) ?>" placeholder="nama / NIS / NISN / wali">
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
      <?php if ($f['cari'] !== '' || $f['kelas'] > 0 || $f['status'] !== '' || $f['tagihan'] > 0): ?>
        <a class="btn btn-ghost btn-sm" href="yys_siswa.php">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (!$daftar): ?>
    <div class="empty">
      <?= ikon('users', 40) ?>
      <h3>Belum ada siswa yang cocok</h3>
      <p>Impor data dari e-GURU (Excel/CSV) atau tambahkan siswa secara manual.</p>
      <a class="btn btn-primary" href="yys_siswa_edit.php"><?= ikon('plus', 15) ?> Tambah Siswa</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl" id="tblSiswa">
        <thead>
          <tr>
            <th style="width:52px">No</th>
            <th>Nama Siswa</th>
            <th>NIS / NISN</th>
            <th>Kelas</th>
            <th>JK</th>
            <th class="num">Tagihan</th>
            <th class="num">Dibayar</th>
            <th class="num">Sisa</th>
            <th>Status</th>
            <th class="right" style="width:210px">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftar as $i => $s): ?>
            <?php
              $r = yys_siswa_tagihan_ringkas($s, $taId);
              $statusBayar = $r['nominal'] <= 0 ? 'belum' : ($r['sisa'] <= 0 ? 'lunas' : ($r['terbayar'] > 0 ? 'sebagian' : 'belum'));
            ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td>
                <b><?= e((string) $s['nama']) ?></b>
                <?php if ((string) ($s['nama_wali'] ?? '') !== ''): ?>
                  <span class="tbl-sub">Wali: <?= e((string) $s['nama_wali']) ?></span>
                <?php endif; ?>
              </td>
              <td class="nowrap"><?= e((string) ($s['nis'] ?? '') !== '' ? (string) $s['nis'] : '-') ?>
                <span class="tbl-sub"><?= e((string) ($s['nisn'] ?? '') !== '' ? (string) $s['nisn'] : '-') ?></span></td>
              <td><?= e((string) ($s['kelas_nama'] ?? '-')) ?></td>
              <td><?= e((string) ($s['jenis_kelamin'] ?? '') !== '' ? (YYS_JK[(string) $s['jenis_kelamin']] ?? (string) $s['jenis_kelamin']) : '-') ?></td>
              <td class="num money"><?= e(r0($r['nominal'])) ?></td>
              <td class="num money"><?= e(r0($r['terbayar'])) ?></td>
              <td class="num money <?= $r['sisa'] > 0 ? 'minus' : '' ?>"><?= e(r0($r['sisa'])) ?></td>
              <td><span class="pill <?= e(yys_status_pil($statusBayar)) ?>"><?= e(yys_status_label($statusBayar)) ?></span></td>
              <td>
                <div class="row-actions">
                  <a class="btn btn-primary btn-sm" href="yys_siswa_tagihan.php?id=<?= (int) $s['id'] ?>"><?= ikon('receipt', 14) ?> Tagihan</a>
                  <a class="btn btn-ghost btn-sm" href="yys_siswa_edit.php?id=<?= (int) $s['id'] ?>"><?= ikon('edit', 14) ?> Ubah</a>
                  <form method="post" action="yys_siswa.php" data-confirm="Hapus siswa <?= e((string) $s['nama']) ?> beserta catatan pembayarannya?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                    <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 14) ?> Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="5">JUMLAH</td>
            <td class="num"><?= e(r0($totalNominal)) ?></td>
            <td class="num"><?= e(r0($totalBayar)) ?></td>
            <td class="num"><?= e(r0(max(0, $totalNominal - $totalBayar))) ?></td>
            <td colspan="2"><?= count($daftar) ?> siswa</td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php
page_bottom();
