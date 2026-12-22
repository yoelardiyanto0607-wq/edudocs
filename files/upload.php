<?php
/**
 * EduDocs - Upload Dokumen
 * Validasi server: ukuran (maks 5 MB), ekstensi, MIME, dan isi file.
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

$user = wajib_login($conn);
$base = app_base();
$kategoriList = daftar_kategori($conn);

$errors = [];
$nama_dokumen = "";
$kategori_id = "";
$mata_kuliah = "";
$deskripsi = "";

// Jika ukuran kiriman melebihi post_max_size, PHP mengosongkan $_POST & $_FILES
$postTerlaluBesar = ($_SERVER["REQUEST_METHOD"] === "POST"
    && empty($_POST) && empty($_FILES)
    && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0);

if ($postTerlaluBesar) {
    $errors[] = "Ukuran file melebihi batas maksimal 5 MB.";
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    wajib_csrf();

    $nama_dokumen = trim((string) ($_POST["nama_dokumen"] ?? ""));
    $kategori_id  = trim((string) ($_POST["kategori_id"] ?? ""));
    $mata_kuliah  = trim((string) ($_POST["mata_kuliah"] ?? ""));
    $deskripsi    = trim((string) ($_POST["deskripsi"] ?? ""));

    if ($nama_dokumen !== "" && mb_strlen($nama_dokumen) > 255) {
        $errors[] = "Nama dokumen maksimal 255 karakter.";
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

    $file = $_FILES["file"] ?? null;
    if (!is_array($file)) {
        $errors[] = "Silakan pilih file yang akan diunggah.";
    } elseif ((int) ($file["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $errors[] = "Silakan pilih file yang akan diunggah.";
    }

    $hasil = null;
    if (!$errors) {
        $hasil = validasi_upload($file);
        if (!$hasil["ok"]) {
            $errors[] = $hasil["pesan"];
        }
    }

    if (!$errors && $hasil && $kategoriDipilih) {
        if ($nama_dokumen === "") {
            $nama_dokumen = $hasil["nama_asli"];
        }

        $simpan = simpan_file_upload($file, $hasil["ekstensi"]);
        if (!$simpan["ok"]) {
            $errors[] = $simpan["pesan"];
        } else {
            try {
                db_exec(
                    $conn,
                    "INSERT INTO files (user_id, nama_asli, nama_dokumen, nama_file, kategori, category_id, mata_kuliah, deskripsi, tipe_file, ukuran)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    "issssisssi",
                    (int) $user["id"],
                    $hasil["nama_asli"],
                    $nama_dokumen,
                    $simpan["nama_file"],
                    $kategoriDipilih["nama"],
                    (int) $kategoriDipilih["id"],
                    $mata_kuliah !== "" ? $mata_kuliah : null,
                    $deskripsi !== "" ? $deskripsi : null,
                    $hasil["mime"],
                    (int) $hasil["ukuran"]
                );
                $idBaru = (int) mysqli_insert_id($conn);
                catat_aktivitas($conn, (int) $user["id"], "upload", 'Mengunggah dokumen "' . $nama_dokumen . '"');
                flash_set("success", 'Dokumen "' . $nama_dokumen . '" berhasil diunggah.');
                redirect($base . "files/detail.php?id=" . $idBaru);
            } catch (Throwable $e) {
                // Batalkan file fisik jika penyimpanan metadata gagal
                $pathBaru = path_file_dokumen($simpan["nama_file"]);
                if ($pathBaru) {
                    @unlink($pathBaru);
                }
                error_log("[EduDocs] Gagal menyimpan metadata upload: " . $e->getMessage());
                $errors[] = "Dokumen gagal disimpan ke database. Silakan coba lagi.";
            }
        }
    }
}

$halaman_aktif = "upload";
$eyebrow = "Dokumen";
$judul = "Upload Dokumen";
$judul_halaman = "Upload Dokumen - EduDocs";

include dirname(__DIR__) . "/templates/header.php";
?>

<div class="page-head">
    <div>
        <a class="back-link" href="<?= e($base) ?>files/index.php"><?= ikon("arrow-left", 14) ?> Kembali ke daftar dokumen</a>
        <h1>Upload Dokumen Baru</h1>
        <p>Lengkapi informasi dokumen dan pilih file yang akan disimpan. File akan diperiksa keamanannya sebelum disimpan ke server.</p>
    </div>
</div>

<div class="split-grid">
    <div class="card">
        <div class="card__head">
            <div>
                <h2><?= ikon("upload", 18) ?> Formulir Upload</h2>
                <p>Kolom bertanda <span class="text-danger">*</span> wajib diisi.</p>
            </div>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert--danger" role="alert">
                <?= ikon("alert-circle", 18) ?>
                <span><?= e(implode(" ", $errors)) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$kategoriList): ?>
            <div class="alert alert--warning" role="alert">
                <?= ikon("alert-triangle", 18) ?>
                <span>Belum ada kategori dokumen. <?php if (is_admin($user)): ?><a href="<?= e($base) ?>kategori/index.php">Tambahkan kategori terlebih dahulu</a>.<?php else: ?>Hubungi administrator untuk menambahkan kategori.<?php endif; ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e($base) ?>files/upload.php" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="5242880">

            <div class="form-grid">
                <div class="form-group form-group--full">
                    <label class="form-label" for="nama_dokumen">Nama Dokumen <span class="text-muted">(opsional)</span></label>
                    <input type="text" class="form-control" id="nama_dokumen" name="nama_dokumen" value="<?= e($nama_dokumen) ?>"
                           placeholder="Contoh: Laporan Praktikum Basis Data Bab 3" maxlength="255">
                    <span class="form-hint">Jika dikosongkan, nama dokumen mengikuti nama asli file.</span>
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
                    <span class="form-hint">Maksimal 1.000 karakter.</span>
                </div>

                <div class="form-group form-group--full">
                    <label class="form-label" for="file">Pilih File <span class="wajib">*</span></label>
                    <input type="file" class="form-control" id="file" name="file" required
                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                           data-file-input="#filePreview">
                    <div class="file-preview" id="filePreview" aria-live="polite">
                        <?= ikon("file", 14) ?>
                        <span data-file-message>Belum ada file dipilih.</span>
                    </div>
                    <span class="form-hint">Format: PDF, JPG, JPEG, PNG, DOC, DOCX, XLS, XLSX, PPT, PPTX &middot; Ukuran maksimal 5 MB.</span>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--lg"><?= ikon("upload", 17) ?> Unggah Dokumen</button>
                <a class="btn btn--outline btn--lg" href="<?= e($base) ?>files/index.php">Batal</a>
            </div>
        </form>
    </div>

    <div class="dash-col">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2><?= ikon("shield", 18) ?> Panduan &amp; Keamanan</h2>
                    <p>Ketentuan file yang dapat diunggah.</p>
                </div>
            </div>
            <ul class="check-list">
                <li><?= ikon("check-circle", 16) ?><span><strong>Format didukung:</strong> PDF, JPG/JPEG, PNG, DOC/DOCX, XLS/XLSX, dan PPT/PPTX.</span></li>
                <li><?= ikon("check-circle", 16) ?><span><strong>Ukuran maksimal 5 MB</strong> per file. File yang lebih besar akan ditolak.</span></li>
                <li><?= ikon("check-circle", 16) ?><span><strong>Isi file diperiksa</strong> (MIME &amp; struktur file) agar ekstensi palsu tidak dapat masuk.</span></li>
                <li><?= ikon("check-circle", 16) ?><span><strong>Nama file diacak</strong> saat disimpan sehingga tidak dapat ditebak atau diakses langsung.</span></li>
                <li><?= ikon("check-circle", 16) ?><span><strong>Unduh &amp; pratinjau melalui PHP</strong> dengan pemeriksaan hak akses pemilik dokumen atau admin.</span></li>
            </ul>
        </div>

        <div class="info-box">
            <?= ikon("info", 18) ?>
            <div>
                <strong>Hak akses dokumen</strong>
                Dokumen yang Anda unggah hanya dapat dilihat oleh Anda dan administrator. Administrator dapat mengelola seluruh dokumen, kategori, dan pengguna.
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . "/templates/footer.php"; ?>
