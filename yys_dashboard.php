<?php
/**
 * Bendahara Yayasan — DASHBOARD.
 * Ringkasan tagihan siswa, penerimaan, saldo bendahara, serta pintasan menu utama.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/yys_laporan.php';

require_fitur('yayasan');

$f = yys_laporan_filter('ketercapaian');
$taId = (int) $f['tahun'];
$ringkas = yys_ringkas($taId);
$rekapKelas = yys_rekap_kelas($taId);
$rekapJenis = yys_rekap_jenis($taId);
$bayarTerbaru = yys_pembayaran_list(['cari' => '', 'kelas' => 0, 'tagihan' => 0, 'tahun' => 0, 'metode' => '', 'dari' => '', 'sampai' => ''], 8);
$setorTerbaru = yys_setor_list(['cari' => '', 'dari' => '', 'sampai' => ''], 5);
$pos = yys_pos_ringkas($taId);
$dana = yys_dana_kelompok();
$kelasTerisi = 0;
$kelasKosong = 0;
foreach (yys_kelas_list(true) as $k) {
    $ada = 0;
    foreach (yys_tagihan_list(true) as $t) {
        if (yys_nominal((int) $t['id'], (int) $k['id'], $taId) > 0) {
            $ada++;
        }
    }
    if ($ada > 0) {
        $kelasTerisi++;
    } else {
        $kelasKosong++;
    }
}

page_top('Dashboard', 'Ringkasan tagihan & keuangan Bendahara Yayasan');
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2>Ringkasan T.A. <?= e(yys_tahun_nama($taId)) ?></h2>
      <p>Angka dihitung dari siswa aktif, nominal tagihan tiap kelas, seluruh pembayaran, dan setoran ke yayasan.</p>
    </div>
    <form method="get" action="yys_dashboard.php" class="flex">
      <select name="tahun" data-auto>
        <?php foreach (yys_tahun_list() as $t): ?>
          <option value="<?= (int) $t['id'] ?>" <?= $taId === (int) $t['id'] ? 'selected' : '' ?>>
            <?= e((string) $t['nama']) ?><?= (int) $t['aktif'] === 1 ? ' (aktif)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <div class="grid g4">
    <div class="card card-tight">
      <div class="stat">
        <div class="stat-ic g"><?= ikon('tag', 22) ?></div>
        <div>
          <div class="stat-num"><?= e(rp($ringkas['potensi'])) ?></div>
          <div class="stat-lbl">Potensi tagihan (<?= (int) $ringkas['tagihan'] ?> jenis tagihan)</div>
        </div>
      </div>
    </div>
    <div class="card card-tight">
      <div class="stat">
        <div class="stat-ic s"><?= ikon('in', 22) ?></div>
        <div>
          <div class="stat-num"><?= e(rp($ringkas['terbayar'])) ?></div>
          <div class="stat-lbl">Sudah diterima (<?= number_format((float) $ringkas['persen'], 1, ',', '.') ?> %)</div>
        </div>
      </div>
    </div>
    <div class="card card-tight">
      <div class="stat">
        <div class="stat-ic p"><?= ikon('alert', 22) ?></div>
        <div>
          <div class="stat-num"><?= e(rp($ringkas['sisa'])) ?></div>
          <div class="stat-lbl">Sisa tagihan belum dibayar</div>
        </div>
      </div>
    </div>
    <div class="card card-tight">
      <div class="stat">
        <div class="stat-ic <?= $ringkas['saldo'] < 0 ? 'p' : 's' ?>"><?= ikon('wallet', 22) ?></div>
        <div>
          <div class="stat-num"><?= e(rp($ringkas['saldo'])) ?></div>
          <div class="stat-lbl">Saldo bendahara (setoran <?= e(rp($ringkas['setor'])) ?>)</div>
        </div>
      </div>
    </div>
  </div>

  <div class="progress-head mt16">
    <div class="progress-angka"><?= number_format((float) $ringkas['persen'], 1, ',', '.') ?> %</div>
    <div class="progress-sub">Ketercapaian penerimaan tagihan dari
      <?= (int) $ringkas['siswa'] ?> siswa aktif</div>
  </div>
  <div class="progress-track"><span style="width:<?= min(100, max(0, (float) $ringkas['persen'])) ?>%"></span></div>

  <?php $tanpaJkN = yys_siswa_tanpa_jk_jumlah(); ?>
  <?php if ($tanpaJkN > 0): ?>
    <div class="alert alert-warn mt16">
      <?= ikon('alert', 16) ?>
      <span><b><?= $tanpaJkN ?> siswa aktif belum diisi jenis kelaminnya</b> — mereka tidak dihitung pada
        tagihan bersasaran <b>Khusus Putra</b>/<b>Khusus Putri</b>, sehingga potensi &amp; laporan
        tagihan tersebut lebih kecil. Lengkapi di <a href="yys_siswa.php">Data Siswa</a>.</span>
    </div>
  <?php endif; ?>

  <?php if ($kelasKosong > 0): ?>
    <div class="alert alert-warn mt16">
      <?= ikon('alert', 16) ?>
      <span><b><?= $kelasKosong ?> kelas</b> belum punya nominal tagihan pada T.A. <?= e(yys_tahun_nama($taId)) ?>.
        Atur pada menu <a href="yys_tagihan.php">Jenis Tagihan → Seting Nominal</a> supaya tagihannya ikut terhitung.</span>
    </div>
  <?php endif; ?>
</div>

<div class="grid g2">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Rekap Pos Tagihan</h2>
        <p>Total masing-masing pos: Registrasi, Map Raport, Trening, Uang Ujian (dana madrasah) —
          dan Prota &amp; Infaq (disetorkan ke yayasan).</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="yys_laporan.php?lapor=pos&tahun=<?= $taId ?>"><?= ikon('report', 15) ?> Laporan</a>
    </div>
    <div class="table-wrap">
      <table class="tbl tbl-rapat" id="tblPosDashboard">
        <thead>
          <tr><th>Pos Tagihan</th><th>Kelompok Dana</th><th class="num">Potensi</th><th class="num">Terbayar</th><th class="num">Sisa</th></tr>
        </thead>
        <tbody>
          <?php foreach ($pos['pos'] as $r): ?>
            <tr>
              <td><b><?= e((string) $r['label']) ?></b></td>
              <td><span class="pill <?= e(yys_kelompok_pil((string) $r['kelompok'])) ?>"><?= e(yys_kelompok_label((string) $r['kelompok'])) ?></span></td>
              <td class="num money"><?= e(r0($r['potensi'])) ?></td>
              <td class="num money plus"><?= e(r0($r['terbayar'])) ?></td>
              <td class="num money <?= (int) $r['sisa'] > 0 ? 'minus' : '' ?>"><?= e(r0($r['sisa'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="2">JUMLAH 6 POS</td>
            <td class="num"><?= e(r0(array_sum(array_map(static fn($x) => (int) $x['potensi'], $pos['pos'])))) ?></td>
            <td class="num"><?= e(r0(array_sum(array_map(static fn($x) => (int) $x['terbayar'], $pos['pos'])))) ?></td>
            <td class="num"><?= e(r0(array_sum(array_map(static fn($x) => (int) $x['sisa'], $pos['pos'])))) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <p class="hint mt8 mb0">Uang <b>4 pos madrasah</b> di atas menjadi saldo madrasah
      (<?= e(rp(yys_saldo('madrasah'))) ?>), sedangkan <b>Prota &amp; Infaq</b> disetorkan ke yayasan
      (<?= e(rp(yys_saldo('yayasan'))) ?>).</p>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h2>Saldo per Kelompok Dana</h2>
        <p>Penerimaan dikurangi setoran pada tiap kelompok.</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="yys_setor_form.php"><?= ikon('send', 15) ?> Setor</a>
    </div>
    <div class="table-wrap">
      <table class="tbl tbl-rapat" id="tblSaldoDanaDashboard">
        <thead>
          <tr><th>Kelompok Dana</th><th class="num">Penerimaan</th><th class="num">Disetor</th><th class="num">Saldo</th></tr>
        </thead>
        <tbody>
          <?php foreach (YYS_KELOMPOK as $k => $lbl): ?>
            <tr>
              <td><span class="pill <?= e(yys_kelompok_pil($k)) ?>"><?= e($lbl) ?></span>
                <span class="tbl-sub"><?= $k === 'yayasan' ? 'Prota & Infaq' : 'Registrasi, Map Raport, Trening, Ujian, dll.' ?></span></td>
              <td class="num money"><?= e(r0($dana[$k]['penerimaan'])) ?></td>
              <td class="num money"><?= e(r0($dana[$k]['setor'])) ?></td>
              <td class="num money"><b><?= e(r0($dana[$k]['saldo'])) ?></b></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td>JUMLAH</td>
            <td class="num"><?= e(r0($dana['yayasan']['penerimaan'] + $dana['madrasah']['penerimaan'])) ?></td>
            <td class="num"><?= e(r0($dana['yayasan']['setor'] + $dana['madrasah']['setor'])) ?></td>
            <td class="num"><?= e(r0(yys_saldo())) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<div class="grid g4">
  <div class="card card-tight">
    <a class="pintasan" href="yys_bayar_form.php">
      <span class="stat-ic g"><?= ikon('receipt', 20) ?></span>
      <span><b>Catat Pembayaran</b><small>Pembayaran tagihan siswa (cash/cicilan)</small></span>
    </a>
  </div>
  <div class="card card-tight">
    <a class="pintasan" href="yys_setor_form.php">
      <span class="stat-ic s"><?= ikon('send', 20) ?></span>
      <span><b>Setor ke Yayasan</b><small>Setoran hasil tagihan + bukti</small></span>
    </a>
  </div>
  <div class="card card-tight">
    <a class="pintasan" href="yys_siswa.php">
      <span class="stat-ic s"><?= ikon('users', 20) ?></span>
      <span><b>Data Siswa</b><small>Input manual atau impor dari e-GURU</small></span>
    </a>
  </div>
  <div class="card card-tight">
    <a class="pintasan" href="yys_laporan.php?lapor=ketercapaian">
      <span class="stat-ic p"><?= ikon('report', 20) ?></span>
      <span><b>Laporan</b><small>Per jenis, per siswa, ketercapaian, saldo</small></span>
    </a>
  </div>
</div>

<div class="grid g21">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Ketercapaian per Kelas</h2>
        <p>Potensi tagihan, penerimaan, dan sisa tiap kelas (T.A. <?= e(yys_tahun_nama($taId)) ?>).</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="yys_laporan.php?lapor=ketercapaian&tahun=<?= $taId ?>"><?= ikon('report', 15) ?> Laporan</a>
    </div>
    <?php if (!$rekapKelas): ?>
      <p class="hint mb0">Belum ada kelas yang dapat direkap. Tambahkan kelas &amp; nominal tagihannya terlebih dahulu.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th style="width:52px">No</th>
              <th>Kelas</th>
              <th class="num">Siswa</th>
              <th class="num">Potensi</th>
              <th class="num">Diterima</th>
              <th class="num">Sisa</th>
              <th>Capaian</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rekapKelas as $i => $r): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td><b><?= e((string) $r['kelas']) ?></b></td>
                <td class="num"><?= (int) $r['siswa'] ?></td>
                <td class="num money"><?= e(r0($r['potensi'])) ?></td>
                <td class="num money plus"><?= e(r0($r['terbayar'])) ?></td>
                <td class="num money <?= (int) $r['sisa'] > 0 ? 'minus' : '' ?>"><?= e(r0($r['sisa'])) ?></td>
                <td>
                  <div class="progress-track sm"><span style="width:<?= min(100, max(0, (float) $r['persen'])) ?>%"></span></div>
                  <span class="xs mut"><?= number_format((float) $r['persen'], 1, ',', '.') ?> %</span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="2">JUMLAH</td>
              <td class="num"><?= array_sum(array_map(static fn($x) => (int) $x['siswa'], $rekapKelas)) ?></td>
              <td class="num"><?= e(r0(array_sum(array_map(static fn($x) => (int) $x['potensi'], $rekapKelas)))) ?></td>
              <td class="num"><?= e(r0(array_sum(array_map(static fn($x) => (int) $x['terbayar'], $rekapKelas)))) ?></td>
              <td class="num"><?= e(r0(array_sum(array_map(static fn($x) => (int) $x['sisa'], $rekapKelas)))) ?></td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h2>Per Jenis Tagihan</h2>
        <p>Penerimaan tiap jenis tagihan.</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="yys_laporan.php?lapor=jenis&tahun=<?= $taId ?>"><?= ikon('report', 15) ?> Laporan</a>
    </div>
    <?php
    $adaJenis = false;
    foreach ($rekapJenis as $r) {
        if ($r['potensi'] > 0 || $r['terbayar'] > 0) {
            $adaJenis = true;
            break;
        }
    }
    ?>
    <?php if (!$adaJenis): ?>
      <p class="hint mb0">Belum ada tagihan berisi nominal. Atur pada menu
        <a href="yys_tagihan.php">Jenis Tagihan</a>.</p>
    <?php else: ?>
      <div class="progress-daftar">
        <?php foreach ($rekapJenis as $r): ?>
          <?php if ($r['potensi'] <= 0 && $r['terbayar'] <= 0) {
              continue;
          } ?>
          <div class="progress-item <?= $r['persen'] >= 100 ? 'ada' : ($r['persen'] > 0 ? '' : 'belum') ?>">
            <div class="pi-head">
              <b><?= e((string) $r['nama']) ?></b>
              <span><?= number_format((float) $r['persen'], 1, ',', '.') ?> %</span>
            </div>
            <div class="progress-track sm"><span style="width:<?= min(100, max(0, (float) $r['persen'])) ?>%"></span></div>
            <div class="pi-ket">
              Diterima <?= e(rp($r['terbayar'])) ?> dari potensi <?= e(rp($r['potensi'])) ?>
              &middot; <?= (int) $r['siswa_bayar'] ?>/<?= (int) $r['siswa'] ?> siswa sudah membayar
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="grid g2">
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Pembayaran Terbaru</h2>
        <p>8 transaksi pembayaran terakhir.</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="yys_bayar.php"><?= ikon('receipt', 15) ?> Semua</a>
    </div>
    <?php if (!$bayarTerbaru): ?>
      <p class="hint mb0">Belum ada pembayaran tercatat.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr><th>Tanggal</th><th>Siswa</th><th>Tagihan</th><th class="num">Jumlah</th><th class="right">Kwitansi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($bayarTerbaru as $p): ?>
              <tr>
                <td class="nowrap"><?= e(tanggal_id((string) $p['tanggal'])) ?></td>
                <td><?= e((string) $p['siswa_nama']) ?><span class="tbl-sub"><?= e((string) ($p['kelas_nama'] ?? '')) ?></span></td>
                <td><?= e((string) ($p['tagihan_nama'] ?? '-')) ?></td>
                <td class="num money plus"><?= e(r0($p['jumlah'])) ?></td>
                <td><a class="btn btn-ghost btn-sm" href="yys_kwitansi.php?id=<?= (int) $p['id'] ?>"><?= ikon('print', 14) ?></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-head">
      <div>
        <h2>Setoran Terbaru ke Yayasan</h2>
        <p>5 setoran terakhir beserta buktinya.</p>
      </div>
      <a class="btn btn-ghost btn-sm" href="yys_setor.php"><?= ikon('send', 15) ?> Semua</a>
    </div>
    <?php if (!$setorTerbaru): ?>
      <p class="hint mb0">Belum ada setoran. Saldo bendahara <?= e(rp(yys_saldo())) ?>.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr><th>Tanggal</th><th>Penerima</th><th class="num">Jumlah</th><th class="right">Bukti</th></tr>
          </thead>
          <tbody>
            <?php foreach ($setorTerbaru as $s): ?>
              <tr>
                <td class="nowrap"><?= e(tanggal_id((string) $s['tanggal'])) ?></td>
                <td><?= e((string) ($s['penerima'] ?? '') !== '' ? (string) $s['penerima'] : '-') ?>
                  <?php if ((string) ($s['keterangan'] ?? '') !== ''): ?><span class="tbl-sub"><?= e((string) $s['keterangan']) ?></span><?php endif; ?></td>
                <td class="num money minus"><?= e(r0($s['jumlah'])) ?></td>
                <td><a class="btn btn-ghost btn-sm" href="yys_kwitansi_setor.php?id=<?= (int) $s['id'] ?>"><?= ikon('print', 14) ?></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="hint mt8 mb0">Saldo bendahara saat ini: <b><?= e(rp(yys_saldo())) ?></b>.</p>
    <?php endif; ?>
  </div>
</div>
<?php
page_bottom();
