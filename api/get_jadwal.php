<?php
// api/get_jadwal.php
// Mengembalikan jadwal + sisa kuota dokter pada tanggal tertentu

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

// Gunakan intval() — lebih konsisten di PHP 7.4–8.x dibanding FILTER_VALIDATE_INT
// FILTER_SANITIZE_STRING deprecated sejak PHP 8.1, ganti dengan trim + strip_tags
$dokter_id = isset($_GET['dokter_id']) ? intval($_GET['dokter_id']) : 0;
$tanggal   = isset($_GET['tanggal'])   ? trim(strip_tags($_GET['tanggal'])) : '';

if ($dokter_id < 1) {
    jsonError('dokter_id tidak valid');
}

$validasi = validasiTanggal($tanggal ?? '');
if (!$validasi['valid']) {
    jsonError($validasi['pesan']);
}

$nama_hari = getNamaHari($tanggal);
$conn      = getConnection();

// Ambil jadwal sesuai hari
$stmt = $conn->prepare(
    "SELECT j.id, j.hari, j.jam_mulai, j.jam_selesai, j.kuota,
            (SELECT COUNT(*) FROM booking b
             WHERE  b.jadwal_id = j.id
             AND    b.tanggal   = ?
             AND    b.status   != 'Dibatalkan') AS terisi
     FROM   jadwal_dokter j
     WHERE  j.dokter_id = ? AND j.hari = ? AND j.aktif = 1"
);
$stmt->bind_param('sis', $tanggal, $dokter_id, $nama_hari);
$stmt->execute();
$result = $stmt->get_result();

$jadwal = [];
while ($row = $result->fetch_assoc()) {
    $sisa = (int)$row['kuota'] - (int)$row['terisi'];
    $jadwal[] = [
        'id'          => (int) $row['id'],
        'hari'        => $row['hari'],
        'jam_mulai'   => substr($row['jam_mulai'],   0, 5),
        'jam_selesai' => substr($row['jam_selesai'], 0, 5),
        'kuota'       => (int) $row['kuota'],
        'terisi'      => (int) $row['terisi'],
        'sisa_kuota'  => max(0, $sisa),
        'tersedia'    => $sisa > 0,
    ];
}

if (empty($jadwal)) {
    jsonError("Dokter tidak praktek pada hari {$nama_hari}", 404);
}

jsonSuccess('OK', ['tanggal' => $tanggal, 'hari' => $nama_hari, 'jadwal' => $jadwal]);
