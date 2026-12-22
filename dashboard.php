<?php
/**
 * EduDocs - Dashboard (Admin & Pengguna)
 * Seluruh angka dihitung langsung dari database sesuai hak akses.
 */
require_once __DIR__ . "/config/koneksi.php";

$user = wajib_login($conn);
$admin = is_admin($user);
$uid = (int) $user["id"];

if ($admin) {
    $totalDokumen  = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM files")["n"] ?? 0);
    $totalPengguna = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM users")["n"] ?? 0);
    $totalAdmin    = hitung_admin($conn);
    $totalKategori = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM categories")["n"] ?? 0);
    $totalStorage  = (int) (db_one($conn, "SELECT COALESCE(SUM(ukuran), 0) AS n FROM files")["n"] ?? 0);
    $dokumenSaya   = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM files WHERE user_id = ?", "i", $uid)["n"] ?? 0);

    $recentDocs = db_all(
        $conn,
        "SELECT f.id, f.nama_dokumen, f.nama_asli, f.nama_file, f.tanggal_upload, f.ukuran, f.kategori, f.mata_kuliah,
                COALESCE(c.nama, f.kategori) AS nama_kategori, u.nama AS nama_pemilik
         FROM files f
         JOIN users u ON u.id = f.user_id
         LEFT JOIN categories c ON c.id = f.category_id
         ORDER BY f.tanggal_upload DESC, f.id DESC
         LIMIT 5"
    );

    $distribusi = db_all(
        $conn,
        "SELECT COALESCE(c.nama, f.kategori) AS nama, COUNT(*) AS jumlah
         FROM files f
         LEFT JOIN categories c ON c.id = f.category_id
         GROUP BY COALESCE(c.nama, f.kategori)
         ORDER BY jumlah DESC, COALESCE(c.nama, f.kategori) ASC
         LIMIT 5"
    );

    $aktivitas = db_all(
        $conn,
        "SELECT a.aksi, a.deskripsi, a.created_at, u.nama AS nama_pengguna
         FROM activity_logs a
         LEFT JOIN users u ON u.id = a.user_id
         ORDER BY a.id DESC
         LIMIT 6"
    );
} else {
    $dokumenSaya   = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM files WHERE user_id = ?", "i", $uid)["n"] ?? 0);
    $totalDokumenSistem = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM files")["n"] ?? 0);
    $storageSaya   = (int) (db_one($conn, "SELECT COALESCE(SUM(ukuran), 0) AS n FROM files WHERE user_id = ?", "i", $uid)["n"] ?? 0);
    $aktivitasSaya = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM activity_logs WHERE user_id = ?", "i", $uid)["n"] ?? 0);

    $recentDocs = db_all(
        $conn,
        "SELECT f.id, f.nama_dokumen, f.nama_asli, f.nama_file, f.tanggal_upload, f.ukuran, f.kategori, f.mata_kuliah,
                COALESCE(c.nama, f.kategori) AS nama_kategori, u.nama AS nama_pemilik
         FROM files f
         JOIN users u ON u.id = f.user_id
         LEFT JOIN categories c ON c.id = f.category_id
         WHERE f.user_id = ?
         ORDER BY f.tanggal_upload DESC, f.id DESC
         LIMIT 5",
        "i",
        $uid
    );

    $distribusi = db_all(
        $conn,
        "SELECT COALESCE(c.nama, f.kategori) AS nama, COUNT(*) AS jumlah
         FROM files f
         LEFT JOIN categories c ON c.id = f.category_id
         WHERE f.user_id = ?
         GROUP BY COALESCE(c.nama, f.kategori)
         ORDER BY jumlah DESC, COALESCE(c.nama, f.kategori) ASC
         LIMIT 5",
        "i",
        $uid
    );

    $aktivitas = db_all(
        $conn,
        "SELECT a.aksi, a.deskripsi, a.created_at, u.nama AS nama_pengguna
         FROM activity_logs a
         LEFT JOIN users u ON u.id = a.user_id
         WHERE a.user_id = ?
         ORDER BY a.id DESC
         LIMIT 6",
        "i",
        $uid
    );
}

$jam = (int) date("H");
$sapaan = $jam < 11 ? "Selamat pagi" : ($jam < 15 ? "Selamat siang" : ($jam < 18 ? "Selamat sore" : "Selamat malam"));

$maksDistribusi = 0;
foreach ($distribusi as $d) {
    $maksDistribusi = max($maksDistribusi, (int) $d["jumlah"]);
}
$warnaBar = ["", " bar-fill--green", " bar-fill--violet", " bar-fill--amber", " bar-fill--rose"];

