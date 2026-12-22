<?php
/**
 * EduDocs - Riwayat Aktivitas
 * Admin melihat seluruh aktivitas; pengguna hanya aktivitasnya sendiri.
 */
require_once __DIR__ . "/config/koneksi.php";

$user = wajib_login($conn);
$admin = is_admin($user);
$uid = (int) $user["id"];
$base = app_base();

$pilihanAksi = [
    ""           => "Semua Aktivitas",
    "login"      => "Login",
    "logout"     => "Logout",
    "registrasi" => "Registrasi",
    "upload"     => "Upload Dokumen",
    "download"   => "Download Dokumen",
    "edit"       => "Edit Dokumen",
    "hapus"      => "Hapus Dokumen",
    "kategori"   => "Kelola Kategori",
    "pengguna"   => "Kelola Pengguna",
    "profil"     => "Profil",
];
$infoAksi = [
    "login"      => ["Login", "log-out", "aktivitas-ikon--login"],
    "logout"     => ["Logout", "log-out", "aktivitas-ikon--login"],
    "registrasi" => ["Registrasi", "user-plus", "aktivitas-ikon--registrasi"],
    "upload"     => ["Upload", "upload", "aktivitas-ikon--upload"],
    "download"   => ["Download", "download", "aktivitas-ikon--download"],
    "edit"       => ["Edit", "edit", "aktivitas-ikon--edit"],
    "hapus"      => ["Hapus", "trash", "aktivitas-ikon--hapus"],
    "kategori"   => ["Kategori", "tag", "aktivitas-ikon--edit"],
    "pengguna"   => ["Pengguna", "users", "aktivitas-ikon--login"],
    "profil"     => ["Profil", "user", "aktivitas-ikon--edit"],
];

$aksiFilter = trim((string) ($_GET["aksi"] ?? ""));
if ($aksiFilter !== "" && !array_key_exists($aksiFilter, $pilihanAksi)) {
    $aksiFilter = "";
}
$hal = max(1, (int) ($_GET["hal"] ?? 1));

$where = [];
$types = "";
$params = [];
if (!$admin) {
    $where[] = "a.user_id = ?";
    $types .= "i";
    $params[] = $uid;
}
if ($aksiFilter !== "") {
    $where[] = "a.aksi = ?";
    $types .= "s";
    $params[] = $aksiFilter;
}
$whereSql = $where ? " WHERE " . implode(" AND ", $where) : "";

$total = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM activity_logs a" . $whereSql, $types, ...$params)["n"] ?? 0);
$perHalaman = 12;
$totalHalaman = max(1, (int) ceil($total / $perHalaman));
if ($hal > $totalHalaman) {
    $hal = $totalHalaman;
}
$offset = ($hal - 1) * $perHalaman;

$daftar = db_all(
    $conn,
    "SELECT a.id, a.aksi, a.deskripsi, a.created_at, u.nama AS nama_pengguna, u.username AS username_pengguna
     FROM activity_logs a
     LEFT JOIN users u ON u.id = a.user_id
     $whereSql
     ORDER BY a.id DESC
     LIMIT ? OFFSET ?",
    $types . "ii",
    ...array_merge($params, [$perHalaman, $offset])
);

$buatUrl = function (array $ubah = []) use ($base, $aksiFilter, $hal): string {
    $param = array_merge(["aksi" => $aksiFilter, "hal" => $hal], $ubah);
    foreach ($param as $k => $v) {
        if ($v === "" || $v === null) {
            unset($param[$k]);
        }
    }
    return $base . "aktivitas.php" . ($param ? "?" . http_build_query($param) : "");
};

$awal = $total > 0 ? $offset + 1 : 0;
$akhir = min($offset + $perHalaman, $total);
$labelFilter = $pilihanAksi[$aksiFilter] ?? "Semua Aktivitas";

$halaman_aktif = "aktivitas";
$eyebrow = "Akun";
$judul = "Riwayat Aktivitas";
$judul_halaman = "Riwayat Aktivitas - EduDocs";

include __DIR__ . "/templates/header.php";
?>

<div class="page-head">
    <div>
        <h1>Riwayat Aktivitas</h1>
        <p>
            <?= $admin
                ? "Pantau seluruh aktivitas pengguna: login, upload, download, edit, hapus dokumen, hingga pengelolaan kategori dan pengguna."
                : "Pantau riwayat aktivitas akun Anda: login, upload, download, edit, dan hapus dokumen." ?>
        </p>
    </div>
</div>

