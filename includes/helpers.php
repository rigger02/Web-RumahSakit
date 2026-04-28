<?php
// includes/helpers.php
// Fungsi-fungsi utilitas untuk seluruh aplikasi

// ── Sanitasi & Validasi ──────────────────────────────────────

/**
 * Bersihkan input string dari karakter berbahaya
 */
function sanitize(string $input): string {
    return htmlspecialchars(trim(strip_tags($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validasi format nomor telepon Indonesia
 * Format: 08xx, +628xx, 628xx
 */
function validasiTelepon(string $no): bool {
    $no = preg_replace('/\s+/', '', $no);
    return (bool) preg_match('/^(\+62|62|0)8[1-9][0-9]{6,10}$/', $no);
}

/**
 * Validasi format tanggal YYYY-MM-DD
 * Pastikan tanggal tidak di masa lalu dan tidak lebih dari 30 hari ke depan
 */
function validasiTanggal(string $tgl): array {
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    if (!$d || $d->format('Y-m-d') !== $tgl) {
        return ['valid' => false, 'pesan' => 'Format tanggal tidak valid'];
    }
    $hari_ini = new DateTime('today');
    $maks     = (new DateTime('today'))->modify('+30 days');
    if ($d < $hari_ini) {
        return ['valid' => false, 'pesan' => 'Tanggal tidak boleh di masa lalu'];
    }
    if ($d > $maks) {
        return ['valid' => false, 'pesan' => 'Booking maksimal 30 hari ke depan'];
    }
    return ['valid' => true];
}

/**
 * Konversi tanggal ke nama hari dalam Bahasa Indonesia
 */
function getNamaHari(string $tgl): string {
    $hari_en = date('l', strtotime($tgl));
    $map = [
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu',
        'Sunday'    => 'Minggu',
    ];
    return $map[$hari_en] ?? $hari_en;
}

/**
 * Hitung nomor antrian untuk dokter pada tanggal tertentu
 */
function getNoAntrian(int $dokter_id, string $tanggal): int {
    $conn = getConnection();
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total FROM booking
         WHERE dokter_id = ? AND tanggal = ? AND status != 'Dibatalkan'"
    );
    $stmt->bind_param('is', $dokter_id, $tanggal);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return (int)$row['total'] + 1;
}

/**
 * Generate kode booking unik: BK-YYYYMMDD-XXX
 */
function generateKodeBooking(string $tanggal): string {
    $conn     = getConnection();
    $tgl_fmt  = str_replace('-', '', $tanggal);
    $stmt     = $conn->prepare(
        "SELECT COUNT(*) AS total FROM booking WHERE DATE(created_at) = CURDATE()"
    );
    $stmt->execute();
    $row      = $stmt->get_result()->fetch_assoc();
    $urut     = str_pad((int)$row['total'] + 1, 3, '0', STR_PAD_LEFT);
    return "BK-{$tgl_fmt}-{$urut}";
}

/**
 * Generate atau ambil nomor rekam medis
 */
function generateNoRM(): string {
    $conn  = getConnection();
    $res   = $conn->query("SELECT COUNT(*) AS total FROM pasien");
    $total = (int)$res->fetch_assoc()['total'] + 1;
    return 'RM-' . str_pad($total, 6, '0', STR_PAD_LEFT);
}

// ── Response JSON ────────────────────────────────────────────

function jsonSuccess(string $pesan, array $data = []): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'message' => $pesan, 'data' => $data]);
    exit;
}

function jsonError(string $pesan, int $http_code = 400, array $errors = []): void {
    http_response_code($http_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $pesan, 'errors' => $errors]);
    exit;
}

// ── CSRF Protection ──────────────────────────────────────────

function generateCSRF(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF(string $token): bool {
    return isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
