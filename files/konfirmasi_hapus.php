<?php
/**
 * EduDocs - Konfirmasi Hapus Dokumen
 * Halaman konfirmasi sebelum dokumen dihapus. Penghapusan sebenarnya
 * dikirim melalui POST + CSRF ke files/hapus.php.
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
$path = path_file_dokumen($dokumen["nama_file"]);

$halaman_aktif = "dokumen";
$eyebrow = "Dokumen";
$judul = "Konfirmasi Hapus";
$judul_halaman = "Konfirmasi Hapus Dokumen - EduDocs";

include dirname(__DIR__) . "/templates/header.php";
?>

<div class="page-head">
    <div style="min-width:0">
        <a class="back-link" href="<?= e($base) ?>files/detail.php?id=<?= (int) $dokumen["id"] ?>"><?= ikon("arrow-left", 14) ?> Kembali ke detail dokumen</a>
        <h1>Konfirmasi Penghapusan Dokumen</h1>
        <p>Periksa kembali informasi dokumen di bawah ini sebelum menghapusnya secara permanen.</p>
    </div>
</div>

<div class="confirm-card card">
    <div class="confirm-icon"><?= ikon("trash", 30) ?></div>
    <h2>Hapus dokumen ini?</h2>
    <p class="confirm-lead">
        Tindakan ini akan menghapus <strong>file fisik</strong> dari folder <code>uploads</code> terlebih dahulu,
        kemudian menghapus <strong>metadata</strong> dokumen dari database. Tindakan ini tidak dapat dibatalkan.
    </p>

    <div class="confirm-doc">
        <div class="file-cell">
            <?= ikon_file($ext) ?>
            <div class="file-cell__text">
                <strong title="<?= e($dokumen["nama_dokumen"]) ?>"><?= e($dokumen["nama_dokumen"]) ?></strong>
                <small><?= e($dokumen["nama_asli"]) ?></small>
            </div>
        </div>
        <span class="badge"><?= e($dokumen["nama_kategori"]) ?></span>
    </div>

    <dl class="meta-list">
        <div class="meta-row"><dt>Nama Dokumen</dt><dd><?= e($dokumen["nama_dokumen"]) ?></dd></div>
        <div class="meta-row"><dt>Nama File Asli</dt><dd><?= e($dokumen["nama_asli"]) ?></dd></div>
        <div class="meta-row"><dt>Tipe File</dt><dd><?= e(label_tipe($ext)) ?> <span class="text-muted">(.<?= e($ext) ?>)</span></dd></div>
        <div class="meta-row"><dt>Kategori</dt><dd><?= e($dokumen["nama_kategori"]) ?></dd></div>
        <div class="meta-row"><dt>Mata Kuliah</dt><dd><?= $dokumen["mata_kuliah"] ? e($dokumen["mata_kuliah"]) : '<span class="text-muted">—</span>' ?></dd></div>
        <div class="meta-row"><dt>Ukuran</dt><dd><?= e(format_ukuran($dokumen["ukuran"])) ?></dd></div>
        <div class="meta-row"><dt>Tanggal Upload</dt><dd><?= e(format_tanggal($dokumen["tanggal_upload"], true)) ?></dd></div>
        <div class="meta-row"><dt>Pemilik</dt><dd><?= e($dokumen["nama_pemilik"]) ?> <span class="text-muted">(@<?= e($dokumen["username_pemilik"]) ?>)</span></dd></div>
    </dl>

    <?php if ($path === null): ?>
        <div class="alert alert--warning" role="status">
            <?= ikon("alert-triangle", 18) ?>
            <span>File fisik dokumen ini sudah tidak ditemukan di folder <code>uploads</code>. Menghapus dokumen akan membersihkan metadata yang tersisa di database.</span>
        </div>
    <?php endif; ?>

    <div class="alert alert--danger" role="alert">
        <?= ikon("alert-triangle", 18) ?>
        <span>Setelah dikonfirmasi, dokumen dan file fisiknya tidak dapat dikembalikan.</span>
    </div>

    <form method="post" action="<?= e($base) ?>files/hapus.php" class="confirm-actions">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $dokumen["id"] ?>">
        <a class="btn btn--outline btn--lg" href="<?= e($base) ?>files/detail.php?id=<?= (int) $dokumen["id"] ?>"><?= ikon("arrow-left", 16) ?> Batal</a>
        <button type="submit" class="btn btn--danger btn--lg"><?= ikon("trash", 16) ?> Ya, Hapus Permanen</button>
    </form>
</div>

<?php include dirname(__DIR__) . "/templates/footer.php"; ?>
