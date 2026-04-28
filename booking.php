<?php
// booking.php  — Halaman form booking janji dokter
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$csrf = generateCSRF();

// Ambil daftar departemen aktif
$conn = getConnection();
$depts = $conn->query(
    "SELECT id, nama, ikon FROM departemen WHERE aktif=1 ORDER BY nama"
)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Buat Janji Dokter — RS Medika Prima</title>
<link rel="stylesheet" href="css/booking_style.css">
</head>
<body>

<div class="page-header">
  <div>
    <h1>RS Medika Prima — Buat Janji Dokter</h1>
    <p>Isi formulir berikut untuk mendaftar antrian poliklinik</p>
  </div>
</div>

<div class="container">

  <!-- Step Indicator -->
  <div class="step-indicator">
    <div class="step active" id="step-ind-1"><div class="step-num">1</div><div class="step-label">Pilih Dokter</div></div>
    <div class="step" id="step-ind-2"><div class="step-num">2</div><div class="step-label">Data Pasien</div></div>
    <div class="step" id="step-ind-3"><div class="step-num">3</div><div class="step-label">Konfirmasi</div></div>
  </div>

  <div class="alert alert-danger" id="global-alert"></div>

  <!-- STEP 1: Pilih Dokter & Jadwal -->
  <div id="step-1">
    <div class="card">
      <div class="card-title">Pilih Departemen & Dokter</div>
      <div class="form-grid">
        <div class="form-group full">
          <label>Departemen <span class="req">*</span></label>
          <select id="sel-dept" onchange="loadDokter()">
            <option value="">-- Pilih Departemen --</option>
            <?php foreach ($depts as $d): ?>
            <option value="<?= $d['id'] ?>"><?= $d['ikon'] ?> <?= htmlspecialchars($d['nama']) ?></option>
            <?php endforeach; ?>
          </select>
          <span class="error-msg" id="err-dept">Pilih departemen terlebih dahulu</span>
        </div>
        <div class="form-group full">
          <label>Dokter Spesialis <span class="req">*</span></label>
          <select id="sel-dokter" disabled onchange="resetJadwal()">
            <option value="">-- Pilih dokter setelah departemen --</option>
          </select>
          <span class="error-msg" id="err-dokter">Pilih dokter terlebih dahulu</span>
        </div>
        <div class="form-group">
          <label>Tanggal Kunjungan <span class="req">*</span></label>
          <input type="date" id="inp-tanggal" min="" max="" onchange="loadJadwal()">
          <span class="error-msg" id="err-tanggal">Pilih tanggal kunjungan</span>
        </div>
        <div class="form-group">
          <label>Jenis Kunjungan <span class="req">*</span></label>
          <select id="sel-kunjungan">
            <option value="Baru">Pasien Baru</option>
            <option value="Kontrol">Kontrol / Follow-up</option>
            <option value="Darurat">Darurat</option>
          </select>
        </div>
      </div>
    </div>

    <div class="card" id="card-jadwal" style="display:none">
      <div class="card-title">Pilih Jadwal Praktek</div>
      <div id="jadwal-container"><div class="loading">Memuat jadwal...</div></div>
    </div>

    <div class="btn-row">
      <span style="font-size:12px;color:var(--muted)">* wajib diisi</span>
      <button class="btn btn-primary" onclick="nextStep(2)">Lanjutkan →</button>
    </div>
  </div>

  <!-- STEP 2: Data Pasien -->
  <div id="step-2" style="display:none">
    <div class="card">
      <div class="card-title">Data Pasien</div>
      <div class="form-grid">
        <div class="form-group full">
          <label>Nama Lengkap <span class="req">*</span></label>
          <input type="text" id="inp-nama" placeholder="Sesuai KTP">
          <span class="error-msg" id="err-nama">Nama minimal 3 karakter</span>
        </div>
        <div class="form-group">
          <label>NIK (KTP)</label>
          <input type="text" id="inp-nik" placeholder="16 digit" maxlength="16">
        </div>
        <div class="form-group">
          <label>Tanggal Lahir</label>
          <input type="date" id="inp-tgl-lahir">
        </div>
        <div class="form-group">
          <label>Jenis Kelamin</label>
          <select id="sel-jk">
            <option value="L">Laki-laki</option>
            <option value="P">Perempuan</option>
          </select>
        </div>
        <div class="form-group">
          <label>No. Telepon <span class="req">*</span></label>
          <input type="tel" id="inp-telepon" placeholder="08xx-xxxx-xxxx">
          <span class="error-msg" id="err-telepon">Format telepon tidak valid</span>
        </div>
        <div class="form-group full">
          <label>Email</label>
          <input type="email" id="inp-email" placeholder="opsional">
          <span class="error-msg" id="err-email">Format email tidak valid</span>
        </div>
        <div class="form-group full">
          <label>Alamat Lengkap</label>
          <textarea id="inp-alamat" placeholder="Jl. ..."></textarea>
        </div>
        <div class="form-group full">
          <label>Keluhan Utama <span class="req">*</span></label>
          <textarea id="inp-keluhan" placeholder="Ceritakan keluhan atau gejala yang dirasakan..."></textarea>
          <span class="error-msg" id="err-keluhan">Jelaskan keluhan minimal 5 karakter</span>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">Informasi Pembayaran</div>
      <div class="form-grid">
        <div class="form-group">
          <label>Metode Pembayaran <span class="req">*</span></label>
          <select id="sel-bayar" onchange="toggleAsuransi()">
            <option value="Umum">Umum / Mandiri</option>
            <option value="BPJS">BPJS Kesehatan</option>
            <option value="Asuransi">Asuransi Swasta</option>
          </select>
        </div>
        <div class="form-group" id="row-asuransi" style="display:none">
          <label>No. Polis / Kartu Asuransi <span class="req">*</span></label>
          <input type="text" id="inp-asuransi" placeholder="Nomor polis">
          <span class="error-msg" id="err-asuransi">Nomor asuransi wajib diisi</span>
        </div>
      </div>
    </div>

    <div class="btn-row">
      <button class="btn btn-outline" onclick="prevStep(1)">← Kembali</button>
      <button class="btn btn-primary" onclick="nextStep(3)">Periksa & Konfirmasi →</button>
    </div>
  </div>

  <!-- STEP 3: Konfirmasi -->
  <div id="step-3" style="display:none">
    <div class="card">
      <div class="card-title">Ringkasan Booking</div>
      <table class="summary-table" id="summary-table"></table>
    </div>
    <div class="btn-row">
      <button class="btn btn-outline" onclick="prevStep(2)">← Ubah Data</button>
      <button class="btn btn-primary" id="btn-submit" onclick="submitBooking()">✓ Konfirmasi & Kirim</button>
    </div>
  </div>

  <!-- STEP 4: Sukses -->
  <div id="step-4" style="display:none">
    <div class="card success-card">
      <div class="success-icon">✅</div>
      <h2 style="font-size:20px;color:var(--primary-dark)">Booking Berhasil!</h2>
      <p style="color:var(--muted);margin:8px 0 16px;font-size:14px">Simpan informasi berikut sebagai bukti pendaftaran</p>
      <div class="kode-booking" id="res-kode"></div>
      <div class="antrian-badge">Nomor Antrian: <span id="res-antrian"></span></div>
      <table class="summary-table" id="res-table" style="text-align:left;margin-top:12px"></table>
      <p style="font-size:12px;color:var(--muted);margin-top:20px">
        Harap tiba <strong>15 menit</strong> sebelum jadwal praktek. Bawa kartu identitas dan kartu asuransi/BPJS.
      </p>
      <div style="display:flex;gap:12px;justify-content:center;margin-top:20px">
        <button class="btn btn-outline" onclick="window.print()">🖨 Cetak Bukti</button>
        <button class="btn btn-primary" onclick="resetForm()">Buat Booking Baru</button>
      </div>
    </div>
  </div>

