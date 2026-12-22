<?php
/**
 * Template header aplikasi EduDocs.
 * Variabel yang disiapkan halaman:
 *   $user (array), $judul, $subjudul, $eyebrow, $halaman_aktif, $judul_halaman
 */
$base = app_base();
$judul = $judul ?? "Dashboard";
$subjudul = $subjudul ?? "";
$eyebrow = $eyebrow ?? "EduDocs";
$halaman_aktif = $halaman_aktif ?? "";
$judul_halaman = $judul_halaman ?? ($judul . " - EduDocs");
$admin = is_admin($user);
$flash = flash_get();
$label_peran = $admin ? "Administrator" : "Pengguna";
$ikon_flash = [
    "success" => "check-circle",
    "danger"  => "alert-circle",
    "warning" => "alert-triangle",
    "info"    => "info",
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul_halaman) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e($base) ?>assets/images/favicon.svg">
    <link rel="preload" href="<?= e($base) ?>assets/fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css">
</head>
<body class="app-body">
<a class="skip-link" href="#konten">Lewati ke konten</a>

<div class="app-layout">
    <div class="sidebar-overlay" id="sidebarOverlay" data-sidebar-close></div>

    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
        <div class="sidebar-head">
            <?= logo_edudocs($base . "dashboard.php", "light") ?>
            <button type="button" class="sidebar-close" data-sidebar-close aria-label="Tutup menu"><?= ikon("x", 18) ?></button>
        </div>

        <nav class="sidebar-nav" aria-label="Menu aplikasi">
            <p class="sidebar-label">Menu Utama</p>
            <a class="nav-link<?= $halaman_aktif === "dashboard" ? " is-active" : "" ?>" href="<?= e($base) ?>dashboard.php">
                <?= ikon("dashboard", 18) ?><span>Dashboard</span>
            </a>
            <a class="nav-link<?= $halaman_aktif === "dokumen" ? " is-active" : "" ?>" href="<?= e($base) ?>files/index.php">
                <?= ikon("folder", 18) ?><span><?= $admin ? "Semua Dokumen" : "Dokumen Saya" ?></span>
            </a>
            <a class="nav-link<?= $halaman_aktif === "upload" ? " is-active" : "" ?>" href="<?= e($base) ?>files/upload.php">
                <?= ikon("upload", 18) ?><span>Upload Dokumen</span>
            </a>
            <a class="nav-link<?= $halaman_aktif === "aktivitas" ? " is-active" : "" ?>" href="<?= e($base) ?>aktivitas.php">
                <?= ikon("clock", 18) ?><span>Aktivitas</span>
            </a>

            <?php if ($admin): ?>
                <p class="sidebar-label">Manajemen</p>
                <a class="nav-link<?= $halaman_aktif === "kategori" ? " is-active" : "" ?>" href="<?= e($base) ?>kategori/index.php">
                    <?= ikon("tag", 18) ?><span>Kategori</span>
                </a>
                <a class="nav-link<?= $halaman_aktif === "pengguna" ? " is-active" : "" ?>" href="<?= e($base) ?>pengguna/index.php">
                    <?= ikon("users", 18) ?><span>Pengguna</span>
                </a>
            <?php endif; ?>

            <p class="sidebar-label">Akun</p>
            <a class="nav-link<?= $halaman_aktif === "profil" ? " is-active" : "" ?>" href="<?= e($base) ?>profil.php">
                <?= ikon("user", 18) ?><span>Profil Saya</span>
            </a>
        </nav>

        <div class="sidebar-foot">
            <div class="sidebar-user">
                <span class="avatar"><?= e(inisial($user["nama"])) ?></span>
                <span class="sidebar-user-text">
                    <strong><?= e($user["nama"]) ?></strong>
                    <small><?= e($label_peran) ?></small>
                </span>
            </div>
            <form method="post" action="<?= e($base) ?>auth/logout.php" class="logout-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn-logout btn-block"><?= ikon("log-out", 16) ?><span>Keluar</span></button>
            </form>
        </div>
    </aside>

    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="icon-btn sidebar-toggle" id="sidebarToggle" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">
                    <?= ikon("menu", 20) ?>
                </button>
                <div class="topbar-title">
                    <span class="topbar-eyebrow"><?= e($eyebrow) ?></span>
                    <strong><?= e($judul) ?></strong>
                </div>
            </div>
            <div class="topbar-right">
                <a class="topbar-user" href="<?= e($base) ?>profil.php" title="Buka profil saya">
                    <span class="avatar avatar--sm"><?= e(inisial($user["nama"])) ?></span>
                    <span class="topbar-user-text">
                        <strong><?= e($user["nama"]) ?></strong>
                        <small><?= e($label_peran) ?></small>
                    </span>
                </a>
            </div>
        </header>

        <main class="konten" id="konten">
            <?php if ($flash): ?>
                <div class="alert alert--<?= e($flash["tipe"]) ?>" role="status" data-alert>
                    <?= ikon($ikon_flash[$flash["tipe"]] ?? "info", 18) ?>
                    <span><?= e($flash["pesan"]) ?></span>
                    <button type="button" class="alert-close" data-alert-close aria-label="Tutup notifikasi"><?= ikon("x", 16) ?></button>
                </div>
            <?php endif; ?>