<div class="card mb-20">
    <form method="get" action="<?= e($base) ?>aktivitas.php" class="filter-form">
        <div class="filter-field">
            <label for="aksi">Jenis Aktivitas</label>
            <select class="form-control" id="aksi" name="aksi">
                <?php foreach ($pilihanAksi as $kode => $label): ?>
                    <option value="<?= e($kode) ?>"<?= $aksiFilter === $kode ? " selected" : "" ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn"><?= ikon("filter", 15) ?> Terapkan</button>
            <a class="btn btn--outline" href="<?= e($base) ?>aktivitas.php">Reset</a>
        </div>
    </form>
    <div class="filter-result">
        <span>Menampilkan <strong><?= $awal ?>–<?= $akhir ?></strong> dari <strong><?= $total ?></strong> aktivitas.</span>
        <span>Filter aktif: <?= ikon("filter", 13) ?> <?= e($labelFilter) ?><?= $admin ? "" : " (milik saya)" ?></span>
    </div>
</div>

<div class="card table-card">
    <div class="table-card__head">
        <h2><?= ikon("clock", 18) ?> Catatan Aktivitas</h2>
        <span class="text-muted" style="font-size:12px">Halaman <?= $hal ?> dari <?= $totalHalaman ?></span>
    </div>

    <?php if (!$daftar): ?>
        <div class="empty-state">
            <?= ikon("clock", 46) ?>
            <h3>Belum ada aktivitas</h3>
            <p>Belum ada catatan aktivitas untuk filter yang dipilih. Aktivitas akan tercatat otomatis saat pengguna melakukan login, upload, download, edit, atau hapus dokumen.</p>
            <?php if ($aksiFilter !== ""): ?>
                <a class="btn btn--outline" href="<?= e($base) ?>aktivitas.php"><?= ikon("refresh", 15) ?> Tampilkan Semua</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Waktu</th>
                        <?php if ($admin): ?><th>Pengguna</th><?php endif; ?>
                        <th>Aksi</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $i => $a): ?>
                        <?php $info = $infoAksi[$a["aksi"]] ?? [ucfirst($a["aksi"]), "info", ""]; ?>
                        <tr>
                            <td class="cell-num"><?= $offset + $i + 1 ?></td>
                            <td class="cell-date text-nowrap"><?= e(format_tanggal($a["created_at"], true)) ?></td>
                            <?php if ($admin): ?>
                                <td>
                                    <?php if ($a["nama_pengguna"]): ?>
                                        <div class="user-cell">
                                            <span class="avatar avatar--sm avatar--soft"><?= e(inisial($a["nama_pengguna"])) ?></span>
                                            <div class="user-cell__text">
                                                <strong><?= e($a["nama_pengguna"]) ?></strong>
                                                <small>@<?= e($a["username_pengguna"]) ?></small>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">Akun dihapus</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td>
                                <span class="aktivitas-aksi">
                                    <span class="aktivitas-ikon <?= e($info[2]) ?>"><?= ikon($info[1], 15) ?></span>
                                    <?= e($info[0]) ?>
                                </span>
                            </td>
                            <td class="cell-wrap" style="white-space:normal;min-width:220px"><?= e($a["deskripsi"]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalHalaman > 1): ?>
            <div class="table-card__foot">
                <div class="pagination">
                    <span class="pagination__info">Halaman <strong><?= $hal ?></strong> dari <strong><?= $totalHalaman ?></strong> &middot; <?= $perHalaman ?> aktivitas per halaman</span>
                    <nav class="pagination__links" aria-label="Navigasi halaman riwayat aktivitas">
                        <a class="page-link<?= $hal <= 1 ? " is-disabled" : "" ?>" href="<?= e($buatUrl(["hal" => max(1, $hal - 1)])) ?>" aria-label="Halaman sebelumnya"><?= ikon("chevron-left", 15) ?></a>
                        <?php for ($p = max(1, $hal - 2); $p <= min($totalHalaman, $hal + 2); $p++): ?>
                            <a class="page-link<?= $p === $hal ? " is-active" : "" ?>" href="<?= e($buatUrl(["hal" => $p])) ?>"<?= $p === $hal ? ' aria-current="page"' : "" ?>><?= $p ?></a>
                        <?php endfor; ?>
                        <a class="page-link<?= $hal >= $totalHalaman ? " is-disabled" : "" ?>" href="<?= e($buatUrl(["hal" => min($totalHalaman, $hal + 1)])) ?>" aria-label="Halaman berikutnya"><?= ikon("chevron-right", 15) ?></a>
                    </nav>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . "/templates/footer.php"; ?>
