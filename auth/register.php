<?php
/**
 * EduDocs - Halaman Registrasi Pengguna Baru
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

$base = app_base();
$pengguna = pengguna_login($conn);
if ($pengguna) {
    redirect($base . "dashboard.php");
}

$errors = [];
$nama = "";
$username = "";
$email = "";
$flash = flash_get();
$flashIkon = ["success" => "check-circle", "danger" => "alert-circle", "warning" => "alert-triangle", "info" => "info"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    wajib_csrf();

    $nama = trim((string) ($_POST["nama"] ?? ""));
    $username = trim((string) ($_POST["username"] ?? ""));
    $email = strtolower(trim((string) ($_POST["email"] ?? "")));
    $password = (string) ($_POST["password"] ?? "");
    $konfirmasi = (string) ($_POST["konfirmasi"] ?? "");

    if ($nama === "" || mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
        $errors[] = "Nama lengkap wajib diisi (2–100 karakter).";
    } elseif (!preg_match('/^[\p{L}\p{N}\s.\'-]+$/u', $nama)) {
        $errors[] = "Nama hanya boleh berisi huruf, angka, spasi, titik, apostrof, atau tanda hubung.";
    }

    if ($username === "" || !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $errors[] = "Username wajib 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.";
    }

    if ($email !== "" && (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $errors[] = "Format email tidak valid (maksimal 100 karakter).";
    }

    if (strlen($password) < 8) {
        $errors[] = "Password minimal 8 karakter.";
    } elseif (strlen($password) > 200) {
        $errors[] = "Password maksimal 200 karakter.";
    }

    if ($password !== $konfirmasi) {
        $errors[] = "Konfirmasi password tidak sama dengan password.";
    }

    if (!$errors) {
        $duplikat = db_one($conn, "SELECT id FROM users WHERE username = ? LIMIT 1", "s", $username);
        if ($duplikat) {
            $errors[] = "Username sudah digunakan. Silakan pilih username lain.";
        }
        if ($email !== "") {
            $emailDipakai = db_one($conn, "SELECT id FROM users WHERE email = ? LIMIT 1", "s", $email);
            if ($emailDipakai) {
                $errors[] = "Email sudah terdaftar. Gunakan email lain atau masuk dengan email tersebut.";
            }
        }
    }

    if (!$errors) {
        // Pengguna pertama yang mendaftar menjadi admin bila belum ada admin sama sekali
        $adaAdmin = hitung_admin($conn);
        $role = $adaAdmin === 0 ? "admin" : "user";
        try {
            db_exec(
                $conn,
                "INSERT INTO users (username, email, password, role, nama) VALUES (?, ?, ?, ?, ?)",
                "sssss",
                $username,
                $email !== "" ? $email : null,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
                $nama
            );
            $baruId = (int) mysqli_insert_id($conn);
            catat_aktivitas($conn, $baruId, "registrasi", "Mendaftar sebagai pengguna baru (" . $role . ")");
            flash_set("success", "Registrasi berhasil! Silakan masuk menggunakan akun yang baru Anda buat.");
            redirect($base . "auth/login.php");
        } catch (mysqli_sql_exception $e) {
            error_log("[EduDocs] Registrasi gagal: " . $e->getMessage());
            $errors[] = "Registrasi gagal disimpan. Pastikan username/email belum digunakan, lalu coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - EduDocs</title>
    <link rel="icon" type="image/svg+xml" href="<?= e($base) ?>assets/images/favicon.svg">
    <link rel="preload" href="<?= e($base) ?>assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <aside class="auth-aside">
        <div><?= logo_edudocs($base . "index.php", "light") ?></div>
        <div class="auth-aside__body">
            <span class="auth-aside__tag"><?= ikon("sparkle", 14) ?> Mulai Dalam Hitungan Detik</span>
            <h1>Buat akun dan mulai kelola dokumen Anda.</h1>
            <p>Setiap pengguna memiliki ruang penyimpanan dokumen pribadi. Admin dapat mengelola kategori, pengguna, dan seluruh dokumen.</p>
            <div class="auth-features">
                <div class="auth-feature"><span class="auth-feature__icon"><?= ikon("folder", 17) ?></span><span>Simpan dokumen tugas, materi, dan laporan</span></div>
                <div class="auth-feature"><span class="auth-feature__icon"><?= ikon("eye", 17) ?></span><span>Pratinjau PDF dan gambar langsung di aplikasi</span></div>
                <div class="auth-feature"><span class="auth-feature__icon"><?= ikon("hard-drive", 17) ?></span><span>Statistik penyimpanan dan riwayat aktivitas</span></div>
            </div>
        </div>
        <div class="auth-aside__foot">&copy; <?= date("Y") ?> EduDocs &middot; Sistem Manajemen Dokumen Akademik</div>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <div class="auth-mobile-brand"><?= logo_edudocs($base . "index.php", "dark") ?></div>

            <div class="auth-heading">
                <small>Registrasi</small>
                <h2>Buat Akun Baru</h2>
                <p>Isi data berikut untuk mendaftar. Kolom bertanda <span class="text-danger">*</span> wajib diisi.</p>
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

            <form method="post" action="<?= e($base) ?>auth/register.php" class="auth-form" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="nama">Nama Lengkap <span class="wajib">*</span></label>
                    <div class="input-icon">
                        <?= ikon("user", 17) ?>
                        <input type="text" class="form-control" id="nama" name="nama" value="<?= e($nama) ?>" placeholder="Contoh: Budi Santoso"
                               maxlength="100" autocomplete="name" required autofocus>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="username">Username <span class="wajib">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" placeholder="3–50 karakter"
                               maxlength="50" autocomplete="username" pattern="[A-Za-z0-9._\-]{3,50}" required>
                        <span class="form-hint">Huruf, angka, titik, garis bawah, tanda hubung.</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="email">Email <span class="text-muted">(opsional)</span></label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@email.com"
                               maxlength="100" autocomplete="email">
                        <span class="form-hint">Dapat digunakan untuk login.</span>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="password">Password <span class="wajib">*</span></label>
                        <div class="password-wrap">
                            <input type="password" class="form-control" id="password" name="password" placeholder="Minimal 8 karakter"
                                   minlength="8" maxlength="200" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" data-password-toggle="#password" aria-label="Tampilkan password" aria-pressed="false">
                                <span class="when-hidden"><?= ikon("eye", 18) ?></span>
                                <span class="when-visible"><?= ikon("eye-off", 18) ?></span>
                            </button>
                        </div>
                        <span class="form-hint">Minimal 8 karakter.</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="konfirmasi">Konfirmasi Password <span class="wajib">*</span></label>
                        <div class="password-wrap">
                            <input type="password" class="form-control" id="konfirmasi" name="konfirmasi" placeholder="Ulangi password"
                                   minlength="8" maxlength="200" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" data-password-toggle="#konfirmasi" aria-label="Tampilkan password" aria-pressed="false">
                                <span class="when-hidden"><?= ikon("eye", 18) ?></span>
                                <span class="when-visible"><?= ikon("eye-off", 18) ?></span>
                            </button>
                        </div>
                        <span class="form-hint">Harus sama dengan password.</span>
                    </div>
                </div>

                <button type="submit" class="btn btn--lg btn--block"><?= ikon("user-plus", 17) ?> Daftar Sekarang</button>
            </form>

            <p class="auth-footer">Sudah punya akun? <a href="<?= e($base) ?>auth/login.php">Masuk di sini</a></p>

            <div class="auth-security">
                <?= ikon("shield", 14) ?>
                <span>Data Anda disimpan aman &middot; Password tidak pernah disimpan dalam bentuk asli</span>
            </div>
        </div>
    </main>
</div>
<script src="<?= e($base) ?>assets/js/script.js"></script>
</body>
</html>
