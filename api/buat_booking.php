<?php
// api/buat_booking.php
// Endpoint utama: menerima, memvalidasi, dan menyimpan booking janji dokter

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

// Hanya terima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method tidak diizinkan', 405);
}

// Ambil body JSON atau form-data
$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    $body = $_POST;
}

// ── 1. CSRF Check ────────────────────────────────────────────
if (!verifyCSRF($body['csrf_token'] ?? '')) {
    jsonError('Token keamanan tidak valid. Muat ulang halaman.', 403);
}

// ── 2. Ambil & Sanitasi Input ────────────────────────────────
$nama         = sanitize($body['nama']         ?? '');
$nik          = sanitize($body['nik']          ?? '');
$telepon      = sanitize($body['telepon']      ?? '');
$email        = sanitize($body['email']        ?? '');
$tgl_lahir    = sanitize($body['tgl_lahir']    ?? '');
$jenis_kel    = sanitize($body['jenis_kel']    ?? 'L');
$alamat       = sanitize($body['alamat']       ?? '');
$dokter_id    = (int)($body['dokter_id']       ?? 0);
$jadwal_id    = (int)($body['jadwal_id']       ?? 0);
$tanggal      = sanitize($body['tanggal']      ?? '');
$keluhan      = sanitize($body['keluhan']      ?? '');
$jenis_kunjungan = sanitize($body['jenis_kunjungan'] ?? 'Baru');
$metode_bayar    = sanitize($body['metode_bayar']    ?? 'Umum');
$no_asuransi     = sanitize($body['no_asuransi']     ?? '');

// ── 3. Validasi Wajib ────────────────────────────────────────
$errors = [];

if (strlen($nama) < 3)              $errors['nama']      = 'Nama minimal 3 karakter';
if (!validasiTelepon($telepon))     $errors['telepon']   = 'Format nomor telepon tidak valid';
if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL))
                                    $errors['email']     = 'Format email tidak valid';
if ($dokter_id < 1)                 $errors['dokter_id'] = 'Pilih dokter terlebih dahulu';
if ($jadwal_id < 1)                 $errors['jadwal_id'] = 'Pilih jadwal terlebih dahulu';

$val_tgl = validasiTanggal($tanggal);
if (!$val_tgl['valid'])             $errors['tanggal']   = $val_tgl['pesan'];
if (strlen($keluhan) < 5)          $errors['keluhan']   = 'Jelaskan keluhan minimal 5 karakter';

$allowed_kunjungan = ['Baru', 'Kontrol', 'Darurat'];
if (!in_array($jenis_kunjungan, $allowed_kunjungan))
                                    $errors['jenis_kunjungan'] = 'Jenis kunjungan tidak valid';

$allowed_bayar = ['BPJS', 'Umum', 'Asuransi', 'Gratis'];
if (!in_array($metode_bayar, $allowed_bayar))
                                    $errors['metode_bayar'] = 'Metode pembayaran tidak valid';

if ($metode_bayar === 'Asuransi' && empty($no_asuransi))
                                    $errors['no_asuransi'] = 'Nomor asuransi wajib diisi';

if (!empty($errors)) {
    jsonError('Terdapat kesalahan pada input.', 422, $errors);
}

// ── 4. Verifikasi Jadwal & Kuota ─────────────────────────────
$conn    = getConnection();
$nama_hari = getNamaHari($tanggal);

$stmt = $conn->prepare(
    "SELECT j.id, j.kuota, j.dokter_id,
            (SELECT COUNT(*) FROM booking b
             WHERE  b.jadwal_id = j.id
             AND    b.tanggal   = ?
             AND    b.status   != 'Dibatalkan') AS terisi
     FROM   jadwal_dokter j
     WHERE  j.id = ? AND j.dokter_id = ? AND j.hari = ? AND j.aktif = 1
     FOR UPDATE"
);
$stmt->bind_param('siis', $tanggal, $jadwal_id, $dokter_id, $nama_hari);
$stmt->execute();
$jadwal = $stmt->get_result()->fetch_assoc();

if (!$jadwal) {
    jsonError('Jadwal tidak ditemukan atau dokter tidak praktek pada hari ini.', 404);
}
if ((int)$jadwal['terisi'] >= (int)$jadwal['kuota']) {
    jsonError('Kuota dokter pada jadwal ini sudah penuh. Pilih jadwal lain.', 409);
}

// ── 5. Cegah Booking Duplikat ────────────────────────────────
// Cek apakah pasien yang sama sudah booking dokter yg sama di hari yg sama
$stmt2 = $conn->prepare(
    "SELECT b.id FROM booking b
     JOIN   pasien p ON p.id = b.pasien_id
     WHERE  b.dokter_id = ? AND b.tanggal = ?
     AND    p.telepon   = ?  AND b.status != 'Dibatalkan'
     LIMIT  1"
);
$stmt2->bind_param('iss', $dokter_id, $tanggal, $telepon);
$stmt2->execute();
if ($stmt2->get_result()->num_rows > 0) {
    jsonError('Anda sudah memiliki booking untuk dokter ini pada tanggal yang sama.', 409);
}

