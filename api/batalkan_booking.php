<?php
// api/batalkan_booking.php
// Membatalkan booking (hanya bisa H-1 atau lebih)

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method tidak diizinkan', 405);
}

$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

if (!verifyCSRF($body['csrf_token'] ?? '')) {
    jsonError('Token keamanan tidak valid.', 403);
}

$kode    = sanitize($body['kode_booking'] ?? '');
$telepon = sanitize($body['telepon']      ?? '');

if (empty($kode) || empty($telepon)) {
    jsonError('Kode booking dan nomor telepon wajib diisi.');
}

$conn = getConnection();

// Ambil booking beserta validasi kepemilikan
$stmt = $conn->prepare(
    "SELECT b.id, b.tanggal, b.status
     FROM   booking b
     JOIN   pasien p ON p.id = b.pasien_id
     WHERE  b.kode_booking = ? AND p.telepon = ?
     LIMIT  1"
);
$stmt->bind_param('ss', $kode, $telepon);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    jsonError('Booking tidak ditemukan.', 404);
}
if ($booking['status'] === 'Dibatalkan') {
    jsonError('Booking ini sudah dibatalkan sebelumnya.');
}
if ($booking['status'] === 'Selesai') {
    jsonError('Booking yang sudah selesai tidak dapat dibatalkan.');
}

// Cegah pembatalan di hari yang sama
$tgl_booking = new DateTime($booking['tanggal']);
$hari_ini    = new DateTime('today');
if ($tgl_booking <= $hari_ini) {
    jsonError('Booking tidak dapat dibatalkan pada hari-H atau setelahnya. Hubungi IGD.');
}

// Update status
$stmt2 = $conn->prepare(
    "UPDATE booking SET status='Dibatalkan' WHERE id=?"
);
$stmt2->bind_param('i', $booking['id']);
$stmt2->execute();

jsonSuccess('Booking berhasil dibatalkan.', ['kode_booking' => $kode]);
