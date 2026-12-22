<?php
/**
 * EduDocs - Daftar Dokumen
 * Pencarian, filter kategori/tipe/pemilik, dan pagination.
 * Admin melihat seluruh dokumen; pengguna hanya dokumen miliknya.
 */
require_once dirname(__DIR__) . "/config/koneksi.php";

$user = wajib_login($conn);
$admin = is_admin($user);
$uid = (int) $user["id"];
$base = app_base();

$q              = trim((string) ($_GET["q"] ?? ""));
$kategoriFilter = trim((string) ($_GET["kategori"] ?? ""));
$tipeFilter     = trim((string) ($_GET["tipe"] ?? ""));
$pemilikFilter  = $admin ? trim((string) ($_GET["pemilik"] ?? "")) : "";
$hal            = max(1, (int) ($_GET["hal"] ?? 1));

if (mb_strlen($q) > 100) {
    $q = mb_substr($q, 0, 100);
}
$kategoriList = daftar_kategori($conn);
$grupTipe = grup_tipe();
if ($tipeFilter !== "" && !isset($grupTipe[$tipeFilter])) {
    $tipeFilter = "";
}
if ($kategoriFilter !== "" && !ctype_digit($kategoriFilter)) {
    $kategoriFilter = "";
}
if ($pemilikFilter !== "" && !ctype_digit($pemilikFilter)) {
    $pemilikFilter = "";
}

$where = [];
$types = "";
$params = [];

if (!$admin) {
    $where[] = "f.user_id = ?";
    $types .= "i";
    $params[] = $uid;
} elseif ($pemilikFilter !== "") {
    $where[] = "f.user_id = ?";
    $types .= "i";
    $params[] = (int) $pemilikFilter;
}
if ($kategoriFilter !== "") {
    $where[] = "f.category_id = ?";
    $types .= "i";
    $params[] = (int) $kategoriFilter;
}
if ($tipeFilter !== "") {
    $exts = $grupTipe[$tipeFilter]["ext"];
    $tanda = implode(",", array_fill(0, count($exts), "?"));
    $where[] = "LOWER(SUBSTRING_INDEX(f.nama_file, '.', -1)) IN ($tanda)";
    $types .= str_repeat("s", count($exts));
    foreach ($exts as $ex) {
        $params[] = $ex;
    }
}
if ($q !== "") {
    $like = "%" . like_escape($q) . "%";
    $where[] = "(f.nama_dokumen LIKE ? OR f.nama_asli LIKE ? OR f.nama_file LIKE ? OR f.mata_kuliah LIKE ? OR f.deskripsi LIKE ?)";
    $types .= "sssss";
    array_push($params, $like, $like, $like, $like, $like);
}

$whereSql = $where ? " WHERE " . implode(" AND ", $where) : "";

$total = (int) (db_one($conn, "SELECT COUNT(*) AS n FROM files f" . $whereSql, $types, ...$params)["n"] ?? 0);
$perHalaman = 8;
$totalHalaman = max(1, (int) ceil($total / $perHalaman));
if ($hal > $totalHalaman) {
    $hal = $totalHalaman;
}
$offset = ($hal - 1) * $perHalaman;

$dokumen = db_all(
    $conn,
    "SELECT f.*, u.nama AS nama_pemilik, u.username AS username_pemilik, COALESCE(c.nama, f.kategori) AS nama_kategori
     FROM files f
     JOIN users u ON u.id = f.user_id
     LEFT JOIN categories c ON c.id = f.category_id
     $whereSql
     ORDER BY f.tanggal_upload DESC, f.id DESC
     LIMIT ? OFFSET ?",
    $types . "ii",
    ...array_merge($params, [$perHalaman, $offset])
);

$pemilikList = $admin ? db_all($conn, "SELECT id, nama, username FROM users ORDER BY nama ASC") : [];
$adaFilter = $q !== "" || $kategoriFilter !== "" || $tipeFilter !== "" || $pemilikFilter !== "";
$awal = $total > 0 ? $offset + 1 : 0;
$akhir = min($offset + $perHalaman, $total);

$buatUrl = function (array $ubah = []) use ($base, $q, $kategoriFilter, $tipeFilter, $pemilikFilter, $hal): string {
    $param = array_merge([
        "q"        => $q,
        "kategori" => $kategoriFilter,
        "tipe"     => $tipeFilter,
        "pemilik"  => $pemilikFilter,
        "hal"      => $hal,
    ], $ubah);
    foreach ($param as $k => $v) {
        if ($v === "" || $v === null) {
            unset($param[$k]);
        }
    }
    return $base . "files/index.php" . ($param ? "?" . http_build_query($param) : "");
};

