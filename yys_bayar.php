<?php
/**
 * Bendahara Yayasan — DAFTAR TRANSAKSI PEMBAYARAN.
 * Setiap baris dapat dicetak kwitansinya. Pembayaran yang salah dapat dihapus
 * (sisa tagihan siswa otomatis dihitung ulang dari data pembayaran).
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('yayasan');

$aksi = (string) ($_POST['aksi'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $aksi === 'hapus') {
    csrf_guard();
    $id = (int) ($_POST['id'] ?? 0);
    $p = yys_pembayaran_by_id($id);
    if (!$p) {
        flash('Data pembayaran itu tidak ditemukan (mungkin sudah dihapus).', 'warn');
        redirect('yys_bayar.php');
    }
    q('DELETE FROM yys_pembayaran WHERE id = ?', [$id]);
    flash('Pembayaran ' . yys_no_kwitansi($p) . ' (' . rp($p['jumlah']) . ' a/n ' . (string) $p['siswa_nama']
        . ') sudah dihapus. Sisa tagihan siswa tersebut otomatis dihitung ulang.', 'ok');
    // Kembali dengan saringan yang sedang dilihat (nilai diperiksa ulang di server).
    $aktif = [];
    foreach (['cari' => 'cari', 'metode' => 'metode'] as $kt => $kp) {
        $v = trim((string) ($_POST[$kp] ?? ''));
        if ($v !== '') {
            $aktif[$kt] = function_exists('mb_substr') ? mb_substr($v, 0, 60) : substr($v, 0, 60);
        }
    }
    foreach (['kelas', 'tagihan', 'tahun'] as $k) {
        $v = (int) ($_POST[$k] ?? 0);
        if ($v > 0) {
            $aktif[$k] = $v;
        }
    }
    foreach (['dari', 'sampai'] as $k) {
        $v = tgl_ok($_POST[$k] ?? '');
        if ($v !== null) {
            $aktif[$k] = $v;
        }
    }
    redirect('yys_bayar.php' . ($aktif ? '?' . http_build_query($aktif) : ''));
}

$f = yys_pembayaran_filter();
$daftar = yys_pembayaran_list($f, 400);
$ringkas = yys_pembayaran_ringkas($f);
$taId = yys_tahun_id_aktif();

$qs = '?' . http_build_query(array_filter([
    'cari' => $f['cari'], 'kelas' => $f['kelas'], 'tagihan' => $f['tagihan'], 'tahun' => $f['tahun'],
    'metode' => $f['metode'], 'dari' => $f['dari'], 'sampai' => $f['sampai'],
], static fn($v) => (string) $v !== '' && (string) $v !== '0'));

page_top('Transaksi Pembayaran', 'Seluruh pembayaran tagihan siswa');
?>
<div class="grid g4">
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic g"><?= ikon('receipt', 22) ?></div>
      <div>
        <div class="stat-num"><?= (int) $ringkas['baris'] ?> transaksi</div>
        <div class="stat-lbl">Pembayaran yang tampil</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic s"><?= ikon('in', 22) ?></div>
      <div>
        <div class="stat-num"><?= e(rp($ringkas['total'])) ?></div>
        <div class="stat-lbl">Jumlah diterima</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic s"><?= ikon('coins', 22) ?></div>
      <div>
        <div class="stat-num"><?= (int) $ringkas['cash'] ?> / <?= (int) $ringkas['cicilan'] ?></div>
        <div class="stat-lbl">Cash / Cicilan</div>
      </div>
    </div>
  </div>
  <div class="card card-tight">
    <div class="stat">
      <div class="stat-ic p"><?= ikon('wallet', 22) ?></div>
      <div>
        <div class="stat-num"><?= e(rp(yys_saldo())) ?></div>
        <div class="stat-lbl">Saldo bendahara (setelah setoran)</div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Daftar Pembayaran</h2>
      <p><?= (int) $ringkas['baris'] ?> transaksi dari <?= (int) $ringkas['siswa'] ?> siswa.
        Total penerimaan seluruh tahun ajaran: <b><?= e(rp(yys_total_penerimaan())) ?></b>.</p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="yys_laporan.php?lapor=siswa"><?= ikon('report', 15) ?> Laporan</a>
      <a class="btn btn-primary btn-sm" href="yys_bayar_form.php"><?= ikon('plus', 15) ?> Pembayaran Baru</a>
    </div>
  </div>

  <form class="filterbar mb16" method="get" action="yys_bayar.php">
    <div>
      <label class="f" for="fTahun">Tahun Ajaran</label>
      <select id="fTahun" name="tahun" data-auto>
        <option value="">Semua tahun ajaran</option>
        <?php foreach (yys_tahun_list() as $t): ?>
          <option value="<?= (int) $t['id'] ?>" <?= (int) $f['tahun'] === (int) $t['id'] ? 'selected' : '' ?>><?= e((string) $t['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="f" for="fTagihan">Jenis Tagihan</label>
      <select id="fTagihan" name="tagihan" data-auto>
        <option value="">Semua tagihan</option>
        <?php foreach (yys_tagihan_list() as $t): ?>
          <option value="<?= (int) $t['id'] ?>" <?= (int) $f['tagihan'] === (int) $t['id'] ? 'selected' : '' ?>><?= e((string) $t['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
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
      <label class="f" for="fMetode">Metode</label>
      <select id="fMetode" name="metode" data-auto>
        <option value="">Semua metode</option>
        <?php foreach (YYS_METODE as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $f['metode'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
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
      <input type="search" id="fCari" name="cari" value="<?= e($f['cari']) ?>" placeholder="nama siswa / keterangan">
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
      <?php if ($qs !== '?'): ?>
        <a class="btn btn-ghost btn-sm" href="yys_bayar.php">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (!$daftar): ?>
    <div class="empty">
      <?= ikon('receipt', 40) ?>
      <h3>Belum ada pembayaran yang cocok</h3>
      <p>Catat pembayaran pertama, atau ubah saringan di atas.</p>
      <a class="btn btn-primary" href="yys_bayar_form.php"><?= ikon('plus', 15) ?> Pembayaran Baru</a>
    </div>
  <?php else: ?>
    <form method="get" action="yys_kwitansi_cetak.php" id="formCetakKwitansi" target="_blank"></form>
    <div class="baris-cetak mb16">
      <button class="btn btn-primary btn-sm" type="submit" form="formCetakKwitansi"><?= ikon('print', 15) ?> Cetak Kwitansi Terpilih</button>
      <span class="hint mb0">Centang satu atau beberapa pembayaran pada kolom paling kiri.
        Hasilnya 4 kwitansi per lembar A4.</span>
    </div>

    <div class="table-wrap">
      <table class="tbl" id="tblBayar">
        <thead>
          <tr>
            <th class="kol-centang"><input type="checkbox" id="centangSemuaKwitansi" title="Centang semua yang tampil"></th>
            <th style="width:52px">No</th>
            <th>No. Kwitansi</th>
            <th>Tanggal</th>
            <th>Siswa</th>
            <th>Kelas</th>
            <th>Jenis Tagihan</th>
            <th>Metode</th>
            <th class="num">Jumlah</th>
            <th class="right" style="width:180px">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php
            // satu NOMOR KWITANSI cukup dikirim SEKALI walau ada beberapa baris (satu kwitansi
            // bisa memuat beberapa jenis tagihan) — centangnya mengikuti nomor kwitansi.
            $sudahCentang = [];
          ?>
          <?php foreach ($daftar as $i => $p): ?>
            <?php $noKw = yys_no_kwitansi($p); $kwBaru = !isset($sudahCentang[$noKw]); $sudahCentang[$noKw] = true; ?>
            <tr>
              <td class="kol-centang">
                <?php if ($kwBaru): ?>
                  <!-- name="ids[]" WAJIB memakai tanda [] : beberapa centang dengan nama yang sama
                       tanpa [] membuat PHP hanya menerima NILAI TERAKHIR sehingga hanya 1 kwitansi
                       yang tercetak (kejadian nyata dilaporkan pemilik). -->
                  <input type="checkbox" class="centang-kwitansi" form="formCetakKwitansi" name="ids[]"
                    value="<?= e($noKw) ?>" title="Cetak kwitansi <?= e($noKw) ?>">
                <?php else: ?>
                  <span class="xs mut" title="Baris lain pada kwitansi yang sama">—</span>
                <?php endif; ?>
              </td>
              <td><?= $i + 1 ?></td>
              <td class="mono"><?= e(yys_no_kwitansi($p)) ?></td>
              <td class="nowrap"><?= e(tanggal_id((string) $p['tanggal'])) ?>
                <span class="tbl-sub"><?= e(hari_id((string) $p['tanggal'])) ?></span></td>
              <td><b><?= e((string) $p['siswa_nama']) ?></b>
                <?php if ((string) ($p['keterangan'] ?? '') !== ''): ?>
                  <span class="tbl-sub"><?= e((string) $p['keterangan']) ?></span>
                <?php endif; ?></td>
              <td><?= e((string) ($p['kelas_nama'] ?? '-')) ?></td>
              <td><?= e((string) ($p['tagihan_nama'] ?? '-')) ?></td>
              <td><span class="pill <?= (string) $p['metode'] === 'cash' ? 'pill-ok' : 'pill-warn' ?>"><?= e(yys_metode_label((string) $p['metode'])) ?></span></td>
              <td class="num money plus"><?= e(r0($p['jumlah'])) ?></td>
              <td>
                <div class="row-actions">
                  <a class="btn btn-ghost btn-sm" href="yys_kwitansi.php?id=<?= (int) $p['id'] ?>"><?= ikon('print', 14) ?> Kwitansi</a>
                  <form method="post" action="yys_bayar.php" data-confirm="Hapus pembayaran <?= e(yys_no_kwitansi($p)) ?> (<?= e(rp($p['jumlah'])) ?> a/n <?= e((string) $p['siswa_nama']) ?>)? Sisa tagihan siswa akan dihitung ulang.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <input type="hidden" name="cari" value="<?= e($f['cari']) ?>">
                    <input type="hidden" name="kelas" value="<?= (int) $f['kelas'] ?>">
                    <input type="hidden" name="tagihan" value="<?= (int) $f['tagihan'] ?>">
                    <input type="hidden" name="tahun" value="<?= (int) $f['tahun'] ?>">
                    <input type="hidden" name="metode" value="<?= e($f['metode']) ?>">
                    <input type="hidden" name="dari" value="<?= e($f['dari']) ?>">
                    <input type="hidden" name="sampai" value="<?= e($f['sampai']) ?>">
                    <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 14) ?> Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="8">JUMLAH YANG TAMPIL</td>
            <td class="num"><?= e(r0($ringkas['total'])) ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  var semua = document.getElementById('centangSemuaKwitansi');
  if (!semua) return;
  semua.addEventListener('change', function () {
    document.querySelectorAll('input.centang-kwitansi').forEach(function (k) { k.checked = semua.checked; });
  });
})();
</script>
<?php
page_bottom();
