# 🏥 Sistem Booking Janji Dokter — RS Medika Prima
## Sistem lengkap booking antrian poliklinik berbasis PHP + MySQL

---

## 📁 Struktur File

```
hospital-booking/
├── config/
│   └── database.php          # Konfigurasi koneksi MySQL
├── includes/
│   └── helpers.php           # Fungsi validasi, sanitasi, CSRF, dll
├── api/
│   ├── get_dokter.php        # GET  — Daftar dokter by departemen
│   ├── get_jadwal.php        # GET  — Jadwal & kuota dokter by tanggal
│   ├── buat_booking.php      # POST — Buat booking baru (endpoint utama)
│   ├── cek_booking.php       # GET  — Cek status booking
│   └── batalkan_booking.php  # POST — Batalkan booking
├── admin/
│   └── kelola_booking.php    # Panel admin harian
├── booking.php               # Halaman form booking (frontend)
└── schema.sql                # Skema database + data awal
```

---

## 🚀 Cara Instalasi

### 1. Persiapkan Server
- PHP >= 7.4
- MySQL >= 5.7 atau MariaDB >= 10.4
- Web server: Apache/Nginx (atau `php -S localhost:8000` untuk dev)
- Extension PHP: `mysqli`, `session`

### 2. Buat Database
```bash
mysql -u root -p < schema.sql
```

### 3. Konfigurasi Database
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'rs_medika_prima');
```

### 4. Jalankan
```bash
# Development
cd hospital-booking
php -S localhost:8000

# Buka browser:
# Form Booking : http://localhost:8000/booking.php
# Panel Admin  : http://localhost:8000/admin/kelola_booking.php
```

---

## 🔗 Endpoint API

| Method | URL | Deskripsi |
|--------|-----|-----------|
| GET  | `/api/get_dokter.php?departemen_id=1` | Daftar dokter per departemen |
| GET  | `/api/get_jadwal.php?dokter_id=1&tanggal=2026-05-01` | Jadwal & kuota |
| POST | `/api/buat_booking.php` | Buat booking baru |
| GET  | `/api/cek_booking.php?kode=BK-xxx&telepon=08xx` | Cek status |
| POST | `/api/batalkan_booking.php` | Batalkan booking |

### Contoh Request `buat_booking.php` (JSON):
```json
{
  "csrf_token":       "...",
  "nama":             "Budi Santoso",
  "telepon":          "081234567890",
  "email":            "budi@email.com",
  "dokter_id":        1,
  "jadwal_id":        2,
  "tanggal":          "2026-05-05",
  "jenis_kunjungan":  "Baru",
  "keluhan":          "Nyeri dada dan sesak nafas sejak 3 hari lalu",
  "metode_bayar":     "BPJS"
}
```

### Contoh Response Sukses:
```json
{
  "success": true,
  "message": "Booking berhasil dibuat!",
  "data": {
    "booking": {
      "kode_booking": "BK-20260505-001",
      "no_antrian":   1,
      "tanggal":      "2026-05-05",
      "jam":          "08:00 – 12:00",
      "dokter":       "Ahmad Fauzi, Sp.JP",
      "departemen":   "Kardiologi",
      "no_rm":        "RM-000001",
      "status":       "Menunggu"
    }
  }
}
```

---

## 🔒 Fitur Keamanan

| Fitur | Implementasi |
|-------|-------------|
| SQL Injection | Prepared Statements (MySQLi) |
| XSS | `htmlspecialchars()` + `strip_tags()` |
| CSRF | Token sesi per-request |
| Duplikat booking | Cek telepon + dokter + tanggal |
| Race condition kuota | `FOR UPDATE` lock pada query jadwal |
| Validasi input | Sisi server (PHP) + sisi klien (JS) |
| Password admin | `password_hash()` / `password_verify()` |

---

## 📋 Logika Bisnis

1. **Kuota otomatis** — setiap jadwal memiliki batas kuota pasien per sesi
2. **Nomor antrian** — dihitung otomatis berdasarkan booking aktif pada dokter+tanggal
3. **Nomor Rekam Medis** — digenerate otomatis untuk pasien baru (`RM-000001`)
4. **Kode Booking** — format `BK-YYYYMMDD-XXX` unik per hari
5. **Pembatalan** — hanya bisa H-1 atau lebih, tidak bisa pada hari-H
6. **Pasien returning** — dikenali dari nomor telepon, data diperbarui otomatis

---

## 🛠 Screenshoot web

- [ ] ![alt text](ss/landing-page.png)
- [ ] ![alt text](ss/landing-page-service.png)
- [ ] ![alt text](ss/form-booking.png)
- [ ] ![alt text](ss/cetak-booking-berhasil.png)
- [ ] ![alt text](ss/admin-login.png)
- [ ] ![alt text](ss/admin-panel-crud.png)
