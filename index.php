<?php
/**
 * EduDocs - Halaman awal.
 * Mengarahkan pengguna sesuai status sesi (dashboard atau halaman login).
 */
require_once __DIR__ . "/config/koneksi.php";

$pengguna = pengguna_login($conn);
if ($pengguna) {
    redirect(app_base() . "dashboard.php");
}
redirect(app_base() . "auth/login.php");