$ikonAksi = [
    "upload"     => ["upload", "aktivitas-ikon--upload"],
    "download"   => ["download", "aktivitas-ikon--download"],
    "edit"       => ["edit", "aktivitas-ikon--edit"],
    "hapus"      => ["trash", "aktivitas-ikon--hapus"],
    "login"      => ["log-out", "aktivitas-ikon--login"],
    "logout"     => ["log-out", "aktivitas-ikon--login"],
    "registrasi" => ["user-plus", "aktivitas-ikon--registrasi"],
    "kategori"   => ["tag", "aktivitas-ikon--edit"],
    "pengguna"   => ["users", "aktivitas-ikon--login"],
    "profil"     => ["user", "aktivitas-ikon--edit"],
];

$halaman_aktif = "dashboard";
$eyebrow = "Dashboard";
$judul = $admin ? "Dashboard Admin" : "Dashboard Saya";
$judul_halaman = "Dashboard - EduDocs";

include __DIR__ . "/templates/header.php";
?>

<div class="hero">
    <div class="hero__content">
        <span class="hero__eyebrow"><?= ikon("sparkle", 13) ?> <?= $admin ? "Panel Administrator" : "Ruang Kerja Pribadi" ?></span>
        <h2><?= e($sapaan) ?>, <?= e($user["nama"]) ?>!</h2>
        <p>
            <?php if ($admin): ?>
                Anda masuk sebagai Administrator. Pantau seluruh dokumen, pengguna, kategori, dan aktivitas sistem EduDocs dari satu panel.
            <?php else: ?>
                Kelola dokumen akademik Anda dengan mudah. Unggah file baru, temukan dokumen dengan cepat, dan pantau aktivitas akun Anda.
            <?php endif; ?>
        </p>
        <div class="hero__actions">
            <a class="btn btn--white" href="<?= e(app_base()) ?>files/upload.php"><?= ikon("upload", 16) ?> Upload Dokumen</a>
            <a class="btn btn--ghost-light" href="<?= e(app_base()) ?>files/index.php"><?= ikon("folder", 16) ?> <?= $admin ? "Semua Dokumen" : "Dokumen Saya" ?></a>
        </div>
    </div>
    <div class="hero__art"><?= ikon("book-open", 44) ?></div>
</div>

<div class="stats-grid">
    <?php if ($admin): ?>
        <div class="stat-card">
            <div class="stat-card__top"><span class="stat-card__label">Total Dokumen</span><span class="stat-card__icon"><?= ikon("folder", 20) ?></span></div>
            <div class="stat-card__value"><?= number_format($totalDokumen, 0, ",", ".") ?></div>
            <div class="stat-card__meta"><?= number_format($dokumenSaya, 0, ",", ".") ?> dokumen milik Anda</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top"><span class="stat-card__label">Total Pengguna</span><span class="stat-card__icon stat-card__icon--violet"><?= ikon("users", 20) ?></span></div>
            <div class="stat-card__value"><?= number_format($totalPengguna, 0, ",", ".") ?></div>
            <div class="stat-card__meta"><?= number_format($totalAdmin, 0, ",", ".") ?> administrator &middot; <?= number_format(max(0, $totalPengguna - $totalAdmin), 0, ",", ".") ?> pengguna</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top"><span class="stat-card__label">Kategori Dokumen</span><span class="stat-card__icon stat-card__icon--amber"><?= ikon("tag", 20) ?></span></div>
            <div class="stat-card__value"><?= number_format($totalKategori, 0, ",", ".") ?></div>
            <div class="stat-card__meta">Kategori aktif untuk klasifikasi file</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top"><span class="stat-card__label">Penyimpanan Terpakai</span><span class="stat-card__icon stat-card__icon--green"><?= ikon("hard-drive", 20) ?></span></div>
            <div class="stat-card__value"><?= e(format_ukuran($totalStorage)) ?></div>
            <div class="stat-card__meta">Total ukuran seluruh dokumen tersimpan</div>
        </div>
    <?php else: ?>
        <div class="stat-card">
            <div class="stat-card__top"><span class="stat-card__label">Dokumen Saya</span><span class="stat-card__icon"><?= ikon("folder", 20) ?></span></div>
            <div class="stat-card__value"><?= number_format($dokumenSaya, 0, ",", ".") ?></div>
            <div class="stat-card__meta">Dokumen yang Anda unggah</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top"><span class="stat-card__label">Total File Tersimpan</span><span class="stat-card__icon stat-card__icon--violet"><?= ikon("hard-drive", 20) ?></span></div>
            <div class="stat-card__value"><?= number_format($totalDokumenSistem, 0, ",", ".") ?></div>
            <div class="stat-card__meta">Seluruh dokumen di sistem EduDocs</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top"><span class="stat-card__label">Penyimpanan Saya</span><span class="stat-card__icon stat-card__icon--green"><?= ikon("folder", 20) ?></span></div>
            <div class="stat-card__value"><?= e(format_ukuran($storageSaya)) ?></div>
            <div class="stat-card__meta">Total ukuran file milik Anda</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top"><span class="stat-card__label">Aktivitas Saya</span><span class="stat-card__icon stat-card__icon--amber"><?= ikon("clock", 20) ?></span></div>
            <div class="stat-card__value"><?= number_format($aktivitasSaya, 0, ",", ".") ?></div>
            <div class="stat-card__meta">Aktivitas tercatat di riwayat akun</div>
        </div>
    <?php endif; ?>
