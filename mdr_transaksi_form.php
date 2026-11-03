<?php
/**
 * Formulir Transaksi: menambah atau mengubah pemasukan/pengeluaran.
 * Isian: Tanggal, Jenis (Pemasukan/Pengeluaran), Keterangan (uraian kegiatan), Jumlah.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('madrasah');

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$lama = $id > 0 ? transaksi_by_id($id) : null;
if ($id > 0 && !$lama) {
    flash('Transaksi itu tidak ditemukan.', 'warn');
    redirect('mdr_transaksi.php');
}
$ubah = $lama !== null;

// Nilai awal formulir.
$nilai = [
    'tanggal'    => (string) ($lama['tanggal'] ?? date('Y-m-d')),
    'jenis'      => (string) ($lama['jenis'] ?? ($_GET['jenis'] ?? 'pemasukan')),
    'kategori'   => (string) ($lama['kategori'] ?? ($_GET['kategori'] ?? MDR_KATEGORI_BAWAAN)),
    'keterangan' => (string) ($lama['keterangan'] ?? ''),
    'jumlah'     => (string) ($lama['jumlah'] ?? ''),
];
if (!isset(JENIS_TRANSAKSI[$nilai['jenis']])) {
    $nilai['jenis'] = 'pemasukan';
}
if (!mdr_kategori_sah($nilai['kategori'])) {
    $nilai['kategori'] = MDR_KATEGORI_BAWAAN;
}

$galat = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $nilai['tanggal']    = (string) ($_POST['tanggal'] ?? '');
    $nilai['jenis']      = (string) ($_POST['jenis'] ?? '');
    $nilai['kategori']   = (string) ($_POST['kategori'] ?? '');
    $nilai['keterangan'] = trim((string) ($_POST['keterangan'] ?? ''));
    $nilai['jumlah']     = (string) ($_POST['jumlah'] ?? '');

    if (!isset(JENIS_TRANSAKSI[$nilai['jenis']])) {
        $galat[] = 'Jenis transaksi wajib dipilih (Pemasukan atau Pengeluaran).';
    }
    // Kategori dana WAJIB dipilih (permintaan pemilik) supaya laporan & saldo kas terpisah.
    if (!mdr_kategori_sah($nilai['kategori'])) {
        $galat[] = 'Kategori dana wajib dipilih: ' . implode(' atau ', MDR_KATEGORI) . '.';
    }
    $tanggal = tgl_ok($nilai['tanggal']);
    if ($tanggal === null) {
        $galat[] = 'Tanggal wajib diisi dengan format tanggal yang benar.';
    }
    if ($nilai['keterangan'] === '') {
        $galat[] = 'Keterangan (uraian kegiatan transaksi) wajib diisi.';
    }
    $jumlah = uang($nilai['jumlah']);
    if ($jumlah <= 0) {
        $galat[] = 'Jumlah wajib diisi dengan angka rupiah lebih besar dari nol.';
    }

    if (!$galat) {
        $now = date('Y-m-d H:i:s');
        if ($ubah) {
            q('UPDATE mdr_transaksi SET tanggal = ?, jenis = ?, kategori = ?, keterangan = ?, jumlah = ?, diubah = ? WHERE id = ?',
                [$tanggal, $nilai['jenis'], $nilai['kategori'], $nilai['keterangan'], $jumlah, $now, $id]);
            flash('Transaksi ' . tanggal_id($tanggal) . ' berhasil diperbarui.', 'ok');
        } else {
            q('INSERT INTO mdr_transaksi (tanggal, jenis, kategori, keterangan, jumlah, dibuat, diubah) VALUES (?,?,?,?,?,?,?)',
                [$tanggal, $nilai['jenis'], $nilai['kategori'], $nilai['keterangan'], $jumlah, $now, $now]);
            flash(ucfirst(jenis_transaksi_label($nilai['jenis'])) . ' ' . rp($jumlah) . ' tanggal '
                . tanggal_id($tanggal) . ' berhasil dicatat pada ' . mdr_kategori_label($nilai['kategori'])
                . '. Saldo ' . mdr_kategori_label($nilai['kategori']) . ' ikut bertambah/berkurang.', 'ok');
        }
        redirect('mdr_transaksi.php');
    }
}

page_top($ubah ? 'Ubah Transaksi' : 'Transaksi Baru', 'Catatan pemasukan & pengeluaran ' . nama_lembaga());
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2><?= $ubah ? 'Ubah Transaksi' : 'Transaksi Baru' ?></h2>
      <p><?= $ubah
            ? 'Memperbarui transaksi tanggal ' . e(tanggal_id((string) $lama['tanggal'])) . '. Perubahan langsung mempengaruhi Saldo Kas.'
            : 'Setiap pemasukan menambah Saldo Kas, setiap pengeluaran menguranginya. Pilih Kategori Dana (Dana BOS / Dana Madrasah).' ?></p>
    </div>
    <a class="btn btn-ghost btn-sm" href="mdr_transaksi.php"><?= ikon('swap', 15) ?> Daftar Transaksi</a>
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

  <form method="post" action="mdr_transaksi_form.php<?= $ubah ? '?id=' . (int) $id : '' ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">

    <div class="form-grid">
      <div>
        <label class="f">Kategori Dana *</label>
        <div class="radio-baris">
          <?php foreach (MDR_KATEGORI as $k => $lbl): ?>
            <label>
              <input type="radio" name="kategori" value="<?= e($k) ?>" required
                <?= $nilai['kategori'] === $k ? 'checked' : '' ?>>
              <?= ikon('coins', 15) ?> <?= e($lbl) ?>
            </label>
          <?php endforeach; ?>
        </div>
        <p class="hint">Setiap transaksi wajib memakai salah satu kategori, sehingga
          <b>laporan &amp; saldo kas terpisah</b> antara Dana BOS dan Dana Madrasah.</p>
      </div>

      <div>
        <label class="f">Jenis Transaksi *</label>
        <div class="radio-baris">
          <?php foreach (JENIS_TRANSAKSI as $k => $lbl): ?>
            <label>
              <input type="radio" name="jenis" value="<?= e($k) ?>" <?= $nilai['jenis'] === $k ? 'checked' : '' ?>>
              <?= ikon($k === 'pemasukan' ? 'in' : 'out', 15) ?> <?= e($lbl) ?>
            </label>
          <?php endforeach; ?>
        </div>
        <p class="hint">Pemasukan = uang masuk (menambah saldo), Pengeluaran = uang keluar (mengurangi saldo).</p>
      </div>

      <div>
        <label class="f" for="tanggal">Tanggal *</label>
        <input type="date" id="tanggal" name="tanggal" required value="<?= e($nilai['tanggal']) ?>">
      </div>

      <div>
        <label class="f" for="keterangan">Keterangan / Uraian Kegiatan Transaksi *</label>
        <textarea id="keterangan" name="keterangan" required maxlength="500"
          placeholder="mis. Penerimaan dana BOS tahap 1 / Pembelian alat tulis kantor"><?= e($nilai['keterangan']) ?></textarea>
      </div>

      <div>
        <label class="f" for="jumlahUang">Jumlah (Rupiah) *</label>
        <input type="number" id="jumlahUang" name="jumlah" min="0" step="1" required
          value="<?= e($nilai['jumlah'] === '' ? '' : num_input(uang($nilai['jumlah']))) ?>" placeholder="mis. 1500000">
        <div class="terbilang">
          <b id="nilaiPola">Rp 0</b> (<span id="nilaiTerbilang">nol rupiah</span>)
        </div>
        <p class="hint">Tulis angka tanpa titik/koma, mis. <code>1500000</code>.</p>
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> <?= $ubah ? 'Simpan Perubahan' : 'Simpan Transaksi' ?></button>
        <a class="btn btn-ghost" href="mdr_transaksi.php">Batal</a>
      </div>
    </div>
  </form>
</div>
<?php
page_bottom();