</div><!-- /container -->

<script>
const CSRF = '<?= $csrf ?>';
let state = { jadwal_id: null, dokter_id: null, dokter_nama: '', dept_nama: '', tanggal: '', jam: '' };

// ── Set min/max tanggal ──────────────────────────────────────
(function(){
  const d = document.getElementById('inp-tanggal');
  const today = new Date().toISOString().slice(0,10);
  const maxD  = new Date(); maxD.setDate(maxD.getDate()+30);
  d.min = today; d.max = maxD.toISOString().slice(0,10);
})();

// ── Load Dokter ──────────────────────────────────────────────
async function loadDokter() {
  const deptId = document.getElementById('sel-dept').value;
  const sel = document.getElementById('sel-dokter');
  sel.innerHTML = '<option value="">Memuat...</option>';
  sel.disabled  = true;
  resetJadwal();
  if (!deptId) { sel.innerHTML = '<option value="">-- Pilih dokter --</option>'; return; }
  const res  = await fetch(`api/get_dokter.php?departemen_id=${deptId}`);
  const json = await res.json();
  sel.innerHTML = '<option value="">-- Pilih Dokter --</option>';
  if (json.success) {
    json.data.dokter.forEach(d => {
      sel.innerHTML += `<option value="${d.id}" data-nama="${d.nama_lengkap}">
        ${d.nama_lengkap} — ${d.pengalaman_thn} thn | ⭐ ${d.rating}</option>`;
    });
    sel.disabled = false;
  } else {
    sel.innerHTML = '<option value="">Tidak ada dokter</option>';
  }
}

