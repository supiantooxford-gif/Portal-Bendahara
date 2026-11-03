<?php
/**
 * Bendahara Yayasan — JENIS TAGIHAN / PEMBAYARAN.
 * Contoh: Registrasi, Map Raport, Trening Putra, Trening Putri, Program Tahunan, Infaq.
 * Nominal setiap tagihan diatur PER KELAS (dan per tahun ajaran) pada halaman
 * "Seting Nominal per Kelas" (yys_tagihan_nominal.php).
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
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));
        $aktif = (int) ($_POST['aktif'] ?? 1) === 1 ? 1 : 0;
        $kelompok = yys_kelompok_baku((string) ($_POST['kelompok'] ?? YYS_KELOMPOK_BAWAAN));
        if ($nama === '') {
            $galat[] = 'Nama tagihan wajib diisi.';
        }
        if (function_exists('mb_substr')) {
            $nama = mb_substr($nama, 0, 60);
            $keterangan = mb_substr($keterangan, 0, 200);
        } else {
            $nama = substr($nama, 0, 60);
            $keterangan = substr($keterangan, 0, 200);
        }
        if (yys_tagihan_ganda($nama, $id)) {
            $galat[] = 'Nama tagihan itu sudah ada.';
        }
        if (!$galat) {
            $now = date('Y-m-d H:i:s');
            if ($id > 0) {
                if (!yys_tagihan_by_id($id)) {
                    flash('Jenis tagihan itu tidak ditemukan.', 'warn');
                    redirect('yys_tagihan.php');
                }
                q('UPDATE yys_tagihan SET nama = ?, keterangan = ?, kelompok = ?, aktif = ?, diubah = ? WHERE id = ?',
                    [$nama, $keterangan, $kelompok, $aktif, $now, $id]);
                flash('Jenis tagihan ' . $nama . ' berhasil diperbarui.', 'ok');
            } else {
                q('INSERT INTO yys_tagihan (nama, keterangan, urutan, kelompok, aktif, dibuat, diubah) VALUES (?,?,?,?,?,?,?)',
                    [$nama, $keterangan, yys_urutan_baru('yys_tagihan'), $kelompok, $aktif, $now, $now]);
                flash('Jenis tagihan ' . $nama . ' berhasil ditambahkan. Atur nominalnya per kelas.', 'ok');
            }
            redirect('yys_tagihan.php');
        }
    }

    if ($aksi === 'aktif') {
        $id = (int) ($_POST['id'] ?? 0);
        $t = yys_tagihan_by_id($id);
        if (!$t) {
            flash('Jenis tagihan itu tidak ditemukan.', 'warn');
        } else {
            $baru = (int) $t['aktif'] === 1 ? 0 : 1;
            q('UPDATE yys_tagihan SET aktif = ?, diubah = ? WHERE id = ?', [$baru, date('Y-m-d H:i:s'), $id]);
            flash('Jenis tagihan ' . (string) $t['nama'] . ' sekarang ' . ($baru === 1 ? 'AKTIF' : 'NONAKTIF')
                . '. Tagihan yang dinonaktifkan tidak lagi muncul pada pembayaran baru.', 'ok');
        }
        redirect('yys_tagihan.php');
    }

    if ($aksi === 'geser') {
        yys_geser('yys_tagihan', (int) ($_POST['id'] ?? 0), (string) ($_POST['arah'] ?? 'naik'));
        redirect('yys_tagihan.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $t = yys_tagihan_by_id($id);
        if (!$t) {
            flash('Jenis tagihan itu tidak ditemukan.', 'warn');
        } else {
            $jml = (int) val('SELECT COUNT(*) FROM yys_pembayaran WHERE tagihan_id = ?', [$id]);
            q('DELETE FROM yys_tagihan WHERE id = ?', [$id]);
            flash('Jenis tagihan ' . (string) $t['nama'] . ' sudah dihapus'
                . ($jml > 0 ? ' (setingan nominalnya ikut terhapus). Kwitansi '
                    . $jml . ' pembayaran lama tetap dapat dicetak karena nama tagihannya tersimpan pada kwitansi.' : '.'), 'ok');
        }
        redirect('yys_tagihan.php');
    }
}

$taAktif = yys_tahun_aktif();
$taId = $taAktif ? (int) $taAktif['id'] : 0;
$kelasSemua = yys_kelas_list(true);
$daftar = all('SELECT t.*,
                      (SELECT COUNT(*) FROM yys_pembayaran p WHERE p.tagihan_id = t.id) AS jml_bayar,
                      (SELECT COALESCE(SUM(p.jumlah),0) FROM yys_pembayaran p WHERE p.tagihan_id = t.id) AS total_bayar,
                      (SELECT COUNT(*) FROM yys_tagihan_kelas tk WHERE tk.tagihan_id = t.id AND tk.nominal > 0) AS jml_kelas
               FROM yys_tagihan t ORDER BY t.urutan ASC, t.nama ASC, t.id ASC');

$editRow = ($edit > 0 && !$galat) ? yys_tagihan_by_id($edit) : null;
$isian = $galat ? [
    'id' => (int) ($_POST['id'] ?? 0),
    'nama' => (string) ($_POST['nama'] ?? ''),
    'keterangan' => (string) ($_POST['keterangan'] ?? ''),
    'kelompok' => yys_kelompok_baku((string) ($_POST['kelompok'] ?? YYS_KELOMPOK_BAWAAN)),
    'aktif' => (int) ($_POST['aktif'] ?? 1),
] : [
    'id' => (int) ($editRow['id'] ?? 0),
    'nama' => (string) ($editRow['nama'] ?? ''),
    'keterangan' => (string) ($editRow['keterangan'] ?? ''),
    'kelompok' => yys_kelompok_baku($editRow['kelompok'] ?? YYS_KELOMPOK_BAWAAN),
    'aktif' => (int) ($editRow['aktif'] ?? 1),
];

page_top('Jenis Tagihan', 'Daftar tagihan/pembayaran siswa & nominal per kelas');
?>
<div class="grid g21">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Daftar Jenis Tagihan</h2>
        <p><?= count($daftar) ?> jenis tagihan. Nominal diatur per kelas pada kolom Aksi
          (contoh: Registrasi, Map Raport, Trening Putra, Trening Putri, Program Tahunan, Infaq).</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="yys_laporan.php?lapor=jenis"><?= ikon('report', 15) ?> Laporan Tagihan</a>
    </div>

    <?php if (!$daftar): ?>
      <div class="empty">
        <?= ikon('tag', 40) ?>
        <h3>Belum ada jenis tagihan</h3>
        <p>Tambahkan jenis tagihan terlebih dahulu, lalu tentukan nominalnya untuk setiap kelas.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl" id="tblTagihan">
          <thead>
            <tr>
              <th style="width:52px">No</th>
              <th>Nama Tagihan</th>
              <th>Kelompok Dana</th>
              <th>Keterangan</th>
              <th class="num">Kelas Berisi Nominal</th>
              <th class="num">Pembayaran</th>
              <th>Status</th>
              <th class="right" style="width:280px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftar as $i => $t): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td><b><?= e((string) $t['nama']) ?></b>
                  <?php $posNama = yys_pos_kunci((string) $t['nama']); ?>
                  <?php if ($posNama !== ''): ?><span class="tbl-sub">pos: <?= e((string) YYS_POS_LAPORAN[$posNama]['label']) ?></span><?php endif; ?></td>
                <td><span class="pill <?= e(yys_kelompok_pil((string) ($t['kelompok'] ?? ''))) ?>"><?= e(yys_kelompok_label((string) ($t['kelompok'] ?? ''))) ?></span></td>
                <td><?= e((string) ($t['keterangan'] ?? '') !== '' ? (string) $t['keterangan'] : '-') ?></td>
                <td class="num"><?= (int) $t['jml_kelas'] ?> / <?= count($kelasSemua) ?>
                  <?php $ringSas = yys_sasaran_ringkas((int) $t['id'], $taId); ?>
                  <?php if ($ringSas !== ''): ?><span class="tbl-sub"><?= e($ringSas) ?></span><?php endif; ?></td>
                <td class="num"><?= (int) $t['jml_bayar'] ?><span class="tbl-sub"><?= e(rp($t['total_bayar'])) ?></span></td>
                <td><span class="pill <?= (int) $t['aktif'] === 1 ? 'pill-ok' : 'pill-gray' ?>"><?= (int) $t['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                <td>
                  <div class="row-actions">
                    <form method="post" action="yys_tagihan.php">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="geser">
                      <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                      <button class="btn btn-ghost btn-sm" type="submit" name="arah" value="naik" title="Naikkan"><?= ikon('up', 14) ?></button>
                      <button class="btn btn-ghost btn-sm" type="submit" name="arah" value="turun" title="Turunkan"><?= ikon('down', 14) ?></button>
                    </form>
                    <a class="btn btn-primary btn-sm" href="yys_tagihan_nominal.php?id=<?= (int) $t['id'] ?><?= $taId > 0 ? '&ta=' . $taId : '' ?>"><?= ikon('tag', 14) ?> Seting Nominal</a>
                    <a class="btn btn-ghost btn-sm" href="yys_tagihan.php?edit=<?= (int) $t['id'] ?>#formTagihan"><?= ikon('edit', 14) ?> Ubah</a>
                    <form method="post" action="yys_tagihan.php">
                      <?= csrf_field() ?>
                      <input type="hidden" name="aksi" value="aktif">
                      <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                      <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $t['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                    <form method="post" action="yys_tagihan.php" data-confirm="Hapus jenis tagihan <?= e((string) $t['nama']) ?> beserta setingan nominalnya?">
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
          <tfoot>
            <tr>
              <td colspan="5">JUMLAH</td>
              <td class="num"><?= e(rp(array_sum(array_map(static fn($x) => (int) $x['total_bayar'], $daftar)))) ?></td>
              <td colspan="2">Total pembayaran seluruh tagihan</td>
            </tr>
          </tfoot>
        </table>
      </div>
    <?php endif; ?>

    <div class="divider"></div>
    <p class="hint mb0">Tagihan dinonaktifkan = tidak lagi ditawarkan pada pembayaran baru, tetapi
      tagihan lampau tetap tampil pada kwitansi, laporan, dan rincian tagihan siswa.</p>
  </div>

  <div class="card" id="formTagihan">
    <div class="card-head">
      <div>
        <h2><?= (int) $isian['id'] > 0 ? 'Ubah Jenis Tagihan' : 'Tambah Jenis Tagihan' ?></h2>
        <p>Setiap kelas boleh punya nominal berbeda untuk tagihan yang sama.</p>
      </div>
      <?php if ((int) $isian['id'] > 0): ?>
        <a class="btn btn-ghost btn-sm" href="yys_tagihan.php"><?= ikon('plus', 15) ?> Baru</a>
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

    <form method="post" action="yys_tagihan.php" id="formTagihanSimpan">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <input type="hidden" name="id" value="<?= (int) $isian['id'] ?>">
      <div class="form-grid">
        <div>
          <label class="f" for="nama">Nama Tagihan / Pembayaran *</label>
          <input type="text" id="nama" name="nama" required maxlength="60" value="<?= e((string) $isian['nama']) ?>" placeholder="mis. Registrasi">
        </div>
        <div>
          <label class="f" for="keterangan">Keterangan</label>
          <input type="text" id="keterangan" name="keterangan" maxlength="200" value="<?= e((string) $isian['keterangan']) ?>" placeholder="mis. dibayar sekali saat daftar ulang">
        </div>
        <div>
          <label class="f">Kelompok Dana *</label>
          <div class="radio-baris kolom">
            <?php foreach (YYS_KELOMPOK as $k => $lbl): ?>
              <label><input type="radio" name="kelompok" value="<?= e($k) ?>"
                <?= ($isian['kelompok'] ?? YYS_KELOMPOK_BAWAAN) === $k ? 'checked' : '' ?>>
                <?= e($lbl) ?><?= $k === 'yayasan' ? ' (Prota &amp; Infaq)' : ' (sisa dana madrasah)' ?></label>
            <?php endforeach; ?>
          </div>
          <p class="hint">Menentukan uang tagihan ini disetorkan ke <b>Yayasan</b> atau menjadi
            <b>saldo madrasah</b>. Prota &amp; Infaq otomatis "Setoran ke Yayasan".</p>
        </div>

        <div>
          <label class="f">Status</label>
          <div class="radio-baris">
            <label><input type="radio" name="aktif" value="1" <?= (int) $isian['aktif'] === 1 ? 'checked' : '' ?>> Aktif</label>
            <label><input type="radio" name="aktif" value="0" <?= (int) $isian['aktif'] === 0 ? 'checked' : '' ?>> Nonaktif</label>
          </div>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> <?= (int) $isian['id'] > 0 ? 'Simpan Perubahan' : 'Tambah Tagihan' ?></button>
        </div>
      </div>
    </form>

    <div class="divider"></div>
    <p class="sm mut mb0">Setelah tagihan dibuat, buka <b>Seting Nominal</b> untuk menentukan
      besaran tagihan tiap kelas pada tahun ajaran tertentu.</p>
  </div>
</div>
<?php
page_bottom();
