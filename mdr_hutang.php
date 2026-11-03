<?php
/**
 * Hutang & Piutang: daftar transaksi hutang/piutang (tambah/ubah lewat mdr_hutang_form.php,
 * hapus & ubah status langsung dari daftar, dan cetak lewat mdr_cetak_hutang.php).
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('madrasah');

// ---------------- aksi hapus ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'hapus') {
    csrf_guard();
    $id = (int) ($_POST['id'] ?? 0);
    $h = hutang_by_id($id);
    if (!$h) {
        flash('Catatan itu tidak ditemukan (mungkin sudah dihapus).', 'warn');
        redirect('mdr_hutang.php');
    }
    q('DELETE FROM mdr_hutang WHERE id = ?', [$id]);
    $dampak = (string) $h['status'] === 'lunas'
        ? ' Karena catatan itu sudah Lunas, saldo kas bertambah kembali ' . rp($h['jenis'] === 'piutang' ? $h['jumlah'] : -$h['jumlah']) . '.'
        : '';
    flash(jenis_hutang_label((string) $h['jenis']) . ' atas nama ' . (string) $h['pihak'] . ' ('
        . rp($h['jumlah']) . ') sudah dihapus.' . $dampak, 'ok');
    redirect('mdr_hutang.php' . qs_saring_hutang($_POST));
}

// ---------------- aksi ubah status (Belum Lunas / Lunas) ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'status') {
    csrf_guard();
    $id = (int) ($_POST['id'] ?? 0);
    $h = hutang_by_id($id);
    if (!$h) {
        flash('Catatan itu tidak ditemukan.', 'warn');
        redirect('mdr_hutang.php');
    }
    $baru = (string) ($_POST['status'] ?? 'belum');
    if (!isset(STATUS_HUTANG[$baru])) {
        $baru = 'belum';
    }
    q('UPDATE mdr_hutang SET status = ?, lunas_pada = ?, diubah = ? WHERE id = ?',
        [$baru, $baru === 'lunas' ? date('Y-m-d H:i:s') : null, date('Y-m-d H:i:s'), $id]);
    if ($baru === 'lunas') {
        $efek = (string) $h['jenis'] === 'piutang'
            ? 'Saldo Kas bertambah ' . rp($h['jumlah']) . ' (uang masuk).'
            : 'Saldo Kas berkurang ' . rp($h['jumlah']) . ' (uang keluar).';
        flash(jenis_hutang_label((string) $h['jenis']) . ' ' . (string) $h['pihak'] . ' ditandai '
            . status_hutang_label($baru) . ' tanggal ' . tanggal_id(date('Y-m-d')) . '. ' . $efek
            . ' Catatannya ikut tampil di menu Saldo Kas.', 'ok');
    } else {
        $efek = (string) $h['jenis'] === 'piutang'
            ? 'Saldo Kas berkurang kembali ' . rp($h['jumlah']) . '.'
            : 'Saldo Kas bertambah kembali ' . rp($h['jumlah']) . '.';
        flash(jenis_hutang_label((string) $h['jenis']) . ' ' . (string) $h['pihak'] . ' dikembalikan ke '
            . status_hutang_label($baru) . '. ' . $efek, 'ok');
    }
    redirect('mdr_hutang.php' . qs_saring_hutang($_POST));
}

$f = hutang_filter();
$baris = hutang_list($f, 400);
$ringkas = hutang_ringkas($f);
$qsCetak = '?' . http_build_query(array_filter([
    'jenis' => $f['jenis'], 'status' => $f['status'], 'dari' => $f['dari'], 'sampai' => $f['sampai'], 'cari' => $f['cari'],
], static fn($v) => (string) $v !== ''));

page_top('Hutang Piutang', 'Catatan hutang & piutang ' . nama_lembaga());
?>
<div class="stat-uang">
  <div class="kotak keluar">
    <div class="lbl">Total Hutang</div>
    <div class="nilai"><?= e(rp($ringkas['hutang'])) ?></div>
    <div class="sub">Belum lunas <?= e(rp($ringkas['hutang_belum'])) ?></div>
  </div>
  <div class="kotak masuk">
    <div class="lbl">Total Piutang</div>
    <div class="nilai"><?= e(rp($ringkas['piutang'])) ?></div>
    <div class="sub">Belum lunas <?= e(rp($ringkas['piutang_belum'])) ?></div>
  </div>
  <div class="kotak sisa">
    <div class="lbl">Hutang Belum Lunas</div>
    <div class="nilai"><?= e(rp($ringkas['hutang_belum'])) ?></div>
    <div class="sub">Kewajiban yang masih harus dibayar</div>
  </div>
  <div class="kotak sisa">
    <div class="lbl">Piutang Belum Lunas</div>
    <div class="nilai"><?= e(rp($ringkas['piutang_belum'])) ?></div>
    <div class="sub">Tagihan yang masih harus ditagih</div>
  </div>
</div>

<div class="card card-tight">
  <p class="hint mb0"><b>Pengaruh ke Saldo Kas:</b> selama catatan masih <i>Belum Lunas</i>, saldo kas
  belum berubah. Begitu ditandai <b>Lunas</b>, catatannya langsung dihitung sebagai arus kas —
  <b>piutang lunas menambah saldo</b> (uang masuk) dan <b>hutang lunas mengurangi saldo</b> (uang keluar) —
  serta ikut tampil pada menu <a href="mdr_kas.php">Saldo Kas</a> sebagai baris bertanda HUTANG/PIUTANG.
  Tanggal pelunasan yang dipakai adalah tanggal tombol <b>Tandai Lunas</b> ditekan. Bila salah, tekan
  <b>Batalkan Lunas</b> dan saldo kembali seperti semula.</p>
</div>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Daftar Hutang &amp; Piutang</h2>
      <p><?= (int) $ringkas['baris'] ?> catatan yang tampil. Setiap catatan mempengaruhi <b>Saldo Kas
        saat ditandai LUNAS</b>: hutang lunas = uang keluar, piutang lunas = uang masuk.</p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="mdr_cetak_hutang.php<?= e($qsCetak) ?>" target="_blank" rel="noopener"><?= ikon('print', 15) ?> Cetak</a>
      <a class="btn btn-primary btn-sm" href="mdr_hutang_form.php"><?= ikon('plus', 15) ?> Catatan Baru</a>
    </div>
  </div>

  <form class="filterbar mb16" method="get" action="mdr_hutang.php">
    <div>
      <label class="f" for="fJenis">Jenis</label>
      <select id="fJenis" name="jenis" data-auto>
        <option value="">Semua jenis</option>
        <?php foreach (JENIS_HUTANG as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $f['jenis'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="f" for="fStatus">Status</label>
      <select id="fStatus" name="status" data-auto>
        <option value="">Semua status</option>
        <?php foreach (STATUS_HUTANG as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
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
      <input type="search" id="fCari" name="cari" value="<?= e($f['cari']) ?>" placeholder="nama pihak / keterangan">
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('filter', 15) ?> Tampilkan</button>
      <?php if ($f['jenis'] !== '' || $f['status'] !== '' || $f['dari'] !== '' || $f['sampai'] !== '' || $f['cari'] !== ''): ?>
        <a class="btn btn-ghost btn-sm" href="mdr_hutang.php">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (!$baris): ?>
    <div class="empty">
      <?= ikon('scale', 40) ?>
      <h3>Belum ada catatan hutang atau piutang</h3>
      <p>Catat hutang (kewajiban membayar) atau piutang (tagihan yang belum diterima), atau ubah saringan di atas.</p>
      <a class="btn btn-primary" href="mdr_hutang_form.php"><?= ikon('plus', 15) ?> Catatan Baru</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th style="width:52px">No</th>
            <th>Tanggal</th>
            <th>Jenis</th>
            <th>Nama Pihak</th>
            <th>Keterangan</th>
            <th class="num">Jumlah</th>
            <th>Status</th>
            <th class="right" style="width:230px">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($baris as $i => $h): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td class="nowrap"><?= e(tanggal_id((string) $h['tanggal'])) ?><span class="tbl-sub"><?= e(hari_id((string) $h['tanggal'])) ?></span></td>
              <td><span class="pill <?= (string) $h['jenis'] === 'hutang' ? 'pill-err' : 'pill-ok' ?>"><?= e(jenis_hutang_label((string) $h['jenis'])) ?></span></td>
              <td><?= e((string) $h['pihak']) ?></td>
              <td><?= e((string) ($h['keterangan'] ?? '')) !== '' ? e((string) $h['keterangan']) : '<span class="mut">-</span>' ?><?php
                if ((string) $h['status'] === 'lunas' && trim((string) ($h['lunas_pada'] ?? '')) !== '') {
                  echo '<span class="tbl-sub">Lunas ' . e(waktu_id((string) $h['lunas_pada']))
                     . ' (' . ((string) $h['jenis'] === 'piutang' ? 'masuk' : 'keluar') . ' ' . e(rp($h['jumlah']))
                     . ' ke Saldo Kas)</span>';
                } elseif ((string) $h['status'] === 'lunas') {
                  echo '<span class="tbl-sub">Lunas, mempengaruhi Saldo Kas</span>';
                }
              ?></td>
              <td class="num money"><?= e(rp($h['jumlah'])) ?></td>
              <td>
                <span class="pill <?= e(status_hutang_pil((string) $h['status'])) ?>"><?= e(status_hutang_label((string) $h['status'])) ?></span>
              </td>
              <td>
                <div class="row-actions">
                  <form method="post" action="mdr_hutang.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="status">
                    <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                    <input type="hidden" name="status" value="<?= (string) $h['status'] === 'lunas' ? 'belum' : 'lunas' ?>">
                    <?= saring_hutang_hidden($f) ?>
                    <button class="btn btn-ok btn-sm" type="submit"><?= (string) $h['status'] === 'lunas' ? 'Batalkan Lunas' : 'Tandai Lunas' ?></button>
                  </form>
                  <a class="btn btn-ghost btn-sm" href="mdr_hutang_form.php?id=<?= (int) $h['id'] ?>"><?= ikon('edit', 14) ?> Ubah</a>
                  <form method="post" action="mdr_hutang.php" data-confirm="Hapus catatan <?= e(jenis_hutang_label((string) $h['jenis'])) ?> atas nama <?= e((string) $h['pihak']) ?> (<?= e(rp($h['jumlah'])) ?>)?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                    <?= saring_hutang_hidden($f) ?>
                    <button class="btn btn-danger btn-sm" type="submit"><?= ikon('trash', 14) ?> Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="5">JUMLAH YANG TAMPIL (hutang <?= e(rp($ringkas['hutang'])) ?> / piutang <?= e(rp($ringkas['piutang'])) ?>)</td>
            <td class="num"><?= e(rp($ringkas['hutang'] + $ringkas['piutang'])) ?></td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php
page_bottom();
