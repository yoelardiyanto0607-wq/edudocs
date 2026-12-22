<?php
/**
 * EduDocs - Profil Saya
 * Mengubah data diri (nama, email) dan password sendiri.
 */
require_once __DIR__ . "/config/koneksi.php";

$user = wajib_login($conn);
$base = app_base();
$uid = (int) $user["id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    wajib_csrf();
    $aksi = (string) ($_POST["aksi"] ?? "");

    if ($aksi === "data") {
        $nama = trim((string) ($_POST["nama"] ?? ""));
        $email = strtolower(trim((string) ($_POST["email"] ?? "")));
        $errors = [];

        if ($nama === "" || mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $errors[] = "Nama lengkap wajib diisi (2–100 karakter).";
        } elseif (!preg_match('/^[\p{L}\p{N}\s.\'-]+$/u', $nama)) {
            $errors[] = "Nama hanya boleh berisi huruf, angka, spasi, titik, apostrof, atau tanda hubung.";
        }
        if ($email !== "" && (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $errors[] = "Format email tidak valid (maksimal 100 karakter).";
        }
        if (!$errors && $email !== "") {
            $dipakai = db_one($conn, "SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1", "si", $email, $uid);
            if ($dipakai) {
                $errors[] = "Email tersebut sudah digunakan oleh akun lain.";
            }
        }

        if ($errors) {
            flash_set("danger", implode(" ", $errors));
            redirect($base . "profil.php");
        }

        try {
            db_exec($conn, "UPDATE users SET nama = ?, email = ? WHERE id = ?", "ssi", $nama, $email !== "" ? $email : null, $uid);
            catat_aktivitas($conn, $uid, "profil", "Memperbarui data profil");
            flash_set("success", "Data profil berhasil diperbarui.");
        } catch (Throwable $e) {
            error_log("[EduDocs] Gagal memperbarui profil: " . $e->getMessage());
            flash_set("danger", "Data profil gagal diperbarui. Silakan coba lagi.");
        }
        redirect($base . "profil.php");
    }

    if ($aksi === "sandi") {
        $sandiLama = (string) ($_POST["sandi_lama"] ?? "");
        $sandiBaru = (string) ($_POST["sandi_baru"] ?? "");
        $sandiKonfirmasi = (string) ($_POST["sandi_konfirmasi"] ?? "");
        $errors = [];

        $akun = db_one($conn, "SELECT password FROM users WHERE id = ?", "i", $uid);
        if (!$akun || !password_verify($sandiLama, $akun["password"])) {
            $errors[] = "Password saat ini tidak sesuai.";
        }
        if (strlen($sandiBaru) < 8) {
            $errors[] = "Password baru minimal 8 karakter.";
        } elseif (strlen($sandiBaru) > 200) {
            $errors[] = "Password baru maksimal 200 karakter.";
        }
        if ($sandiBaru !== $sandiKonfirmasi) {
            $errors[] = "Konfirmasi password baru tidak sama.";
        }
        if (!$errors && $akun && password_verify($sandiBaru, $akun["password"])) {
            $errors[] = "Password baru tidak boleh sama dengan password saat ini.";
        }

        if ($errors) {
            flash_set("danger", implode(" ", $errors));
            redirect($base . "profil.php");
        }

        try {
            db_exec($conn, "UPDATE users SET password = ? WHERE id = ?", "si", password_hash($sandiBaru, PASSWORD_DEFAULT), $uid);
            catat_aktivitas($conn, $uid, "profil", "Mengubah password akun");
            flash_set("success", "Password berhasil diubah. Gunakan password baru pada login berikutnya.");
        } catch (Throwable $e) {
            error_log("[EduDocs] Gagal mengubah password: " . $e->getMessage());
            flash_set("danger", "Password gagal diubah. Silakan coba lagi.");
        }
        redirect($base . "profil.php");
    }

    flash_set("danger", "Aksi tidak dikenal.");
    redirect($base . "profil.php");
}

$ringkasan = db_one(
    $conn,
    "SELECT COUNT(*) AS jumlah_dokumen, COALESCE(SUM(ukuran), 0) AS total_ukuran FROM files WHERE user_id = ?",
    "i",
    $uid
);
$jumlahDokumen = (int) ($ringkasan["jumlah_dokumen"] ?? 0);
$totalUkuran = (int) ($ringkasan["total_ukuran"] ?? 0);
$jumlahAktivitas = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM activity_logs WHERE user_id = ?", "i", $uid)["n"] ?? 0);
$labelPeran = is_admin($user) ? "Administrator" : "Pengguna";

$halaman_aktif = "profil";
$eyebrow = "Akun";
$judul = "Profil Saya";
$judul_halaman = "Profil Saya - EduDocs";

include __DIR__ . "/templates/header.php";
?>

<div class="page-head">
    <div>
        <h1>Profil Saya</h1>
        <p>Kelola informasi akun dan keamanan password Anda. Perubahan data diri berlaku untuk seluruh halaman aplikasi.</p>
    </div>
</div>

<div class="dash-grid">
    <div class="dash-col">
        <div class="card">
            <div class="profile-head">
                <span class="avatar"><?= e(inisial($user["nama"])) ?></span>
                <div style="min-width:0">
                    <h2 style="overflow-wrap:anywhere"><?= e($user["nama"]) ?></h2>
                    <p>@<?= e($user["username"]) ?> &middot; Bergabung sejak <?= e(format_tanggal($user["created_at"])) ?></p>
                </div>
            </div>

            <dl class="meta-list">
                <div class="meta-row"><dt>Nama Lengkap</dt><dd><?= e($user["nama"]) ?></dd></div>
                <div class="meta-row"><dt>Username</dt><dd>@<?= e($user["username"]) ?></dd></div>
                <div class="meta-row"><dt>Email</dt><dd><?= $user["email"] ? e($user["email"]) : '<span class="text-muted">Belum diisi</span>' ?></dd></div>
                <div class="meta-row"><dt>Peran</dt><dd><span class="badge"><?= ikon(is_admin($user) ? "shield" : "user", 12) ?> <?= e($labelPeran) ?></span></dd></div>
                <div class="meta-row"><dt>Dokumen Saya</dt><dd><?= number_format($jumlahDokumen, 0, ",", ".") ?> dokumen</dd></div>
                <div class="meta-row"><dt>Penyimpanan Terpakai</dt><dd><?= e(format_ukuran($totalUkuran)) ?></dd></div>
                <div class="meta-row"><dt>Total Aktivitas</dt><dd><?= number_format($jumlahAktivitas, 0, ",", ".") ?> tercatat</dd></div>
            </dl>

            <div class="info-box mt-16">
                <?= ikon("info", 18) ?>
                <div>
                    <strong>Username tidak dapat diubah sendiri</strong>
                    Username <em>@<?= e($user["username"]) ?></em> digunakan sebagai identitas akun. Hubungi administrator bila perlu perubahan username atau peran.
                </div>
            </div>
        </div>
    </div>

    <div class="dash-col">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2><?= ikon("user", 18) ?> Data Diri</h2>
                    <p>Perbarui nama lengkap dan email akun Anda.</p>
                </div>
            </div>

            <form method="post" action="<?= e($base) ?>profil.php" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="data">

                <div class="form-group mb-16">
                    <label class="form-label" for="pf_nama">Nama Lengkap <span class="wajib">*</span></label>
                    <input type="text" class="form-control" id="pf_nama" name="nama" value="<?= e($user["nama"]) ?>" maxlength="100" required>
                </div>

                <div class="form-group mb-20">
                    <label class="form-label" for="pf_email">Email <span class="text-muted">(opsional)</span></label>
                    <input type="email" class="form-control" id="pf_email" name="email" value="<?= e($user["email"] ?? "") ?>" placeholder="nama@email.com" maxlength="100">
                    <span class="form-hint">Email dapat digunakan sebagai alternatif username saat login.</span>
                </div>

                <button type="submit" class="btn btn--lg"><?= ikon("save", 16) ?> Simpan Data Diri</button>
            </form>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2><?= ikon("key", 18) ?> Ubah Password</h2>
                    <p>Gunakan password yang kuat dan belum pernah dipakai sebelumnya.</p>
                </div>
            </div>

            <form method="post" action="<?= e($base) ?>profil.php" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="sandi">

                <div class="form-group mb-16">
                    <label class="form-label" for="sandi_lama">Password Saat Ini <span class="wajib">*</span></label>
                    <div class="password-wrap">
                        <input type="password" class="form-control" id="sandi_lama" name="sandi_lama" placeholder="Masukkan password saat ini" maxlength="200" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="#sandi_lama" aria-label="Tampilkan password" aria-pressed="false">
                            <span class="when-hidden"><?= ikon("eye", 18) ?></span>
                            <span class="when-visible"><?= ikon("eye-off", 18) ?></span>
                        </button>
                    </div>
                </div>

                <div class="form-grid mb-20" style="gap:14px">
                    <div class="form-group">
                        <label class="form-label" for="sandi_baru">Password Baru <span class="wajib">*</span></label>
                        <div class="password-wrap">
                            <input type="password" class="form-control" id="sandi_baru" name="sandi_baru" placeholder="Minimal 8 karakter" maxlength="200" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" data-password-toggle="#sandi_baru" aria-label="Tampilkan password" aria-pressed="false">
                                <span class="when-hidden"><?= ikon("eye", 18) ?></span>
                                <span class="when-visible"><?= ikon("eye-off", 18) ?></span>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="sandi_konfirmasi">Konfirmasi Password Baru <span class="wajib">*</span></label>
                        <div class="password-wrap">
                            <input type="password" class="form-control" id="sandi_konfirmasi" name="sandi_konfirmasi" placeholder="Ulangi password baru" maxlength="200" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" data-password-toggle="#sandi_konfirmasi" aria-label="Tampilkan password" aria-pressed="false">
                                <span class="when-hidden"><?= ikon("eye", 18) ?></span>
                                <span class="when-visible"><?= ikon("eye-off", 18) ?></span>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn--lg"><?= ikon("lock", 16) ?> Ubah Password</button>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . "/templates/footer.php"; ?>