// ── 6. Simpan/Update Data Pasien ─────────────────────────────
$conn->begin_transaction();
try {
    // Cek apakah pasien sudah terdaftar (berdasarkan telepon)
    $stmt3 = $conn->prepare(
        "SELECT id FROM pasien WHERE telepon = ? LIMIT 1"
    );
    $stmt3->bind_param('s', $telepon);
    $stmt3->execute();
    $existing = $stmt3->get_result()->fetch_assoc();

    if ($existing) {
        $pasien_id = (int)$existing['id'];
        // Update data jika ada yang berubah
        $stmt4 = $conn->prepare(
            "UPDATE pasien SET nama=?, email=?, alamat=? WHERE id=?"
        );
        $stmt4->bind_param('sssi', $nama, $email, $alamat, $pasien_id);
        $stmt4->execute();
    } else {
        // Pasien baru — buat nomor RM
        $no_rm     = generateNoRM();
        $jk_val    = in_array($jenis_kel, ['L','P']) ? $jenis_kel : 'L';
        $tgl_lahir_val = $tgl_lahir ?: null;
        $nik_val   = $nik ?: null;

        $stmt5 = $conn->prepare(
            "INSERT INTO pasien
             (no_rm, nama, nik, tgl_lahir, jenis_kel, telepon, email, alamat)
             VALUES (?,?,?,?,?,?,?,?)"
        );
        $stmt5->bind_param(
            'ssssssss',
            $no_rm, $nama, $nik_val, $tgl_lahir_val,
            $jk_val, $telepon, $email, $alamat
        );
        $stmt5->execute();
        $pasien_id = (int)$conn->insert_id;
    }

    // ── 7. Buat Record Booking ────────────────────────────────
    $kode_booking = generateKodeBooking($tanggal);
    $no_antrian   = getNoAntrian($dokter_id, $tanggal);
    $no_asuransi_val = $no_asuransi ?: null;

    $stmt6 = $conn->prepare(
        "INSERT INTO booking
         (kode_booking, pasien_id, dokter_id, jadwal_id, tanggal,
          no_antrian, keluhan, jenis_kunjungan, metode_bayar, no_asuransi)
         VALUES (?,?,?,?,?,?,?,?,?,?)"
    );
    $stmt6->bind_param(
        'siiisissss',
        $kode_booking, $pasien_id, $dokter_id, $jadwal_id, $tanggal,
        $no_antrian, $keluhan, $jenis_kunjungan, $metode_bayar, $no_asuransi_val
    );
    $stmt6->execute();
    $booking_id = (int)$conn->insert_id;

    $conn->commit();

    // ── 8. Ambil Data Lengkap untuk Respons ──────────────────
    $stmt7 = $conn->prepare(
        "SELECT b.kode_booking, b.tanggal, b.no_antrian, b.status,
                CONCAT(d.nama, ', ', d.gelar) AS nama_dokter,
                dep.nama AS departemen,
                j.jam_mulai, j.jam_selesai,
                p.nama AS nama_pasien, p.telepon, p.no_rm
         FROM   booking b
         JOIN   dokter d        ON d.id = b.dokter_id
         JOIN   departemen dep  ON dep.id = d.departemen_id
         JOIN   jadwal_dokter j ON j.id = b.jadwal_id
         JOIN   pasien p        ON p.id = b.pasien_id
         WHERE  b.id = ?"
    );
    $stmt7->bind_param('i', $booking_id);
    $stmt7->execute();
    $detail = $stmt7->get_result()->fetch_assoc();

    jsonSuccess('Booking berhasil dibuat! Harap tiba 15 menit sebelum jadwal.', [
        'booking' => [
            'kode_booking' => $detail['kode_booking'],
            'no_antrian'   => (int)$detail['no_antrian'],
            'tanggal'      => $detail['tanggal'],
            'jam'          => substr($detail['jam_mulai'],0,5) . ' – ' . substr($detail['jam_selesai'],0,5),
            'dokter'       => $detail['nama_dokter'],
            'departemen'   => $detail['departemen'],
            'pasien'       => $detail['nama_pasien'],
            'no_rm'        => $detail['no_rm'],
            'telepon'      => $detail['telepon'],
            'status'       => $detail['status'],
        ]
    ]);

} catch (Exception $e) {
    $conn->rollback();
    jsonError('Terjadi kesalahan sistem. Silakan coba lagi.', 500);
}
