<?php
/**
 * ============================================================
 *  EduDocs - Pustaka Fungsi Bersama
 *  Session, keamanan (CSRF), query prepared statement, upload,
 *  format tampilan, ikon SVG, dan komponen brand.
 * ============================================================
 */

date_default_timezone_set("Asia/Jakarta");

// Pesan ramah ditampilkan ke pengguna; detail teknis (path/SQL) hanya masuk log server.
ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

const MAKS_UKURAN_FILE = 5 * 1024 * 1024; // 5 MB

/* ------------------------------------------------------------
 * Penanganan error terpusat (pesan ramah, detail masuk log)
 * ------------------------------------------------------------ */
set_exception_handler(function (Throwable $e): void {
    error_log("[EduDocs] " . $e->getMessage() . " @ " . $e->getFile() . ":" . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header("Content-Type: text/html; charset=UTF-8");
    }
    $base = function_exists("app_base") ? app_base() : "/";
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Terjadi Kesalahan - EduDocs</title><link rel="stylesheet" href="' . e($base . "assets/css/style.css") . '"></head><body class="galat-page"><div class="galat-card"><span class="galat-kode">500</span><h1>Terjadi Kesalahan</h1><p>Maaf, sistem mengalami kendala saat memproses permintaan Anda. Silakan muat ulang halaman atau kembali ke dashboard.</p><a class="btn btn-primary" href="' . e($base . "index.php") . '">Kembali ke Beranda</a></div></body></html>';
    exit;
});

/* ------------------------------------------------------------
 * Session & URL dasar
 * ------------------------------------------------------------ */
function app_base(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $docRoot = realpath($_SERVER["DOCUMENT_ROOT"] ?? "");
    $appRoot = realpath(dirname(__DIR__));
    if ($docRoot && $appRoot) {
        $docRoot = str_replace("\\", "/", $docRoot);
        $appRoot = str_replace("\\", "/", $appRoot);
        if (stripos($appRoot, $docRoot) === 0) {
            $rel = trim(substr($appRoot, strlen($docRoot)), "/");
            $base = "/" . ($rel !== "" ? $rel . "/" : "");
            return $base;
        }
    }
    $base = "/";
    return $base;
}

function mulai_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set("session.use_strict_mode", "1");
    session_set_cookie_params([
        "lifetime" => 0,
        "path"     => app_base(),
        "httponly" => true,
        "samesite" => "Lax",
        "secure"   => (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off"),
    ]);
    session_start();
}

function e($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, "UTF-8");
}

function redirect(string $url): void
{
    header("Location: " . $url);
    exit;
}

/* ------------------------------------------------------------
 * Flash message (pesan sekali tampil)
 * ------------------------------------------------------------ */
function flash_set(string $tipe, string $pesan): void
{
    $_SESSION["flash"] = ["tipe" => $tipe, "pesan" => $pesan];
}

function flash_get(): ?array
{
    if (empty($_SESSION["flash"])) {
        return null;
    }
    $flash = $_SESSION["flash"];
    unset($_SESSION["flash"]);
    return $flash;
}

/* ------------------------------------------------------------
 * CSRF Token
 * ------------------------------------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid($token): bool
{
    return is_string($token) && !empty($_SESSION["csrf_token"]) && hash_equals($_SESSION["csrf_token"], $token);
}

function wajib_csrf(): void
{
    if (!csrf_valid($_POST["csrf_token"] ?? null)) {
        tampilkan_galat(403, "Permintaan Tidak Valid", "Sesi keamanan telah kedaluwarsa. Silakan muat ulang halaman lalu coba lagi.");
    }
}

/* ------------------------------------------------------------
 * Query database dengan prepared statement
 * ------------------------------------------------------------ */
