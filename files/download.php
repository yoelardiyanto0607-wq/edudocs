<?php
/**
 * EduDocs - Unduh Dokumen
 * Menyajikan file sebagai lampiran (attachment) melalui PHP setelah
 * memeriksa sesi, hak akses, dan keberadaan file fisik.
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

$user = wajib_login($conn);
$id = isset($_GET["id"]) && ctype_digit((string) $_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    tampilkan_galat(404, "Dokumen Tidak Ditemukan", "Dokumen yang Anda cari tidak tersedia atau sudah dihapus.", $user);
}

$dokumen = ambil_dokumen_akses($conn, $id, $user);
$path = path_file_dokumen($dokumen["nama_file"]);
if (!$path) {
    tampilkan_galat(404, "File Tidak Ditemukan", "Berkas fisik dokumen tidak ditemukan di server. Silakan hubungi administrator.", $user);
}

$ext = ekstensi($dokumen["nama_file"]);
$namaUnduh = trim((string) $dokumen["nama_asli"]) !== "" ? $dokumen["nama_asli"] : $dokumen["nama_dokumen"] . "." . $ext;

catat_aktivitas($conn, (int) $user["id"], "download", 'Mengunduh dokumen "' . $dokumen["nama_dokumen"] . '"');

while (ob_get_level() > 0) {
    ob_end_clean();
}

header("Content-Type: application/octet-stream");
header(header_disposisi("attachment", $namaUnduh));
header("Content-Length: " . filesize($path));
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, no-store, no-cache, must-revalidate");
header("Pragma: no-cache");
readfile($path);
exit;