// ── Reset Jadwal ─────────────────────────────────────────────
// Sembunyikan card jadwal dan bersihkan konten — JANGAN set teks "Memuat" di sini
// supaya teks loading hanya muncul saat fetch benar-benar sedang berjalan
function resetJadwal() {
  state.jadwal_id = null;
  const card = document.getElementById('card-jadwal');
  const cont = document.getElementById('jadwal-container');
  card.style.display = 'none';
  cont.innerHTML = '';   // kosongkan, bukan "Memuat..."
}

// ── Load Jadwal ──────────────────────────────────────────────
async function loadJadwal() {
  const dokId = document.getElementById('sel-dokter').value;
  const tgl   = document.getElementById('inp-tanggal').value;

  // Belum lengkap — sembunyikan card dan keluar
  if (!dokId || !tgl) {
    resetJadwal();
    return;
  }

  const card = document.getElementById('card-jadwal');
  const cont = document.getElementById('jadwal-container');

  // Tampilkan spinner SETELAH validasi input, tepat sebelum fetch
  state.jadwal_id = null;
  card.style.display = 'block';
  cont.innerHTML = '<div class="loading">Memuat jadwal...</div>';

  try {
    const res  = await fetch(`api/get_jadwal.php?dokter_id=${dokId}&tanggal=${tgl}`);
    const json = await res.json();

    if (!json.success) {
      cont.innerHTML = `<p style="color:var(--danger);font-size:13px;padding:8px 0">⚠ ${json.message}</p>`;
      return;
    }

    cont.innerHTML = '<div class="jadwal-list">' +
      json.data.jadwal.map(j => {
        const cls   = j.sisa_kuota > 5 ? 'ok' : j.sisa_kuota > 0 ? 'penuh' : 'habis';
        const label = j.sisa_kuota > 0 ? `Sisa ${j.sisa_kuota} kuota` : 'Penuh';
        const dis   = !j.tersedia ? ' disabled' : '';
        return `<div class="jadwal-item${dis}" onclick="pilihJadwal(this,${j.id},'${j.jam_mulai}–${j.jam_selesai}')" data-id="${j.id}">
          <div class="jadwal-info">
            <strong>${j.jam_mulai} – ${j.jam_selesai}</strong>
            <span>${j.hari} &bull; ${j.terisi}/${j.kuota} pasien terdaftar</span>
          </div>
          <span class="kuota-badge ${cls}">${label}</span>
        </div>`;
      }).join('') + '</div>';

  } catch (err) {
    // Tangani error jaringan / JSON parse error — jangan biarkan spinner permanen
    cont.innerHTML = `<p style="color:var(--danger);font-size:13px;padding:8px 0">⚠ Gagal memuat jadwal. Periksa koneksi dan coba lagi.</p>`;
  }
}