$halaman_aktif = "dokumen";
$eyebrow = "Dokumen";
$judul = $admin ? "Semua Dokumen" : "Dokumen Saya";
$judul_halaman = $judul . " - EduDocs";

include dirname(__DIR__) . "/templates/header.php";
?>

<div class="page-head">
    <div>
        <h1><?= e($judul) ?></h1>
        <p>
            <?= $admin
                ? "Kelola seluruh dokumen yang diunggah oleh semua pengguna. Gunakan pencarian dan filter untuk menemukan dokumen dengan cepat."
                : "Daftar dokumen yang Anda unggah. Cari berdasarkan nama, kategori, tipe file, atau mata kuliah." ?>
        </p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="<?= e($base) ?>files/upload.php"><?= ikon("upload", 16) ?> Upload Dokumen</a>
    </div>
</div>

<div class="card mb-20">
    <form method="get" action="<?= e($base) ?>files/index.php" class="filter-form" role="search">
        <div class="filter-field filter-field--search">
            <label for="q">Cari Dokumen</label>
            <div class="input-icon">
                <?= ikon("search", 16) ?>
                <input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama dokumen, file, mata kuliah, deskripsi..." maxlength="100">
            </div>
        </div>

        <div class="filter-field">
            <label for="kategori">Kategori</label>
            <select class="form-control" id="kategori" name="kategori">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriList as $k): ?>
                    <option value="<?= (int) $k["id"] ?>"<?= $kategoriFilter === (string) $k["id"] ? " selected" : "" ?>><?= e($k["nama"]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-field">
            <label for="tipe">Tipe File</label>
            <select class="form-control" id="tipe" name="tipe">
                <option value="">Semua Tipe</option>
                <?php foreach ($grupTipe as $kode => $info): ?>
                    <option value="<?= e($kode) ?>"<?= $tipeFilter === $kode ? " selected" : "" ?>><?= e($info["label"]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ($admin): ?>
            <div class="filter-field">
                <label for="pemilik">Pemilik</label>
                <select class="form-control" id="pemilik" name="pemilik">
                    <option value="">Semua Pengguna</option>
                    <?php foreach ($pemilikList as $u): ?>
                        <option value="<?= (int) $u["id"] ?>"<?= $pemilikFilter === (string) $u["id"] ? " selected" : "" ?>><?= e($u["nama"]) ?> (@<?= e($u["username"]) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="filter-actions">
            <button type="submit" class="btn"><?= ikon("filter", 15) ?> Terapkan</button>
            <a class="btn btn--outline" href="<?= e($base) ?>files/index.php">Reset</a>
        </div>
    </form>

    <div class="filter-result">
        <span>Menampilkan <strong><?= $awal ?>–<?= $akhir ?></strong> dari <strong><?= $total ?></strong> dokumen<?= $adaFilter ? " yang sesuai filter" : "" ?>.</span>
        <?php if ($adaFilter): ?>
            <span>Filter aktif: <?= ikon("filter", 13) ?> <?= e(trim(implode(" · ", array_filter([
                $q !== "" ? 'kata kunci "' . $q . '"' : "",
                $kategoriFilter !== "" ? "kategori" : "",
                $tipeFilter !== "" ? "tipe " . $grupTipe[$tipeFilter]["label"] : "",
                $pemilikFilter !== "" ? "pemilik" : "",
            ])))) ?></span>
        <?php endif; ?>
    </div>
</div>

<div class="card table-card">
    <div class="table-card__head">
        <h2><?= ikon("folder", 18) ?> Daftar Dokumen</h2>
        <span class="text-muted" style="font-size:12px">Halaman <?= $hal ?> dari <?= $totalHalaman ?></span>
    </div>

    <?php if (!$dokumen): ?>
        <div class="empty-state">
            <?= ikon($adaFilter ? "search" : "folder", 46) ?>
            <h3><?= $adaFilter ? "Dokumen tidak ditemukan" : "Belum ada dokumen" ?></h3>
            <p>
                <?= $adaFilter
                    ? "Tidak ada dokumen yang cocok dengan pencarian atau filter yang Anda gunakan. Coba ubah kata kunci atau reset filter."
                    : "Mulai bangun arsip dokumen akademik Anda dengan mengunggah file pertama (PDF, gambar, Word, Excel, atau PowerPoint)." ?>
            </p>
            <?php if ($adaFilter): ?>
                <a class="btn btn--outline" href="<?= e($base) ?>files/index.php"><?= ikon("refresh", 15) ?> Reset Filter</a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= e($base) ?>files/upload.php"><?= ikon("upload", 16) ?> Upload Dokumen</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table--wide">
                <thead>
                    <tr>
                        <th>Nama File</th>
                        <th>Tipe</th>
                        <th>Kategori</th>
                        <th>Mata Kuliah</th>
                        <th>Deskripsi</th>
                        <th>Pemilik</th>
                        <th>Ukuran</th>
                        <th>Tanggal Upload</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dokumen as $d): ?>
                        <?php $ext = ekstensi($d["nama_file"]); ?>
                        <tr>
                            <td class="cell-wrap">
                                <div class="file-cell">
                                    <?= ikon_file($ext) ?>
                                    <div class="file-cell__text">
                                        <strong title="<?= e($d["nama_dokumen"]) ?>"><?= e($d["nama_dokumen"]) ?></strong>
                                        <small title="Nama file asli: <?= e($d["nama_asli"]) ?>"><?= e($d["nama_asli"]) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge--neutral"><?= e(label_tipe($ext)) ?></span></td>
                            <td><span class="badge"><?= e($d["nama_kategori"]) ?></span></td>
                            <td><?= $d["mata_kuliah"] ? e($d["mata_kuliah"]) : '<span class="text-muted">—</span>' ?></td>
                            <td class="cell-desc" title="<?= e((string) ($d["deskripsi"] ?? "")) ?>">
                                <?= ($d["deskripsi"] !== null && trim((string) $d["deskripsi"]) !== "" && $d["deskripsi"] !== "-") ? e(potong_teks((string) $d["deskripsi"], 70)) : '<span class="text-muted">—</span>' ?>
                            </td>
                            <td>
                                <div class="user-cell">
                                    <span class="avatar avatar--sm avatar--soft"><?= e(inisial($d["nama_pemilik"])) ?></span>
                                    <div class="user-cell__text">
                                        <strong><?= e($d["nama_pemilik"]) ?></strong>
                                        <small>@<?= e($d["username_pemilik"]) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="cell-date"><?= e(format_ukuran($d["ukuran"])) ?></td>
                            <td class="cell-date"><?= e(format_tanggal($d["tanggal_upload"])) ?></td>
                            <td class="cell-actions">
                                <div class="table-actions">
                                    <a class="btn btn--outline btn--icon btn--sm" href="<?= e($base) ?>files/detail.php?id=<?= (int) $d["id"] ?>" title="Lihat detail &amp; pratinjau" aria-label="Lihat detail <?= e($d["nama_dokumen"]) ?>"><?= ikon("eye", 15) ?></a>
                                    <a class="btn btn--outline btn--icon btn--sm" href="<?= e($base) ?>files/download.php?id=<?= (int) $d["id"] ?>" title="Unduh dokumen" aria-label="Unduh <?= e($d["nama_dokumen"]) ?>"><?= ikon("download", 15) ?></a>
                                    <?php if ($admin || (int) $d["user_id"] === $uid): ?>
                                        <a class="btn btn--outline btn--icon btn--sm" href="<?= e($base) ?>files/edit.php?id=<?= (int) $d["id"] ?>" title="Edit dokumen" aria-label="Edit <?= e($d["nama_dokumen"]) ?>"><?= ikon("edit", 15) ?></a>
                                        <a class="btn btn--danger-soft btn--icon btn--sm" href="<?= e($base) ?>files/konfirmasi_hapus.php?id=<?= (int) $d["id"] ?>" title="Hapus dokumen" aria-label="Hapus <?= e($d["nama_dokumen"]) ?>"><?= ikon("trash", 15) ?></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalHalaman > 1): ?>
            <div class="table-card__foot">
                <div class="pagination">
                    <span class="pagination__info">Halaman <strong><?= $hal ?></strong> dari <strong><?= $totalHalaman ?></strong> &middot; <?= $perHalaman ?> dokumen per halaman</span>
                    <nav class="pagination__links" aria-label="Navigasi halaman daftar dokumen">
                        <a class="page-link<?= $hal <= 1 ? " is-disabled" : "" ?>" href="<?= e($buatUrl(["hal" => max(1, $hal - 1)])) ?>" aria-label="Halaman sebelumnya"><?= ikon("chevron-left", 15) ?></a>
                        <?php for ($i = max(1, $hal - 2); $i <= min($totalHalaman, $hal + 2); $i++): ?>
                            <a class="page-link<?= $i === $hal ? " is-active" : "" ?>" href="<?= e($buatUrl(["hal" => $i])) ?>"<?= $i === $hal ? ' aria-current="page"' : "" ?>><?= $i ?></a>
                        <?php endfor; ?>
                        <a class="page-link<?= $hal >= $totalHalaman ? " is-disabled" : "" ?>" href="<?= e($buatUrl(["hal" => min($totalHalaman, $hal + 1)])) ?>" aria-label="Halaman berikutnya"><?= ikon("chevron-right", 15) ?></a>
                    </nav>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__) . "/templates/footer.php"; ?>