function db_stmt($conn, string $sql, string $types = "", array $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== "" && count($params) > 0) {
        $values = array_values($params);
        $refs = [$stmt, &$types];
        foreach ($values as $i => &$value) {
            $refs[] = &$value;
        }
        unset($value);
        call_user_func_array("mysqli_stmt_bind_param", $refs);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

function db_all($conn, string $sql, string $types = "", ...$params): array
{
    $stmt = db_stmt($conn, $sql, $types, $params);
    $result = mysqli_stmt_get_result($stmt);
    $rows = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $rows;
}

function db_one($conn, string $sql, string $types = "", ...$params): ?array
{
    $stmt = db_stmt($conn, $sql, $types, $params);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

function db_exec($conn, string $sql, string $types = "", ...$params): int
{
    $stmt = db_stmt($conn, $sql, $types, $params);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affected;
}

function like_escape(string $teks): string
{
    return str_replace(["\\", "%", "_"], ["\\\\", "\\%", "\\_"], $teks);
}

/* ------------------------------------------------------------
 * Autentikasi & hak akses
 * ------------------------------------------------------------ */
function pengguna_login($conn): ?array
{
    static $dimuat = false;
    static $pengguna = null;

    if ($dimuat) {
        return $pengguna;
    }
    $dimuat = true;

    if (empty($_SESSION["user_id"])) {
        return null;
    }

    $pengguna = db_one(
        $conn,
        "SELECT id, username, email, nama, role, created_at FROM users WHERE id = ?",
        "i",
        (int) $_SESSION["user_id"]
    );

    if (!$pengguna) {
        $_SESSION = [];
        return null;
    }
    return $pengguna;
}

function is_admin(?array $pengguna): bool
{
    return $pengguna !== null && ($pengguna["role"] ?? "") === "admin";
}

function wajib_login($conn): array
{
    $pengguna = pengguna_login($conn);
    if (!$pengguna) {
        flash_set("warning", "Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.");
        redirect(app_base() . "auth/login.php");
    }
    return $pengguna;
}

function wajib_admin($conn): array
{
    $pengguna = wajib_login($conn);
    if (!is_admin($pengguna)) {
        tampilkan_galat(403, "Akses Ditolak", "Halaman ini hanya dapat diakses oleh administrator.", $pengguna);
    }
    return $pengguna;
}

/**
 * Menampilkan halaman galat yang rapi (dengan layout bila pengguna login).
 */
function tampilkan_galat(int $kode, string $judul, string $pesan, ?array $user = null): void
{
    http_response_code($kode);
    $base = app_base();
    $ikon = in_array($kode, [403, 404], true) ? "shield" : "alert-triangle";

    if ($user !== null) {
        $judul_halaman = $judul . " - EduDocs";
        $halaman_aktif = "";
        $eyebrow = "GALAT " . $kode;
        $judul_halaman_atas = $judul;
        $subjudul = $pesan;
        $judul = $judul_halaman_atas;
        include dirname(__DIR__) . "/templates/header.php";
        echo '<div class="card"><div class="empty-state">' . ikon($ikon, 46) . '<h3>' . e($judul) . '</h3><p>' . e($pesan) . '</p><a class="btn btn-primary" href="' . e($base . "dashboard.php") . '">' . ikon("dashboard", 16) . ' Kembali ke Dashboard</a></div></div>';
        include dirname(__DIR__) . "/templates/footer.php";
    } else {
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . e($judul) . ' - EduDocs</title><link rel="stylesheet" href="' . e($base . "assets/css/style.css") . '"></head><body class="galat-page"><div class="galat-card"><span class="galat-kode">' . $kode . '</span><h1>' . e($judul) . '</h1><p>' . e($pesan) . '</p><a class="btn btn-primary" href="' . e($base . "index.php") . '">Kembali ke Beranda</a></div></body></html>';
    }
    exit;
}

/* ------------------------------------------------------------
 * Format tampilan
 * ------------------------------------------------------------ */
function format_ukuran($bytes): string
{
    $bytes = (int) $bytes;
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2, ",", ".") . " GB";
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2, ",", ".") . " MB";
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1, ",", ".") . " KB";
    }
    return $bytes . " B";
}