</div>

<div class="dash-grid">
    <div class="dash-col">
        <div class="card table-card">
            <div class="table-card__head">
                <h2><?= ikon("folder", 18) ?> Dokumen Terbaru</h2>
                <a class="btn btn--outline btn--sm" href="<?= e(app_base()) ?>files/index.php">Lihat Semua <?= ikon("arrow-right", 14) ?></a>
            </div>
            <?php if (!$recentDocs): ?>
                <div class="empty-state">
                    <?= ikon("folder", 44) ?>
                    <h3>Belum ada dokumen</h3>
                    <p>Unggah dokumen pertama Anda (PDF, gambar, Word, Excel, atau PowerPoint) untuk mulai membangun arsip akademik.</p>
                    <a class="btn btn-primary" href="<?= e(app_base()) ?>files/upload.php"><?= ikon("upload", 16) ?> Upload Dokumen</a>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table table--compact">
                        <thead>
                            <tr>
                                <th>Dokumen</th>
                                <th>Ukuran</th>
                                <th>Tanggal</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentDocs as $d): ?>
                                <tr>
                                    <td class="cell-wrap">
                                        <div class="file-cell">
                                            <?= ikon_file(ekstensi($d["nama_file"])) ?>
                                            <div class="file-cell__text">
                                                <strong title="<?= e($d["nama_dokumen"]) ?>"><?= e($d["nama_dokumen"]) ?></strong>
                                                <small>
                                                    <?= $admin ? "oleh " . e($d["nama_pemilik"]) . " &middot; " : "" ?><?= e($d["nama_kategori"]) ?><?= $d["mata_kuliah"] ? " &middot; " . e($d["mata_kuliah"]) : "" ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="cell-date"><?= e(format_ukuran($d["ukuran"])) ?></td>
                                    <td class="cell-date"><?= e(format_tanggal($d["tanggal_upload"])) ?></td>
                                    <td class="cell-actions">
                                        <div class="table-actions">
                                            <a class="btn btn--outline btn--icon btn--sm" href="<?= e(app_base()) ?>files/detail.php?id=<?= (int) $d["id"] ?>" title="Lihat detail" aria-label="Lihat detail <?= e($d["nama_dokumen"]) ?>"><?= ikon("eye", 15) ?></a>
                                            <a class="btn btn--outline btn--icon btn--sm" href="<?= e(app_base()) ?>files/download.php?id=<?= (int) $d["id"] ?>" title="Unduh dokumen" aria-label="Unduh <?= e($d["nama_dokumen"]) ?>"><?= ikon("download", 15) ?></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="dash-col">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2><?= ikon("tag", 18) ?> Distribusi Kategori</h2>
                    <p>Sebaran dokumen <?= $admin ? "seluruh pengguna" : "milik Anda" ?> berdasarkan kategori.</p>
                </div>
            </div>
            <?php if (!$distribusi): ?>
                <p class="text-muted" style="font-size:12.5px">Belum ada data dokumen untuk ditampilkan.</p>
            <?php else: ?>
                <div class="bar-list">
                    <?php foreach ($distribusi as $i => $d): ?>
                        <?php $persen = $maksDistribusi > 0 ? (int) round(((int) $d["jumlah"] / $maksDistribusi) * 100) : 0; ?>
                        <div class="bar-row">
                            <div class="bar-row__top">
                                <span><?= e($d["nama"]) ?></span>
                                <strong><?= (int) $d["jumlah"] ?> dokumen</strong>
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill<?= $warnaBar[$i % count($warnaBar)] ?>" style="width: <?= max(4, $persen) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2><?= ikon("clock", 18) ?> Aktivitas Terbaru</h2>
                    <p>Riwayat singkat aktivitas <?= $admin ? "di sistem" : "akun Anda" ?>.</p>
                </div>
                <a class="btn btn--outline btn--sm" href="<?= e(app_base()) ?>aktivitas.php">Semua Riwayat</a>
            </div>
            <?php if (!$aktivitas): ?>
                <p class="text-muted" style="font-size:12.5px">Belum ada aktivitas yang tercatat.</p>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($aktivitas as $a): ?>
                        <?php $info = $ikonAksi[$a["aksi"]] ?? ["info", ""]; ?>
                        <div class="activity-item">
                            <span class="aktivitas-ikon <?= e($info[1]) ?>"><?= ikon($info[0], 15) ?></span>
                            <div class="activity-item__text">
                                <strong><?= e($a["deskripsi"]) ?></strong>
                                <small><?= $admin && $a["nama_pengguna"] ? e($a["nama_pengguna"]) . " &middot; " : "" ?><?= e(format_tanggal($a["created_at"], true)) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . "/templates/footer.php"; ?>
