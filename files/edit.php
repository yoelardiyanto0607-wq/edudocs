<?php
/**
 * EduDocs - Edit Dokumen
 * Mengubah metadata dokumen dan/atau mengganti file fisik.
 * Hanya pemilik dokumen atau admin yang dapat mengakses.
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

$user = wajib_login($conn);
$base = app_base();
$kategoriList = daftar_kategori($conn);

$id = isset($_GET["id"]) && ctype_digit((string) $_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    tampilkan_galat(404, "Dokumen Tidak Ditemukan", "Dokumen yang Anda cari tidak tersedia atau sudah dihapus.", $user);
}
$dokumen = ambil_dokumen_akses($conn, $id, $user);
$extLama = ekstensi($dokumen["nama_file"]);

$errors = [];
$nama_dokumen = (string) $dokumen["nama_dokumen"];
$kategori_id  = $dokumen["category_id"] !== null ? (string) $dokumen["category_id"] : "";
$mata_kuliah  = (string) ($dokumen["mata_kuliah"] ?? "");
$deskripsi    = (string) ($dokumen["deskripsi"] ?? "");
if ($deskripsi === "-") {
    $deskripsi = "";
}

// Jika relasi kategori lama belum terisi, cocokkan berdasarkan nama kategori
if ($kategori_id === "") {
    foreach ($kategoriList as $k) {
        if ($k["nama"] === $dokumen["kategori"]) {
            $kategori_id = (string) $k["id"];
            break;
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && empty($_POST) && empty($_FILES) && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
    $errors[] = "Ukuran file melebihi batas maksimal 5 MB.";
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    wajib_csrf();

    $nama_dokumen = trim((string) ($_POST["nama_dokumen"] ?? ""));
    $kategori_id  = trim((string) ($_POST["kategori_id"] ?? ""));
    $mata_kuliah  = trim((string) ($_POST["mata_kuliah"] ?? ""));
    $deskripsi    = trim((string) ($_POST["deskripsi"] ?? ""));

    if ($nama_dokumen === "" || mb_strlen($nama_dokumen) > 255) {
        $errors[] = "Nama dokumen wajib diisi (maksimal 255 karakter).";
    }
    if (mb_strlen($mata_kuliah) > 100) {
        $errors[] = "Mata kuliah maksimal 100 karakter.";
    }
    if (mb_strlen($deskripsi) > 1000) {
        $errors[] = "Deskripsi maksimal 1.000 karakter.";
    }

    $kategoriDipilih = null;
    if ($kategori_id === "" || !ctype_digit($kategori_id)) {
        $errors[] = "Silakan pilih kategori dokumen.";
    } else {
        foreach ($kategoriList as $k) {
            if ((int) $k["id"] === (int) $kategori_id) {
                $kategoriDipilih = $k;
                break;
            }
        }
        if (!$kategoriDipilih) {
            $errors[] = "Kategori yang dipilih tidak ditemukan.";
        }
    }

    // File pengganti bersifat opsional
    $file = $_FILES["file"] ?? null;
    $adaFileBaru = is_array($file) && (int) ($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $hasil = null;
    if ($adaFileBaru && !$errors) {
        $hasil = validasi_upload($file);
        if (!$hasil["ok"]) {
            $errors[] = $hasil["pesan"];
        }
    }

    if (!$errors && $kategoriDipilih) {
        $namaFileBaru = null;
        if ($adaFileBaru && $hasil) {
            $simpan = simpan_file_upload($file, $hasil["ekstensi"]);
            if (!$simpan["ok"]) {
                $errors[] = $simpan["pesan"];
            } else {
                $namaFileBaru = $simpan["nama_file"];
            }
        }

        if (!$errors) {
            $mataNilai = $mata_kuliah !== "" ? $mata_kuliah : null;
            $deskNilai = $deskripsi !== "" ? $deskripsi : null;
            try {
                if ($namaFileBaru !== null && $hasil) {
                    db_exec(
                        $conn,
                        "UPDATE files
                         SET nama_dokumen = ?, kategori = ?, category_id = ?, mata_kuliah = ?, deskripsi = ?,
                             nama_asli = ?, nama_file = ?, tipe_file = ?, ukuran = ?
                         WHERE id = ?",
                        "ssisssssii",
                        $nama_dokumen,
                        $kategoriDipilih["nama"],
                        (int) $kategoriDipilih["id"],
                        $mataNilai,
                        $deskNilai,
                        $hasil["nama_asli"],
                        $namaFileBaru,
                        $hasil["mime"],
                        (int) $hasil["ukuran"],
                        (int) $dokumen["id"]
                    );
                } else {
                    db_exec(
                        $conn,
                        "UPDATE files
                         SET nama_dokumen = ?, kategori = ?, category_id = ?, mata_kuliah = ?, deskripsi = ?
                         WHERE id = ?",
                        "ssissi",
                        $nama_dokumen,
                        $kategoriDipilih["nama"],
                        (int) $kategoriDipilih["id"],
                        $mataNilai,
                        $deskNilai,
                        (int) $dokumen["id"]
                    );
                }

                // Hapus file lama setelah metadata baru tersimpan
                if ($namaFileBaru !== null) {
                    $pathLama = path_file_dokumen($dokumen["nama_file"]);
                    if ($pathLama && !@unlink($pathLama)) {
                        error_log("[EduDocs] Gagal menghapus file lama: " . $pathLama);
                    }
                }

                catat_aktivitas(
                    $conn,
                    (int) $user["id"],
                    "edit",
                    ($namaFileBaru !== null ? 'Mengganti file & memperbarui dokumen "' : 'Memperbarui dokumen "') . $nama_dokumen . '"'
                );
                flash_set("success", $namaFileBaru !== null ? 'Dokumen dan file berhasil diperbarui.' : 'Dokumen berhasil diperbarui.');
                redirect($base . "files/detail.php?id=" . (int) $dokumen["id"]);
            } catch (Throwable $e) {
                if ($namaFileBaru !== null) {
                    $pathBaru = path_file_dokumen($namaFileBaru);
                    if ($pathBaru) {
                        @unlink($pathBaru);
                    }
                }
                error_log("[EduDocs] Gagal memperbarui dokumen: " . $e->getMessage());
                $errors[] = "Dokumen gagal diperbarui. Silakan coba lagi.";
            }
        }
    }
}

$halaman_aktif = "dokumen";
$eyebrow = "Dokumen";
$judul = "Edit Dokumen";
$judul_halaman = "Edit Dokumen - EduDocs";

include dirname(__DIR__) . "/templates/header.php";
?>

<div class="page-head">
    <div style="min-width:0">
        <a class="back-link" href="<?= e($base) ?>files/detail.php?id=<?= (int) $dokumen["id"] ?>"><?= ikon("arrow-left", 14) ?> Kembali ke detail dokumen</a>
        <h1>Edit Dokumen</h1>
        <p>Perbarui informasi dokumen. Biarkan kolom file kosong jika tidak ingin mengganti file <strong><?= e($dokumen["nama_asli"]) ?></strong>.</p>
    </div>
</div>

<div class="split-grid">
    <div class="card">
        <div class="card__head">
            <div>
                <h2><?= ikon("edit", 18) ?> Formulir Edit</h2>
                <p>Kolom bertanda <span class="text-danger">*</span> wajib diisi.</p>
            </div>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert--danger" role="alert">
                <?= ikon("alert-circle", 18) ?>
                <span><?= e(implode(" ", $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e($base) ?>files/edit.php?id=<?= (int) $dokumen["id"] ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="5242880">

            <div class="form-grid">
                <div class="form-group form-group--full">
                    <label class="form-label" for="nama_dokumen">Nama Dokumen <span class="wajib">*</span></label>
                    <input type="text" class="form-control" id="nama_dokumen" name="nama_dokumen" value="<?= e($nama_dokumen) ?>"
                           placeholder="Contoh: Laporan Praktikum Basis Data Bab 3" maxlength="255" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="kategori_id">Kategori <span class="wajib">*</span></label>
                    <select class="form-control" id="kategori_id" name="kategori_id" required>
                        <option value="">— Pilih Kategori —</option>
                        <?php foreach ($kategoriList as $k): ?>
                            <option value="<?= (int) $k["id"] ?>"<?= (string) $kategori_id === (string) $k["id"] ? " selected" : "" ?>><?= e($k["nama"]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="mata_kuliah">Mata Kuliah <span class="text-muted">(opsional)</span></label>
                    <input type="text" class="form-control" id="mata_kuliah" name="mata_kuliah" value="<?= e($mata_kuliah) ?>"
                           placeholder="Contoh: Pemrograman Web" maxlength="100">
                </div>

                <div class="form-group form-group--full">
                    <label class="form-label" for="deskripsi">Deskripsi <span class="text-muted">(opsional)</span></label>
                    <textarea class="form-control" id="deskripsi" name="deskripsi" placeholder="Tuliskan keterangan singkat mengenai isi dokumen..." maxlength="1000"><?= e($deskripsi) ?></textarea>
                </div>

                <div class="form-group form-group--full">
                    <label class="form-label">File Saat Ini</label>
                    <div class="file-current">
                        <?= ikon_file($extLama) ?>
                        <div class="file-current__text">
                            <strong><?= e($dokumen["nama_asli"]) ?></strong>
                            <small><?= e(label_tipe($extLama)) ?> &middot; <?= e(format_ukuran($dokumen["ukuran"])) ?> &middot; diunggah <?= e(format_tanggal($dokumen["tanggal_upload"])) ?></small>
                        </div>
                    </div>
                </div>

                <div class="form-group form-group--full">
                    <label class="form-label" for="file">Ganti File <span class="text-muted">(opsional)</span></label>
                    <input type="file" class="form-control" id="file" name="file"
                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                           data-file-input="#filePreview">
                    <div class="file-preview" id="filePreview" aria-live="polite">
                        <?= ikon("file", 14) ?>
                        <span data-file-message>Belum ada file pengganti dipilih.</span>
                    </div>
                    <span class="form-hint">Biarkan kosong jika tidak mengganti file. Jika diisi, file lama akan diganti dan dihapus dari server. Format sama seperti upload (maks. 5 MB).</span>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--lg"><?= ikon("save", 17) ?> Simpan Perubahan</button>
                <a class="btn btn--outline btn--lg" href="<?= e($base) ?>files/detail.php?id=<?= (int) $dokumen["id"] ?>">Batal</a>
            </div>
        </form>
    </div>

    <div class="dash-col">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2><?= ikon("shield", 18) ?> Catatan Perubahan</h2>
                    <p>Hal yang perlu diperhatikan saat mengedit.</p>
                </div>
            </div>
            <ul class="check-list">
                <li><?= ikon("check-circle", 16) ?><span>Perubahan informasi hanya memengaruhi metadata; file fisik tetap sama bila tidak diganti.</span></li>
                <li><?= ikon("check-circle", 16) ?><span>Jika mengganti file, file baru divalidasi ulang (ekstensi, MIME, isi, dan ukuran maksimal 5 MB).</span></li>
                <li><?= ikon("check-circle", 16) ?><span>File lama otomatis dihapus dari folder <em>uploads</em> setelah pembaruan berhasil.</span></li>
                <li><?= ikon("check-circle", 16) ?><span>Riwayat perubahan tercatat di halaman Aktivitas.</span></li>
            </ul>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . "/templates/footer.php"; ?>
