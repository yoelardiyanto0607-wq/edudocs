<?php
/**
 * EduDocs - Manajemen Kategori (khusus Admin)
 * Tambah, ubah, hapus kategori, serta sinkronisasi nama kategori pada tabel files.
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
        $deskripsi = trim((string) ($_POST["deskripsi"] ?? ""));

        $errors = [];
        if ($nama === "" || mb_strlen($nama) > 100) {
            $errors[] = "Nama kategori wajib diisi (maksimal 100 karakter).";
        }
        if (mb_strlen($deskripsi) > 500) {
            $errors[] = "Deskripsi maksimal 500 karakter.";
        }

        $lama = null;
        if ($aksi === "ubah") {
            if ($id <= 0) {
                $errors[] = "Data kategori tidak valid.";
            } else {
                $lama = db_one($conn, "SELECT id, nama FROM categories WHERE id = ?", "i", $id);
                if (!$lama) {
                    $errors[] = "Kategori yang ingin diubah tidak ditemukan.";
                }
            }
        }

        if (!$errors) {
            $duplikat = $aksi === "ubah"
                ? db_one($conn, "SELECT id FROM categories WHERE nama = ? AND id <> ? LIMIT 1", "si", $nama, $id)
                : db_one($conn, "SELECT id FROM categories WHERE nama = ? LIMIT 1", "s", $nama);
            if ($duplikat) {
                $errors[] = 'Kategori dengan nama "' . $nama . '" sudah ada. Gunakan nama lain.';
            }
        }

        if ($errors) {
            flash_set("danger", implode(" ", $errors));
            redirect($base . "kategori/index.php");
        }

        try {
            if ($aksi === "tambah") {
                db_exec($conn, "INSERT INTO categories (nama, deskripsi) VALUES (?, ?)", "ss", $nama, $deskripsi !== "" ? $deskripsi : null);
                catat_aktivitas($conn, (int) $user["id"], "kategori", 'Menambahkan kategori "' . $nama . '"');
                flash_set("success", 'Kategori "' . $nama . '" berhasil ditambahkan.');
            } else {
                $conn->begin_transaction();
                db_exec($conn, "UPDATE categories SET nama = ?, deskripsi = ? WHERE id = ?", "ssi", $nama, $deskripsi !== "" ? $deskripsi : null, $id);
                // Sinkronkan kolom kategori (varchar) pada dokumen yang memakai kategori ini
                db_exec($conn, "UPDATE files SET kategori = ? WHERE category_id = ?", "si", $nama, $id);
                $conn->commit();
                catat_aktivitas($conn, (int) $user["id"], "kategori", 'Mengubah kategori "' . $lama["nama"] . '" menjadi "' . $nama . '"');
                flash_set("success", 'Kategori "' . $nama . '" berhasil diperbarui.');
            }
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignored) {}
            error_log("[EduDocs] Gagal menyimpan kategori: " . $e->getMessage());
            flash_set("danger", "Kategori gagal disimpan. Silakan coba lagi.");
        }
        redirect($base . "kategori/index.php");
    }

    if ($aksi === "hapus") {
        if ($id <= 0) {
            flash_set("danger", "Data kategori tidak valid.");
            redirect($base . "kategori/index.php");
        }
        $kategori = db_one($conn, "SELECT id, nama FROM categories WHERE id = ?", "i", $id);
        if (!$kategori) {
            flash_set("danger", "Kategori tidak ditemukan atau sudah dihapus.");
            redirect($base . "kategori/index.php");
        }

        $totalKategori = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM categories")["n"] ?? 0);
        $terpakai = (int) (db_one(
            $conn,
            "SELECT COUNT(*) AS n FROM files WHERE category_id = ? OR (category_id IS NULL AND kategori = ?)",
            "is",
            $id,
            $kategori["nama"]
        )["n"] ?? 0);

        if ($terpakai > 0) {
            flash_set("warning", 'Kategori "' . $kategori["nama"] . '" tidak dapat dihapus karena masih digunakan oleh ' . $terpakai . ' dokumen. Pindahkan dokumen ke kategori lain terlebih dahulu.');
        } elseif ($totalKategori <= 1) {
            flash_set("warning", "Minimal harus tersedia satu kategori dokumen. Tambahkan kategori lain sebelum menghapus kategori terakhir.");
        } else {
            try {
                db_exec($conn, "DELETE FROM categories WHERE id = ?", "i", $id);
                catat_aktivitas($conn, (int) $user["id"], "kategori", 'Menghapus kategori "' . $kategori["nama"] . '"');
                flash_set("success", 'Kategori "' . $kategori["nama"] . '" berhasil dihapus.');
            } catch (Throwable $e) {
                error_log("[EduDocs] Gagal menghapus kategori: " . $e->getMessage());
                flash_set("danger", "Kategori gagal dihapus. Pastikan tidak ada dokumen yang masih terhubung.");
            }
        }
        redirect($base . "kategori/index.php");
    }

    flash_set("danger", "Aksi tidak dikenal.");
    redirect($base . "kategori/index.php");
}

$daftar = db_all(
    $conn,
    "SELECT c.id, c.nama, c.deskripsi, c.created_at,
            (SELECT COUNT(*) FROM files f WHERE f.category_id = c.id) AS jumlah
     FROM categories c
     ORDER BY c.nama ASC"
);
$totalKategori = count($daftar);
$totalDokumen = 0;
foreach ($daftar as $d) {
    $totalDokumen += (int) $d["jumlah"];
}

$halaman_aktif = "kategori";
$eyebrow = "Manajemen";
$judul = "Manajemen Kategori";
$judul_halaman = "Manajemen Kategori - EduDocs";

include dirname(__DIR__) . "/templates/header.php";
?>

<div class="page-head">
    <div>
        <h1>Manajemen Kategori</h1>
        <p>Kelola kategori untuk mengelompokkan dokumen. Kategori yang masih dipakai dokumen tidak dapat dihapus, dan perubahan nama otomatis disinkronkan ke seluruh dokumen terkait.</p>
    </div>
</div>

<div class="split-grid">
    <div class="card table-card">
        <div class="table-card__head">
            <h2><?= ikon("tag", 18) ?> Daftar Kategori</h2>
            <span class="badge badge--neutral"><?= $totalKategori ?> kategori &middot; <?= $totalDokumen ?> dokumen</span>
        </div>

        <?php if (!$daftar): ?>
            <div class="empty-state">
                <?= ikon("tag", 46) ?>
                <h3>Belum ada kategori</h3>
                <p>Tambahkan kategori pertama menggunakan formulir di samping agar pengguna dapat mengunggah dokumen.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Kategori</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Dokumen</th>
                            <th>Dibuat</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $i => $k): ?>
                            <?php
                            $jumlah = (int) $k["jumlah"];
                            $bolehHapus = $jumlah === 0 && $totalKategori > 1;
                            $dataEdit = json_encode([
                                "id" => (int) $k["id"],
                                "nama" => $k["nama"],
                                "deskripsi" => (string) ($k["deskripsi"] ?? ""),
                            ], JSON_UNESCAPED_UNICODE);
                            ?>
                            <tr>
                                <td class="cell-num"><?= $i + 1 ?></td>
                                <td><span class="badge"><?= e($k["nama"]) ?></span></td>
                                <td class="cell-desc" title="<?= e($k["deskripsi"] ?? "") ?>"><?= $k["deskripsi"] !== null && $k["deskripsi"] !== "" ? e($k["deskripsi"]) : '<span class="text-muted">—</span>' ?></td>
                                <td class="text-center"><strong><?= $jumlah ?></strong></td>
                                <td class="cell-date"><?= e(format_tanggal($k["created_at"])) ?></td>
                                <td class="cell-actions">
                                    <div class="table-actions">
                                        <button type="button" class="btn btn--outline btn--icon btn--sm"
                                                data-quick-edit-trigger="kategori"
                                                data-record="<?= e($dataEdit) ?>"
                                                data-title="Ubah Kategori"
                                                data-button="Simpan Perubahan"
                                                title="Edit kategori" aria-label="Edit kategori <?= e($k["nama"]) ?>"><?= ikon("edit", 15) ?></button>
                                        <form method="post" action="<?= e($base) ?>kategori/index.php"
                                              data-confirm-title="Hapus Kategori?"
                                              data-confirm="Kategori &quot;<?= e($k['nama']) ?>&quot; akan dihapus permanen."
                                              data-confirm-ok="Ya, Hapus">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $k["id"] ?>">
                                            <button type="submit" class="btn btn--danger-soft btn--icon btn--sm" title="<?= $bolehHapus ? "Hapus kategori" : ($jumlah > 0 ? "Tidak dapat dihapus: masih digunakan dokumen" : "Minimal satu kategori harus tersedia") ?>" aria-label="Hapus kategori <?= e($k["nama"]) ?>"<?= $bolehHapus ? "" : " disabled" ?>><?= ikon("trash", 15) ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="dash-col">
        <div class="card">
            <form method="post" action="<?= e($base) ?>kategori/index.php" id="formKategori"
                  data-quick-edit data-quick-edit-group="kategori"
                  data-form-title="Tambah Kategori" data-form-button="Simpan Kategori">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="tambah">
                <input type="hidden" name="id" value="">

                <div class="card__head">
                    <div>
                        <h2 id="formKategoriTitle" data-form-heading><?= ikon("plus", 18) ?> Tambah Kategori</h2>
                        <p>Buat kategori baru untuk klasifikasi dokumen.</p>
                    </div>
                </div>

                <div class="form-group mb-16">
                    <label class="form-label" for="kat_nama">Nama Kategori <span class="wajib">*</span></label>
                    <input type="text" class="form-control" id="kat_nama" name="nama" placeholder="Contoh: Proposal Skripsi" maxlength="100" required>
                </div>

                <div class="form-group mb-20">
                    <label class="form-label" for="kat_deskripsi">Deskripsi <span class="text-muted">(opsional)</span></label>
                    <textarea class="form-control" id="kat_deskripsi" name="deskripsi" placeholder="Keterangan singkat mengenai kategori ini..." maxlength="500" style="min-height:96px"></textarea>
                </div>

                <div class="form-actions form-actions--plain">
                    <button type="submit" class="btn btn--lg"><?= ikon("save", 16) ?> <span data-submit-label>Simpan Kategori</span></button>
                    <button type="button" class="btn btn--outline btn--lg" data-form-cancel hidden>Batal</button>
                </div>
            </form>
        </div>

        <div class="info-box">
            <?= ikon("info", 18) ?>
            <div>
                <strong>Aturan penghapusan kategori</strong>
                Kategori hanya dapat dihapus jika tidak ada dokumen yang memakainya dan masih ada kategori lain. Mengubah nama kategori akan memperbarui label kategori pada seluruh dokumen secara otomatis.
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . "/templates/footer.php"; ?>
