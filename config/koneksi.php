<?php
/**
 * EduDocs - Koneksi Database
 * Menggunakan database lama `edudocs` (MySQL/MariaDB pada XAMPP).
 */
require_once __DIR__ . '/fungsi.php';

$host = "localhost";
$username = "root";
$password = "";
$database = "edudocs";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($host, $username, $password, $database);
    mysqli_set_charset($conn, "utf8mb4");
    mulai_session();
} catch (mysqli_sql_exception $e) {
    error_log("[EduDocs] Koneksi database gagal: " . $e->getMessage());
    http_response_code(500);
    header("Content-Type: text/html; charset=UTF-8");
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Koneksi Gagal - EduDocs</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#F5F7FC;color:#25324B;font-family:Inter,Arial,sans-serif;padding:20px}div{max-width:440px;background:#fff;border:1px solid #E7ECF4;border-radius:16px;padding:32px;text-align:center;box-shadow:0 12px 40px rgba(20,33,61,.08)}h1{font-size:20px;color:#14213D;margin:0 0 10px}p{font-size:14px;line-height:1.7;margin:0;color:#77839A}</style></head><body><div><h1>Koneksi Database Gagal</h1><p>Pastikan MySQL/MariaDB pada XAMPP sudah berjalan dan database <strong>edudocs</strong> tersedia, lalu muat ulang halaman ini.</p></div></body></html>';
    exit;
}
