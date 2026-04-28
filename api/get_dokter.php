<?php
// api/get_dokter.php
// Mengembalikan daftar dokter aktif berdasarkan departemen_id

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Method tidak diizinkan', 405);
}

// filter_input dengan FILTER_VALIDATE_INT mengembalikan false/null jika parameter
// tidak ada atau bukan integer — gunakan intval() agar lebih robust di PHP 7.4–8.x
$departemen_id = isset($_GET['departemen_id']) ? intval($_GET['departemen_id']) : 0;
if ($departemen_id < 1) {
    jsonError('departemen_id tidak valid');
}

$conn = getConnection();
$stmt = $conn->prepare(
    "SELECT d.id, CONCAT(d.nama, ', ', d.gelar) AS nama_lengkap,
            d.pengalaman_thn, d.rating
     FROM   dokter d
     WHERE  d.departemen_id = ? AND d.aktif = 1
     ORDER  BY d.nama ASC"
);
$stmt->bind_param('i', $departemen_id);
$stmt->execute();
$result = $stmt->get_result();

$dokter = [];
while ($row = $result->fetch_assoc()) {
    $dokter[] = [
        'id'             => (int) $row['id'],
        'nama_lengkap'   => $row['nama_lengkap'],
        'pengalaman_thn' => (int) $row['pengalaman_thn'],
        'rating'         => (float) $row['rating'],
    ];
}

jsonSuccess('OK', ['dokter' => $dokter]);
