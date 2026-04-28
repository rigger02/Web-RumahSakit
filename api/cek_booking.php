<?php
// api/cek_booking.php
// Cek status booking berdasarkan kode_booking dan nomor telepon

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

$kode    = sanitize($_GET['kode']    ?? '');
$telepon = sanitize($_GET['telepon'] ?? '');

if (empty($kode) || empty($telepon)) {
    jsonError('Kode booking dan nomor telepon wajib diisi.');
}

$conn = getConnection();
$stmt = $conn->prepare(
    "SELECT b.kode_booking, b.tanggal, b.no_antrian, b.status,
            b.keluhan, b.jenis_kunjungan, b.metode_bayar,
            b.catatan_admin, b.created_at,
            CONCAT(d.nama, ', ', d.gelar) AS nama_dokter,
            dep.nama  AS departemen,
            j.hari, j.jam_mulai, j.jam_selesai,
            p.nama    AS nama_pasien,
            p.no_rm, p.telepon
     FROM   booking b
     JOIN   dokter d        ON d.id = b.dokter_id
     JOIN   departemen dep  ON dep.id = d.departemen_id
     JOIN   jadwal_dokter j ON j.id = b.jadwal_id
     JOIN   pasien p        ON p.id = b.pasien_id
     WHERE  b.kode_booking = ? AND p.telepon = ?
     LIMIT  1"
);
$stmt->bind_param('ss', $kode, $telepon);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    jsonError('Booking tidak ditemukan. Periksa kembali kode dan nomor telepon.', 404);
}

jsonSuccess('OK', [
    'booking' => [
        'kode_booking'    => $row['kode_booking'],
        'no_antrian'      => (int) $row['no_antrian'],
        'tanggal'         => $row['tanggal'],
        'hari'            => $row['hari'],
        'jam'             => substr($row['jam_mulai'],0,5) . ' – ' . substr($row['jam_selesai'],0,5),
        'dokter'          => $row['nama_dokter'],
        'departemen'      => $row['departemen'],
        'pasien'          => $row['nama_pasien'],
        'no_rm'           => $row['no_rm'],
        'keluhan'         => $row['keluhan'],
        'jenis_kunjungan' => $row['jenis_kunjungan'],
        'metode_bayar'    => $row['metode_bayar'],
        'status'          => $row['status'],
        'catatan_admin'   => $row['catatan_admin'],
        'dibuat_pada'     => $row['created_at'],
    ]
]);
