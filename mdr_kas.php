<?php
/**
 * Saldo Kas (Buku Kas): TRANSAKSI + PELUNASAN hutang/piutang dengan saldo berjalan.
 * Setiap pemasukan menambah saldo dan setiap pengeluaran menguranginya.
 *
 * Baris dari hutang/piutang ditampilkan sebagai baris TERSENDIRI dengan penanda
 * HUTANG / PIUTANG beserta nama pihaknya, supaya asal catatannya terlihat jelas.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('madrasah');

$f = transaksi_filter();
$saldoAwal = 0;
$baris = kas_baris($f, $saldoAwal);
$rk = kas_ringkas_baris($baris, $saldoAwal);
$pl = pelunasan_total();
$saldoKat = saldo_kas_kategori();
$qsCetak = '?' . http_build_query(array_filter([
    'jenis' => $f['jenis'], 'kategori' => $f['kategori'], 'dari' => $f['dari'],
    'sampai' => $f['sampai'], 'cari' => $f['cari'],
], static fn($v) => (string) $v !== ''));

page_top('Saldo Kas', 'Buku kas ' . nama_lembaga());
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2>Saldo Kas Saat Ini</h2>
      <p>Seluruh pemasukan dikurangi seluruh pengeluaran, <b>termasuk pelunasan hutang/piutang</b>
        yang sudah ditandai Lunas.</p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="mdr_cetak_kas.php<?= e($qsCetak) ?>" target="_blank" rel="noopener"><?= ikon('print', 15) ?> Cetak Buku Kas</a>
      <a class="btn btn-primary btn-sm" href="mdr_transaksi_form.php"><?= ikon('plus', 15) ?> Transaksi Baru</a>
    </div>
  </div>
  <div class="grid g3 mt16">
    <?php foreach (MDR_KATEGORI as $k => $lbl): ?>
      <div class="card card-tight card-saldo <?= $k === 'bos' ? 'saldo-bos' : 'saldo-madrasah' ?>">
        <div class="stat">
          <div class="stat-ic <?= $k === 'bos' ? 'g' : 's' ?>"><?= ikon('coins', 22) ?></div>
          <div>
            <div class="stat-num"><?= e(rp($saldoKat[$k])) ?></div>
            <div class="stat-lbl">Saldo <?= e($lbl) ?></div>
            <div class="stat-hint">Dari transaksi berkategori <?= e($lbl) ?> saja
              (hutang/piutang tidak dikategorikan).</div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <div class="card card-tight">
      <div class="stat">
        <div class="stat-ic s"><?= ikon('wallet', 22) ?></div>
        <div>
          <div class="stat-num"><?= e(rp(saldo_kas())) ?></div>
          <div class="stat-lbl">Saldo kas TOTAL</div>
          <div class="stat-hint">BOS + Madrasah + pelunasan hutang/piutang
            (<?= e(rp($saldoKat['pelunasan'])) ?>).</div>
        </div>
      </div>
    </div>
  </div>
  <div class="stat-uang mt16">
    <div class="kotak masuk">
      <div class="lbl">Pemasukan yang Tampil</div>
      <div class="nilai"><?= e(rp($rk['masuk'])) ?></div>
      <div class="sub"><?= (int) $rk['baris'] ?> baris arus kas</div>
    </div>
    <div class="kotak keluar">
      <div class="lbl">Pengeluaran yang Tampil</div>
      <div class="nilai"><?= e(rp($rk['keluar'])) ?></div>
      <div class="sub">Jenis pengeluaran</div>
    </div>
    <div class="kotak sisa">
      <div class="lbl">Saldo Awal Periode</div>
      <div class="nilai"><?= e(rp($rk['saldo_awal'])) ?></div>
      <div class="sub"><?= $f['dari'] !== '' ? 'Sebelum ' . e(tanggal_id($f['dari'])) : 'Awal pencatatan' ?></div>
    </div>
    <div class="kotak sisa">
      <div class="lbl">Saldo Akhir Periode</div>
      <div class="nilai"><?= e(rp($rk['saldo_akhir'])) ?></div>
      <div class="sub"><?= e(periode_label($f, 'Seluruh transaksi')) ?></div>
    </div>
  </div>

  <p class="hint mt16 mb8"><b>Rincian pemasukan &amp; pengeluaran yang tampil:</b></p>
  <div class="stat-mini">
    <div><b><?= e(rp($rk['transaksi_masuk'])) ?></b><span>Pemasukan transaksi</span></div>
    <div><b><?= e(rp($rk['pelunasan_masuk'])) ?></b><span>Pelunasan piutang (masuk)</span></div>
    <div><b><?= e(rp($rk['transaksi_keluar'])) ?></b><span>Pengeluaran transaksi</span></div>
    <div><b><?= e(rp($rk['pelunasan_keluar'])) ?></b><span>Pelunasan hutang (keluar)</span></div>
  </div>
  <p class="hint mt16 mb8"><b>Saldo per kategori dana (seluruh waktu):</b></p>
  <div class="table-wrap">
    <table class="tbl tbl-rapat">
      <thead>
        <tr>
          <th>Kategori Dana</th>
          <th class="num">Pemasukan</th>
          <th class="num">Pengeluaran</th>
          <th class="num">Saldo</th>
          <th class="num">Jumlah Transaksi</th>
        </tr>
      </thead>
      <tbody>
        <?php $katRekap = transaksi_ringkas_kategori(); ?>
        <?php foreach (MDR_KATEGORI as $k => $lbl): ?>
          <tr>
            <td><span class="pill <?= e(mdr_kategori_pil($k)) ?>"><?= e($lbl) ?></span></td>
            <td class="num money plus"><?= e(r0($katRekap[$k]['pemasukan'])) ?></td>
            <td class="num money minus"><?= e(r0($katRekap[$k]['pengeluaran'])) ?></td>
            <td class="num money"><b><?= e(r0($katRekap[$k]['saldo'])) ?></b></td>
            <td class="num"><?= (int) $katRekap[$k]['baris'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td>JUMLAH TRANSAKSI</td>
          <td class="num"><?= e(r0($katRekap['bos']['pemasukan'] + $katRekap['madrasah']['pemasukan'])) ?></td>
          <td class="num"><?= e(r0($katRekap['bos']['pengeluaran'] + $katRekap['madrasah']['pengeluaran'])) ?></td>
          <td class="num"><?= e(r0($saldoKat['total_transaksi'])) ?></td>
          <td class="num"><?= (int) ($katRekap['bos']['baris'] + $katRekap['madrasah']['baris']) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>

  <p class="hint mt8 mb0">Sepanjang waktu, pelunasan yang sudah mempengaruhi saldo:
    piutang lunas <b><?= e(rp($pl['piutang_lunas'])) ?></b> (menambah saldo) dan
    hutang lunas <b><?= e(rp($pl['hutang_lunas'])) ?></b> (mengurangi saldo).</p>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Buku Kas</h2>
      <p>Urut tanggal. Kolom Saldo menunjukkan saldo setelah tiap catatan<?= mdr_kategori_sah($f['kategori']) ? ' untuk ' . e(mdr_kategori_label($f['kategori'])) : '' ?>.</p>
    </div>
  </div>

  <form class="filterbar mb16" method="get" action="mdr_kas.php">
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
      <input type="search" id="fCari" name="cari" value="<?= e($f['cari']) ?>" placeholder="kata kunci / nama pihak">
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
      <?php if ($f['jenis'] !== '' || $f['kategori'] !== '' || $f['dari'] !== '' || $f['sampai'] !== '' || $f['cari'] !== ''): ?>
        <a class="btn btn-ghost btn-sm" href="mdr_kas.php">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (!$baris): ?>
    <div class="empty">
      <?= ikon('coins', 40) ?>
      <h3>Belum ada catatan yang cocok</h3>
      <p>Saldo kas belum terbentuk. Catat transaksi, atau tandai hutang/piutang sebagai Lunas.</p>
      <a class="btn btn-primary" href="mdr_transaksi_form.php"><?= ikon('plus', 15) ?> Transaksi Baru</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th style="width:52px">No</th>
            <th>Tanggal</th>
            <th>Kategori</th>
            <th style="width:96px">Asal</th>
            <th>Keterangan</th>
            <th class="num">Masuk</th>
            <th class="num">Keluar</th>
            <th class="num">Saldo</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($f['dari'] !== '' && $saldoAwal !== 0): ?>
            <tr class="baris-kosong">
              <td></td>
              <td class="nowrap"><?= e(tanggal_id($f['dari'])) ?></td>
              <td><?= mdr_kategori_sah($f['kategori']) ? '<span class="pill ' . e(mdr_kategori_pil($f['kategori'])) . '">' . e(mdr_kategori_label($f['kategori'])) . '</span>' : '<span class="xs mut">—</span>' ?></td>
              <td><span class="pill pill-gray">Saldo awal</span></td>
              <td>Saldo awal periode (catatan sebelum tanggal ini)</td>
              <td class="num">-</td>
              <td class="num">-</td>
              <td class="num money"><?= e(rp($saldoAwal)) ?></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($baris as $i => $b): ?>
            <?php $pelunasan = kas_baris_pelunasan($b); ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td class="nowrap"><?= e(tanggal_id((string) $b['tanggal'])) ?><span class="tbl-sub"><?= e(hari_id((string) $b['tanggal'])) ?></span></td>
              <td><?php if ((string) $b['sumber'] === 'transaksi'): ?><span class="pill <?= e(mdr_kategori_pil((string) ($b['kategori'] ?? ''))) ?>"><?= e(mdr_kategori_label((string) ($b['kategori'] ?? ''))) ?></span><?php else: ?><span class="xs mut">—</span><?php endif; ?></td>
              <td><span class="pill <?= e(kas_sumber_pil((string) $b['sumber'])) ?>"><?= e(kas_sumber_label((string) $b['sumber'])) ?></span></td>
              <td>
                <?= e(kas_baris_keterangan($b)) ?>
                <span class="tbl-sub"><?= e(jenis_transaksi_label((string) $b['jenis'])) ?><?php
                  if ($pelunasan) {
                      echo ', pelunasan ' . e((string) $b['sumber']) . ' a/n ' . e((string) $b['pihak']);
                  }
                ?></span>
              </td>
              <td class="num money plus"><?= (string) $b['jenis'] === 'pemasukan' ? e(r0($b['jumlah'])) : '-' ?></td>
              <td class="num money minus"><?= (string) $b['jenis'] === 'pengeluaran' ? e(r0($b['jumlah'])) : '-' ?></td>
              <td class="num money <?= (int) $b['saldo'] < 0 ? 'minus' : '' ?>"><?= e(r0($b['saldo'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="5">JUMLAH</td>
            <td class="num"><?= e(r0($rk['masuk'])) ?></td>
            <td class="num"><?= e(r0($rk['keluar'])) ?></td>
            <td class="num"><?= e(r0($rk['saldo_akhir'])) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <p class="hint mt16 mb0">Saldo akhir buku kas: <b><?= e(rp($rk['saldo_akhir'])) ?></b>
      (<?= e(terbilang($rk['saldo_akhir'])) ?>).</p>
  <?php endif; ?>
</div>
<?php
page_bottom();
