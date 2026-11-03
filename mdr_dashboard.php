<?php
/**
 * Dashboard: catatan pemasukan & pengeluaran (hari ini, bulan ini, tahun ini, seluruhnya),
 * saldo kas, ringkasan hutang/piutang, serta grafik per bulan dan per tahun.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('madrasah');

$r = dashboard_ringkas();

// Tahun yang dipakai untuk grafik per bulan.
$tahunPilih = (int) ($_GET['tahun'] ?? 0);
$daftarTahun = tahun_daftar();
if ($tahunPilih <= 0 || !in_array($tahunPilih, $daftarTahun, true)) {
    $tahunPilih = (int) date('Y');
}
$seri = seri_bulan($tahunPilih);
$labelBulan = [];
$masukBulan = [];
$keluarBulan = [];
for ($b = 1; $b <= 12; $b++) {
    $labelBulan[] = nama_bulan_singkat($b);
    $masukBulan[] = $seri[$b]['pemasukan'];
    $keluarBulan[] = $seri[$b]['pengeluaran'];
}

$seriTh = seri_tahun();
$labelTahun = array_keys($seriTh);
$masukTahun = [];
$keluarTahun = [];
foreach ($seriTh as $v) {
    $masukTahun[] = $v['pemasukan'];
    $keluarTahun[] = $v['pengeluaran'];
}

$hp = hutang_ringkas(['jenis' => '', 'status' => '', 'dari' => '', 'sampai' => '', 'cari' => '']);
$pl = pelunasan_total();
$saldoKat = saldo_kas_kategori();
$katRekap = transaksi_ringkas_kategori();

page_top('Dashboard', 'Ringkasan keuangan ' . nama_lembaga());
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2>Pemasukan</h2>
      <p>Total uang yang masuk, dihitung dari transaksi bertanggal sesuai kolom.</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="mdr_transaksi_form.php?jenis=pemasukan"><?= ikon('plus', 15) ?> Catat Pemasukan</a>
  </div>
  <div class="stat-uang">
    <div class="kotak masuk">
      <div class="lbl">Hari Ini</div>
      <div class="nilai"><?= e(rp($r['hari']['pemasukan'])) ?></div>
      <div class="sub"><?= e(tanggal_id($r['info']['tanggal'], true)) ?></div>
    </div>
    <div class="kotak masuk">
      <div class="lbl">Bulan Ini</div>
      <div class="nilai"><?= e(rp($r['bulan']['pemasukan'])) ?></div>
      <div class="sub"><?= e(bulan_id((int) date('n')) . ' ' . date('Y')) ?></div>
    </div>
    <div class="kotak masuk">
      <div class="lbl">Tahun Ini</div>
      <div class="nilai"><?= e(rp($r['tahun']['pemasukan'])) ?></div>
      <div class="sub">Tahun <?= e((string) date('Y')) ?></div>
    </div>
    <div class="kotak sisa">
      <div class="lbl">Seluruh Pemasukan</div>
      <div class="nilai"><?= e(rp($r['semua']['pemasukan'])) ?></div>
      <div class="sub">Sejak pencatatan dimulai</div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Pengeluaran</h2>
      <p>Total uang yang keluar, dihitung dari transaksi bertanggal sesuai kolom.</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="mdr_transaksi_form.php?jenis=pengeluaran"><?= ikon('plus', 15) ?> Catat Pengeluaran</a>
  </div>
  <div class="stat-uang">
    <div class="kotak keluar">
      <div class="lbl">Hari Ini</div>
      <div class="nilai"><?= e(rp($r['hari']['pengeluaran'])) ?></div>
      <div class="sub"><?= e(tanggal_id($r['info']['tanggal'], true)) ?></div>
    </div>
    <div class="kotak keluar">
      <div class="lbl">Bulan Ini</div>
      <div class="nilai"><?= e(rp($r['bulan']['pengeluaran'])) ?></div>
      <div class="sub"><?= e(bulan_id((int) date('n')) . ' ' . date('Y')) ?></div>
    </div>
    <div class="kotak keluar">
      <div class="lbl">Tahun Ini</div>
      <div class="nilai"><?= e(rp($r['tahun']['pengeluaran'])) ?></div>
      <div class="sub">Tahun <?= e((string) date('Y')) ?></div>
    </div>
    <div class="kotak sisa">
      <div class="lbl">Seluruh Pengeluaran</div>
      <div class="nilai"><?= e(rp($r['semua']['pengeluaran'])) ?></div>
      <div class="sub">Sejak pencatatan dimulai</div>
    </div>
  </div>
</div>

<div class="grid g2">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Saldo Kas</h2>
        <p>Seluruh pemasukan dikurangi seluruh pengeluaran, <b>termasuk pelunasan hutang/piutang</b>
          yang sudah ditandai Lunas.</p>
      </div>
      <div class="flex">
        <?php foreach (MDR_KATEGORI as $k => $lbl): ?>
          <a class="btn btn-ghost btn-sm" href="mdr_kas.php?kategori=<?= e($k) ?>"><?= ikon('filter', 14) ?> <?= e($lbl) ?></a>
        <?php endforeach; ?>
        <a class="btn btn-ghost btn-sm" href="mdr_kas.php"><?= ikon('coins', 15) ?> Buku Kas</a>
      </div>
    </div>
    <div class="grid g2 mb16">
      <?php foreach (MDR_KATEGORI as $k => $lbl): ?>
        <div class="card card-tight card-saldo <?= $k === 'bos' ? 'saldo-bos' : 'saldo-madrasah' ?>">
          <div class="stat">
            <div class="stat-ic <?= $k === 'bos' ? 'g' : 's' ?>"><?= ikon('coins', 22) ?></div>
            <div>
              <div class="stat-num"><?= e(rp($saldoKat[$k])) ?></div>
              <div class="stat-lbl">Saldo <?= e($lbl) ?></div>
              <div class="stat-hint">Masuk <?= e(rp($katRekap[$k]['pemasukan'])) ?> &middot;
                keluar <?= e(rp($katRekap[$k]['pengeluaran'])) ?> &middot;
                <?= (int) $katRekap[$k]['baris'] ?> transaksi</div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="stat">
      <div class="stat-ic s"><?= ikon('wallet', 22) ?></div>
      <div>
        <div class="stat-num"><?= e(rp($r['saldo'])) ?></div>
        <div class="stat-lbl">Saldo kas saat ini (BOS + Madrasah + pelunasan)</div>
        <div class="stat-hint"><?= (int) $r['baris'] ?> baris arus kas tercatat (transaksi + pelunasan
          hutang/piutang). Saldo bertambah dari pemasukan dan berkurang dari pengeluaran.</div>
      </div>
    </div>
    <div class="stat-mini mt16">
      <div><b><?= e(rp($r['hari']['selisih'])) ?></b><span>Selisih hari ini</span></div>
      <div><b><?= e(rp($r['bulan']['selisih'])) ?></b><span>Selisih bulan ini</span></div>
      <div><b><?= e(rp($r['tahun']['selisih'])) ?></b><span>Selisih tahun ini</span></div>
    </div>
    <p class="hint mt16 mb0">Termasuk pelunasan yang sudah mempengaruhi saldo sepanjang waktu:
      piutang lunas <b><?= e(rp($pl['piutang_lunas'])) ?></b> (masuk) dan
      hutang lunas <b><?= e(rp($pl['hutang_lunas'])) ?></b> (keluar).</p>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h2>Hutang &amp; Piutang</h2>
        <p>Catatan hutang dan piutang beserta sisa yang belum lunas.</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="mdr_hutang.php"><?= ikon('scale', 15) ?> Buka Menu</a>
    </div>
    <div class="stat-uang">
      <div class="kotak keluar">
        <div class="lbl">Total Hutang</div>
        <div class="nilai"><?= e(rp($hp['hutang'])) ?></div>
        <div class="sub">Belum lunas <?= e(rp($hp['hutang_belum'])) ?></div>
      </div>
      <div class="kotak masuk">
        <div class="lbl">Total Piutang</div>
        <div class="nilai"><?= e(rp($hp['piutang'])) ?></div>
        <div class="sub">Belum lunas <?= e(rp($hp['piutang_belum'])) ?></div>
      </div>
    </div>
    <div class="stat-mini mt16">
      <div><b><?= e(rp($pl['piutang_lunas'])) ?></b><span>Piutang lunas (masuk)</span></div>
      <div><b><?= e(rp($pl['hutang_lunas'])) ?></b><span>Hutang lunas (keluar)</span></div>
    </div>
    <p class="hint mt16 mb0">Hutang/piutang <b>mempengaruhi Saldo Kas saat ditandai LUNAS</b>:
      hutang lunas mengurangi saldo (uang keluar), piutang lunas menambah saldo (uang masuk).
      Selama masih <i>Belum Lunas</i>, saldo belum berubah. Bila keliru, tekan
      <b>Batalkan Lunas</b> dan saldo kembali seperti semula.</p>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Grafik Pemasukan &amp; Pengeluaran per Bulan</h2>
      <p>Perbandingan pemasukan dan pengeluaran setiap bulan pada tahun terpilih (mencakup seluruh kategori dana).</p>
    </div>
    <form method="get" action="mdr_dashboard.php" class="filterbar">
      <div>
        <label class="f" for="tahun">Tahun</label>
        <select id="tahun" name="tahun" data-auto>
          <?php foreach ($daftarTahun as $th): ?>
            <option value="<?= (int) $th ?>" <?= $th === $tahunPilih ? 'selected' : '' ?>><?= (int) $th ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <noscript><div class="filter-tombol"><button class="btn btn-ghost btn-sm" type="submit">Tampilkan</button></div></noscript>
    </form>
  </div>
  <div class="chart-box bulanan"><canvas id="chBulan"></canvas></div>
  <div class="table-wrap mt24">
    <table class="tbl">
      <thead>
        <tr><th>Bulan</th><th class="num">Pemasukan</th><th class="num">Pengeluaran</th><th class="num">Selisih</th></tr>
      </thead>
      <tbody>
        <?php $tm = 0; $tk = 0; foreach ($seri as $b => $v): $tm += $v['pemasukan']; $tk += $v['pengeluaran']; ?>
          <tr>
            <td><?= e(bulan_id($b)) ?></td>
            <td class="num money"><?= e(rp($v['pemasukan'])) ?></td>
            <td class="num money"><?= e(rp($v['pengeluaran'])) ?></td>
            <td class="num money <?= $v['pemasukan'] - $v['pengeluaran'] < 0 ? 'minus' : 'plus' ?>"><?= e(rp($v['pemasukan'] - $v['pengeluaran'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td>JUMLAH <?= (int) $tahunPilih ?></td>
          <td class="num"><?= e(rp($tm)) ?></td>
          <td class="num"><?= e(rp($tk)) ?></td>
          <td class="num"><?= e(rp($tm - $tk)) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Grafik Pemasukan &amp; Pengeluaran per Tahun</h2>
      <p>Tren pemasukan dan pengeluaran dari tahun ke tahun.</p>
    </div>
  </div>
  <div class="chart-box"><canvas id="chTahun"></canvas></div>
</div>

<script src="assets/vendor/chart.umd.min.js?v=<?= e(APP_VERSION) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (!window.EK) return;
  EK.banding('chBulan', <?= json_encode($labelBulan) ?>, <?= json_encode($masukBulan) ?>, <?= json_encode($keluarBulan) ?>);
  EK.garis('chTahun', <?= json_encode(array_values($labelTahun)) ?>, <?= json_encode($masukTahun) ?>, <?= json_encode($keluarTahun) ?>);
});
</script>
<?php
page_bottom();
