<?php
/**
 * EduDocs - Detail Dokumen
 * Menampilkan metadata lengkap dan pratinjau PDF/gambar secara aman.
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

$user = wajib_login($conn);
$base = app_base();
$id = isset($_GET["id"]) && ctype_digit((string) $_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id <= 0) {
    tampilkan_galat(404, "Dokumen Tidak Ditemukan", "Dokumen yang Anda cari tidak tersedia atau sudah dihapus.", $user);
}

$dokumen = ambil_dokumen_akses($conn, $id, $user);
$ext = ekstensi($dokumen["nama_file"]);
$bisaPratinjau = bisa_dipratinjau($ext);

$halaman_aktif = "dokumen";
$eyebrow = "Detail Dokumen";
$judul = "Detail Dokumen";
$judul_halaman = $dokumen["nama_dokumen"] . " - EduDocs";

include dirname(__DIR__) . "/templates/header.php";
?>

<div class="page-head">
    <div style="min-width:0">
        <a class="back-link" href="<?= e($base) ?>files/index.php"><?= ikon("arrow-left", 14) ?> Kembali ke daftar dokumen</a>
        <h1 style="overflow-wrap:anywhere"><?= e($dokumen["nama_dokumen"]) ?></h1>
        <p>Diunggah <?= e(format_tanggal($dokumen["tanggal_upload"], true)) ?> oleh <?= e($dokumen["nama_pemilik"]) ?> (@<?= e($dokumen["username_pemilik"]) ?>).</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--outline" href="<?= e($base) ?>files/index.php"><?= ikon("arrow-left", 15) ?> Daftar</a>
        <a class="btn" href="<?= e($base) ?>files/download.php?id=<?= (int) $dokumen["id"] ?>"><?= ikon("download", 16) ?> Download</a>
    </div>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="card__head">
            <div>
                <h2><?= ikon("eye", 18) ?> Pratinjau Dokumen</h2>
                <p><?= $bisaPratinjau ? "Pratinjau ditampilkan langsung dari server melalui PHP yang aman." : "Tipe file ini tidak mendukung pratinjau langsung." ?></p>
            </div>
            <span class="badge badge--neutral"><?= e(label_tipe($ext)) ?> &middot; <?= e(format_ukuran($dokumen["ukuran"])) ?></span>
        </div>

        <div class="preview-box">
            <?php if ($bisaPratinjau && $ext === "pdf"): ?>
                <iframe class="preview-frame" src="<?= e($base) ?>files/preview.php?id=<?= (int) $dokumen["id"] ?>" title="Pratinjau PDF <?= e($dokumen["nama_dokumen"]) ?>"></iframe>
            <?php elseif ($bisaPratinjau): ?>
                <img class="preview-image" src="<?= e($base) ?>files/preview.php?id=<?= (int) $dokumen["id"] ?>" alt="Pratinjau gambar <?= e($dokumen["nama_dokumen"]) ?>">
            <?php else: ?>
                <div class="preview-placeholder">
                    <div class="preview-placeholder__icon"><?= ikon("file-text", 36) ?></div>
                    <h3>Pratinjau tidak tersedia</h3>
                    <p>File bertipe <strong><?= e(label_tipe($ext)) ?> (.<?= e($ext) ?>)</strong> tidak dapat ditampilkan langsung di browser. Silakan unduh dokumen untuk membukanya di perangkat Anda.</p>
                    <a class="btn mt-16" href="<?= e($base) ?>files/download.php?id=<?= (int) $dokumen["id"] ?>"><?= ikon("download", 16) ?> Download Dokumen</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h2><?= ikon("file-text", 18) ?> Informasi Dokumen</h2>
                <p>Metadata dan keterangan lengkap dokumen.</p>
            </div>
        </div>

        <dl class="meta-list">
            <div class="meta-row"><dt>Nama Dokumen</dt><dd><?= e($dokumen["nama_dokumen"]) ?></dd></div>
            <div class="meta-row"><dt>Kategori</dt><dd><span class="badge"><?= e($dokumen["nama_kategori"]) ?></span></dd></div>
            <div class="meta-row"><dt>Mata Kuliah</dt><dd><?= $dokumen["mata_kuliah"] ? e($dokumen["mata_kuliah"]) : '<span class="text-muted">—</span>' ?></dd></div>
            <div class="meta-row"><dt>Nama File Asli</dt><dd><?= e($dokumen["nama_asli"]) ?></dd></div>
            <div class="meta-row"><dt>Tipe File</dt><dd><?= e(label_tipe($ext)) ?> <span class="text-muted">(<?= e($dokumen["tipe_file"]) ?>)</span></dd></div>
            <div class="meta-row"><dt>Ukuran</dt><dd><?= e(format_ukuran($dokumen["ukuran"])) ?></dd></div>
            <div class="meta-row"><dt>Tanggal Upload</dt><dd><?= e(format_tanggal($dokumen["tanggal_upload"], true)) ?></dd></div>
            <div class="meta-row"><dt>Pemilik</dt><dd><?= e($dokumen["nama_pemilik"]) ?> <span class="text-muted">(@<?= e($dokumen["username_pemilik"]) ?>)</span></dd></div>
            <div class="meta-row"><dt>Deskripsi</dt><dd style="font-weight:500;text-align:left"><?= ($dokumen["deskripsi"] !== null && trim($dokumen["deskripsi"]) !== "" && $dokumen["deskripsi"] !== "-") ? nl2br(e($dokumen["deskripsi"])) : '<span class="text-muted">Tidak ada deskripsi.</span>' ?></dd></div>
        </dl>

        <div class="detail-actions">
            <a class="btn btn--lg btn--block-wide" href="<?= e($base) ?>files/download.php?id=<?= (int) $dokumen["id"] ?>"><?= ikon("download", 17) ?> Download Dokumen</a>
            <a class="btn btn--outline" href="<?= e($base) ?>files/edit.php?id=<?= (int) $dokumen["id"] ?>"><?= ikon("edit", 15) ?> Edit</a>
            <a class="btn btn--danger-soft" href="<?= e($base) ?>files/konfirmasi_hapus.php?id=<?= (int) $dokumen["id"] ?>"><?= ikon("trash", 15) ?> Hapus</a>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . "/templates/footer.php"; ?>
