<?php
// Konfigurasi Dasar Aplikasi & Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_proyek_proposal');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP kosong

// Sesuaikan dengan nama folder di htdocs
define('BASE_URL', '/eretribusi');
define('APP_NAME', 'E-Retribusi Pasar Pangkalpinang');

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}