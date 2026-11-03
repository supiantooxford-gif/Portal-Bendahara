<?php
/**
 * Bendahara Yayasan — IMPOR DATA SISWA dari berkas Excel/CSV (hasil ekspor e-GURU).
 *
 * Berkas dibaca di PERAMBAN (SheetJS) lalu dikirim sebagai JSON, sehingga server tidak perlu
 * ekstensi zip. Kolom dikenali otomatis (dua tahap: cocok persis, lalu cocok awalan) dan
 * satu kolom tidak dipakai dua medan.
 *
 * Nama kelas menjadi penentu nominal tagihan: baris yang kelasnya belum ada dilaporkan,
 * dan kelas baru dapat dibuat otomatis bila opsi "Buat kelas baru" dicentang.
 */
declare(strict_types=1);
require_once __DIR__ . '/inc/init.php';

require_fitur('yayasan');

$hasil = null;
$galat = [];
$ringkas = ['baris' => 0, 'baru' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'kelas_baru' => 0, 'tanpa_kelas' => 0];
$catatan = [];

/** Normalisasi teks untuk pencocokan (huruf kecil, tanpa tanda baca berlebih). */
function yi_norm(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[_\-\.]+/', ' ', $s) ?? $s;
    return trim(preg_replace('/\s+/', ' ', $s) ?? $s);
}

/** Kunci kelas: buang kata "kelas" di depan supaya "Kelas X" = "X". */
function yi_kelas_kunci(string $s): string
{
    $s = yi_norm($s);
    $s = preg_replace('/^kelas\s+/', '', $s) ?? $s;
    return $s;
}

