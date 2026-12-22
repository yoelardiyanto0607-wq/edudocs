<?php
/**
 * EduDocs - Logout
 * Hanya menerima POST dengan token CSRF yang valid, lalu menghancurkan sesi.
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !csrf_valid($_POST["csrf_token"] ?? null)) {
    redirect(app_base() . "dashboard.php");
}

$uid = isset($_SESSION["user_id"]) ? (int) $_SESSION["user_id"] : null;
if ($uid) {
    catat_aktivitas($conn, $uid, "logout", "Keluar dari aplikasi");
}

// Kosongkan data sesi, kedaluwarsakan cookie sesi, lalu hancurkan sesi di server
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), "", [
        "expires"  => time() - 42000,
        "path"     => $params["path"],
        "domain"   => $params["domain"],
        "secure"   => $params["secure"],
        "httponly" => $params["httponly"],
        "samesite" => $params["samesite"] ?? "Lax",
    ]);
}
unset($_COOKIE[session_name()]);
session_destroy();

// Sesi baru (ID baru dari strict mode) hanya untuk membawa pesan notifikasi ke halaman login
mulai_session();
flash_set("info", "Anda telah keluar dari EduDocs. Sampai jumpa kembali!");
redirect(app_base() . "auth/login.php");
