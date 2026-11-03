<?php
/**
 * Bendahara Yayasan — FORM SETORAN KE YAYASAN (tambah / ubah).
 * Setelah disimpan, bukti setoran dapat langsung dicetak.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('yayasan');

$u = current_user();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$lama = $id > 0 ? yys_setor_by_id($id) : null;
if ($id > 0 && !$lama) {
    flash('Data setoran itu tidak ditemukan.', 'warn');
    redirect('yys_setor.php');
}
$ubah = $lama !== null;
$galat = [];

$nilai = [
    'tanggal'    => (string) ($_POST['tanggal'] ?? ($lama['tanggal'] ?? date('Y-m-d'))),
    'jumlah'     => (string) ($_POST['jumlah'] ?? ($lama['jumlah'] ?? '')),
    'penerima'   => (string) ($_POST['penerima'] ?? ($lama['penerima'] ?? '')),
    'keterangan' => (string) ($_POST['keterangan'] ?? ($lama['keterangan'] ?? '')),
    'petugas'    => (string) ($_POST['petugas'] ?? ($lama['petugas'] ?? (string) $u['nama'])),
    // tujuan setoran: 'yayasan' (uang Prota & Infaq) atau 'madrasah' (sisa dana lainnya)
    'kelompok'   => yys_kelompok_baku((string) ($_POST['kelompok'] ?? ($lama['kelompok'] ?? 'yayasan'))),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $tanggal = tgl_ok($nilai['tanggal']);
    if ($tanggal === null) {
        $galat[] = 'Tanggal setoran wajib diisi dengan benar.';
    }
    $jumlah = uang($nilai['jumlah']);
    if ($jumlah <= 0) {
        $galat[] = 'Jumlah setoran wajib diisi lebih besar dari nol.';
    }
    // Saldo yang tersedia dihitung PER KELOMPOK DANA (setoran yang sedang diubah dikecualikan):
    //   kelompok 'yayasan'  = penerimaan tagihan Prota & Infaq - setoran sebelumnya ke yayasan
    //   kelompok 'madrasah' = penerimaan tagihan lain - setoran sebelumnya ke madrasah
    $dana = yys_dana_kelompok();
    $tersedia = (int) $dana[$nilai['kelompok']]['penerimaan'];
    if ($ubah) {
        $tersedia += (int) $lama['jumlah'];   // setoran yang sedang diubah dikembalikan dulu
    }
    $tersedia -= (int) val('SELECT COALESCE(SUM(jumlah),0) FROM yys_setor WHERE kelompok = ?', [$nilai['kelompok']]);
    if ($jumlah > $tersedia) {
        $galat[] = 'Jumlah setoran ' . yys_kelompok_label($nilai['kelompok']) . ' (' . rp($jumlah)
            . ') melebihi saldo yang tersedia (' . rp($tersedia) . '). Periksa kembali penerimaan tagihan '
            . 'kelompok itu dan setoran sebelumnya.';
    }
    if (function_exists('mb_substr')) {
        $nilai['penerima'] = mb_substr(trim($nilai['penerima']), 0, 100);
        $nilai['petugas'] = mb_substr(trim($nilai['petugas']), 0, 100);
        $nilai['keterangan'] = mb_substr(trim($nilai['keterangan']), 0, 200);
    } else {
        $nilai['penerima'] = substr(trim($nilai['penerima']), 0, 100);
        $nilai['petugas'] = substr(trim($nilai['petugas']), 0, 100);
        $nilai['keterangan'] = substr(trim($nilai['keterangan']), 0, 200);
    }

    if (!$galat) {
        $now = date('Y-m-d H:i:s');
        if ($ubah) {
            q('UPDATE yys_setor SET tanggal = ?, jumlah = ?, kelompok = ?, penerima = ?, keterangan = ?, petugas = ?, petugas_id = ? WHERE id = ?',
                [$tanggal, $jumlah, $nilai['kelompok'], $nilai['penerima'] !== '' ? $nilai['penerima'] : null,
                 $nilai['keterangan'] !== '' ? $nilai['keterangan'] : null,
                 $nilai['petugas'] !== '' ? $nilai['petugas'] : null, (int) $u['id'], $id]);
            flash('Setoran ' . rp($jumlah) . ' (' . yys_kelompok_label($nilai['kelompok']) . ') berhasil diperbarui.', 'ok');
            redirect('yys_kwitansi_setor.php?id=' . $id);
        }
        q('INSERT INTO yys_setor (tanggal, jumlah, kelompok, penerima, keterangan, petugas, petugas_id, dibuat)
           VALUES (?,?,?,?,?,?,?,?)',
            [$tanggal, $jumlah, $nilai['kelompok'], $nilai['penerima'] !== '' ? $nilai['penerima'] : null,
             $nilai['keterangan'] !== '' ? $nilai['keterangan'] : null,
             $nilai['petugas'] !== '' ? $nilai['petugas'] : null, (int) $u['id'], $now]);
        $baru = (int) val('SELECT MAX(id) FROM yys_setor');
        flash('Setoran ' . rp($jumlah) . ' (' . yys_kelompok_label($nilai['kelompok']) . ') berhasil dicatat. '
            . 'Saldo ' . yys_kelompok_label($nilai['kelompok']) . ' menjadi '
            . rp(yys_saldo($nilai['kelompok'])) . '.', 'ok');
        redirect('yys_kwitansi_setor.php?id=' . $baru . '&baru=1');
    }
}

$danaKel = yys_dana_kelompok();
$tersediaKel = [];
foreach (array_keys(YYS_KELOMPOK) as $k) {
    $tersediaKel[$k] = (int) $danaKel[$k]['penerimaan'] - (int) $danaKel[$k]['setor'];
    if ($ubah && yys_kelompok_baku((string) $lama['kelompok']) === $k) {
        $tersediaKel[$k] += (int) $lama['jumlah'];
    }
}

page_top($ubah ? 'Ubah Setoran' : 'Setoran Baru', 'Setoran hasil tagihan siswa ke yayasan');
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2><?= $ubah ? 'Ubah Setoran' : 'Setoran Baru' ?></h2>
      <p><?= $ubah
            ? 'Memperbarui setoran tanggal ' . e(tanggal_id((string) $lama['tanggal'])) . '.'
            : 'Catat penyerahan uang hasil tagihan siswa kepada yayasan.' ?></p>
    </div>
    <a class="btn btn-ghost btn-sm" href="yys_setor.php"><?= ikon('send', 15) ?> Daftar Setoran</a>
  </div>

  <?php if ($galat): ?>
    <div class="alert alert-err">
      <?= ikon('alert', 16) ?>
      <span><b>Periksa isian berikut:</b>
        <ul class="list-ok" style="margin-top:6px">
          <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
        </ul>
      </span>
    </div>
  <?php endif; ?>

  <div class="stat-uang mb16">
    <?php foreach (YYS_KELOMPOK as $k => $lbl): ?>
      <div class="kotak sisa">
        <div class="lbl">Saldo <?= e($lbl) ?></div>
        <div class="nilai"><?= e(rp($tersediaKel[$k])) ?></div>
        <div class="sub">Penerimaan <?= e(rp($danaKel[$k]['penerimaan'])) ?>
          &middot; sudah disetor <?= e(rp($danaKel[$k]['setor'])) ?></div>
      </div>
    <?php endforeach; ?>
    <div class="kotak masuk">
      <div class="lbl">Dana yang Menjadi Hak Yayasan</div>
      <div class="nilai"><?= e(rp($danaKel['yayasan']['penerimaan'])) ?></div>
      <div class="sub">Dari tagihan Prota &amp; Infaq</div>
    </div>
  </div>
  <p class="hint mb16">Uang tagihan <b>Prota &amp; Infaq</b> disetorkan ke <b>Yayasan</b>, sedangkan
    tagihan lain (Registrasi, Map Raport, Trening, Ujian, dan lain-lain) menjadi <b>saldo madrasah</b>
    untuk disetorkan ke madrasah.</p>

  <form method="post" action="yys_setor_form.php<?= $ubah ? '?id=' . (int) $id : '' ?>" id="formSetor">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <div class="form-grid">
      <div>
        <label class="f">Disetorkan Ke *</label>
        <div class="radio-baris">
          <?php foreach (YYS_KELOMPOK as $k => $lbl): ?>
            <label>
              <input type="radio" name="kelompok" value="<?= e($k) ?>" <?= $nilai['kelompok'] === $k ? 'checked' : '' ?> required>
              <?= e($lbl) ?><?= $k === 'yayasan' ? ' (Prota &amp; Infaq)' : ' (dana lainnya)' ?>
            </label>
          <?php endforeach; ?>
        </div>
        <p class="hint">Setoran hanya boleh melebihi saldo kelompoknya sendiri.</p>
      </div>

      <div class="grid g2">
        <div>
          <label class="f" for="tanggal">Tanggal Setoran *</label>
          <input type="date" id="tanggal" name="tanggal" required value="<?= e($nilai['tanggal']) ?>">
        </div>
        <div>
          <label class="f" for="jumlah">Jumlah Setoran (Rupiah) *</label>
          <input type="number" id="jumlah" name="jumlah" min="0" step="1000" required
            value="<?= $nilai['jumlah'] !== '' ? (int) uang($nilai['jumlah']) : '' ?>" placeholder="0">
          <div class="terbilang mb8"><b id="nilaiPola">Rp 0</b> (<span id="nilaiTerbilang">nol rupiah</span>)</div>
        </div>
      </div>
      <div class="grid g2">
        <div>
          <label class="f" for="penerima">Diterima oleh (nama petugas penerima)</label>
          <input type="text" id="penerima" name="penerima" maxlength="100" value="<?= e($nilai['penerima']) ?>" placeholder="mis. Bendahara Yayasan / Ketua Yayasan">
        </div>
        <div>
          <label class="f" for="petugas">Disetorkan oleh (bendahara)</label>
          <input type="text" id="petugas" name="petugas" maxlength="100" value="<?= e($nilai['petugas']) ?>">
        </div>
      </div>
      <div>
        <label class="f" for="keterangan">Keterangan</label>
        <input type="text" id="keterangan" name="keterangan" maxlength="200" value="<?= e($nilai['keterangan']) ?>" placeholder="mis. setoran tagihan Registrasi & Map Raport bulan ini">
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> <?= $ubah ? 'Simpan Perubahan' : 'Simpan &amp; Cetak Bukti' ?></button>
        <a class="btn btn-ghost" href="yys_setor.php">Batal</a>
      </div>
    </div>
  </form>
</div>
<?php
page_bottom();