function format_tanggal(?string $datetime, bool $dengan_jam = false): string
{
    if (!$datetime) {
        return "-";
    }
    $ts = strtotime($datetime);
    if (!$ts) {
        return "-";
    }
    $bulan = [1 => "Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
    $teks = date("d", $ts) . " " . $bulan[(int) date("n", $ts)] . " " . date("Y", $ts);
    return $dengan_jam ? $teks . ", " . date("H.i", $ts) : $teks;
}

function potong_teks(string $teks, int $maks = 60): string
{
    $teks = trim($teks);
    if (mb_strlen($teks) <= $maks) {
        return $teks;
    }
    return mb_substr($teks, 0, $maks - 1) . "…";
}

function inisial(string $nama): string
{
    $nama = trim($nama);
    if ($nama === "") {
        return "?";
    }
    return strtoupper(mb_substr($nama, 0, 1));
}

/* ------------------------------------------------------------
 * Dokumen & file
 * ------------------------------------------------------------ */
function ekstensi(string $nama): string
{
    return strtolower(pathinfo($nama, PATHINFO_EXTENSION));
}

function grup_tipe(): array
{
    return [
        "pdf"        => ["label" => "PDF", "ext" => ["pdf"]],
        "gambar"     => ["label" => "Gambar", "ext" => ["jpg", "jpeg", "png"]],
        "word"       => ["label" => "Word", "ext" => ["doc", "docx"]],
        "excel"      => ["label" => "Excel", "ext" => ["xls", "xlsx"]],
        "presentasi" => ["label" => "Presentasi", "ext" => ["ppt", "pptx"]],
    ];
}

function tipe_dokumen(string $ext): string
{
    foreach (grup_tipe() as $grup => $info) {
        if (in_array($ext, $info["ext"], true)) {
            return $grup;
        }
    }
    return "lainnya";
}

function label_tipe(string $ext): string
{
    foreach (grup_tipe() as $info) {
        if (in_array($ext, $info["ext"], true)) {
            return $info["label"];
        }
    }
    return strtoupper($ext) ?: "File";
}

function ikon_file(string $ext): string
{
    $map = ["pdf" => "file-text", "gambar" => "image", "word" => "file-text", "excel" => "table", "presentasi" => "presentation"];
    $grup = tipe_dokumen($ext);
    return '<span class="file-badge file-badge--' . e($grup) . '">' . ikon($map[$grup] ?? "file", 18) . '</span>';
}

function bisa_dipratinjau(string $ext): bool
{
    return in_array($ext, ["pdf", "jpg", "jpeg", "png"], true);
}

function folder_upload(): string
{
    return dirname(__DIR__) . "/uploads";
}

/**
 * Memeriksa isi asli file (magic bytes / struktur) agar ekstensi palsu ditolak.
 */
function periksa_isi_file(string $tmp, string $ext): bool
{
    $fh = @fopen($tmp, "rb");
    if (!$fh) {
        return false;
    }
    $kepala = fread($fh, 8) ?: "";

    if ($ext === "pdf") {
        fclose($fh);
        return strncmp($kepala, "%PDF-", 5) === 0;
    }

    if (in_array($ext, ["jpg", "jpeg", "png"], true)) {
        fclose($fh);
        $info = @getimagesize($tmp);
        if (!$info) {
            return false;
        }
        $mime = $info["mime"] ?? "";
        return $ext === "png" ? $mime === "image/png" : $mime === "image/jpeg";
    }

    if (in_array($ext, ["docx", "xlsx", "pptx"], true)) {
        $data = stream_get_contents($fh);
        fclose($fh);
        if (strncmp($kepala, "PK\x03\x04", 4) !== 0 || $data === false) {
            return false;
        }
        $penanda = ["docx" => "word/document.xml", "xlsx" => "xl/workbook.xml", "pptx" => "ppt/presentation.xml"][$ext];
        return strpos($data, "[Content_Types].xml") !== false && strpos($data, $penanda) !== false;
    }

    if (in_array($ext, ["doc", "xls", "ppt"], true)) {
        $data = stream_get_contents($fh);
        fclose($fh);
        if ($kepala !== "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" || $data === false) {
            return false;
        }
        $penanda = ["doc" => "WordDocument", "xls" => "Workbook", "ppt" => "PowerPoint Document"][$ext];
        if (strpos($data, mb_convert_encoding($penanda, "UTF-16LE", "UTF-8")) !== false) {
            return true;
        }
        return $ext === "xls" && strpos($data, mb_convert_encoding("Book", "UTF-16LE", "UTF-8")) !== false;
    }

    fclose($fh);
    return false;
}

/**
 * Validasi lengkap file upload: error, ukuran, ekstensi, MIME, dan isi file.
 * @return array{ok: bool, pesan: string, ekstensi?: string, mime?: string, ukuran?: int, nama_asli?: string}
 */
function validasi_upload(array $file): array
{
    if (!isset($file["error"]) || is_array($file["error"])) {
        return ["ok" => false, "pesan" => "Data file tidak valid."];
    }

    $pesan_error = [
        UPLOAD_ERR_INI_SIZE  => "Ukuran file melebihi batas maksimal 5 MB.",
        UPLOAD_ERR_FORM_SIZE => "Ukuran file maksimal 5 MB.",
        UPLOAD_ERR_PARTIAL   => "File hanya terunggah sebagian. Silakan coba lagi.",
        UPLOAD_ERR_NO_FILE   => "Silakan pilih file yang akan diunggah.",
        UPLOAD_ERR_NO_TMP_DIR => "Folder sementara server tidak tersedia.",
        UPLOAD_ERR_CANT_WRITE => "Server gagal menyimpan file.",
        UPLOAD_ERR_EXTENSION => "Unggahan dihentikan oleh ekstensi server.",
    ];
    if ($file["error"] !== UPLOAD_ERR_OK) {
        return ["ok" => false, "pesan" => $pesan_error[$file["error"]] ?? "File gagal diunggah."];
    }
    if (!is_uploaded_file($file["tmp_name"])) {
        return ["ok" => false, "pesan" => "File unggahan tidak valid."];
    }

    $ukuran = (int) $file["size"];
    if ($ukuran <= 0) {
        return ["ok" => false, "pesan" => "Ukuran file tidak valid."];
    }
    if ($ukuran > MAKS_UKURAN_FILE) {
        return ["ok" => false, "pesan" => "Ukuran file maksimal 5 MB."];
    }

    $nama_asli = basename(str_replace("\\", "/", (string) $file["name"]));
    if ($nama_asli === "" || strlen($nama_asli) > 255) {
        return ["ok" => false, "pesan" => "Nama file tidak valid."];
    }

    $ext = ekstensi($nama_asli);
    $mime_map = [
        "pdf"  => ["application/pdf", "application/x-pdf"],
        "jpg"  => ["image/jpeg"],
        "jpeg" => ["image/jpeg"],
        "png"  => ["image/png"],
        "doc"  => ["application/msword", "application/x-ole-storage", "application/cdfv2", "application/vnd.ms-office"],
        "xls"  => ["application/vnd.ms-excel", "application/x-ole-storage", "application/cdfv2", "application/vnd.ms-office"],
        "ppt"  => ["application/vnd.ms-powerpoint", "application/x-ole-storage", "application/cdfv2", "application/vnd.ms-office"],
        "docx" => ["application/vnd.openxmlformats-officedocument.wordprocessingml.document", "application/zip", "application/x-zip-compressed", "application/octet-stream"],
        "xlsx" => ["application/vnd.openxmlformats-officedocument.spreadsheetml.sheet", "application/zip", "application/x-zip-compressed", "application/octet-stream"],
        "pptx" => ["application/vnd.openxmlformats-officedocument.presentationml.presentation", "application/zip", "application/x-zip-compressed", "application/octet-stream"],
    ];

    if (!isset($mime_map[$ext])) {
        return ["ok" => false, "pesan" => "Format file tidak didukung. Gunakan PDF, JPG, JPEG, PNG, DOC, DOCX, XLS, XLSX, PPT, atau PPTX."];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        return ["ok" => false, "pesan" => "Server gagal memeriksa tipe file."];
    }
    $mime = strtolower((string) finfo_file($finfo, $file["tmp_name"]));
    finfo_close($finfo);

    if (!in_array($mime, $mime_map[$ext], true)) {
        return ["ok" => false, "pesan" => "Tipe MIME file (.$ext) tidak sesuai dengan isi file."];
    }
    if (!periksa_isi_file($file["tmp_name"], $ext)) {
        return ["ok" => false, "pesan" => "Isi file tidak sesuai dengan format .$ext. Pastikan file tidak rusak atau dipalsukan."];
    }

    $mime_standar = [
        "pdf"  => "application/pdf",
        "jpg"  => "image/jpeg",
        "jpeg" => "image/jpeg",
        "png"  => "image/png",
        "doc"  => "application/msword",
        "docx" => "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
        "xls"  => "application/vnd.ms-excel",
        "xlsx" => "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
        "ppt"  => "application/vnd.ms-powerpoint",
        "pptx" => "application/vnd.openxmlformats-officedocument.presentationml.presentation",
    ];

    return [
        "ok"        => true,
        "pesan"     => "",
        "ekstensi"  => $ext,
        "mime"      => $mime_standar[$ext],
        "ukuran"    => $ukuran,
        "nama_asli" => $nama_asli,
    ];
}

/**
 * Menyimpan file upload ke folder uploads dengan nama acak yang aman.
 * @return array{ok: bool, pesan: string, nama_file?: string}
 */
function simpan_file_upload(array $file, string $ext): array
{
    $folder = folder_upload();
    if (!is_dir($folder) || !is_writable($folder)) {
        return ["ok" => false, "pesan" => "Folder uploads tidak ditemukan atau tidak dapat ditulisi."];
    }

    $nama_file = bin2hex(random_bytes(16)) . "." . $ext;
    $tujuan = $folder . DIRECTORY_SEPARATOR . $nama_file;

    if (!move_uploaded_file($file["tmp_name"], $tujuan)) {
        return ["ok" => false, "pesan" => "Gagal memindahkan file ke folder uploads."];
    }
    @chmod($tujuan, 0644);
    return ["ok" => true, "pesan" => "", "nama_file" => $nama_file];
}

/**
 * Menyusun header Content-Disposition yang aman (fallback ASCII + filename* UTF-8).
 */
function header_disposisi(string $disposisi, string $nama): string
{
    $bersih = trim(preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/', " ", $nama) ?? "");
    if ($bersih === "") {
        $bersih = "dokumen";
    }
    $ascii = preg_replace('/[^\x20-\x7E]/', "_", $bersih) ?? "dokumen";
    $ascii = trim($ascii) !== "" ? trim($ascii) : "dokumen";
    return "Content-Disposition: " . $disposisi . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($bersih);
}

/**
 * Mencari path fisik file dokumen dengan aman (di dalam folder uploads).
 */
function path_file_dokumen(string $nama_file): ?string
{
    $folder = realpath(folder_upload());
    if (!$folder) {
        return null;
    }
    $nama_file = basename($nama_file);
    $lokasi = realpath($folder . DIRECTORY_SEPARATOR . $nama_file);
    if (!$lokasi || !is_file($lokasi) || dirname($lokasi) !== $folder) {
        return null;
    }
    return $lokasi;
}

/* ------------------------------------------------------------
 * Ikon SVG (gaya garis/Lucide, konsisten di seluruh aplikasi)
 * ------------------------------------------------------------ */
function ikon(string $nama, int $ukuran = 18): string
{
    static $ikon = [
        "dashboard"     => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        "folder"        => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>',
        "upload"        => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>',
        "download"      => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
        "tag"           => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
        "users"         => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        "user"          => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        "user-plus"     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/>',
        "log-out"       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
        "menu"          => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
        "x"             => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        "search"        => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        "filter"        => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        "eye"           => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        "eye-off"       => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>',
        "edit"          => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/>',
        "trash"         => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/>',
        "plus"          => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        "arrow-left"    => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        "arrow-right"   => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        "chevron-left"  => '<path d="m15 18-6-6 6-6"/>',
        "chevron-right" => '<path d="m9 18 6-6-6-6"/>',
        "chevron-down"  => '<path d="m6 9 6 6 6-6"/>',
        "file"          => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/>',
        "file-text"     => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><line x1="10" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/><line x1="16" x2="8" y1="9" y2="9"/>',
        "image"         => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
        "table"         => '<path d="M12 3v18"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/>',
        "presentation"  => '<path d="M2 3h20"/><path d="M21 3v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V3"/><path d="m7 21 5-5 5 5"/>',
        "check-circle"  => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        "alert-circle"  => '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>',
        "alert-triangle" => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        "info"          => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
        "lock"          => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        "shield"        => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
        "hard-drive"    => '<line x1="22" x2="2" y1="12" y2="12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/><line x1="6" x2="6.01" y1="16" y2="16"/><line x1="10" x2="10.01" y1="16" y2="16"/>',
        "clock"         => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        "mail"          => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        "key"           => '<path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>',
        "refresh"       => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
        "save"          => '<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/>',
        "calendar"      => '<rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>',
        "graduation-cap" => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
        "book-open"     => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        "sparkle"       => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/>',
        "star"          => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
    ];

    $isi = $ikon[$nama] ?? $ikon["file"];
    return '<svg class="ikon" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $isi . '</svg>';
}

/* ------------------------------------------------------------
 * Brand / Logo EduDocs (komponen yang sama di semua halaman)
 * ------------------------------------------------------------ */
function logo_edudocs(string $href, string $varian = "dark"): string
{
    $svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m9 15 2 2 4-4"/></svg>';
    return '<a href="' . e($href) . '" class="brand brand--' . e($varian) . '" aria-label="EduDocs - Document Management">'
        . '<span class="brand-mark">' . $svg . '</span>'
        . '<span class="brand-text"><strong>EduDocs</strong><small>Document Management</small></span>'
        . '</a>';
}

/* ------------------------------------------------------------
 * Kategori
 * ------------------------------------------------------------ */
function catat_aktivitas($conn, ?int $user_id, string $aksi, string $deskripsi): void
{
    try {
        db_exec(
            $conn,
            "INSERT INTO activity_logs (user_id, aksi, deskripsi) VALUES (?, ?, ?)",
            "iss",
            $user_id,
            $aksi,
            potong_teks($deskripsi, 240)
        );
    } catch (Throwable $e) {
        // Pencatatan riwayat tidak boleh menggagalkan aksi utama pengguna.
        error_log("[EduDocs] Gagal mencatat aktivitas: " . $e->getMessage());
    }
}

function hitung_admin($conn, ?int $kecuali_id = null): int
{
    if ($kecuali_id === null) {
        $row = db_one($conn, "SELECT COUNT(*) AS jumlah FROM users WHERE role = 'admin'");
    } else {
        $row = db_one($conn, "SELECT COUNT(*) AS jumlah FROM users WHERE role = 'admin' AND id <> ?", "i", $kecuali_id);
    }
    return (int) ($row["jumlah"] ?? 0);
}

function daftar_kategori($conn): array
{
    return db_all($conn, "SELECT id, nama, deskripsi FROM categories ORDER BY nama ASC");
}

/**
 * Mengambil dokumen berdasarkan ID dan memeriksa hak akses pemilik/admin.
 */
function ambil_dokumen_akses($conn, int $id, array $user): array
{
    $dokumen = db_one(
        $conn,
        "SELECT f.*, u.nama AS nama_pemilik, u.username AS username_pemilik,
                COALESCE(c.nama, f.kategori) AS nama_kategori
         FROM files f
         JOIN users u ON u.id = f.user_id
         LEFT JOIN categories c ON c.id = f.category_id
         WHERE f.id = ?",
        "i",
        $id
    );
    if (!$dokumen) {
        tampilkan_galat(404, "Dokumen Tidak Ditemukan", "Dokumen yang Anda cari tidak tersedia atau sudah dihapus.", $user);
    }
    if (!is_admin($user) && (int) $dokumen["user_id"] !== (int) $user["id"]) {
        tampilkan_galat(403, "Akses Ditolak", "Anda tidak memiliki izin untuk mengakses dokumen milik pengguna lain.", $user);
    }
    return $dokumen;
}
