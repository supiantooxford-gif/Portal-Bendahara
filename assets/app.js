/* ===== e-KEUANGAN — interaksi halaman & grafik ===== */
(function () {
  'use strict';

  /* ---------- Sidebar (mobile) ---------- */
  function initNav() {
    var t = document.getElementById('navToggle');
    var s = document.getElementById('sidebar');
    var sc = document.getElementById('scrim');
    if (!t || !s) return;
    function close() { s.classList.remove('open'); if (sc) sc.classList.remove('on'); }
    t.addEventListener('click', function () {
      s.classList.toggle('open');
      if (sc) sc.classList.toggle('on', s.classList.contains('open'));
    });
    if (sc) sc.addEventListener('click', close);
  }

  /* ---------- Konfirmasi aksi berbahaya ---------- */
  function initConfirm() {
    document.addEventListener('submit', function (ev) {
      var f = ev.target;
      var pesan = f.getAttribute && f.getAttribute('data-confirm');
      if (pesan && !window.confirm(pesan)) ev.preventDefault();
    });
    document.addEventListener('click', function (ev) {
      var a = ev.target.closest ? ev.target.closest('a[data-confirm]') : null;
      if (a && !window.confirm(a.getAttribute('data-confirm'))) ev.preventDefault();
    });
  }

  /* ---------- Saring tabel cepat (tanpa memuat ulang) ---------- */
  function initTableSearch() {
    var inp = document.getElementById('tblSearch');
    if (!inp) return;
    var tbl = document.getElementById(inp.dataset.target || '');
    if (!tbl) return;
    inp.addEventListener('input', function () {
      var v = inp.value.toLowerCase().trim();
      var shown = 0;
      tbl.querySelectorAll('tbody tr').forEach(function (tr) {
        var hit = tr.textContent.toLowerCase().indexOf(v) !== -1;
        tr.style.display = hit ? '' : 'none';
        if (hit) shown++;
      });
      var c = document.getElementById('tblCount');
      if (c) c.textContent = shown;
    });
  }

  /* ---------- Filter otomatis (select dengan data-auto) ---------- */
  function initAutoFilter() {
    document.querySelectorAll('select[data-auto]').forEach(function (s) {
      s.addEventListener('change', function () {
        var f = s.closest('form');
        if (f) f.submit();
      });
    });
  }

  /* ---------- Cetak ---------- */
  function initPrint() {
    document.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-print]');
      if (b) {
        ev.preventDefault();
        window.print();
      }
    });
  }

  /* ---------- Terbilang rupiah (pratinjau hidup pada formulir) ---------- */
  var SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
  function bil(n) {
    if (n < 12) return SATUAN[n];
    if (n < 20) return bil(n - 10) + ' belas';
    if (n < 100) return bil(Math.floor(n / 10)) + ' puluh' + (n % 10 ? ' ' + bil(n % 10) : '');
    if (n < 200) return 'seratus' + (n % 100 ? ' ' + bil(n % 100) : '');
    if (n < 1000) return bil(Math.floor(n / 100)) + ' ratus' + (n % 100 ? ' ' + bil(n % 100) : '');
    if (n < 2000) return 'seribu' + (n % 1000 ? ' ' + bil(n % 1000) : '');
    if (n < 1000000) return bil(Math.floor(n / 1000)) + ' ribu' + (n % 1000 ? ' ' + bil(n % 1000) : '');
    if (n < 1000000000) return bil(Math.floor(n / 1000000)) + ' juta' + (n % 1000000 ? ' ' + bil(n % 1000000) : '');
    if (n < 1000000000000) return bil(Math.floor(n / 1000000000)) + ' miliar' + (n % 1000000000 ? ' ' + bil(n % 1000000000) : '');
    return bil(Math.floor(n / 1000000000000)) + ' triliun' + (n % 1000000000000 ? ' ' + bil(n % 1000000000000) : '');
  }
  function terbilang(n) {
    n = Math.round(Number(n) || 0);
    if (n === 0) return 'nol rupiah';
    if (n < 0) return 'minus ' + terbilang(-n);
    return bil(n).replace(/\s+/g, ' ').trim() + ' rupiah';
  }
  function initTerbilang() {
    var inp = document.getElementById('jumlahUang');
    if (!inp) return;
    var angka = document.getElementById('nilaiTerbilang');
    var pola = document.getElementById('nilaiPola');
    function segarkan() {
      var v = Number(inp.value || 0);
      if (pola) pola.textContent = 'Rp ' + (isNaN(v) ? 0 : v).toLocaleString('id-ID');
      if (angka) angka.textContent = terbilang(v);
    }
    inp.addEventListener('input', segarkan);
    segarkan();
  }

  /* ---------- Tombol pilihan jenis (pemasukan/pengeluaran, hutang/piutang) ---------- */
  function initPilihan() {
    document.querySelectorAll('.radio-baris').forEach(function (grup) {
      var radios = grup.querySelectorAll('input[type=radio]');
      function segarkan() {
        grup.querySelectorAll('label').forEach(function (l) {
          var r = l.querySelector('input[type=radio]');
          l.classList.toggle('terpilih', !!(r && r.checked));
        });
      }
      radios.forEach(function (r) { r.addEventListener('change', segarkan); });
      segarkan();
    });
  }

  /* ---------- Grafik (Chart.js) ---------- */
  var PALETTE = ['#0b4a33', '#178a5f', '#c9a227', '#6d1b25', '#1d6f8b', '#2aa87a', '#a9741b', '#14556b'];

  function baseOpts(extra) {
    return Object.assign({
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { labels: { font: { family: 'Inter, system-ui' }, boxWidth: 12 } } }
    }, extra || {});
  }

  var uangTicks = {
    ticks: {
      callback: function (v) {
        var n = Number(v) || 0;
        if (Math.abs(n) >= 1000000000) return (n / 1000000000) + ' M';
        if (Math.abs(n) >= 1000000) return (n / 1000000) + ' jt';
        if (Math.abs(n) >= 1000) return (n / 1000) + ' rb';
        return n;
      }
    }
  };

  var EK = {
    /** Terbilang sederhana (dipakai pratinjau jumlah pembayaran / setoran). */
    terbilang: function (n) {
      return terbilang(n);
    },
    chart: function (id, cfg) {
      var el = document.getElementById(id);
      if (!el || typeof Chart === 'undefined') return null;
      return new Chart(el, cfg);
    },
    /** Grafik batang pemasukan vs pengeluaran (per bulan / per tahun). */
    banding: function (id, labels, masuk, keluar) {
      return EK.chart(id, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [
            { label: 'Pemasukan', data: masuk, backgroundColor: PALETTE[1], borderRadius: 5, maxBarThickness: 26 },
            { label: 'Pengeluaran', data: keluar, backgroundColor: PALETTE[3], borderRadius: 5, maxBarThickness: 26 }
          ]
        },
        options: baseOpts({
          plugins: {
            tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': Rp ' + (Number(c.raw) || 0).toLocaleString('id-ID'); } } }
          },
          scales: { y: { beginAtZero: true, ticks: uangTicks.ticks } }
        })
      });
    },
    /** Grafik garis tren pemasukan vs pengeluaran. */
    garis: function (id, labels, masuk, keluar) {
      return EK.chart(id, {
        type: 'line',
        data: {
          labels: labels,
          datasets: [
            { label: 'Pemasukan', data: masuk, borderColor: PALETTE[1], backgroundColor: 'rgba(23,138,95,.16)', fill: true, tension: .32, pointRadius: 3 },
            { label: 'Pengeluaran', data: keluar, borderColor: PALETTE[3], backgroundColor: 'rgba(109,27,37,.12)', fill: true, tension: .32, pointRadius: 3 }
          ]
        },
        options: baseOpts({
          plugins: {
            tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': Rp ' + (Number(c.raw) || 0).toLocaleString('id-ID'); } } }
          },
          scales: { y: { beginAtZero: true, ticks: uangTicks.ticks } }
        })
      });
    },
    donut: function (id, labels, data, warna) {
      return EK.chart(id, {
        type: 'doughnut',
        data: { labels: labels, datasets: [{ data: data, backgroundColor: warna || PALETTE, borderWidth: 2, borderColor: '#fff' }] },
        options: baseOpts({
          cutout: '58%',
          plugins: {
            legend: { position: 'bottom', labels: { font: { family: 'Inter, system-ui' }, boxWidth: 12 } },
            tooltip: { callbacks: { label: function (c) { return c.label + ': Rp ' + (Number(c.raw) || 0).toLocaleString('id-ID'); } } }
          }
        })
      });
    },
    palette: function () { return PALETTE; }
  };

  /* ---------- Ekspor Excel (.xlsx) dibuat di peramban (SheetJS) ---------- */
  function initEkspor() {
    var btn = document.getElementById('btnExcel');
    var data = document.getElementById('dataEkspor');
    if (!btn || !data) return;
    btn.addEventListener('click', function () {
      if (typeof XLSX === 'undefined') {
        window.alert('Berkas Excel belum siap dimuat. Silakan pakai tombol "Ekspor CSV".');
        return;
      }
      var isi;
      try { isi = JSON.parse(data.textContent || '{}'); } catch (e) { isi = {}; }
      if (!isi.header || !isi.rows) return;
      var ao = [];
      ao.push([isi.judul || 'Laporan']);
      ao.push(['Periode', isi.periode || '']);
      ao.push([]);
      ao.push(isi.header);
      isi.rows.forEach(function (r) { ao.push(r); });
      var ws = XLSX.utils.aoa_to_sheet(ao);
      ws['!cols'] = isi.header.map(function (h, i) { return { wch: i === 0 ? 6 : Math.max(14, String(h).length + 6) }; });
      var wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'Laporan');
      XLSX.writeFile(wb, (isi.nama || 'laporan') + '.xlsx');
    });
  }

  /* ---------- Pratinjau unggahan gambar (logo lembaga / foto profil) ---------- */
  function initPratinjau(idInput, idKotak, idStatus, idTombol) {
    var inp = document.getElementById(idInput);
    if (!inp) return;
    var kotak = document.getElementById(idKotak);
    var status = document.getElementById(idStatus);
    var tombol = document.getElementById(idTombol);
    var MAKS = 15 * 1024 * 1024;
    var OK = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    function mb(b) { return (b / 1048576).toFixed(b < 1048576 ? 2 : 1).replace('.', ',') + ' MB'; }
    inp.addEventListener('change', function () {
      var f = inp.files && inp.files[0];
      if (!f) return;
      var ext = (f.name.split('.').pop() || '').toLowerCase();
      if (OK.indexOf(ext) === -1) {
        if (status) status.innerHTML = '<b style="color:#7f1d28">Format .' + ext + ' tidak didukung.</b> Pakai ' + OK.join(', ').toUpperCase() + '.';
        if (tombol) tombol.disabled = true;
        return;
      }
      if (f.size > MAKS) {
        if (status) status.innerHTML = '<b style="color:#7f1d28">Terlalu besar (' + mb(f.size) + ').</b> Maksimal 15 MB.';
        if (tombol) tombol.disabled = true;
        return;
      }
      if (tombol) tombol.disabled = false;
      if (status) status.innerHTML = 'Berkas siap diunggah: <b>' + f.name.replace(/[<>&"]/g, '') + '</b> (' + mb(f.size) + ')';
      if (ext === 'svg' || !kotak) return;
      var fr = new FileReader();
      fr.onload = function () { kotak.innerHTML = '<img src="' + fr.result + '" alt="Pratinjau">'; };
      fr.readAsDataURL(f);
    });
    var form = inp.closest('form');
    if (form && status) {
      form.addEventListener('submit', function () { if (status) status.textContent = 'Mohon tunggu, berkas sedang diunggah...'; });
    }
  }

  /* ---------- Impor data siswa (Excel/CSV) — PORTAL BENDAHARA ---------- */
  function initImporSiswa() {
    var inp = document.getElementById('berkasImpor');
    var tbl = document.getElementById('tblImporSiswa');
    var status = document.getElementById('statusImpor');
    var tombol = document.getElementById('btnImpor');
    var payload = document.getElementById('payloadImpor');
    if (!inp || !tbl || !payload) return;

    function esc(s) {
      return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c];
      });
    }

    inp.addEventListener('change', function () {
      var f = inp.files && inp.files[0];
      if (!f) return;
      if (typeof XLSX === 'undefined') {
        if (status) status.textContent = 'Pembaca berkas Excel belum termuat. Muat ulang halaman lalu coba lagi.';
        return;
      }
      if (status) status.textContent = 'Membaca berkas ' + f.name + ' ...';
      var fr = new FileReader();
      fr.onload = function () {
        var wb;
        try { wb = XLSX.read(new Uint8Array(fr.result), { type: 'array', cellDates: true }); }
        catch (e) {
          if (status) status.textContent = 'Berkas tidak dapat dibaca: ' + e.message;
          if (tombol) tombol.disabled = true;
          return;
        }
        var namaSheet = wb.SheetNames[0];
        var rows = XLSX.utils.sheet_to_json(wb.Sheets[namaSheet], { header: 1, raw: false, defval: '', blankrows: false });
        if (!rows.length) {
          if (status) status.textContent = 'Berkas itu tidak memuat data.';
          if (tombol) tombol.disabled = true;
          return;
        }
        var header = rows[0].map(function (h) { return String(h == null ? '' : h).replace(/^\uFEFF/, '').trim(); });
        var isi = rows.slice(1).filter(function (r) {
          return r.some(function (c) { return String(c == null ? '' : c).trim() !== ''; });
        });
        // Pratinjau (maks 15 baris) — hanya tampilan, yang disimpan adalah seluruh baris.
        var html = '<thead><tr><th>No</th>';
        header.forEach(function (h) { html += '<th>' + esc(h === '' ? '(kosong)' : h) + '</th>'; });
        html += '</tr></thead><tbody>';
        isi.slice(0, 15).forEach(function (r, i) {
          html += '<tr><td>' + (i + 1) + '</td>';
          header.forEach(function (_, c) { html += '<td>' + esc(r[c] == null ? '' : r[c]) + '</td>'; });
          html += '</tr>';
        });
        html += '</tbody>';
        tbl.innerHTML = html;

        payload.value = JSON.stringify({ sheet: namaSheet, header: header, rows: isi });
        if (tombol) tombol.disabled = isi.length === 0;
        if (status) {
          status.innerHTML = 'Terbaca <b>' + isi.length + ' baris</b> pada lembar "' + esc(namaSheet)
            + '" (' + header.length + ' kolom). Pratinjau menampilkan ' + Math.min(15, isi.length)
            + ' baris pertama; seluruh baris akan diimpor.';
        }
      };
      fr.onerror = function () {
        if (status) status.textContent = 'Berkas gagal dibaca oleh peramban.';
      };
      fr.readAsArrayBuffer(f);
    });
  }

  /* ---------- Potensi nominal tagihan + SASARAN (putra/putri) — PORTAL BENDAHARA ----------
     Jumlah siswa yang dipakai menghitung potensi = siswa AKTIF yang MEMENUHI SASARAN:
     'Semua siswa' -> seluruh siswa aktif kelas; 'Khusus Putra/Putri' -> hanya putra/putri. */
  function initPotensiNominal() {
    var inputs = document.querySelectorAll('input.input-uang');
    var pilihan = document.querySelectorAll('select.pilih-sasaran');
    if (!inputs.length && !pilihan.length) return;

    function rp(n) {
      var s = String(Math.round(n));
      var out = '';
      while (s.length > 3) { out = '.' + s.slice(-3) + out; s = s.slice(0, -3); }
      return 'Rp ' + s + out;
    }
    function jumlahSesuai(sel) {
      var v = sel.value;
      var jml = parseInt(sel.getAttribute('data-semua') || '0', 10);
      if (v === 'L') { jml = parseInt(sel.getAttribute('data-putra') || '0', 10); }
      else if (v === 'P') { jml = parseInt(sel.getAttribute('data-putri') || '0', 10); }
      return jml;
    }
    function hitung(inp) {
      var nilai = parseFloat(inp.value || '0');
      if (isNaN(nilai)) nilai = 0;
      var target = document.querySelector(inp.getAttribute('data-potensi') || '');
      if (target) target.textContent = rp(nilai * parseInt(inp.getAttribute('data-siswa') || '0', 10));
    }
    inputs.forEach(function (inp) {
      hitung(inp);
      inp.addEventListener('input', function () { hitung(inp); });
    });
    pilihan.forEach(function (sel) {
      sel.addEventListener('change', function () {
        var kid = sel.getAttribute('data-kid');
        var jml = jumlahSesuai(sel);
        // kotak isian di baris yang sama: perbarui jumlah siswa + hitung ulang potensi
        var baris = sel.closest ? sel.closest('tr') : null;
        if (baris) {
          var inp = baris.querySelector('input.input-uang');
          if (inp) {
            inp.setAttribute('data-siswa', jml);
            hitung(inp);
          }
        }
        var sesuai = document.getElementById('sesuai' + kid);
        if (sesuai) {
          var semua = parseInt(sel.getAttribute('data-semua') || '0', 10);
          sesuai.innerHTML = jml + (jml !== semua ? ' <span class="tbl-sub">dari ' + semua + '</span>' : '');
        }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initNav();
    initConfirm();
    initTableSearch();
    initAutoFilter();
    initPrint();
    initTerbilang();
    initPilihan();
    initEkspor();
    initImporSiswa();
    initPotensiNominal();
    initPratinjau('logoBerkas', 'logoPreview', 'logoStatus', 'btnLogo');
    initPratinjau('fotoBerkas', 'fotoPreview', 'fotoStatus', 'btnFoto');
  });

  window.EK = EK;
})();
