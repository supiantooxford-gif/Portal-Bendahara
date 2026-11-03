<?php
/**
 * Bendahara Yayasan — LEMBAR CETAK LAPORAN (A4; laporan saldo memakai A4 landscape).
 * Isinya memakai data yang sama dengan halaman laporan (inc/yys_laporan.php).
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';
require_once __DIR__ . '/inc/kop.php';
require_once __DIR__ . '/inc/yys_laporan.php';

require_fitur('yayasan');

$lapor = (string) ($_GET['lapor'] ?? 'jenis');
if (!yys_laporan_sah($lapor)) {
    $lapor = 'jenis';
}
$f = yys_laporan_filter($lapor);
$data = yys_laporan_data($lapor, $f);
$lebar = in_array($lapor, ['saldo', 'belum', 'pos'], true) ? 'landscape' : 'potrait';

cetak_top($data['judul'], 'yys_laporan.php?lapor=' . rawurlencode($lapor), (string) ($_GET['auto'] ?? '') === '1');
?>
<style>
/* Ukuran halaman ditentukan di halaman ini supaya PDF yang dihasilkan sesuai (A4 potrait/landscape). */
@page { size: A4 <?= $lebar ?>; margin: 12mm 14mm; }
</style>
<?php
kop_cetak(strtoupper($data['judul']), [$data['periode']]);

$meta = [
    'Periode'     => $data['periode'],
    'Jumlah Baris' => count($data['rows']) . ' baris',
    'Dicetak'     => waktu_id(date('Y-m-d H:i:s')) . ' ' . APP_ZONA_LABEL,
];
if ($lapor === 'saldo') {
    $meta['Saldo Bendahara'] = rp(yys_saldo());
}
sheet_meta($meta);
?>
<div class="info-chip">
  <?php foreach ($data['ringkas'] as $r): ?>
    <div><b><?= e((string) $r['nilai']) ?></b><span><?= e((string) $r['label']) ?></span></div>
  <?php endforeach; ?>
</div>

<table class="tbl">
  <thead>
    <tr>
      <?php foreach ($data['header'] as $i => $h): ?>
        <th class="<?= in_array($i, $data['num'], true) ? 'num' : '' ?>"><?= e($h) ?></th>
      <?php endforeach; ?>
    </tr>
  </thead>
  <tbody>
    <?php if (!$data['rows']): ?>
      <tr><td colspan="<?= count($data['header']) ?>" style="text-align:center">
        Tidak ada data pada laporan ini (<?= e($data['periode']) ?>).</td></tr>
    <?php endif; ?>
    <?php foreach ($data['rows'] as $r): ?>
      <tr>
        <?php foreach ($r as $i => $sel): ?>
          <td class="<?= in_array($i, $data['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
  </tbody>
  <?php if ($data['total'] !== null): ?>
    <tfoot>
      <tr>
        <?php foreach ($data['total'] as $i => $sel): ?>
          <td class="<?= in_array($i, $data['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
        <?php endforeach; ?>
      </tr>
    </tfoot>
  <?php endif; ?>
</table>

<?php if (!empty($data['tabel2'])): ?>
  <h3 class="judul-kecil"><?= e((string) $data['tabel2']['judul']) ?></h3>
  <table class="tbl">
    <thead>
      <tr>
        <?php foreach ($data['tabel2']['header'] as $i => $h): ?>
          <th class="<?= in_array($i, $data['tabel2']['num'], true) ? 'num' : '' ?>"><?= e($h) ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($data['tabel2']['rows'] as $r): ?>
        <tr>
          <?php foreach ($r as $i => $sel): ?>
            <td class="<?= in_array($i, $data['tabel2']['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <?php if ($data['tabel2']['total'] !== null): ?>
      <tfoot>
        <tr>
          <?php foreach ($data['tabel2']['total'] as $i => $sel): ?>
            <td class="<?= in_array($i, $data['tabel2']['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
          <?php endforeach; ?>
        </tr>
      </tfoot>
    <?php endif; ?>
  </table>
  <p class="hint mt16 mb8"><b>Rincian siswa yang belum lunas:</b></p>
<?php endif; ?>

<?php if (!empty($data['tabel3'])): ?>
  <h3 class="judul-kecil"><?= e((string) $data['tabel3']['judul']) ?></h3>
  <table class="tbl">
    <thead>
      <tr>
        <?php foreach ($data['tabel3']['header'] as $i => $h): ?>
          <th class="<?= in_array($i, $data['tabel3']['num'], true) ? 'num' : '' ?>"><?= e($h) ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($data['tabel3']['rows'] as $r): ?>
        <tr>
          <?php foreach ($r as $i => $sel): ?>
            <td class="<?= in_array($i, $data['tabel3']['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <?php if ($data['tabel3']['total'] !== null): ?>
      <tfoot>
        <tr>
          <?php foreach ($data['tabel3']['total'] as $i => $sel): ?>
            <td class="<?= in_array($i, $data['tabel3']['num'], true) ? 'num' : '' ?>"><?= e((string) $sel) ?></td>
          <?php endforeach; ?>
        </tr>
      </tfoot>
    <?php endif; ?>
  </table>
  <p class="hint mt8 mb8"><b>Catatan</b></p>
<?php endif; ?>

<?php if ($data['catatan']): ?>
  <p class="sm mt8">
    <?php foreach ($data['catatan'] as $c): ?>
      &bull; <?= e($c) ?><br>
    <?php endforeach; ?>
  </p>
<?php endif; ?>

<?php
ttd_keuangan();
cetak_bottom();