/** Tebak indeks kolom untuk tiap medan dari baris judul. */
function yi_peta(array $header): array
{
    $medan = [
        'nama'          => ['nama', 'nama lengkap', 'nama siswa'],
        'nis'           => ['nis'],
        'nisn'          => ['nisn'],
        'jenis_kelamin' => ['jenis kelamin', 'jk'],
        'kelas'         => ['kelas', 'rombel'],
        'tanggal_lahir' => ['tanggal lahir', 'tgl lahir', 'tanggal'],
        'nama_wali'     => ['nama wali', 'wali', 'nama orang tua'],
        'nama_ayah'     => ['nama ayah', 'ayah'],
        'nama_ibu'      => ['nama ibu', 'ibu'],
        'telepon'       => ['telepon', 'no hp', 'nomor telepon', 'kontak'],
        'alamat'        => ['alamat'],
        'status'        => ['status siswa', 'status'],
        'tempat_lahir'  => ['tempat lahir'],
    ];
    $norm = [];
    foreach ($header as $i => $h) {
        $norm[$i] = yi_norm((string) $h);
    }
    $peta = [];
    $terpakai = [];
    // Tahap 1: cocok PERSIS (semua medan lebih dulu).
    foreach ($medan as $kunci => $kandidat) {
        foreach ($norm as $i => $h) {
            if (in_array($i, $terpakai, true)) {
                continue;
            }
            if (in_array($h, $kandidat, true)) {
                $peta[$kunci] = $i;
                $terpakai[] = $i;
                break;
            }
        }
    }
    // Tahap 2: cocok AWALAN untuk medan yang belum dapat.
    foreach ($medan as $kunci => $kandidat) {
        if (isset($peta[$kunci])) {
            continue;
        }
        foreach ($norm as $i => $h) {
            if (in_array($i, $terpakai, true) || $h === '') {
                continue;
            }
            foreach ($kandidat as $k) {
                if (strpos($h, $k) === 0) {
                    $peta[$kunci] = $i;
                    $terpakai[] = $i;
                    break 3;
                }
            }
        }
    }
    return $peta;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'impor') {
    csrf_guard();
    $payload = (string) ($_POST['payload'] ?? '');
    $data = json_decode($payload, true);
    $taDefault = (int) ($_POST['tahun_id'] ?? 0);
    if (!yys_tahun_by_id($taDefault)) {
        $taDefault = yys_tahun_id_aktif();
    }
    $buatKelas = (int) ($_POST['buat_kelas'] ?? 0) === 1;
    $perbarui = (int) ($_POST['perbarui'] ?? 1) === 1;

    if (!is_array($data) || !isset($data['rows']) || !is_array($data['rows'])) {
        $galat[] = 'Berkas belum dibaca dengan benar. Pilih berkas Excel/CSV lalu tunggu pratinjau muncul.';
    } else {
        $header = is_array($data['header'] ?? null) ? $data['header'] : [];
        $rows = $data['rows'];
        if (count($rows) > YYS_IMPOR_MAKS_BARIS) {
            $rows = array_slice($rows, 0, YYS_IMPOR_MAKS_BARIS);
            $catatan[] = 'Hanya ' . YYS_IMPOR_MAKS_BARIS . ' baris pertama yang diimpor.';
        }
        $peta = yi_peta($header);
        if (!isset($peta['nama'])) {
            $galat[] = 'Kolom "Nama" tidak ditemukan pada berkas. Pastikan baris pertama berisi judul kolom '
                . '(gunakan berkas hasil ekspor e-GURU, atau unduh contoh format di halaman ini).';
        } else {
            // Peta kelas berdasarkan nama (huruf kecil, tanpa awalan "kelas").
            $kelasPeta = [];
            foreach (yys_kelas_list() as $k) {
                $kelasPeta[yi_kelas_kunci((string) $k['nama'])] = (int) $k['id'];
            }
            $now = date('Y-m-d H:i:s');
            $ambil = static function (array $r, ?int $i): string {
                if ($i === null || !array_key_exists($i, $r)) {
                    return '';
                }
                $v = trim((string) $r[$i]);
                $v = str_replace("\xEF\xBB\xBF", '', $v);
                $v = str_replace(["\r", "\n", "\t"], ' ', $v);
                if (function_exists('mb_substr')) {
                    return trim(mb_substr($v, 0, 200));
                }
                return trim(substr($v, 0, 200));
            };

            $db = db();
            $db->exec('BEGIN IMMEDIATE');
            try {
                foreach ($rows as $r) {
                    if (!is_array($r)) {
                        continue;
                    }
                    $nama = $ambil($r, $peta['nama'] ?? null);
                    if ($nama === '' || yi_norm($nama) === 'nama') {
                        $ringkas['dilewati']++;
                        continue;
                    }
                    $ringkas['baris']++;
                    $nis = $ambil($r, $peta['nis'] ?? null);
                    $nisn = $ambil($r, $peta['nisn'] ?? null);
                    $jk = strtoupper(substr($ambil($r, $peta['jenis_kelamin'] ?? null), 0, 1));
                    if ($jk !== 'L' && $jk !== 'P') {
                        $jk = '';
                    }
                    $kelasNama = $ambil($r, $peta['kelas'] ?? null);
                    $kelasId = 0;
                    if ($kelasNama !== '') {
                        $kunci = yi_kelas_kunci($kelasNama);
                        if (isset($kelasPeta[$kunci])) {
                            $kelasId = $kelasPeta[$kunci];
                        } elseif ($buatKelas) {
                            $urut = yys_urutan_baru('yys_kelas');
                            q('INSERT INTO yys_kelas (nama, tingkat, urutan, aktif, dibuat, diubah) VALUES (?,?,?,1,?,?)',
                                [$kelasNama, '', $urut, $now, $now]);
                            $kelasId = (int) val('SELECT MAX(id) FROM yys_kelas');
                            $kelasPeta[$kunci] = $kelasId;
                            $ringkas['kelas_baru']++;
                            $catatan[] = 'Kelas baru dibuat: ' . $kelasNama;
                        } else {
                            $ringkas['tanpa_kelas']++;
                            $catatan[] = 'Kelas "' . $kelasNama . '" belum ada — siswa ' . $nama . ' diimpor tanpa kelas.';
                        }
                    } else {
                        $ringkas['tanpa_kelas']++;
                    }
                    $tgl = $ambil($r, $peta['tanggal_lahir'] ?? null);
                    $tglOk = $tgl !== '' ? tgl_ok($tgl) : null;
                    $statusRaw = yi_norm($ambil($r, $peta['status'] ?? null));
                    $status = 'aktif';
                    if (strpos($statusRaw, 'lulus') !== false) {
                        $status = 'lulus';
                    } elseif (strpos($statusRaw, 'keluar') !== false || strpos($statusRaw, 'mutasi') !== false) {
                        $status = 'keluar';
                    }
                    $aktif = $status === 'aktif' ? 1 : 0;

                    $lama = null;
                    if ($nis !== '') {
                        $lama = one('SELECT * FROM yys_siswa WHERE nis = ? LIMIT 1', [$nis]);
                    }
                    if (!$lama && $nisn !== '') {
                        $lama = one('SELECT * FROM yys_siswa WHERE nisn = ? LIMIT 1', [$nisn]);
                    }
                    if (!$lama) {
                        $lama = one('SELECT * FROM yys_siswa WHERE lower(nama) = lower(?) AND (kelas_id IS ? OR kelas_id = ?) LIMIT 1',
                            [$nama, $kelasId > 0 ? $kelasId : null, $kelasId]);
                    }

                    if ($lama && !$perbarui) {
                        $ringkas['dilewati']++;
                        continue;
                    }

                    $param = [
                        $nis !== '' ? $nis : null,
                        $nisn !== '' ? $nisn : null,
                        $nama,
                        $jk !== '' ? $jk : null,
                        $kelasId > 0 ? $kelasId : null,
                        $ambil($r, $peta['tempat_lahir'] ?? null) ?: null,
                        $tglOk,
                        $ambil($r, $peta['nama_ayah'] ?? null) ?: null,
                        $ambil($r, $peta['nama_ibu'] ?? null) ?: null,
                        $ambil($r, $peta['nama_wali'] ?? null) ?: null,
                        $ambil($r, $peta['telepon'] ?? null) ?: null,
                        $ambil($r, $peta['alamat'] ?? null) ?: null,
                        $taDefault > 0 ? $taDefault : null,
                        $status,
                        $aktif,
                    ];
                    if ($lama) {
                        q('UPDATE yys_siswa SET nis = ?, nisn = ?, nama = ?, jenis_kelamin = ?, kelas_id = ?,
                           tempat_lahir = ?, tanggal_lahir = ?, nama_ayah = ?, nama_ibu = ?, nama_wali = ?,
                           telepon = ?, alamat = ?, tahun_id = ?, status = ?, aktif = ?, diubah = ? WHERE id = ?',
                            array_merge($param, [$now, (int) $lama['id']]));
                        $ringkas['diperbarui']++;
                    } else {
                        q('INSERT INTO yys_siswa (nis, nisn, nama, jenis_kelamin, kelas_id, tempat_lahir, tanggal_lahir,
                           nama_ayah, nama_ibu, nama_wali, telepon, alamat, tahun_id, status, aktif, dibuat, diubah)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($param, [$now, $now]));
                        $ringkas['baru']++;
                    }
                }
                $db->exec('COMMIT');
            } catch (Throwable $ex) {
                $db->exec('ROLLBACK');
                $galat[] = 'Impor gagal dan tidak ada data yang berubah: ' . $ex->getMessage();
                $ringkas = ['baris' => 0, 'baru' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'kelas_baru' => 0, 'tanpa_kelas' => 0];
            }
            if (!$galat) {
                flash('Impor selesai: ' . $ringkas['baru'] . ' siswa baru, ' . $ringkas['diperbarui']
                    . ' diperbarui, ' . $ringkas['dilewati'] . ' dilewati.', 'ok');
                $hasil = $ringkas;
            }
        }
    }
}