// Daftarkan event listener setelah DOM siap
// Catatan: onchange="loadJadwal()" di input tanggal sudah ada di HTML,
// tapi sel-dokter hanya terdaftar via JS agar tidak konflik saat loadDokter()
// merender ulang select (innerHTML tidak mempertahankan addEventListener)
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('sel-dokter').addEventListener('change', loadJadwal);
});

function pilihJadwal(el, id, jam) {
  if (el.classList.contains('disabled')) return;
  document.querySelectorAll('.jadwal-item').forEach(x => x.classList.remove('selected'));
  el.classList.add('selected');
  state.jadwal_id = id; state.jam = jam;
}

// ── Toggle Asuransi ──────────────────────────────────────────
function toggleAsuransi() {
  const v = document.getElementById('sel-bayar').value;
  document.getElementById('row-asuransi').style.display = v === 'Asuransi' ? '' : 'none';
}

// ── Step Navigation ──────────────────────────────────────────
function setStep(n) {
  [1,2,3,4].forEach(i => document.getElementById(`step-${i}`).style.display = i===n ? 'block' : 'none');
  [1,2,3].forEach(i => {
    const el = document.getElementById(`step-ind-${i}`);
    el.className = 'step' + (i < n ? ' done' : i === n ? ' active' : '');
  });
  window.scrollTo({top:0,behavior:'smooth'});
}

function nextStep(to) {
  if (to === 2 && !validateStep1()) return;
  if (to === 3 && !validateStep2()) return;
  if (to === 3) buildSummary();
  setStep(to);
}
function prevStep(to) { setStep(to); }

// ── Validasi Step 1 ──────────────────────────────────────────
function validateStep1() {
  let ok = true;
  const dept = document.getElementById('sel-dept').value;
  const dok  = document.getElementById('sel-dokter').value;
  const tgl  = document.getElementById('inp-tanggal').value;
  showErr('err-dept',    !dept, 'Pilih departemen');
  showErr('err-dokter',  !dok,  'Pilih dokter');
  showErr('err-tanggal', !tgl,  'Pilih tanggal');
  if (!dept || !dok || !tgl) ok = false;
  if (!state.jadwal_id) {
    showGlobal('Pilih jadwal praktek dokter terlebih dahulu.'); ok = false;
  }
  if (ok) {
    state.dokter_id  = dok;
    state.dokter_nama = document.getElementById('sel-dokter').selectedOptions[0].dataset.nama;
    state.dept_nama  = document.getElementById('sel-dept').selectedOptions[0].text;
    state.tanggal    = tgl;
  }
  return ok;
}

// ── Validasi Step 2 ──────────────────────────────────────────
function validateStep2() {
  let ok = true;
  const nama    = document.getElementById('inp-nama').value.trim();
  const tel     = document.getElementById('inp-telepon').value.trim();
  const email   = document.getElementById('inp-email').value.trim();
  const keluhan = document.getElementById('inp-keluhan').value.trim();
  const bayar   = document.getElementById('sel-bayar').value;
  const asuransi = document.getElementById('inp-asuransi').value.trim();

  showErr('err-nama',    nama.length < 3,   'Nama minimal 3 karakter');
  showErr('err-telepon', !isValidTel(tel),  'Format telepon tidak valid (08xx...)');
  showErr('err-email',   email && !isValidEmail(email), 'Format email tidak valid');
  showErr('err-keluhan', keluhan.length < 5,'Jelaskan keluhan minimal 5 karakter');
  showErr('err-asuransi', bayar==='Asuransi' && !asuransi, 'Nomor asuransi wajib diisi');

  if (nama.length < 3 || !isValidTel(tel) || keluhan.length < 5) ok = false;
  if (email && !isValidEmail(email)) ok = false;
  if (bayar === 'Asuransi' && !asuransi) ok = false;
  return ok;
}

