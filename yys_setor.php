<?php
/**
 * Bendahara Yayasan — TRANSAKSI SETOR KE YAYASAN.
 * Bendahara menyetorkan hasil tagihan siswa ke yayasan. Setiap setoran punya bukti
 * (kwitansi setoran) dan saldo bendahara = penerimaan tagihan - setoran.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('yayasan');

$aksi = (string) ($_POST['aksi'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $aksi === 'hapus') {
    csrf_guard();
    $id = (int) ($_POST['id'] ?? 0);
    $s = yys_setor_by_id($id);
    if (!$s) {
        flash('Data setoran itu tidak ditemukan (mungkin sudah dihapus).', 'warn');
        redirect('yys_setor.php');
    }
    q('DELETE FROM yys_setor WHERE id = ?', [$id]);
    flash('Setoran ' . yys_no_setor($s) . ' (' . rp($s['jumlah']) . ') sudah dihapus. Saldo bendahara kembali bertambah.', 'ok');
    redirect('yys_setor.php');
}

$f = yys_setor_filter();
$daftar = yys_setor_list($f, 400);
$ringkas = yys_setor_ringkas($f);
$ringkasSemua = yys_setor_ringkas();
$danaKel = yys_dana_kelompok();

page_top('Setor ke Yayasan', 'Setoran hasil tagihan siswa dari bendahara ke yayasan');
?>
<div class="grid g4">
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic g"><?= ikon('send', 22) ?></div>
      <div>
        <div class="stat-num"><?= (int) $ringkas['baris'] ?> setoran</div>
        <div class="stat-lbl">Setoran yang tampil</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic s"><?= ikon('out', 22) ?></div>
      <div>
        <div class="stat-num"><?= e(rp($ringkas['total'])) ?></div>
        <div class="stat-lbl">Jumlah disetorkan (yang tampil)</div>
      </div>
    </div>
  </div>
  <?php foreach (YYS_KELOMPOK as $k => $lbl): ?>
    <div class="card card-tight">
      <div class="stat">
        <div class="stat-ic <?= $k === 'yayasan' ? 'g' : 's' ?>"><?= ikon('wallet', 22) ?></div>
        <div>
          <div class="stat-num"><?= e(rp(yys_saldo($k))) ?></div>
          <div class="stat-lbl">Saldo <?= e($lbl) ?></div>
          <div class="stat-hint">Penerimaan <?= e(rp($danaKel[$k]['penerimaan'])) ?>
            &middot; disetor <?= e(rp($danaKel[$k]['setor'])) ?> = <?= e($lbl) ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Daftar Setoran</h2>
      <p>Total seluruh setoran <b><?= e(rp($ringkasSemua['total'])) ?></b> dalam
        <?= (int) $ringkasSemua['baris'] ?> transaksi &mdash; dipisah menjadi
        <b><?= e(rp($danaKel['yayasan']['setor'])) ?></b> setoran ke Yayasan (Prota &amp; Infaq) dan
        <b><?= e(rp($danaKel['madrasah']['setor'])) ?></b> setoran ke Madrasah (dana lainnya).
        Saldo masing-masing kelompok dihitung dari penerimaannya sendiri.</p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="yys_laporan.php?lapor=saldo"><?= ikon('report', 15) ?> Laporan Saldo</a>
      <a class="btn btn-primary btn-sm" href="yys_setor_form.php"><?= ikon('plus', 15) ?> Setoran Baru</a>
    </div>
  </div>

  <form class="filterbar mb16" method="get" action="yys_setor.php">
    <div>
      <label class="f" for="fKelompok">Disetorkan Ke</label>
      <select id="fKelompok" name="kelompok" data-auto>
        <option value="">Semua tujuan</option>
        <?php foreach (YYS_KELOMPOK as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $f['kelompok'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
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
      <label class="f" for="fCari">Cari</label>
      <input type="search" id="fCari" name="cari" value="<?= e($f['cari']) ?>" placeholder="penerima / keterangan">
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
      <?php if ($f['dari'] !== '' || $f['sampai'] !== '' || $f['cari'] !== '' || $f['kelompok'] !== ''): ?>
        <a class="btn btn-ghost btn-sm" href="yys_setor.php">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (!$daftar): ?>
    <div class="empty">
      <?= ikon('send', 40) ?>
      <h3>Belum ada setoran</h3>
      <p>Catat setoran hasil tagihan siswa ke yayasan, lalu cetak bukti setorannya.</p>
      <a class="btn btn-primary" href="yys_setor_form.php"><?= ikon('plus', 15) ?> Setoran Baru</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl" id="tblSetor">
        <thead>
          <tr>
            <th style="width:52px">No</th>
            <th>No. Bukti</th>
            <th>Tanggal</th>
            <th>Disetorkan Ke</th>
            <th>Penerima</th>
            <th>Keterangan</th>
            <th>Petugas</th>
            <th class="num">Jumlah</th>
            <th class="right" style="width:180px">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($daftar as $i => $s): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td class="mono"><?= e(yys_no_setor($s)) ?></td>
              <td class="nowrap"><?= e(tanggal_id((string) $s['tanggal'])) ?>
                <span class="tbl-sub"><?= e(hari_id((string) $s['tanggal'])) ?></span></td>
              <td><span class="pill <?= e(yys_kelompok_pil((string) ($s['kelompok'] ?? ''))) ?>"><?= e(yys_kelompok_label((string) ($s['kelompok'] ?? ''))) ?></span></td>
              <td><?= e((string) ($s['penerima'] ?? '') !== '' ? (string) $s['penerima'] : '-') ?></td>
              <td><?= e((string) ($s['keterangan'] ?? '') !== '' ? (string) $s['keterangan'] : '-') ?></td>
              <td><?= e((string) ($s['petugas'] ?? '') !== '' ? (string) $s['petugas'] : '-') ?></td>
              <td class="num money minus"><?= e(r0($s['jumlah'])) ?></td>
              <td>
                <div class="row-actions">
                  <a class="btn btn-ghost btn-sm" href="yys_kwitansi_setor.php?id=<?= (int) $s['id'] ?>"><?= ikon('print', 14) ?> Bukti</a>
                  <a class="btn btn-ghost btn-sm" href="yys_setor_form.php?id=<?= (int) $s['id'] ?>"><?= ikon('edit', 14) ?> Ubah</a>
                  <form method="post" action="yys_setor.php" data-confirm="Hapus setoran <?= e(yys_no_setor($s)) ?> (<?= e(rp($s['jumlah'])) ?>)?">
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
            <td colspan="7">JUMLAH YANG TAMPIL</td>
            <td class="num"><?= e(r0($ringkas['total'])) ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php
page_bottom();
