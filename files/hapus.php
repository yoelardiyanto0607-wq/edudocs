<?php
/**
 * EduDocs - Proses Hapus Dokumen
 * Hanya menerima POST + CSRF. File fisik dihapus terlebih dahulu;
 * metadata di database baru dihapus jika penghapusan file fisik berhasil.
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

$user = wajib_login($conn);
$base = app_base();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    flash_set("warning", "Penghapusan dokumen harus dikonfirmasi melalui halaman konfirmasi.");
    redirect($base . "files/index.php");
}
wajib_csrf();

$id = isset($_POST["id"]) && ctype_digit((string) $_POST["id"]) ? (int) $_POST["id"] : 0;
if ($id <= 0) {
    flash_set("danger", "ID dokumen tidak valid.");
    redirect($base . "files/index.php");
}

$dokumen = ambil_dokumen_akses($conn, $id, $user);
$nama = $dokumen["nama_dokumen"];
$namaFile = $dokumen["nama_file"];

// 1) Hapus file fisik terlebih dahulu. Jika gagal, metadata tidak boleh dihapus.
$path = path_file_dokumen($namaFile);
$fisikAda = $path !== null;
if ($fisikAda && !@unlink($path)) {
    error_log("[EduDocs] Gagal menghapus file fisik: " . $path);
    flash_set("danger", 'Dokumen "' . $nama . '" gagal dihapus karena file fisik tidak dapat dihapus dari folder uploads. Metadata dokumen tidak diubah.');
    redirect($base . "files/detail.php?id=" . $id);
}

// 2) Metadata dihapus hanya setelah file fisik berhasil dihapus (atau memang sudah tidak ada)
try {
    db_exec($conn, "DELETE FROM files WHERE id = ?", "i", $id);
    catat_aktivitas($conn, (int) $user["id"], "hapus", 'Menghapus dokumen "' . $nama . '"');

    if ($fisikAda) {
        flash_set("success", 'Dokumen "' . $nama . '" beserta file fisiknya berhasil dihapus.');
    } else {
        flash_set("warning", 'Metadata dokumen "' . $nama . '" berhasil dihapus, tetapi file fisiknya sudah tidak ditemukan di server.');
    }
} catch (Throwable $e) {
    error_log("[EduDocs] Gagal menghapus metadata dokumen: " . $e->getMessage());
    flash_set("danger", 'File fisik dokumen "' . $nama . '" telah dihapus, tetapi metadata gagal dihapus dari database. Silakan hubungi administrator.');
}

redirect($base . "files/index.php");
