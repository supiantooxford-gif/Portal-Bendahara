<?php
/**
 * Bendahara Yayasan — KARTU TAGIHAN SEORANG SISWA.
 * Menampilkan seluruh tagihan siswa pada satu tahun ajaran beserta riwayat pembayarannya,
 * sehingga bendahara/orang tua dapat melihat posisi pembayaran secara utuh.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/kop.php';

require_fitur('yayasan');

$id = (int) ($_GET['id'] ?? 0);
$siswa = yys_siswa_by_id($id);
if (!$siswa) {
    flash('Data siswa itu tidak ditemukan.', 'warn');
    redirect('yys_siswa.php');
}

$taId = (int) ($_GET['ta'] ?? 0);
if ($taId <= 0 || !yys_tahun_by_id($taId)) {
    $taId = yys_tahun_id_aktif();
}

$tagihan = yys_tagihan_siswa($siswa, $taId);
$ringkas = yys_siswa_tagihan_ringkas($siswa, $taId);
$riwayat = all('SELECT * FROM yys_pembayaran WHERE siswa_id = ? ORDER BY tanggal DESC, id DESC', [$id]);
$riwayatTa = array_values(array_filter($riwayat, static fn($p) => (int) $p['tahun_id'] === $taId));
$kelasNama = yys_kelas_nama((int) $siswa['kelas_id']);

// ---------- cetak kartu tagihan (lembar A4 potrait) ----------
if (isset($_GET['cetak'])) {
    $judul = 'Kartu Tagihan Siswa';
    cetak_top($judul, 'yys_siswa_tagihan.php?id=' . $id . '&ta=' . $taId, (string) ($_GET['auto'] ?? '') === '1');
    ?>
    <style>
    /* ==========================================================================
       KARTU TAGIHAN SISWA — WAJIB MUAT SATU LEMBAR A4 (permintaan pemilik:
       "hasil cetak kartu tagihan siswa agar dibuat satu halaman kertas saja,
        ukuran disesuaikan kembali agar cukup satu lembar kertas").
       Seluruh aturan dibatasi pada pembungkus .kartu-tagihan-sheet supaya lembar cetak
       lain tidak terpengaruh. Diukur pada media cetak: tinggi isi <= area A4 (lihat uji).
       ========================================================================== */
    @page{size:A4 portrait;margin:10mm}
    .kartu-tagihan-sheet{font-size:.78rem}
    .kartu-tagihan-sheet .sheet-head{padding-bottom:6px;margin-bottom:8px}
    .kartu-tagihan-sheet .sheet-head.kop-logo{gap:12px}
    .kartu-tagihan-sheet .sheet-head.kop-logo .kop-gambar img{width:19mm;height:19mm}
    .kartu-tagihan-sheet .sheet-head h2{font-size:.98rem}
    .kartu-tagihan-sheet .sheet-head h2.kop-nama{font-size:1.04rem}
    .kartu-tagihan-sheet .sheet-head p{margin:1px 0 0;font-size:.66rem}
    .kartu-tagihan-sheet .sheet-meta{gap:2px 18px;font-size:.75rem;margin-bottom:8px}
    .kartu-tagihan-sheet .sheet-meta b{min-width:104px}
    .kartu-tagihan-sheet .judul-kecil{margin:8px 0 4px;font-size:.8rem}
    .kartu-tagihan-sheet table.tbl th,.kartu-tagihan-sheet table.tbl td{padding:3px 6px;font-size:.72rem}
    .kartu-tagihan-sheet table.tbl th{font-size:.68rem}
    .kartu-tagihan-sheet table.tbl tfoot td{padding:3px 6px}
    .kartu-tagihan-sheet .tbl-sub{font-size:.62rem}
    .kartu-tagihan-sheet .sheet-foot{margin-top:10px;font-size:.76rem}
    .kartu-tagihan-sheet .sheet-sign .space{height:28px}
    .kartu-tagihan-sheet .sheet-sign-kanan{min-width:200px}
    @media print{
      .kartu-tagihan-sheet table.tbl th{background:#eaf2ec !important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
      .kartu-tagihan-sheet table.tbl tfoot td{background:#fbf4dd !important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    }
    </style>
    <div class="kartu-tagihan-sheet">
    <?php
    kop_cetak($judul, ['Tahun Ajaran ' . yys_tahun_nama($taId)]);
    sheet_meta([
        'Nama Siswa'   => (string) $siswa['nama'],
        'NIS / NISN'   => ((string) ($siswa['nis'] ?? '') !== '' ? (string) $siswa['nis'] : '-') . ' / '
                          . ((string) ($siswa['nisn'] ?? '') !== '' ? (string) $siswa['nisn'] : '-'),
        'Kelas'        => $kelasNama,
        'Wali'         => (string) ($siswa['nama_wali'] ?? '') !== '' ? (string) $siswa['nama_wali'] : '-',
        'Total Tagihan' => rp($ringkas['nominal']),
        'Sudah Dibayar' => rp($ringkas['terbayar']),
        'Sisa Tagihan' => rp($ringkas['sisa']),
    ]);
    ?>
    <table class="tbl">
      <thead>
        <tr>
          <th style="width:52px">No</th>
          <th>Jenis Tagihan</th>
          <th class="num">Nominal (Rp)</th>
          <th class="num">Dibayar (Rp)</th>
          <th class="num">Sisa (Rp)</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tagihan as $i => $t): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e((string) $t['nama']) ?></td>
            <td class="num"><?= $t['ada'] ? e(r0($t['nominal'])) : '-' ?></td>
            <td class="num"><?= $t['ada'] ? e(r0($t['terbayar'])) : '-' ?></td>
            <td class="num"><?= $t['ada'] ? e(r0($t['sisa'])) : '-' ?></td>
            <td><?= !$t['ada'] ? 'Belum diatur' : e(yys_status_label((string) $t['status'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="2">JUMLAH</td>
          <td class="num"><?= e(r0($ringkas['nominal'])) ?></td>
          <td class="num"><?= e(r0($ringkas['terbayar'])) ?></td>
          <td class="num"><?= e(r0($ringkas['sisa'])) ?></td>
          <td><?= $ringkas['lunas'] ?> tagihan lunas</td>
        </tr>
      </tfoot>
    </table>

    <?php
    // Kartu WAJIB muat satu halaman A4 (permintaan pemilik). Tabel tagihan ditampilkan lengkap;
    // baris RIWAYAT dibatasi pada cetakan saja — bila lebih, sisanya diberi keterangan.
    $riwayatMaks = 9;
    $riwayatCetak = $riwayatTa;
    $riwayatSisa = 0;
    if (count($riwayatTa) > $riwayatMaks) {
        $riwayatSisa = count($riwayatTa) - $riwayatMaks;
        $riwayatCetak = array_slice($riwayatTa, 0, $riwayatMaks);
    }
    ?>
    <h3 class="judul-kecil">Riwayat Pembayaran T.A. <?= e(yys_tahun_nama($taId)) ?></h3>
    <?php if (!$riwayatTa): ?>
      <p class="sm">Belum ada pembayaran yang tercatat pada tahun ajaran ini.</p>
    <?php else: ?>
      <table class="tbl">
        <thead>
          <tr>
            <th style="width:52px">No</th>
            <th>No. Kwitansi</th>
            <th>Tanggal</th>
            <th>Jenis Tagihan</th>
            <th>Metode</th>
            <th class="num">Jumlah (Rp)</th>
          </tr>
        </thead>
        <tbody>
          <?php $tot = 0; ?>
          <?php foreach ($riwayatCetak as $i => $p): $tot += (int) $p['jumlah']; ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><?= e(yys_no_kwitansi($p)) ?></td>
              <td><?= e(tanggal_id((string) $p['tanggal'])) ?></td>
              <td><?= e((string) ($p['tagihan_nama'] ?? '-')) ?></td>
              <td><?= e(yys_metode_label((string) $p['metode'])) ?></td>
              <td class="num"><?= e(r0($p['jumlah'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="5">JUMLAH</td><td class="num"><?= e(r0($tot)) ?></td></tr>
        </tfoot>
      </table>
      <p class="sm">Terbilang: <b><?= e(terbilang((int) $ringkas['sisa'])) ?></b> sisa tagihan.
        <?php if ($riwayatSisa > 0): ?>
          Menampilkan <b><?= count($riwayatCetak) ?></b> pembayaran terakhir dari
          <?= count($riwayatTa) ?> pembayaran (<?= $riwayatSisa ?> lainnya dapat dilihat pada menu
          Transaksi Pembayaran).
        <?php endif; ?>
      </p>
    <?php endif; ?>
    <p class="cetak-ket" style="text-align:right;margin:6px 0 0;padding:0;font-size:.62rem">
      Dicetak dari <?= e(APP_NAME) ?> pada <?= e(waktu_id(date('Y-m-d H:i:s'))) ?> <?= e(APP_ZONA_LABEL) ?>
    </p>
    <?php
    ttd_bendahara();
    ?>
    </div>
    <?php
    cetak_bottom();
    exit;
}

page_top('Kartu Tagihan Siswa', (string) $siswa['nama'] . ' - ' . $kelasNama);
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2><?= e((string) $siswa['nama']) ?></h2>
      <p><?= $kelasNama ?>
        <?= (string) ($siswa['nis'] ?? '') !== '' ? ' &middot; NIS ' . e((string) $siswa['nis']) : '' ?>
        <?= (string) ($siswa['nisn'] ?? '') !== '' ? ' &middot; NISN ' . e((string) $siswa['nisn']) : '' ?>
        <?= (string) ($siswa['nama_wali'] ?? '') !== '' ? ' &middot; Wali: ' . e((string) $siswa['nama_wali']) : '' ?></p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="yys_siswa_tagihan.php?id=<?= $id ?>&ta=<?= $taId ?>&cetak=1" target="_blank" rel="noopener"><?= ikon('print', 15) ?> Cetak Kartu</a>
      <a class="btn btn-ghost btn-sm" href="yys_siswa_edit.php?id=<?= $id ?>"><?= ikon('edit', 15) ?> Ubah Siswa</a>
      <a class="btn btn-primary btn-sm" href="yys_bayar_form.php?siswa=<?= $id ?>&ta=<?= $taId ?>"><?= ikon('receipt', 15) ?> Catat Pembayaran</a>
    </div>
  </div>

  <form class="filterbar mb16" method="get" action="yys_siswa_tagihan.php">
    <input type="hidden" name="id" value="<?= $id ?>">
    <div>
      <label class="f" for="ta">Tahun Ajaran</label>
      <select id="ta" name="ta" data-auto>
        <?php foreach (yys_tahun_list() as $t): ?>
          <option value="<?= (int) $t['id'] ?>" <?= $taId === (int) $t['id'] ? 'selected' : '' ?>>
            <?= e((string) $t['nama']) ?><?= (int) $t['aktif'] === 1 ? ' (aktif)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
      <a class="btn btn-ghost btn-sm" href="yys_siswa.php"><?= ikon('users', 15) ?> Data Siswa</a>
    </div>
  </form>

  <div class="stat-uang mb16">
    <div class="kotak masuk">
      <div class="lbl">Total Tagihan</div>
      <div class="nilai"><?= e(rp($ringkas['nominal'])) ?></div>
      <div class="sub"><?= (int) $ringkas['baris'] ?> jenis tagihan (<?= e(yys_tahun_nama($taId)) ?>)</div>
    </div>
    <div class="kotak sisa">
      <div class="lbl">Sudah Dibayar</div>
      <div class="nilai"><?= e(rp($ringkas['terbayar'])) ?></div>
      <div class="sub"><?= count($riwayatTa) ?> kali pembayaran</div>
    </div>
    <div class="kotak keluar">
      <div class="lbl">Sisa Tagihan</div>
      <div class="nilai"><?= e(rp($ringkas['sisa'])) ?></div>
      <div class="sub"><?= $ringkas['lunas'] ?> dari <?= (int) $ringkas['baris'] ?> tagihan lunas</div>
    </div>
  </div>

  <?php if (!$tagihan): ?>
    <div class="alert alert-warn">
      <?= ikon('alert', 16) ?><span>Siswa ini belum punya kelas atau kelasnya belum punya nominal tagihan.
        Atur pada menu <a href="yys_tagihan.php">Jenis Tagihan → Seting Nominal</a>.</span>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th style="width:52px">No</th>
            <th>Jenis Tagihan</th>
            <th class="num">Nominal</th>
            <th class="num">Dibayar</th>
            <th class="num">Sisa</th>
            <th>Status</th>
            <th class="right" style="width:120px">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tagihan as $i => $t): ?>
            <tr class="<?= !$t['ada'] ? 'baris-kosong' : '' ?>">
              <td><?= $i + 1 ?></td>
              <td><b><?= e((string) $t['nama']) ?></b>
                <?php if (($t['sasaran'] ?? 'semua') !== 'semua'): ?>
                  <span class="tbl-sub">sasaran: <?= e(yys_sasaran_label((string) $t['sasaran'])) ?></span>
                <?php endif; ?></td>
              <td class="num money"><?= $t['ada'] ? e(r0($t['nominal'])) : '-' ?></td>
              <td class="num money"><?= $t['ada'] ? e(r0($t['terbayar'])) : '-' ?><?= (int) $t['kali'] > 0 ? '<span class="tbl-sub">' . (int) $t['kali'] . ' kali</span>' : '' ?></td>
              <td class="num money <?= (int) $t['sisa'] > 0 ? 'minus' : '' ?>"><?= $t['ada'] ? e(r0($t['sisa'])) : '-' ?></td>
              <td><?php if (!empty($t['tidak_berlaku'])): ?><span class="pill pill-gray">Tidak berlaku (<?= e(yys_sasaran_label((string) $t['sasaran'])) ?>)</span>
                <?php elseif (!$t['ada']): ?><span class="pill pill-gray">Belum diatur</span><?php else: ?><span class="pill <?= e(yys_status_pil((string) $t['status'])) ?>"><?= e(yys_status_label((string) $t['status'])) ?></span><?php endif; ?></td>
              <td>
                <?php if ($t['ada'] && (int) $t['sisa'] > 0): ?>
                  <a class="btn btn-primary btn-sm" href="yys_bayar_form.php?siswa=<?= $id ?>&ta=<?= $taId ?>&tagihan=<?= (int) $t['tagihan_id'] ?>"><?= ikon('plus', 14) ?> Bayar</a>
                <?php else: ?>
                  <span class="xs mut">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="2">JUMLAH</td>
            <td class="num"><?= e(r0($ringkas['nominal'])) ?></td>
            <td class="num"><?= e(r0($ringkas['terbayar'])) ?></td>
            <td class="num"><?= e(r0($ringkas['sisa'])) ?></td>
            <td colspan="2"><?= $ringkas['lunas'] ?> tagihan lunas</td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Riwayat Pembayaran</h2>
      <p>Seluruh pembayaran siswa ini dari semua tahun ajaran (<?= count($riwayat) ?> transaksi).</p>
    </div>
  </div>
  <?php if (!$riwayat): ?>
    <p class="hint mb0">Belum ada pembayaran tercatat untuk siswa ini.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th style="width:52px">No</th>
            <th>No. Kwitansi</th>
            <th>Tanggal</th>
            <th>Tahun Ajaran</th>
            <th>Jenis Tagihan</th>
            <th>Metode</th>
            <th class="num">Jumlah</th>
            <th class="right" style="width:120px">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($riwayat as $i => $p): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td class="mono"><?= e(yys_no_kwitansi($p)) ?></td>
              <td class="nowrap"><?= e(tanggal_id((string) $p['tanggal'])) ?></td>
              <td><?= e((string) ($p['tahun_nama'] ?? '-')) ?></td>
              <td><?= e((string) ($p['tagihan_nama'] ?? '-')) ?></td>
              <td><span class="pill <?= (string) $p['metode'] === 'cash' ? 'pill-ok' : 'pill-warn' ?>"><?= e(yys_metode_label((string) $p['metode'])) ?></span></td>
              <td class="num money plus"><?= e(r0($p['jumlah'])) ?></td>
              <td><a class="btn btn-ghost btn-sm" href="yys_kwitansi.php?id=<?= (int) $p['id'] ?>"><?= ikon('print', 14) ?> Kwitansi</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="6">JUMLAH</td>
            <td class="num"><?= e(r0(array_sum(array_map(static fn($p) => (int) $p['jumlah'], $riwayat)))) ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php
page_bottom();