function isValidTel(v) { return /^(\+62|62|0)8[1-9]\d{6,10}$/.test(v.replace(/\s/g,'')); }
function isValidEmail(v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); }

// ── Build Summary ────────────────────────────────────────────
function buildSummary() {
  const rows = [
    ['Departemen',     state.dept_nama],
    ['Dokter',         state.dokter_nama],
    ['Tanggal',        state.tanggal],
    ['Jam Praktek',    state.jam],
    ['Jenis Kunjungan',document.getElementById('sel-kunjungan').value],
    ['Nama Pasien',    document.getElementById('inp-nama').value],
    ['No. Telepon',    document.getElementById('inp-telepon').value],
    ['Keluhan',        document.getElementById('inp-keluhan').value.substring(0,80)],
    ['Pembayaran',     document.getElementById('sel-bayar').value],
  ];
  document.getElementById('summary-table').innerHTML =
    rows.map(([k,v]) => `<tr><td>${k}</td><td>${v || '-'}</td></tr>`).join('');
}

// ── Submit Booking ───────────────────────────────────────────
async function submitBooking() {
  const btn = document.getElementById('btn-submit');
  btn.disabled = true; btn.textContent = 'Memproses...';
  hideGlobal();

  const payload = {
    csrf_token:       CSRF,
    dokter_id:        state.dokter_id,
    jadwal_id:        state.jadwal_id,
    tanggal:          state.tanggal,
    jenis_kunjungan:  document.getElementById('sel-kunjungan').value,
    nama:             document.getElementById('inp-nama').value.trim(),
    nik:              document.getElementById('inp-nik').value.trim(),
    tgl_lahir:        document.getElementById('inp-tgl-lahir').value,
    jenis_kel:        document.getElementById('sel-jk').value,
    telepon:          document.getElementById('inp-telepon').value.trim(),
    email:            document.getElementById('inp-email').value.trim(),
    alamat:           document.getElementById('inp-alamat').value.trim(),
    keluhan:          document.getElementById('inp-keluhan').value.trim(),
    metode_bayar:     document.getElementById('sel-bayar').value,
    no_asuransi:      document.getElementById('inp-asuransi').value.trim(),
  };

  try {
    const res  = await fetch('api/buat_booking.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body:    JSON.stringify(payload)
    });
    const json = await res.json();

    if (json.success) {
      const b = json.data.booking;
      document.getElementById('res-kode').textContent    = b.kode_booking;
      document.getElementById('res-antrian').textContent = b.no_antrian;
      document.getElementById('res-table').innerHTML = [
        ['Dokter',      b.dokter],
        ['Departemen',  b.departemen],
        ['Tanggal',     b.tanggal],
        ['Jam',         b.jam],
        ['No. RM',      b.no_rm],
        ['Status',      b.status],
      ].map(([k,v]) => `<tr><td>${k}</td><td><strong>${v}</strong></td></tr>`).join('');
      setStep(4);
    } else {
      showGlobal(json.message || 'Terjadi kesalahan. Coba lagi.');
      if (json.errors) {
        Object.entries(json.errors).forEach(([field, msg]) => {
          const el = document.getElementById(`err-${field}`);
          if (el) { el.textContent = msg; el.classList.add('show'); }
        });
      }
      btn.disabled = false; btn.textContent = '✓ Konfirmasi & Kirim';
    }
  } catch(e) {
    showGlobal('Gagal terhubung ke server. Periksa koneksi Anda.');
    btn.disabled = false; btn.textContent = '✓ Konfirmasi & Kirim';
  }
}

function resetForm() { location.reload(); }

// ── Helpers UI ───────────────────────────────────────────────
function showErr(id, cond, msg) {
  const el = document.getElementById(id);
  if (!el) return;
  el.textContent = msg;
  el.classList.toggle('show', cond);
}
function showGlobal(msg) {
  const el = document.getElementById('global-alert');
  el.textContent = msg; el.classList.add('show');
}
function hideGlobal() {
  document.getElementById('global-alert').classList.remove('show');
}
</script>
</body>
</html>
