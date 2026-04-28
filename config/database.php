<?php
// config/database.php
// Konfigurasi koneksi database MySQL

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'rs_medika_prima');
define('DB_CHARSET', 'utf8mb4');

function getConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset(DB_CHARSET);
        if ($conn->connect_error) {
            die(json_encode([
                'success' => false,
                'message' => 'Koneksi database gagal: ' . $conn->connect_error
            ]));
        }
    }
    return $conn;
}
