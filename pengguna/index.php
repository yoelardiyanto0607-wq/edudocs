<?php
/**
 * EduDocs - Manajemen Pengguna (khusus Admin)
 * Tambah, ubah, hapus pengguna dengan perlindungan akun admin & data dokumen.
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

$user = wajib_admin($conn);
$base = app_base();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    wajib_csrf();
    $aksi = (string) ($_POST["aksi"] ?? "");
    $id = isset($_POST["id"]) && ctype_digit((string) $_POST["id"]) ? (int) $_POST["id"] : 0;

    if ($aksi === "tambah" || $aksi === "ubah") {
        $nama = trim((string) ($_POST["nama"] ?? ""));
        $username = trim((string) ($_POST["username"] ?? ""));
        $email = strtolower(trim((string) ($_POST["email"] ?? "")));
        $role = (string) ($_POST["role"] ?? "user");
        $password = (string) ($_POST["password"] ?? "");

        $errors = [];
        $lama = null;

        if ($nama === "" || mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $errors[] = "Nama lengkap wajib diisi (2–100 karakter).";
        } elseif (!preg_match('/^[\p{L}\p{N}\s.\'-]+$/u', $nama)) {
            $errors[] = "Nama hanya boleh berisi huruf, angka, spasi, titik, apostrof, atau tanda hubung.";
        }

        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $errors[] = "Username wajib 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.";
        }

        if ($email !== "" && (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $errors[] = "Format email tidak valid (maksimal 100 karakter).";
        }

        if (!in_array($role, ["admin", "user"], true)) {
            $errors[] = "Peran pengguna tidak valid.";
        }

        if ($aksi === "tambah") {
            if (strlen($password) < 8) {
                $errors[] = "Password wajib diisi minimal 8 karakter.";
            } elseif (strlen($password) > 200) {
                $errors[] = "Password maksimal 200 karakter.";
            }
        } elseif ($password !== "" && (strlen($password) < 8 || strlen($password) > 200)) {
            $errors[] = "Password baru minimal 8 karakter (maksimal 200 karakter), atau kosongkan jika tidak diubah.";
        }

        if ($aksi === "ubah") {
            if ($id <= 0) {
                $errors[] = "Data pengguna tidak valid.";
            } else {
                $lama = db_one($conn, "SELECT id, nama, username, email, role FROM users WHERE id = ?", "i", $id);
                if (!$lama) {
                    $errors[] = "Pengguna yang ingin diubah tidak ditemukan.";
                } else {
                    if ($id === (int) $user["id"] && $role !== $lama["role"]) {
                        $errors[] = "Anda tidak dapat mengubah peran akun Anda sendiri.";
                    }
                    if ($lama["role"] === "admin" && $role !== "admin" && hitung_admin($conn, $id) === 0) {
                        $errors[] = "Tidak dapat menurunkan peran administrator terakhir.";
                    }
                }
            }
        }

        if (!$errors) {
            $duplikat = $aksi === "ubah"
                ? db_one($conn, "SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1", "si", $username, $id)
                : db_one($conn, "SELECT id FROM users WHERE username = ? LIMIT 1", "s", $username);
            if ($duplikat) {
                $errors[] = 'Username "' . $username . '" sudah digunakan pengguna lain.';
            }
            if ($email !== "") {
                $emailDipakai = $aksi === "ubah"
                    ? db_one($conn, "SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1", "si", $email, $id)
                    : db_one($conn, "SELECT id FROM users WHERE email = ? LIMIT 1", "s", $email);
                if ($emailDipakai) {
                    $errors[] = 'Email "' . $email . '" sudah terdaftar pada pengguna lain.';
                }
            }
        }

        if ($errors) {
            flash_set("danger", implode(" ", $errors));
            redirect($base . "pengguna/index.php");
        }

        try {
            if ($aksi === "tambah") {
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
                catat_aktivitas($conn, (int) $user["id"], "pengguna", 'Menambahkan pengguna "' . $nama . '" (@' . $username . ') sebagai ' . $role);
                flash_set("success", 'Pengguna "' . $nama . '" berhasil ditambahkan.');
            } else {
                if ($password !== "") {
                    db_exec(
                        $conn,
                        "UPDATE users SET nama = ?, username = ?, email = ?, role = ?, password = ? WHERE id = ?",
                        "sssssi",
                        $nama,
                        $username,
                        $email !== "" ? $email : null,
                        $role,
                        password_hash($password, PASSWORD_DEFAULT),
                        $id
                    );
                } else {
                    db_exec(
                        $conn,
                        "UPDATE users SET nama = ?, username = ?, email = ?, role = ? WHERE id = ?",
                        "ssssi",
                        $nama,
                        $username,
                        $email !== "" ? $email : null,
                        $role,
                        $id
                    );
                }
                catat_aktivitas($conn, (int) $user["id"], "pengguna", 'Memperbarui data pengguna "' . $nama . '" (@' . $username . ')');
                flash_set("success", 'Data pengguna "' . $nama . '" berhasil diperbarui.');
            }
        } catch (Throwable $e) {
            error_log("[EduDocs] Gagal menyimpan pengguna: " . $e->getMessage());
            flash_set("danger", "Data pengguna gagal disimpan. Pastikan username/email belum digunakan.");
        }
        redirect($base . "pengguna/index.php");
    }

    if ($aksi === "hapus") {
        if ($id <= 0) {
            flash_set("danger", "Data pengguna tidak valid.");
            redirect($base . "pengguna/index.php");
        }
        $target = db_one($conn, "SELECT id, nama, username, role FROM users WHERE id = ?", "i", $id);
        if (!$target) {
            flash_set("danger", "Pengguna tidak ditemukan atau sudah dihapus.");
            redirect($base . "pengguna/index.php");
        }
        $jumlahDokumen = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM files WHERE user_id = ?", "i", $id)["n"] ?? 0);

        if ($id === (int) $user["id"]) {
            flash_set("warning", "Anda tidak dapat menghapus akun Anda sendiri yang sedang digunakan.");
        } elseif ($target["role"] === "admin" && hitung_admin($conn, $id) === 0) {
            flash_set("warning", "Administrator terakhir tidak dapat dihapus. Jadikan pengguna lain administrator terlebih dahulu.");
        } elseif ($jumlahDokumen > 0) {
            flash_set("warning", 'Pengguna "' . $target["nama"] . '" masih memiliki ' . $jumlahDokumen . ' dokumen. Hapus atau pindahkan dokumen tersebut sebelum menghapus pengguna.');
        } else {
            try {
                db_exec($conn, "DELETE FROM users WHERE id = ?", "i", $id);
                catat_aktivitas($conn, (int) $user["id"], "pengguna", 'Menghapus pengguna "' . $target["nama"] . '" (@' . $target["username"] . ')');
                flash_set("success", 'Pengguna "' . $target["nama"] . '" berhasil dihapus.');
            } catch (Throwable $e) {
                error_log("[EduDocs] Gagal menghapus pengguna: " . $e->getMessage());
                flash_set("danger", "Pengguna gagal dihapus. Pastikan tidak ada data yang masih terhubung.");
            }
        }
        redirect($base . "pengguna/index.php");
    }

    flash_set("danger", "Aksi tidak dikenal.");
    redirect($base . "pengguna/index.php");
}

$daftar = db_all(
    $conn,
    "SELECT u.id, u.username, u.email, u.nama, u.role, u.created_at,
            COUNT(f.id) AS jumlah_dokumen, COALESCE(SUM(f.ukuran), 0) AS total_ukuran
     FROM users u
     LEFT JOIN files f ON f.user_id = u.id
     GROUP BY u.id, u.username, u.email, u.nama, u.role, u.created_at
     ORDER BY (u.role = 'admin') DESC, u.id ASC"
);

$totalPengguna = count($daftar);
$jumlahAdmin = 0;
$totalDokumen = 0;
$totalStorage = 0;
foreach ($daftar as $u) {
    if ($u["role"] === "admin") {
        $jumlahAdmin++;
    }
    $totalDokumen += (int) $u["jumlah_dokumen"];
    $totalStorage += (int) $u["total_ukuran"];
}

$halaman_aktif = "pengguna";
$eyebrow = "Manajemen";
$judul = "Manajemen Pengguna";
$judul_halaman = "Manajemen Pengguna - EduDocs";

include dirname(__DIR__) . "/templates/header.php";
?>

<div class="page-head">
    <div>
        <h1>Manajemen Pengguna</h1>
        <p>Kelola akun pengguna, peran (Admin/Pengguna), dan reset password. Akun yang masih memiliki dokumen atau merupakan administrator terakhir dilindungi dari penghapusan.</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card__top"><span class="stat-card__label">Total Pengguna</span><span class="stat-card__icon"><?= ikon("users", 20) ?></span></div>
        <div class="stat-card__value"><?= $totalPengguna ?></div>
        <div class="stat-card__meta">Seluruh akun terdaftar</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__top"><span class="stat-card__label">Administrator</span><span class="stat-card__icon stat-card__icon--violet"><?= ikon("shield", 20) ?></span></div>
        <div class="stat-card__value"><?= $jumlahAdmin ?></div>
        <div class="stat-card__meta">Akses penuh ke manajemen sistem</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__top"><span class="stat-card__label">Pengguna Biasa</span><span class="stat-card__icon stat-card__icon--amber"><?= ikon("user", 20) ?></span></div>
        <div class="stat-card__value"><?= $totalPengguna - $jumlahAdmin ?></div>
        <div class="stat-card__meta">Mengelola dokumen miliknya sendiri</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__top"><span class="stat-card__label">Total Dokumen &amp; Storage</span><span class="stat-card__icon stat-card__icon--green"><?= ikon("hard-drive", 20) ?></span></div>
        <div class="stat-card__value"><?= e(format_ukuran($totalStorage)) ?></div>
        <div class="stat-card__meta"><?= $totalDokumen ?> dokumen dari seluruh pengguna</div>
    </div>
</div>

<div class="split-grid">
    <div class="card table-card">
        <div class="table-card__head">
            <h2><?= ikon("users", 18) ?> Daftar Pengguna</h2>
            <span class="badge badge--neutral"><?= $totalPengguna ?> akun</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Pengguna</th>
                        <th>Peran</th>
                        <th class="text-center">Dokumen</th>
                        <th>Penyimpanan</th>
                        <th>Terdaftar</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $i => $u): ?>
                        <?php
                        $adalahSaya = (int) $u["id"] === (int) $user["id"];
                        $jumlahDok = (int) $u["jumlah_dokumen"];
                        $adminTerakhir = $u["role"] === "admin" && $jumlahAdmin <= 1;
                        $alasanTidakBisaHapus = "";
                        if ($adalahSaya) {
                            $alasanTidakBisaHapus = "Anda tidak dapat menghapus akun sendiri";
                        } elseif ($adminTerakhir) {
                            $alasanTidakBisaHapus = "Administrator terakhir tidak dapat dihapus";
                        } elseif ($jumlahDok > 0) {
                            $alasanTidakBisaHapus = "Masih memiliki " . $jumlahDok . " dokumen";
                        }
                        $bolehHapus = $alasanTidakBisaHapus === "";
                        $dataEdit = json_encode([
                            "id" => (int) $u["id"],
                            "nama" => $u["nama"],
                            "username" => $u["username"],
                            "email" => (string) ($u["email"] ?? ""),
                            "role" => $u["role"],
                        ], JSON_UNESCAPED_UNICODE);
                        ?>
                        <tr>
                            <td class="cell-num"><?= $i + 1 ?></td>
                            <td class="cell-wrap">
                                <div class="user-cell">
                                    <span class="avatar avatar--sm avatar--soft"><?= e(inisial($u["nama"])) ?></span>
                                    <div class="user-cell__text">
                                        <strong><?= e($u["nama"]) ?><?= $adalahSaya ? ' <span class="badge badge--success" style="margin-left:4px">Anda</span>' : "" ?></strong>
                                        <small>@<?= e($u["username"]) ?><?= $u["email"] ? " &middot; " . e($u["email"]) : "" ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($u["role"] === "admin"): ?>
                                    <span class="badge"><?= ikon("shield", 12) ?> Admin</span>
                                <?php else: ?>
                                    <span class="badge badge--neutral"><?= ikon("user", 12) ?> Pengguna</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><strong><?= $jumlahDok ?></strong></td>
                            <td class="cell-date"><?= e(format_ukuran($u["total_ukuran"])) ?></td>
                            <td class="cell-date"><?= e(format_tanggal($u["created_at"])) ?></td>
                            <td class="cell-actions">
                                <div class="table-actions">
                                    <button type="button" class="btn btn--outline btn--icon btn--sm"
                                            data-quick-edit-trigger="pengguna"
                                            data-record="<?= e($dataEdit) ?>"
                                            data-title="Ubah Data Pengguna"
                                            data-button="Simpan Perubahan"
                                            title="Edit pengguna" aria-label="Edit pengguna <?= e($u["nama"]) ?>"><?= ikon("edit", 15) ?></button>
                                    <form method="post" action="<?= e($base) ?>pengguna/index.php"
                                          data-confirm-title="Hapus Pengguna?"
                                          data-confirm="Akun &quot;<?= e($u['nama']) ?>&quot; (@<?= e($u['username']) ?>) akan dihapus permanen. Riwayat aktivitasnya tetap tersimpan tanpa keterkaitan akun."
                                          data-confirm-ok="Ya, Hapus">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id" value="<?= (int) $u["id"] ?>">
                                        <button type="submit" class="btn btn--danger-soft btn--icon btn--sm" title="<?= $bolehHapus ? "Hapus pengguna" : e($alasanTidakBisaHapus) ?>" aria-label="Hapus pengguna <?= e($u["nama"]) ?>"<?= $bolehHapus ? "" : " disabled" ?>><?= ikon("trash", 15) ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="dash-col">
        <div class="card">
            <form method="post" action="<?= e($base) ?>pengguna/index.php" id="formPengguna"
                  data-quick-edit data-quick-edit-group="pengguna"
                  data-form-title="Tambah Pengguna" data-form-button="Simpan Pengguna">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="tambah">
                <input type="hidden" name="id" value="">

                <div class="card__head">
                    <div>
                        <h2 id="formPenggunaTitle" data-form-heading><?= ikon("user-plus", 18) ?> Tambah Pengguna</h2>
                        <p>Buat akun baru atau ubah data pengguna yang dipilih.</p>
                    </div>
                </div>

                <div class="form-group mb-16">
                    <label class="form-label" for="pg_nama">Nama Lengkap <span class="wajib">*</span></label>
                    <input type="text" class="form-control" id="pg_nama" name="nama" placeholder="Contoh: Budi Santoso" maxlength="100" required>
                </div>

                <div class="form-grid mb-16" style="gap:14px">
                    <div class="form-group">
                        <label class="form-label" for="pg_username">Username <span class="wajib">*</span></label>
                        <input type="text" class="form-control" id="pg_username" name="username" placeholder="3–50 karakter" maxlength="50" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="pg_role">Peran <span class="wajib">*</span></label>
                        <select class="form-control" id="pg_role" name="role" required>
                            <option value="user">Pengguna</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>

                <div class="form-group mb-16">
                    <label class="form-label" for="pg_email">Email <span class="text-muted">(opsional)</span></label>
                    <input type="email" class="form-control" id="pg_email" name="email" placeholder="nama@email.com" maxlength="100">
                    <span class="form-hint">Dapat digunakan sebagai alternatif username saat login.</span>
                </div>

                <div class="form-group mb-20">
                    <label class="form-label" for="pg_password">Password <span class="text-muted">(wajib untuk pengguna baru; kosongkan jika tidak diubah)</span></label>
                    <div class="password-wrap">
                        <input type="password" class="form-control" id="pg_password" name="password" placeholder="Minimal 8 karakter" maxlength="200" autocomplete="new-password">
                        <button type="button" class="password-toggle" data-password-toggle="#pg_password" aria-label="Tampilkan password" aria-pressed="false">
                            <span class="when-hidden"><?= ikon("eye", 18) ?></span>
                            <span class="when-visible"><?= ikon("eye-off", 18) ?></span>
                        </button>
                    </div>
                    <span class="form-hint">Password disimpan dalam bentuk hash (tidak dapat dibaca siapa pun).</span>
                </div>

                <div class="form-actions form-actions--plain">
                    <button type="submit" class="btn btn--lg"><?= ikon("save", 16) ?> <span data-submit-label>Simpan Pengguna</span></button>
                    <button type="button" class="btn btn--outline btn--lg" data-form-cancel hidden>Batal</button>
                </div>
            </form>
        </div>

        <div class="info-box">
            <?= ikon("shield", 18) ?>
            <div>
                <strong>Hak akses &amp; perlindungan akun</strong>
                <strong style="font-weight:600">Admin</strong> dapat mengelola seluruh dokumen, kategori, dan pengguna. <strong style="font-weight:600">Pengguna</strong> hanya melihat dan mengelola dokumen miliknya. Akun sendiri, administrator terakhir, dan pengguna yang masih memiliki dokumen tidak dapat dihapus.
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . "/templates/footer.php"; ?>
