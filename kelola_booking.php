<?php
// admin/kelola_booking.php
// Panel admin untuk melihat dan mengubah status booking

session_start();

// Perbaikan Path: Menggunakan /../ karena file ini ada di dalam folder admin/
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

// Autentikasi sederhana — ganti dengan sistem login sesungguhnya nanti
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', password_hash('admin123', PASSWORD_DEFAULT));

// --- 1. TANGANI PROSES LOGOUT ---
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: kelola_booking.php");
    exit;
}

// --- 2. TANGANI PROSES LOGIN ---
if (!isset($_SESSION['admin_logged_in'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
        if ($_POST['username'] === ADMIN_USER && password_verify($_POST['password'], ADMIN_PASS)) {
            $_SESSION['admin_logged_in'] = true;
            header("Location: kelola_booking.php"); // Redirect agar form tidak tersubmit ulang
            exit;
        } else {
            $login_error = 'Username atau password salah.';
        }
    }

    // Jika belum login, tampilkan form login
    if (!isset($_SESSION['admin_logged_in'])) {
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Login Admin</title>
            <style>
                body{font-family:sans-serif;display:flex;justify-content:center;align-items:center;min-height:100vh;background:#F7F9FC}
                .box{background:#fff;border-radius:12px;border:1px solid #D0D9E8;padding:32px;width:320px}
                h2{color:#083F72;margin-bottom:20px;font-size:18px}
                input{width:100%;border:1.5px solid #D0D9E8;border-radius:8px;padding:10px;margin-bottom:12px;font-size:14px}
                button{width:100%;background:#0B5EA8;color:#fff;border:none;border-radius:8px;padding:11px;font-size:14px;cursor:pointer}
                .err{color:#D85A30;font-size:12px;margin-bottom:10px}
            </style>
        </head>
        <body>
            <div class="box">
                <h2>🏥 Admin RS Medika Prima</h2>
                <?php if (isset($login_error)): ?>
                    <p class='err'><?= $login_error ?></p>
                <?php endif; ?>
                <form method="POST">
                    <input name="username" placeholder="Username" required>
                    <input name="password" type="password" placeholder="Password" required>
                    <button type="submit">Masuk</button>
                </form>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}

// --- 3. TANGANI AJAX UPDATE STATUS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'update_status') {
        $id      = (int)($_POST['id'] ?? 0);
        $status  = $_POST['status'] ?? '';
        $catatan = sanitize($_POST['catatan'] ?? '');
        $allowed = ['Menunggu','Dikonfirmasi','Selesai','Dibatalkan'];
        
        if (!in_array($status, $allowed)) {
            echo json_encode(['success'=>false,'message'=>'Status tidak valid']); 
            exit;
        }
        
        $conn = getConnection();
        $stmt = $conn->prepare(
            "UPDATE booking SET status=?, catatan_admin=? WHERE id=?"
        );
        $stmt->bind_param('ssi', $status, $catatan, $id);
        $stmt->execute();
        echo json_encode(['success'=>true,'message'=>'Status diperbarui']); 
        exit;
    }
}

// --- 4. AMBIL DATA BOOKING ---
$conn       = getConnection();
$status_fil = sanitize($_GET['status'] ?? '');
$tgl_fil    = sanitize($_GET['tgl']    ?? date('Y-m-d'));
$cari       = sanitize($_GET['cari']   ?? '');

$where = ["b.tanggal = '{$tgl_fil}'"];
if ($status_fil) $where[] = "b.status = '{$status_fil}'";
if ($cari)       $where[] = "(p.nama LIKE '%{$cari}%' OR b.kode_booking LIKE '%{$cari}%')";
$sql_where = implode(' AND ', $where);

$bookings = $conn->query(
    "SELECT b.id, b.kode_booking, b.tanggal, b.no_antrian, b.status,
            b.keluhan, b.jenis_kunjungan, b.metode_bayar, b.catatan_admin,
            p.nama AS nama_pasien, p.telepon, p.no_rm,
            CONCAT(d.nama,', ',d.gelar) AS nama_dokter,
            dep.nama AS departemen,
            j.jam_mulai, j.jam_selesai
     FROM   booking b
     JOIN   pasien p        ON p.id = b.pasien_id
     JOIN   dokter d        ON d.id = b.dokter_id
     JOIN   departemen dep  ON dep.id = d.departemen_id
     JOIN   jadwal_dokter j ON j.id = b.jadwal_id
     WHERE  {$sql_where}
     ORDER  BY b.no_antrian ASC"
)->fetch_all(MYSQLI_ASSOC);

$total_hari = $conn->query(
    "SELECT COUNT(*) AS total, status, COUNT(CASE WHEN status='Selesai' THEN 1 END) AS selesai
     FROM booking WHERE tanggal='{$tgl_fil}' GROUP BY status"
)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Booking — Admin RS Medika Prima</title>
<link rel="stylesheet" href="css/admin_style.css">in
</head>
<body>
<div class="header">
  <h1>🏥 Admin Panel — Kelola Booking Harian</h1>
  <a href="?logout=1">Keluar</a>
</div>

<div class="main">
  <form class="filter-bar" method="GET">
    <input type="date" name="tgl" value="<?= $tgl_fil ?>">
    <select name="status">
      <option value="">Semua Status</option>
      <?php foreach(['Menunggu','Dikonfirmasi','Selesai','Dibatalkan'] as $s): ?>
      <option value="<?= $s ?>" <?= $status_fil===$s?'selected':'' ?>><?= $s ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="cari" value="<?= $cari ?>" placeholder="Cari nama / kode...">
    <button type="submit">Filter</button>
    <span style="font-size:12px;color:#5C6880;margin-left:auto">
      <?= count($bookings) ?> booking ditemukan
    </span>
  </form>

  <table>
    <thead>
      <tr>
        <th>Antrian</th><th>Kode</th><th>Pasien</th><th>Dokter / Poli</th>
        <th>Jam</th><th>Kunjungan</th><th>Bayar</th><th>Status</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($bookings)): ?>
      <tr><td colspan="9" style="text-align:center;color:#5C6880;padding:24px">
        Tidak ada booking pada tanggal ini
      </td></tr>
      <?php else: foreach ($bookings as $b): ?>
      <tr>
        <td><strong style="font-size:18px;color:#0B5EA8"><?= $b['no_antrian'] ?></strong></td>
        <td style="font-family:monospace;font-size:12px"><?= $b['kode_booking'] ?></td>
        <td>
          <strong><?= htmlspecialchars($b['nama_pasien']) ?></strong><br>
          <span style="font-size:11px;color:#5C6880"><?= $b['no_rm'] ?> · <?= $b['telepon'] ?></span>
        </td>
        <td>
          <?= htmlspecialchars($b['nama_dokter']) ?><br>
          <span style="font-size:11px;color:#5C6880"><?= $b['departemen'] ?></span>
        </td>
        <td style="font-size:12px"><?= substr($b['jam_mulai'],0,5) ?> – <?= substr($b['jam_selesai'],0,5) ?></td>
        <td style="font-size:12px"><?= $b['jenis_kunjungan'] ?></td>
        <td style="font-size:12px"><?= $b['metode_bayar'] ?></td>
        <td>
          <span class="badge badge-<?= strtolower($b['status']) ?>"><?= $b['status'] ?></span>
        </td>
        <td>
          <button class="btn-sm" onclick='openModal(<?= json_encode($b) ?>)'>✏ Ubah</button>
        </td>
      </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="modal-overlay" id="modal">
  <div class="modal">
    <h3>Perbarui Status Booking</h3>
    <input type="hidden" id="modal-id">
    <p id="modal-info" style="font-size:13px;color:#5C6880;margin-bottom:14px"></p>
    <label style="font-size:11px;font-weight:600;color:#5C6880;display:block;margin-bottom:4px">STATUS BARU</label>
    <select id="modal-status">
      <option value="Menunggu">Menunggu</option>
      <option value="Dikonfirmasi">Dikonfirmasi</option>
      <option value="Selesai">Selesai</option>
      <option value="Dibatalkan">Dibatalkan</option>
    </select>
    <label style="font-size:11px;font-weight:600;color:#5C6880;display:block;margin-bottom:4px">CATATAN ADMIN</label>
    <textarea id="modal-catatan" rows="3" placeholder="Catatan opsional..."></textarea>
    <div class="modal-btns">
      <button class="btn-cancel" onclick="closeModal()">Batal</button>
      <button class="btn-primary" onclick="updateStatus()">Simpan Perubahan</button>
    </div>
  </div>
</div>
<div class="toast" id="toast"></div>

<script>
function openModal(b) {
  document.getElementById('modal-id').value    = b.id;
  document.getElementById('modal-status').value = b.status;
  document.getElementById('modal-catatan').value = b.catatan_admin || '';
  document.getElementById('modal-info').textContent =
    `#${b.kode_booking} — ${b.nama_pasien} (Antrian ${b.no_antrian})`;
  document.getElementById('modal').classList.add('open');
}
function closeModal() { document.getElementById('modal').classList.remove('open'); }

async function updateStatus() {
  const data = new FormData();
  data.append('action',  'update_status');
  data.append('id',      document.getElementById('modal-id').value);
  data.append('status',  document.getElementById('modal-status').value);
  data.append('catatan', document.getElementById('modal-catatan').value);
  const res  = await fetch('', { method:'POST', body: data });
  const json = await res.json();
  if (json.success) { 
      showToast('Status berhasil diperbarui'); 
      closeModal(); 
      setTimeout(()=>location.reload(),1000); 
  } else {
      showToast('Gagal: ' + json.message, true);
  }
}

function showToast(msg, err=false) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.style.background = err ? '#D85A30' : '#1D9E75';
  t.style.display = 'block';
  setTimeout(()=>{ t.style.display='none'; }, 3000);
}
</script>
</body>
</html>