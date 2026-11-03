<?php
/**
 * Formulir Hutang / Piutang: menambah atau mengubah catatan.
 * Isian: Jenis (Hutang/Piutang), Nama Pihak, Jumlah, Tanggal, Keterangan, Status.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('madrasah');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$lama = $id > 0 ? hutang_by_id($id) : null;
if ($id > 0 && !$lama) {
    flash('Catatan itu tidak ditemukan.', 'warn');
    redirect('mdr_hutang.php');
}
$ubah = $lama !== null;

$nilai = [
    'jenis'      => (string) ($lama['jenis'] ?? ($_GET['jenis'] ?? 'hutang')),
    'pihak'      => (string) ($lama['pihak'] ?? ''),
    'jumlah'     => (string) ($lama['jumlah'] ?? ''),
    'tanggal'    => (string) ($lama['tanggal'] ?? date('Y-m-d')),
    'keterangan' => (string) ($lama['keterangan'] ?? ''),
    'status'     => (string) ($lama['status'] ?? 'belum'),
];
if (!isset(JENIS_HUTANG[$nilai['jenis']])) {
    $nilai['jenis'] = 'hutang';
}
if (!isset(STATUS_HUTANG[$nilai['status']])) {
    $nilai['status'] = 'belum';
}

$galat = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    foreach (array_keys($nilai) as $k) {
        $nilai[$k] = (string) ($_POST[$k] ?? '');
    }
    $nilai['pihak'] = trim($nilai['pihak']);
    $nilai['keterangan'] = trim($nilai['keterangan']);

    if (!isset(JENIS_HUTANG[$nilai['jenis']])) {
        $galat[] = 'Jenis wajib dipilih (Hutang atau Piutang).';
    }
    if (!isset(STATUS_HUTANG[$nilai['status']])) {
        $galat[] = 'Status wajib dipilih (Belum Lunas atau Lunas).';
    }
    if ($nilai['pihak'] === '') {
        $galat[] = 'Nama pihak wajib diisi (mis. nama orang, toko, atau lembaga).';
    }
    $tanggal = tgl_ok($nilai['tanggal']);
    if ($tanggal === null) {
        $galat[] = 'Tanggal wajib diisi dengan format tanggal yang benar.';
    }
    $jumlah = uang($nilai['jumlah']);
    if ($jumlah <= 0) {
        $galat[] = 'Jumlah wajib diisi dengan angka rupiah lebih besar dari nol.';
    }

    if (!$galat) {
        $now = date('Y-m-d H:i:s');
        $lunasPada = null;
        if ($nilai['status'] === 'lunas') {
            $sebelumnya = (string) ($lama['lunas_pada'] ?? '');
            $lunasPada = $sebelumnya !== '' ? $sebelumnya : $now;
        }
        if ($ubah) {
            q('UPDATE mdr_hutang SET jenis = ?, pihak = ?, jumlah = ?, tanggal = ?, keterangan = ?, status = ?, lunas_pada = ?, diubah = ? WHERE id = ?',
                [$nilai['jenis'], $nilai['pihak'], $jumlah, $tanggal, $nilai['keterangan'], $nilai['status'], $lunasPada, $now, $id]);
            flash(jenis_hutang_label($nilai['jenis']) . ' atas nama ' . $nilai['pihak'] . ' berhasil diperbarui.', 'ok');
        } else {
            q('INSERT INTO mdr_hutang (jenis, pihak, jumlah, tanggal, keterangan, status, lunas_pada, dibuat, diubah) VALUES (?,?,?,?,?,?,?,?,?)',
                [$nilai['jenis'], $nilai['pihak'], $jumlah, $tanggal, $nilai['keterangan'], $nilai['status'], $lunasPada, $now, $now]);
            flash(jenis_hutang_label($nilai['jenis']) . ' ' . rp($jumlah) . ' atas nama ' . $nilai['pihak']
                . ' tanggal ' . tanggal_id($tanggal) . ' berhasil dicatat.', 'ok');
        }
        redirect('mdr_hutang.php');
    }
}

page_top($ubah ? 'Ubah Hutang / Piutang' : 'Hutang / Piutang Baru', 'Catatan hutang & piutang ' . nama_lembaga());
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2><?= $ubah ? 'Ubah Hutang / Piutang' : 'Hutang / Piutang Baru' ?></h2>
      <p>Hutang = kewajiban yang harus dibayar. Piutang = tagihan yang harus diterima.</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="mdr_hutang.php"><?= ikon('scale', 15) ?> Daftar Hutang Piutang</a>
  </div>

  <?php if ($galat): ?>
    <div class="alert alert-err">
      <?= ikon('alert', 16) ?>
      <span>
        <b>Periksa isian berikut:</b>
        <ul class="list-ok" style="margin-top:6px">
          <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
        </ul>
      </span>
    </div>
  <?php endif; ?>

  <form method="post" action="mdr_hutang_form.php<?= $ubah ? '?id=' . (int) $id : '' ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">

    <div class="grid g2">
      <div class="form-grid">
        <div>
          <label class="f">Jenis *</label>
          <div class="radio-baris">
            <?php foreach (JENIS_HUTANG as $k => $lbl): ?>
              <label>
                <input type="radio" name="jenis" value="<?= e($k) ?>" <?= $nilai['jenis'] === $k ? 'checked' : '' ?>>
                <?= ikon($k === 'hutang' ? 'out' : 'in', 15) ?> <?= e($lbl) ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div>
          <label class="f" for="pihak">Nama Pihak *</label>
          <input type="text" id="pihak" name="pihak" required maxlength="120" value="<?= e($nilai['pihak']) ?>"
            placeholder="mis. Toko Maju Jaya / Bapak Ahmad / Bendahara BOS">
        </div>
        <div>
          <label class="f" for="jumlahUang">Jumlah (Rupiah) *</label>
          <input type="number" id="jumlahUang" name="jumlah" min="0" step="1" required
            value="<?= e($nilai['jumlah'] === '' ? '' : num_input(uang($nilai['jumlah']))) ?>" placeholder="mis. 750000">
          <div class="terbilang">
            <b id="nilaiPola">Rp 0</b> (<span id="nilaiTerbilang">nol rupiah</span>)
          </div>
        </div>
      </div>

      <div class="form-grid">
        <div>
          <label class="f" for="tanggal">Tanggal *</label>
          <input type="date" id="tanggal" name="tanggal" required value="<?= e($nilai['tanggal']) ?>">
        </div>
        <div>
          <label class="f">Status *</label>
          <div class="radio-baris">
            <?php foreach (STATUS_HUTANG as $k => $lbl): ?>
              <label>
                <input type="radio" name="status" value="<?= e($k) ?>" <?= $nilai['status'] === $k ? 'checked' : '' ?>>
                <?= e($lbl) ?>
              </label>
            <?php endforeach; ?>
          </div>
          <p class="hint">Pilih <b>Lunas</b> bila hutang/piutang ini sudah selesai dibayar atau diterima.</p>
        </div>
        <div>
          <label class="f" for="keterangan">Keterangan</label>
          <textarea id="keterangan" name="keterangan" maxlength="500"
            placeholder="mis. Pinjaman untuk pembelian perlengkapan / Sisa pembayaran yang belum ditagih"><?= e($nilai['keterangan']) ?></textarea>
        </div>
      </div>
    </div>

    <div class="form-actions mt16">
      <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> <?= $ubah ? 'Simpan Perubahan' : 'Simpan Catatan' ?></button>
      <a class="btn btn-ghost" href="mdr_hutang.php">Batal</a>
    </div>
  </form>
</div>
<?php
page_bottom();
