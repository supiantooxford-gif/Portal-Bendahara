<?php
/**
 * Transaksi: daftar pemasukan & pengeluaran (tambah/ubah lewat mdr_transaksi_form.php,
 * hapus langsung dari daftar).
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('madrasah');

// ---------------- aksi hapus ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'hapus') {
    csrf_guard();
    $id = (int) ($_POST['id'] ?? 0);
    $t = transaksi_by_id($id);
    if (!$t) {
        flash('Transaksi itu tidak ditemukan (mungkin sudah dihapus).', 'warn');
        redirect('mdr_transaksi.php');
    }
    q('DELETE FROM mdr_transaksi WHERE id = ?', [$id]);
    flash('Transaksi ' . tanggal_id((string) $t['tanggal']) . ' (' . jenis_transaksi_label((string) $t['jenis'])
        . ' ' . rp($t['jumlah']) . ') sudah dihapus. Saldo kas ikut menyesuaikan.', 'ok');

    // Kembali ke daftar DENGAN saringan yang sedang dilihat (nilai diperiksa ulang di server).
    $aktif = [];
    if (isset(JENIS_TRANSAKSI[(string) ($_POST['jenis'] ?? '')])) {
        $aktif['jenis'] = (string) $_POST['jenis'];
    }
    if (mdr_kategori_sah((string) ($_POST['kategori'] ?? ''))) {
        $aktif['kategori'] = (string) $_POST['kategori'];
    }
    foreach (['dari', 'sampai'] as $k) {
        $v = tgl_ok($_POST[$k] ?? '');
        if ($v !== null) {
            $aktif[$k] = $v;
        }
    }
    $cari = trim((string) ($_POST['cari'] ?? ''));
    if ($cari !== '') {
        $aktif['cari'] = function_exists('mb_substr') ? mb_substr($cari, 0, 100) : substr($cari, 0, 100);
    }
    redirect('mdr_transaksi.php' . ($aktif ? '?' . http_build_query($aktif) : ''));
}

$f = transaksi_filter();
// Batas tampil dinaikkan menjadi 1.000 baris: sebelumnya 300 sehingga pemilik yang punya >300
// transaksi melihat daftarnya terpotong tanpa keterangan (kepala kartu tetap menyebut jumlah
// SELURUH baris yang cocok saringan). Bila suatu saat masih terpotong, keterangannya ditulis jujur
// di kepala kartu (lihat $terpotong di bawah).
$baris = transaksi_list($f, 1000);
$terpotong = (int) $ringkas['baris'] > count($baris);
$ringkas = transaksi_ringkas($f);
$perKategori = transaksi_ringkas_kategori($f);
$saldoKat = saldo_kas_kategori();
$kembali = 'mdr_transaksi.php';

page_top('Transaksi', 'Catatan pemasukan & pengeluaran ' . nama_lembaga());
?>
<div class="grid g2">
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic g"><?= ikon('in', 22) ?></div>
      <div>
        <div class="stat-num"><?= e(rp($ringkas['pemasukan'])) ?></div>
        <div class="stat-lbl">Jumlah pemasukan yang tampil</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic p"><?= ikon('out', 22) ?></div>
      <div>
        <div class="stat-num"><?= e(rp($ringkas['pengeluaran'])) ?></div>
        <div class="stat-lbl">Jumlah pengeluaran yang tampil</div>
      </div>
    </div>
  </div>
</div>

<div class="grid g2">
  <?php foreach (MDR_KATEGORI as $k => $lbl): ?>
    <div class="card card-tight">
      <div class="stat">
        <div class="stat-ic <?= $k === 'bos' ? 'g' : 's' ?>"><?= ikon('coins', 22) ?></div>
        <div>
          <div class="stat-num"><?= e(rp($perKategori[$k]['saldo'])) ?></div>
          <div class="stat-lbl"><?= e($lbl) ?> — selisih yang tampil
            (masuk <?= e(rp($perKategori[$k]['pemasukan'])) ?> &middot; keluar <?= e(rp($perKategori[$k]['pengeluaran'])) ?>)</div>
          <div class="stat-hint">Saldo kategori (seluruh waktu): <b><?= e(rp($saldoKat[$k])) ?></b>
            &middot; <?= (int) $perKategori[$k]['baris'] ?> transaksi tampil</div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Daftar Transaksi</h2>
      <p><?= $terpotong
            ? '<b>' . count($baris) . '</b> dari <b>' . (int) $ringkas['baris'] . '</b> transaksi ditampilkan — persempit dengan saringan di bawah untuk melihat sisanya. Selisih'
            : '<b>' . (int) $ringkas['baris'] . '</b> transaksi yang tampil. Selisih' ?>
        <b><?= e(rp($ringkas['saldo'])) ?></b> (pemasukan - pengeluaran).
        Saldo kas keseluruhan (termasuk pelunasan hutang/piutang)
        <b><?= e(rp(saldo_kas())) ?></b> &mdash; terdiri dari
        <b><?= e(rp($saldoKat['bos'])) ?></b> Dana BOS dan
        <b><?= e(rp($saldoKat['madrasah'])) ?></b> Dana Madrasah.</p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="mdr_kas.php"><?= ikon('coins', 15) ?> Saldo Kas</a>
      <a class="btn btn-primary btn-sm" href="mdr_transaksi_form.php"><?= ikon('plus', 15) ?> Transaksi Baru</a>
    </div>
  </div>

  <form class="filterbar mb16" method="get" action="mdr_transaksi.php">
    <div>
      <label class="f" for="fKategori">Kategori Dana</label>
      <select id="fKategori" name="kategori" data-auto>
        <option value="">Semua kategori</option>
        <?php foreach (MDR_KATEGORI as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $f['kategori'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="f" for="fJenis">Jenis</label>
      <select id="fJenis" name="jenis" data-auto>
        <option value="">Semua jenis</option>
        <?php foreach (JENIS_TRANSAKSI as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $f['jenis'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="f" for="fDari">Dari Tanggal</label>
      <input type="date" id="fDari" name="dari" value="<?= e($f['dari']) ?>">
    </div>
    <div>
      <label class="f" for="fSampai">Sampai Tanggal</label>
      <input type="date" id="fSampai" name="sampai" value="<?= e($f['sampai']) ?>">
    </div>
    <div>
      <label class="f" for="fCari">Cari Keterangan</label>
      <input type="search" id="fCari" name="cari" value="<?= e($f['cari']) ?>" placeholder="kata kunci">
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
      <?php if ($f['jenis'] !== '' || $f['kategori'] !== '' || $f['dari'] !== '' || $f['sampai'] !== '' || $f['cari'] !== ''): ?>
        <a class="btn btn-ghost btn-sm" href="mdr_transaksi.php">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (!$baris): ?>
    <div class="empty">
      <?= ikon('swap', 40) ?>
      <h3>Belum ada transaksi yang cocok</h3>
      <p>Catat pemasukan atau pengeluaran pertama Anda, atau ubah saringan di atas.</p>
      <a class="btn btn-primary" href="mdr_transaksi_form.php"><?= ikon('plus', 15) ?> Transaksi Baru</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th style="width:52px">No</th>
            <th>Tanggal</th>
            <th>Kategori Dana</th>
            <th>Jenis</th>
            <th>Keterangan</th>
            <th class="num">Jumlah</th>
            <th class="right" style="width:120px">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($baris as $i => $t): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td class="nowrap"><?= e(tanggal_id((string) $t['tanggal'])) ?><span class="tbl-sub"><?= e(hari_id((string) $t['tanggal'])) ?></span></td>
              <td><span class="pill <?= e(mdr_kategori_pil((string) ($t['kategori'] ?? ''))) ?>"><?= e(mdr_kategori_label((string) ($t['kategori'] ?? ''))) ?></span></td>
              <td><span class="pill <?= e(jenis_transaksi_pil((string) $t['jenis'])) ?>"><?= e(jenis_transaksi_label((string) $t['jenis'])) ?></span></td>
              <td><?= e((string) $t['keterangan']) ?></td>
              <td class="num money <?= (string) $t['jenis'] === 'pemasukan' ? 'plus' : 'minus' ?>"><?= e(rp($t['jumlah'])) ?></td>
              <td>
                <div class="row-actions">
                  <a class="btn btn-ghost btn-sm" href="mdr_transaksi_form.php?id=<?= (int) $t['id'] ?>"><?= ikon('edit', 14) ?> Ubah</a>
                  <form method="post" action="mdr_transaksi.php" data-confirm="Hapus transaksi <?= e(tanggal_id((string) $t['tanggal'])) ?> (<?= e(jenis_transaksi_label((string) $t['jenis'])) ?> <?= e(rp($t['jumlah'])) ?>)? Saldo kas akan menyesuaikan.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                    <input type="hidden" name="kategori" value="<?= e($f['kategori']) ?>">
                    <input type="hidden" name="jenis" value="<?= e($f['jenis']) ?>">
                    <input type="hidden" name="dari" value="<?= e($f['dari']) ?>">
                    <input type="hidden" name="sampai" value="<?= e($f['sampai']) ?>">
                    <input type="hidden" name="cari" value="<?= e($f['cari']) ?>">
                    <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 14) ?> Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="5">JUMLAH YANG TAMPIL</td>
            <td class="num"><?= e(rp($ringkas['saldo'])) ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php
page_bottom();