// Unduh contoh format CSV (dibaca peramban lalu diimpor seperti berkas e-GURU).
if (isset($_GET['contoh'])) {
    csv_kirim('contoh-impor-siswa-yayasan.csv',
        ['Nama Lengkap', 'NIS', 'NISN', 'Jenis Kelamin', 'Kelas', 'Tempat Lahir', 'Tanggal Lahir',
         'Nama Ayah', 'Nama Ibu', 'Nama Wali', 'Nomor Telepon (HP)', 'Alamat', 'Status Siswa'],
        [
            ['Ahmad Fauzi', '2025001', '0051234567', 'L', 'Kelas X', 'Mootilango', '2010-04-12',
             'Hasim', 'Siti Aminah', 'Hasim', '081234567890', 'Dusun Gandaria', 'Aktif'],
        ]);
}

page_top('Impor Data Siswa', 'Impor dari berkas Excel/CSV hasil ekspor e-GURU');
?>
<div class="card">
  <div class="card-head">
    <div>
      <h2>Impor dari e-GURU</h2>
      <p>Unduh data siswa dari aplikasi e-GURU (Data Siswa → Ekspor Data Siswa), lalu unggah berkasnya
        di sini. Kolom dikenali otomatis, dan data siswa yang sudah ada diperbarui (tidak digandakan).</p>
    </div>
    <div class="flex">
      <a class="btn btn-ghost btn-sm" href="yys_siswa_import.php?contoh=1"><?= ikon('download', 15) ?> Unduh Contoh Format</a>
      <a class="btn btn-ghost btn-sm" href="yys_siswa.php"><?= ikon('users', 15) ?> Daftar Siswa</a>
    </div>
  </div>

  <?php if ($galat): ?>
    <div class="alert alert-err">
      <?= ikon('alert', 16) ?>
      <span><ul class="list-ok" style="margin:0">
        <?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?>
      </ul></span>
    </div>
  <?php endif; ?>

  <?php if ($hasil !== null): ?>
    <div class="alert alert-ok">
      <?= ikon('check', 16) ?>
      <span><b>Impor selesai.</b>
        <?= $hasil['baru'] ?> siswa baru, <?= $hasil['diperbarui'] ?> diperbarui,
        <?= $hasil['dilewati'] ?> dilewati<?= $hasil['kelas_baru'] > 0 ? ', ' . $hasil['kelas_baru'] . ' kelas baru dibuat' : '' ?>.
        <?= $hasil['tanpa_kelas'] > 0 ? $hasil['tanpa_kelas'] . ' baris tanpa kelas — lengkapi kelasnya agar tagihannya terhitung.' : '' ?>
      </span>
    </div>
    <?php if ($catatan): ?>
      <div class="alert alert-warn">
        <?= ikon('alert', 16) ?>
        <span><b>Catatan impor:</b>
          <ul class="list-ok" style="margin-top:6px">
            <?php foreach (array_slice(array_unique($catatan), 0, 25) as $c): ?><li><?= e($c) ?></li><?php endforeach; ?>
            <?php if (count(array_unique($catatan)) > 25): ?><li>… dan catatan lain yang serupa.</li><?php endif; ?>
          </ul>
        </span>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <form method="post" action="yys_siswa_import.php" id="formImpor">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="impor">
    <input type="hidden" name="payload" id="payloadImpor" value="">

    <div class="form-grid">
      <div>
        <label class="f" for="berkasImpor">Berkas Excel (.xlsx/.xls) atau CSV *</label>
        <input type="file" id="berkasImpor" name="berkas" accept=".xlsx,.xls,.csv" data-target="#tblImporSiswa">
        <p class="hint">Berkas dibaca di peramban Anda; tidak ada berkas yang disimpan di server.</p>
      </div>
      <div class="grid g2">
        <div>
          <label class="f" for="tahun_id">Tahun Ajaran Siswa</label>
          <select id="tahun_id" name="tahun_id">
            <?php foreach (yys_tahun_list() as $t): ?>
              <option value="<?= (int) $t['id'] ?>" <?= yys_tahun_id_aktif() === (int) $t['id'] ? 'selected' : '' ?>>
                <?= e((string) $t['nama']) ?><?= (int) $t['aktif'] === 1 ? ' (aktif)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="f">Pilihan Impor</label>
          <div class="radio-baris kolom">
            <label><input type="checkbox" name="buat_kelas" value="1" checked> Buat kelas baru bila belum ada</label>
            <label><input type="checkbox" name="perbarui" value="1" checked> Perbarui siswa yang sudah ada (cocok NIS/NISN/nama)</label>
          </div>
        </div>
      </div>

      <div>
        <label class="f">Pratinjau Berkas</label>
        <div class="table-wrap" id="boksPratinjauSiswa">
          <table class="tbl tbl-impor" id="tblImporSiswa">
            <thead><tr><th>Belum ada berkas dipilih</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>
        <p class="hint" id="statusImpor">Pilih berkas untuk melihat pratinjau.
          Kolom yang dikenali: Nama, NIS, NISN, Jenis Kelamin, Kelas, Tempat/Tanggal Lahir, Ayah, Ibu, Wali, Telepon, Alamat, Status.</p>
      </div>

      <div class="form-actions">
        <button class="btn btn-primary" type="submit" id="btnImpor" disabled><?= ikon('upload', 16) ?> Impor Sekarang</button>
        <a class="btn btn-ghost" href="yys_siswa.php">Batal</a>
      </div>
    </div>
  </form>
</div>

<div class="card card-tight">
  <div class="card-head">
    <div>
      <h2>Cara Impor</h2>
      <div class="portal-alur">
        <ol>
          <li>Buka aplikasi <b>e-GURU</b> → menu <b>Data Siswa</b> → tombol <b>Ekspor Data Siswa</b>
            (pilih <b>Unduh Excel (.xlsx)</b>).</li>
          <li>Kembali ke halaman ini, pilih berkasnya, lalu periksa <b>Pratinjau</b>.</li>
          <li>Tekan <b>Impor Sekarang</b>. Siswa yang sudah ada diperbarui, yang baru ditambahkan.</li>
          <li>Setelah impor, buka <b>Jenis Tagihan → Seting Nominal</b> untuk memastikan setiap kelas
            sudah punya nominal.</li>
        </ol>
      </div>
      <p class="hint mb0">Nama kelas pada berkas dicocokkan dengan daftar Kelas (awalan "Kelas " diabaikan,
        jadi "Kelas X" sama dengan "X").</p>
    </div>
  </div>
</div>

<script src="assets/vendor/xlsx.full.min.js?v=<?= e(APP_VERSION) ?>"></script>
<?php
page_bottom();
