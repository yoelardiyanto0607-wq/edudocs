<?php
/**
 * EduDocs - Halaman Login
 * Username/email + password + verifikasi CAPTCHA (server-side).
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

$base = app_base();
$pengguna = pengguna_login($conn);
if ($pengguna) {
    redirect($base . "dashboard.php");
}

$errors = [];
$identitas = "";
$flash = flash_get();
$flashIkon = ["success" => "check-circle", "danger" => "alert-circle", "warning" => "alert-triangle", "info" => "info"];

$batasPercobaan = 5;
$durasiKunci = 60; // detik
$sekarang = time();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    wajib_csrf();

    $identitas = trim((string) ($_POST["identitas"] ?? ""));
    $password = (string) ($_POST["password"] ?? "");
    $kodeInput = trim((string) ($_POST["kode"] ?? ""));

    $kodeSession = (string) ($_SESSION["captcha"] ?? "");
    $waktuCaptcha = (int) ($_SESSION["captcha_time"] ?? 0);
    // Jawaban CAPTCHA hanya berlaku sekali pakai
    unset($_SESSION["captcha"], $_SESSION["captcha_time"]);

    $terkunci = !empty($_SESSION["login_lock"]) && (int) $_SESSION["login_lock"] > $sekarang;

    if ($terkunci) {
        $sisa = (int) $_SESSION["login_lock"] - $sekarang;
        $errors[] = "Terlalu banyak percobaan masuk yang gagal. Coba lagi dalam " . $sisa . " detik.";
    } elseif ($identitas === "" || $password === "") {
        $errors[] = "Username/email dan password wajib diisi.";
    } elseif ($kodeInput === "") {
        $errors[] = "Jawaban verifikasi (CAPTCHA) wajib diisi.";
    } elseif (!preg_match('/^\d{1,3}$/', $kodeInput)) {
        $errors[] = "Jawaban verifikasi (CAPTCHA) harus berupa angka.";
    } elseif ($kodeSession === "" || $waktuCaptcha === 0 || ($sekarang - $waktuCaptcha) > 300) {
        $errors[] = "Soal verifikasi sudah kedaluwarsa. Hitung kembali soal pada gambar terbaru.";
    } elseif (!hash_equals($kodeSession, (string) (int) $kodeInput)) {
        $errors[] = "Jawaban verifikasi (CAPTCHA) salah. Silakan hitung kembali soal pada gambar terbaru.";
    } else {
        $akun = db_one(
            $conn,
            "SELECT id, username, email, password, role, nama FROM users WHERE username = ? OR email = ? LIMIT 1",
            "ss",
            $identitas,
            $identitas
        );

        if ($akun && password_verify($password, $akun["password"])) {
            if (password_needs_rehash($akun["password"], PASSWORD_DEFAULT)) {
                db_exec($conn, "UPDATE users SET password = ? WHERE id = ?", "si", password_hash($password, PASSWORD_DEFAULT), (int) $akun["id"]);
            }
            unset($_SESSION["login_fail"], $_SESSION["login_lock"]);
            session_regenerate_id(true);
            $_SESSION["user_id"] = (int) $akun["id"];
            catat_aktivitas($conn, (int) $akun["id"], "login", "Masuk ke aplikasi");
            flash_set("success", "Selamat datang kembali, " . $akun["nama"] . "!");
            redirect($base . "dashboard.php");
        }

        $gagal = (int) ($_SESSION["login_fail"] ?? 0) + 1;
        $_SESSION["login_fail"] = $gagal;
        if ($gagal >= $batasPercobaan) {
            $_SESSION["login_lock"] = $sekarang + $durasiKunci;
            $_SESSION["login_fail"] = 0;
            $errors[] = "Terlalu banyak percobaan masuk yang gagal. Akun dikunci sementara selama " . $durasiKunci . " detik.";
        } else {
            $errors[] = "Username/email atau password salah. Sisa percobaan: " . ($batasPercobaan - $gagal) . ".";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - EduDocs</title>
    <link rel="icon" type="image/svg+xml" href="<?= e($base) ?>assets/images/favicon.svg">
    <link rel="preload" href="<?= e($base) ?>assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <aside class="auth-aside">
        <div><?= logo_edudocs($base . "index.php", "light") ?></div>
        <div class="auth-aside__body">
            <span class="auth-aside__tag"><?= ikon("graduation-cap", 14) ?> Document Management System</span>
            <h1>Kelola dokumen akademik Anda dalam satu tempat.</h1>
            <p>EduDocs membantu menyimpan, mencari, dan mengunduh dokumen perkuliahan dengan aman, cepat, dan terorganisir.</p>
            <div class="auth-features">
                <div class="auth-feature"><span class="auth-feature__icon"><?= ikon("shield", 17) ?></span><span>Hak akses berbasis peran Admin dan Pengguna</span></div>
                <div class="auth-feature"><span class="auth-feature__icon"><?= ikon("upload", 17) ?></span><span>Validasi file berlapis &amp; penyimpanan bernama acak</span></div>
                <div class="auth-feature"><span class="auth-feature__icon"><?= ikon("search", 17) ?></span><span>Pencarian cepat, filter kategori, dan riwayat aktivitas</span></div>
            </div>
        </div>
        <div class="auth-aside__foot">&copy; <?= date("Y") ?> EduDocs &middot; Sistem Manajemen Dokumen Akademik</div>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <div class="auth-mobile-brand"><?= logo_edudocs($base . "index.php", "dark") ?></div>

            <div class="auth-heading">
                <small>Masuk Akun</small>
                <h2>Selamat Datang Kembali</h2>
                <p>Masukkan username atau email beserta password Anda, lalu isi hasil verifikasi keamanan.</p>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert--<?= e($flash["tipe"]) ?>" role="status">
                    <?= ikon($flashIkon[$flash["tipe"]] ?? "info", 18) ?>
                    <span><?= e($flash["pesan"]) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="alert alert--danger" role="alert">
                    <?= ikon("alert-circle", 18) ?>
                    <span><?= e(implode(" ", $errors)) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e($base) ?>auth/login.php" class="auth-form" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="identitas">Username atau Email</label>
                    <div class="input-icon">
                        <?= ikon("user", 17) ?>
                        <input type="text" class="form-control" id="identitas" name="identitas" value="<?= e($identitas) ?>"
                               placeholder="contoh: namaanda atau email@kampus.ac.id" maxlength="100" autocomplete="username" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="password-wrap">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password Anda"
                               maxlength="200" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="#password" aria-label="Tampilkan password" aria-pressed="false">
                            <span class="when-hidden"><?= ikon("eye", 18) ?></span>
                            <span class="when-visible"><?= ikon("eye-off", 18) ?></span>
                        </button>
                    </div>
                </div>

                <div class="captcha-box">
                    <label class="form-label" for="kode">Verifikasi Keamanan (CAPTCHA)</label>
                    <div class="captcha-row">
                        <img class="captcha-img" id="captchaImg" src="<?= e($base) ?>auth/captcha.php?t=<?= (int) (microtime(true) * 1000) ?>" data-src="<?= e($base) ?>auth/captcha.php" alt="Soal matematika verifikasi keamanan" width="200" height="60">
                        <button type="button" class="captcha-refresh" data-captcha-refresh="#captchaImg">
                            <?= ikon("refresh", 15) ?> Ganti Soal
                        </button>
                    </div>
                    <input type="text" class="form-control" id="kode" name="kode" placeholder="Ketik hasil perhitungan"
                           maxlength="3" inputmode="numeric" pattern="[0-9]*" autocomplete="off" spellcheck="false" required>
                    <span class="form-hint">Hitung hasil operasi matematika pada gambar, lalu ketik angkanya. Soal berlaku 5 menit dan diperbarui setiap kali login dicoba.</span>
                </div>

                <button type="submit" class="btn btn--lg btn--block"><?= ikon("log-out", 17) ?> Masuk ke Dashboard</button>
            </form>

            <p class="auth-footer">Belum punya akun? <a href="<?= e($base) ?>auth/register.php">Daftar sekarang</a></p>

            <div class="auth-security">
                <?= ikon("lock", 14) ?>
                <span>Password dienkripsi dengan hashing &middot; Sesi terlindungi</span>
            </div>
        </div>
    </main>
</div>
<script src="<?= e($base) ?>assets/js/script.js"></script>
</body>
</html>
