<?php
/**
 * EduDocs - Pratinjau Dokumen (inline) untuk PDF dan gambar.
 * Hanya untuk pengguna yang berhak (pemilik dokumen atau admin).
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

$user = wajib_login($conn);
$id = isset($_GET["id"]) && ctype_digit((string) $_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    tampilkan_galat(404, "Dokumen Tidak Ditemukan", "Dokumen yang Anda cari tidak tersedia atau sudah dihapus.", $user);
}

$dokumen = ambil_dokumen_akses($conn, $id, $user);
$ext = ekstensi($dokumen["nama_file"]);
if (!bisa_dipratinjau($ext)) {
    tampilkan_galat(400, "Pratinjau Tidak Tersedia", "Tipe file ini tidak dapat ditampilkan langsung di browser. Silakan unduh dokumen untuk membukanya.", $user);
}

$path = path_file_dokumen($dokumen["nama_file"]);
if (!$path) {
    tampilkan_galat(404, "File Tidak Ditemukan", "Berkas fisik dokumen tidak ditemukan di server. Silakan hubungi administrator.", $user);
}

$mime = [
    "pdf"  => "application/pdf",
    "jpg"  => "image/jpeg",
    "jpeg" => "image/jpeg",
    "png"  => "image/png",
][$ext];

while (ob_get_level() > 0) {
    ob_end_clean();
}

header("Content-Type: " . $mime);
header(header_disposisi("inline", (string) $dokumen["nama_asli"]));
header("Content-Length: " . filesize($path));
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, max-age=0, must-revalidate");
readfile($path);
exit;
