<?php
/**
 * Bendahara Yayasan — TRANSAKSI PEMBAYARAN (form input).
 * Bendahara memilih siswa, lalu memilih tagihan yang dibayar. Pembayaran dapat berupa
 * CASH (sekali penuh) atau CICILAN (beberapa kali). Setelah tersimpan, kwitansi dapat dicetak.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('yayasan');

$u = current_user();
$tahunSemua = yys_tahun_list();

$aksi = (string) ($_POST['aksi'] ?? '');
$siswaId = (int) ($_GET['siswa'] ?? $_POST['siswa_id'] ?? 0);
$taId = (int) ($_GET['ta'] ?? $_POST['tahun_id'] ?? 0);
if ($taId <= 0 || !yys_tahun_by_id($taId)) {
    $taId = yys_tahun_id_aktif();
}
$siswa = yys_siswa_by_id($siswaId);
if ($siswaId > 0 && !$siswa) {
    flash('Data siswa itu tidak ditemukan.', 'warn');
    redirect('yys_bayar.php');
}

$galat = [];
// tagihan yang disorot pertama (dari tautan "Bayar" pada kartu tagihan siswa)
$tagihanPilih = (int) ($_GET['tagihan'] ?? 0);
$metode = (string) ($_POST['metode'] ?? 'cash');
if (!isset(YYS_METODE[$metode])) {
    $metode = 'cash';
}
$nilai = [
    'tanggal'    => (string) ($_POST['tanggal'] ?? date('Y-m-d')),
    'jumlah'     => (string) ($_POST['jumlah'] ?? ''),
    'keterangan' => (string) ($_POST['keterangan'] ?? ''),
];

// ---------------- simpan pembayaran (boleh BEBERAPA jenis tagihan -> SATU kwitansi) ----------------
// Permintaan pemilik: "Ketika siswa membayar lebih dari satu jenis tagihan pastikan jadi satu
// kwitansi" — semua baris disimpan dengan NOMOR KWITANSI (grup) yang sama.
$bayarPilih = [];      // tagihan_id => nominal yang dibayar (dari POST)
$bayarIsi = [];        // baris siap simpan (tagihan, jumlah, sisa setelah bayar)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $aksi === 'bayar') {
    csrf_guard();
    if (!$siswa) {
        $galat[] = 'Pilih siswa terlebih dahulu.';
    }
    $tanggal = tgl_ok($nilai['tanggal']);
    if ($tanggal === null) {
        $galat[] = 'Tanggal pembayaran wajib diisi dengan benar.';
    }
    // nilai yang dicentang: bayar[tagihan_id] = jumlah
    $bayarPost = $_POST['bayar'] ?? [];
    if (!is_array($bayarPost)) {
        $bayarPost = [];
    }
    if ($siswa) {
        $kelasId = (int) ($siswa['kelas_id'] ?? 0);
        foreach (yys_tagihan_siswa($siswa, $taId) as $t) {
            $tid = (int) $t['tagihan_id'];
            if (!array_key_exists($tid, $bayarPost)) {
                continue;   // tidak dicentang
            }
            $jumlah = uang($bayarPost[$tid]);
            if ($jumlah <= 0) {
                continue;   // dicentang tapi jumlahnya kosong -> diabaikan
            }
            $bayarPilih[$tid] = $jumlah;
            // URUTAN PENTING: sasaran diperiksa LEBIH DULU daripada "nominal belum diatur".
            // Pada tagihan bersasaran khusus, `nominal` sengaja dinolkan untuk siswa yang tidak
            // cocok (lihat yys_tagihan_siswa()), sehingga bila urutannya dibalik pesannya menjadi
            // "belum diatur nominalnya" — padahal yang sebenarnya terjadi: tagihan tidak berlaku
            // bagi siswa itu (mis. Trening Putri untuk siswa putra).
            $sasaranTagihan = (string) ($t['sasaran'] ?? 'semua');
            if (!empty($t['tidak_berlaku'])) {
                $galat[] = 'Tagihan ' . (string) $t['nama'] . ' bersasaran ' . yys_sasaran_label($sasaranTagihan)
                    . ', sehingga tidak berlaku untuk ' . (string) $siswa['nama'] . ' ('
                    . yys_jk_label((string) ($siswa['jenis_kelamin'] ?? '')) . ').';
                continue;
            }
            if (!$t['ada']) {
                $galat[] = 'Tagihan ' . (string) $t['nama'] . ' belum diatur nominalnya untuk kelas '
                    . yys_kelas_nama($kelasId) . ' pada tahun ajaran ini (menu Jenis Tagihan → Seting Nominal).';
                continue;
            }
            $sisa = (int) $t['sisa'];
            if ($sisa <= 0) {
                $galat[] = 'Tagihan ' . (string) $t['nama'] . ' sudah lunas untuk siswa ini.';
                continue;
            }
            if ($jumlah > $sisa) {
                $galat[] = 'Jumlah pembayaran ' . (string) $t['nama'] . ' (' . rp($jumlah)
                    . ') melebihi sisa tagihannya (' . rp($sisa) . ').';
                continue;
            }
            $bayarIsi[] = ['baris' => $t, 'jumlah' => $jumlah, 'sisa' => $sisa];
        }
        if (!$bayarPilih) {
            $galat[] = 'Centang minimal satu jenis tagihan yang dibayar dan isi jumlahnya.';
        }
    }
    if (function_exists('mb_substr')) {
        $nilai['keterangan'] = mb_substr(trim($nilai['keterangan']), 0, 200);
    } else {
        $nilai['keterangan'] = substr(trim($nilai['keterangan']), 0, 200);
    }

    if (!$galat) {
        $now = date('Y-m-d H:i:s');
        $kelasId = (int) ($siswa['kelas_id'] ?? 0);
        $totalBayar = 0;
        foreach ($bayarIsi as $b) {
            $totalBayar += (int) $b['jumlah'];
        }
        // SATU nomor kwitansi untuk seluruh baris pembayaran ini
        $nomor = yys_kwitansi_nomor_baru((string) $tanggal);
        $pdo = db();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            foreach ($bayarIsi as $b) {
                $t = $b['baris'];
                q('INSERT INTO yys_pembayaran (siswa_id, siswa_nama, tagihan_id, tagihan_nama, kelas_id, kelas_nama,
                     tahun_id, tahun_nama, tanggal, jumlah, metode, keterangan, petugas_id, petugas, grup, dibuat, diubah)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$siswaId, (string) $siswa['nama'], (int) $t['tagihan_id'], (string) $t['nama'], $kelasId,
                     yys_kelas_nama($kelasId), $taId, yys_tahun_nama($taId), $tanggal, (int) $b['jumlah'], $metode,
                     $nilai['keterangan'] !== '' ? $nilai['keterangan'] : null,
                     (int) $u['id'], (string) $u['nama'], $nomor, $now, $now]);
            }
            $pdo->exec('COMMIT');
        } catch (Throwable $ex) {
            $pdo->exec('ROLLBACK');
            $galat[] = 'Pembayaran gagal disimpan (tidak ada data yang berubah): ' . $ex->getMessage();
        }
        if (!$galat) {
            $jml = count($bayarIsi);
            flash($jml > 1
                ? 'Pembayaran ' . $jml . ' jenis tagihan (total ' . rp($totalBayar) . ') a/n '
                    . (string) $siswa['nama'] . ' berhasil dicatat dalam SATU kwitansi (' . $nomor . ').'
                : 'Pembayaran ' . rp($totalBayar) . ' untuk ' . (string) $bayarIsi[0]['baris']['nama']
                    . ' a/n ' . (string) $siswa['nama'] . ' berhasil dicatat (kwitansi ' . $nomor . ').', 'ok');
            redirect('yys_kwitansi.php?grup=' . rawurlencode($nomor) . '&baru=1');
        }
    }
}

$daftarSiswa = all('SELECT s.*, k.nama AS kelas_nama FROM yys_siswa s
                    LEFT JOIN yys_kelas k ON k.id = s.kelas_id
                    ORDER BY k.urutan ASC, k.nama ASC, s.nama ASC, s.id ASC');
$tagihanSiswa = $siswa ? yys_tagihan_siswa($siswa, $taId) : [];
$ringkas = $siswa ? yys_siswa_tagihan_ringkas($siswa, $taId) : null;

page_top('Transaksi Pembayaran', 'Pembayaran tagihan siswa (cash atau cicilan)');
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2>Pilih Siswa</h2>
      <p>Pilih siswa dan tahun ajaran, lalu tekan <b>Tampilkan Tagihan</b> untuk melihat tagihan yang belum lunas.</p>
    </div>
    <a class="btn btn-ghost btn-sm" href="yys_bayar.php"><?= ikon('receipt', 15) ?> Daftar Pembayaran</a>
  </div>
  <form class="filterbar" method="get" action="yys_bayar_form.php" id="formPilihSiswa">
    <div>
      <label class="f" for="tahun">Tahun Ajaran</label>
      <select id="tahun" name="ta" data-auto>
        <?php foreach ($tahunSemua as $t): ?>
          <option value="<?= (int) $t['id'] ?>" <?= $taId === (int) $t['id'] ? 'selected' : '' ?>>
            <?= e((string) $t['nama']) ?><?= (int) $t['aktif'] === 1 ? ' (aktif)' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-lebar">
      <label class="f" for="siswa">Siswa</label>
      <select id="siswa" name="siswa" data-auto>
        <option value="0">— pilih siswa —</option>
        <?php
        $kelasKini = null;
        foreach ($daftarSiswa as $s):
            $kn = (string) ($s['kelas_nama'] ?? '');
            if ($kn === '') {
                $kn = '(kelas belum ditentukan)';
            }
            if ($kn !== $kelasKini):
                if ($kelasKini !== null) {
                    echo '</optgroup>';
                }
                $kelasKini = $kn;
                echo '<optgroup label="' . e($kn) . '">';
            endif;
            ?>
          <option value="<?= (int) $s['id'] ?>" <?= $siswaId === (int) $s['id'] ? 'selected' : '' ?>>
            <?= e((string) $s['nama']) ?><?= (string) ($s['nis'] ?? '') !== '' ? ' (' . e((string) $s['nis']) . ')' : '' ?>
          </option>
        <?php endforeach; ?>
        <?php if ($kelasKini !== null) {
            echo '</optgroup>';
        } ?>
      </select>
    </div>
    <div class="filter-tombol">
      <button class="btn btn-primary btn-sm" type="submit"><?= ikon('eye', 15) ?> Tampilkan Tagihan</button>
    </div>
  </form>
</div>

<?php if (!$siswa): ?>
  <div class="card">
    <div class="empty">
      <?= ikon('receipt', 40) ?>
      <h3>Belum ada siswa dipilih</h3>
      <p>Pilih siswa pada daftar di atas, atau buka tagihan seorang siswa dari menu Data Siswa.</p>
      <a class="btn btn-ghost" href="yys_siswa.php"><?= ikon('users', 15) ?> Data Siswa</a>
    </div>
  </div>
<?php else: ?>
  <div class="card">
    <div class="card-head">
      <div>
        <h2>Tagihan <?= e((string) $siswa['nama']) ?></h2>
        <p><?= e(yys_kelas_nama((int) $siswa['kelas_id'])) ?>
          <?= (string) ($siswa['nis'] ?? '') !== '' ? ' &middot; NIS ' . e((string) $siswa['nis']) : '' ?>
          &middot; T.A. <?= e(yys_tahun_nama($taId)) ?></p>
      </div>
      <a class="btn btn-ghost btn-sm" href="yys_siswa_tagihan.php?id=<?= (int) $siswa['id'] ?>"><?= ikon('receipt', 15) ?> Kartu Tagihan</a>
    </div>

    <div class="stat-uang mb16">
      <div class="kotak masuk">
        <div class="lbl">Total Tagihan</div>
        <div class="nilai"><?= e(rp($ringkas['nominal'])) ?></div>
        <div class="sub"><?= (int) $ringkas['baris'] ?> jenis tagihan</div>
      </div>
      <div class="kotak sisa">
        <div class="lbl">Sudah Dibayar</div>
        <div class="nilai"><?= e(rp($ringkas['terbayar'])) ?></div>
        <div class="sub"><?= (int) $ringkas['lunas'] ?> tagihan lunas</div>
      </div>
      <div class="kotak keluar">
        <div class="lbl">Sisa Tagihan</div>
        <div class="nilai"><?= e(rp($ringkas['sisa'])) ?></div>
        <div class="sub">Belum dibayar</div>
      </div>
    </div>

    <?php if (!$tagihanSiswa): ?>
      <div class="alert alert-warn">
        <?= ikon('alert', 16) ?>
        <span>Belum ada jenis tagihan aktif. Tambahkan dulu pada menu <a href="yys_tagihan.php">Jenis Tagihan</a>.</span>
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
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tagihanSiswa as $i => $t): ?>
              <tr class="<?= !$t['ada'] ? 'baris-kosong' : '' ?>">
                <td><?= $i + 1 ?></td>
                <td><b><?= e((string) $t['nama']) ?></b>
                  <?php if (!$t['ada']): ?><span class="tbl-sub">nominal belum diatur untuk kelas ini</span><?php endif; ?></td>
                <td class="num money"><?= $t['ada'] ? e(r0($t['nominal'])) : '-' ?></td>
                <td class="num money"><?= $t['ada'] ? e(r0($t['terbayar'])) : '-' ?><?= (int) $t['kali'] > 0 ? '<span class="tbl-sub">' . (int) $t['kali'] . ' kali bayar</span>' : '' ?></td>
                <td class="num money <?= (int) $t['sisa'] > 0 ? 'minus' : '' ?>"><?= $t['ada'] ? e(r0($t['sisa'])) : '-' ?></td>
                <td><?php if (!$t['ada']): ?><span class="pill pill-gray">Belum diatur</span><?php else: ?><span class="pill <?= e(yys_status_pil((string) $t['status'])) ?>"><?= e(yys_status_label((string) $t['status'])) ?></span><?php endif; ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($galat): ?>
    <div class="card card-tight">
      <div class="alert alert-err mb0">
        <?= ikon('alert', 16) ?>
        <span><b>Pembayaran tidak dapat disimpan:</b>
          <ul class="list-ok" style="margin:6px 0 0">
            <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
          </ul>
        </span>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($ringkas['sisa'] > 0): ?>
    <div class="card">
      <div class="card-head">
        <div>
          <h2>Catat Pembayaran</h2>
          <p>Centang tagihan yang dibayar (boleh beberapa sekaligus) dan isi jumlahnya.
            Pembayaran sebagian (cicilan) boleh dicatat berulang kali.</p>
        </div>
      </div>

      <form method="post" action="yys_bayar_form.php?siswa=<?= (int) $siswaId ?>&ta=<?= $taId ?>" id="formBayar">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="bayar">
        <input type="hidden" name="siswa_id" value="<?= (int) $siswaId ?>">
        <input type="hidden" name="tahun_id" value="<?= $taId ?>">
        <div class="form-grid">
          <div>
            <label class="f">Jenis Tagihan yang Dibayar *</label>
            <p class="hint mb8">Centang <b>satu atau beberapa</b> jenis tagihan sekaligus — semuanya akan
              tercatat dalam <b>satu kwitansi</b>. Tagihan yang sudah lunas atau belum diatur nominalnya
              tidak dapat dicentang.</p>

            <div class="table-wrap">
              <table class="tbl" id="tblBayarTagihan">
                <thead>
                  <tr>
                    <th style="width:44px" class="ctr">
                      <input type="checkbox" id="centangSemua" title="Centang semua yang belum lunas">
                    </th>
                    <th>Jenis Tagihan</th>
                    <th>Kelompok Dana</th>
                    <th>Sasaran</th>
                    <th class="num">Nominal</th>
                    <th class="num">Sudah Dibayar</th>
                    <th class="num">Sisa</th>
                    <th style="width:170px">Jumlah Dibayar (Rp)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $adaPilihan = false; ?>
                  <?php foreach ($tagihanSiswa as $t): ?>
                    <?php
                      $bisaBayar = $t['ada'] && (int) $t['sisa'] > 0;
                      if ($bisaBayar) {
                          $adaPilihan = true;
                      }
                    ?>
                    <tr class="<?= $bisaBayar ? '' : 'baris-kosong' ?>">
                      <td class="ctr">
                        <?php if ($bisaBayar): ?>
                          <input type="checkbox" class="centang-bayar" name="bayar[<?= (int) $t['tagihan_id'] ?>_pilih]"
                            data-tagihan="<?= (int) $t['tagihan_id'] ?>" data-sisa="<?= (int) $t['sisa'] ?>"
                            <?= $tagihanPilih === (int) $t['tagihan_id'] ? 'checked' : '' ?>>
                        <?php else: ?>
                          <span class="xs mut">—</span>
                        <?php endif; ?>
                      </td>
                      <td><b><?= e((string) $t['nama']) ?></b></td>
                      <td><span class="pill <?= e(yys_kelompok_pil(yys_tagihan_kelompok((int) $t['tagihan_id']))) ?>"><?= e(yys_kelompok_label(yys_tagihan_kelompok((int) $t['tagihan_id']))) ?></span></td>
                      <td><?= ($t['sasaran'] ?? 'semua') !== 'semua'
                            ? '<span class="pill ' . e(yys_sasaran_pil((string) $t['sasaran'])) . '">' . e(yys_sasaran_label((string) $t['sasaran'])) . '</span>'
                            : '<span class="xs mut">Semua siswa</span>' ?></td>
                      <td class="num money"><?= $t['ada'] ? e(r0($t['nominal'])) : '-' ?></td>
                      <td class="num money"><?= $t['ada'] ? e(r0($t['terbayar'])) : '-' ?></td>
                      <td class="num money <?= (int) $t['sisa'] > 0 ? 'minus' : '' ?>"><?= $t['ada'] ? e(r0($t['sisa'])) : '-' ?></td>
                      <td>
                        <?php if ($bisaBayar): ?>
                          <input type="number" class="jumlah-bayar" min="0" step="1000" placeholder="0"
                            name="bayar[<?= (int) $t['tagihan_id'] ?>]" data-sisa="<?= (int) $t['sisa'] ?>"
                            data-tagihan="<?= (int) $t['tagihan_id'] ?>" disabled>
                        <?php else: ?>
                          <span class="xs mut"><?= !$t['ada'] ? 'belum diatur' : 'lunas' ?></span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <td colspan="7">TOTAL YANG DIBAYAR</td>
                    <td class="num"><b id="totalBayar">Rp 0</b></td>
                  </tr>
                </tfoot>
              </table>
            </div>
            <?php if (!$adaPilihan): ?>
              <p class="hint mb0">Tidak ada tagihan yang bisa dibayar pada tahun ajaran ini.</p>
            <?php endif; ?>
          </div>

          <div class="grid g2">
            <div>
              <label class="f">Metode Pembayaran *</label>
              <div class="radio-baris">
                <?php foreach (YYS_METODE as $k => $lbl): ?>
                  <label><input type="radio" name="metode" value="<?= e($k) ?>" <?= $metode === $k ? 'checked' : '' ?>>
                    <?= e($lbl) ?></label>
                <?php endforeach; ?>
              </div>
              <p class="hint">Cash = dibayar penuh sekaligus; Cicilan = dibayar sebagian (sisanya bisa dibayar lain waktu).</p>
            </div>
            <div>
              <label class="f" for="tanggal">Tanggal Pembayaran *</label>
              <input type="date" id="tanggal" name="tanggal" required value="<?= e($nilai['tanggal']) ?>">
            </div>
          </div>

          <div>
            <label class="f" for="keterangan">Keterangan</label>
            <input type="text" id="keterangan" name="keterangan" maxlength="200"
              value="<?= e($nilai['keterangan']) ?>" placeholder="mis. cicilan ke-1 / dibayar oleh orang tua">
          </div>

          <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= ikon('save', 16) ?> Simpan Pembayaran &amp; Cetak Kwitansi</button>
            <a class="btn btn-ghost" href="yys_bayar.php">Batal</a>
          </div>
        </div>
      </form>
    </div>
  <?php else: ?>
    <div class="alert alert-ok">
      <?= ikon('check', 16) ?>
      <span>Seluruh tagihan siswa ini pada T.A. <?= e(yys_tahun_nama($taId)) ?> sudah <b>LUNAS</b>.
        Terima kasih.</span>
    </div>
  <?php endif; ?>
<?php endif; ?>

<script>
(function () {
  // Centang tagihan -> isian jumlahnya aktif. Isian kosong otomatis diisi SISA tagihan itu
  // (bendahara tetap dapat mengubahnya menjadi lebih kecil untuk cicilan).
  var tabel = document.getElementById('tblBayarTagihan');
  if (!tabel) return;

  function rp(n) {
    var s = String(Math.round(n));
    var out = '';
    while (s.length > 3) { out = '.' + s.slice(-3) + out; s = s.slice(0, -3); }
    return 'Rp ' + s + out;
  }
  function isianDari(kotak) {
    var tid = kotak.getAttribute('data-tagihan');
    return tabel.querySelector('input.jumlah-bayar[data-tagihan="' + tid + '"]');
  }
  function hitungTotal() {
    var total = 0;
    tabel.querySelectorAll('input.jumlah-bayar').forEach(function (inp) {
      if (!inp.disabled) {
        var v = parseFloat(inp.value || '0');
        if (!isNaN(v)) total += v;
      }
    });
    var t = document.getElementById('totalBayar');
    if (t) t.textContent = rp(total);
    // terbilang hidup pada kotak total
    var pola = document.getElementById('nilaiPola');
    var ter = document.getElementById('nilaiTerbilang');
    if (pola) pola.textContent = rp(total);
    if (ter && window.EK && EK.terbilang) ter.textContent = EK.terbilang(total);
  }
  function sinkron(kotak) {
    var inp = isianDari(kotak);
    if (!inp) return;
    if (kotak.checked) {
      inp.disabled = false;
      if (inp.value === '') inp.value = inp.getAttribute('data-sisa');
    } else {
      inp.disabled = true;
    }
    hitungTotal();
  }
  tabel.querySelectorAll('input.centang-bayar').forEach(function (kotak) {
    sinkron(kotak);
    kotak.addEventListener('change', function () { sinkron(kotak); });
  });
  tabel.querySelectorAll('input.jumlah-bayar').forEach(function (inp) {
    inp.addEventListener('input', hitungTotal);
  });
  var semua = document.getElementById('centangSemua');
  if (semua) {
    semua.addEventListener('change', function () {
      tabel.querySelectorAll('input.centang-bayar').forEach(function (kotak) {
        if (kotak.disabled) return;
        kotak.checked = semua.checked;
        sinkron(kotak);
      });
    });
  }
  hitungTotal();
})();
</script>
<?php
page_bottom();
