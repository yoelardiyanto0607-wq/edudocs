<?php
/**
 * EduDocs - CAPTCHA Matematika Login (server-side)
 * Soal penjumlahan/pengurangan dibuat acak di server. Jawabannya hanya
 * disimpan di session dan tidak pernah ditulis ke HTML maupun JavaScript.
 */
require_once dirname(__DIR__) . "/config/fungsi.php";
mulai_session();

// Buat soal matematika sederhana, contoh: 12 + 7 = ?
if (random_int(0, 1) === 0) {
    $a = random_int(5, 19);
    $b = random_int(2, 9);
    $soal = $a . " + " . $b . " = ?";
    $jawaban = $a + $b;
} else {
    $a = random_int(11, 20);
    $b = random_int(2, 9);
    $soal = $a . " - " . $b . " = ?";
    $jawaban = $a - $b;
}

$_SESSION["captcha"] = (string) $jawaban;
$_SESSION["captcha_time"] = time();

$w = 200;
$h = 60;

if (!function_exists("imagecreatetruecolor")) {
    header("Content-Type: image/svg+xml; charset=UTF-8");
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">'
        . '<rect width="' . $w . '" height="' . $h . '" rx="9" fill="#F3F6FD"/>'
        . '<text x="' . ($w / 2) . '" y="39" text-anchor="middle" font-family="Arial, sans-serif" font-size="28" font-weight="700" fill="#14213D">' . e($soal) . '</text>'
        . '</svg>';
    exit;
}

$img = imagecreatetruecolor($w, $h);
$bg = imagecolorallocate($img, 243, 246, 253);
imagefilledrectangle($img, 0, 0, $w, $h, $bg);

// Garis & titik pengganggu (warna lembut, tidak mengganggu keterbacaan)
for ($i = 0; $i < 5; $i++) {
    $garis = imagecolorallocatealpha($img, random_int(130, 180), random_int(150, 195), random_int(200, 240), 74);
    imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $garis);
}
for ($i = 0; $i < 240; $i++) {
    $titik = imagecolorallocatealpha($img, random_int(110, 190), random_int(140, 200), random_int(190, 245), 72);
    imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $titik);
}

// Gambar setiap karakter pada tile terpisah, diputar, lalu disalin ke kanvas
$karakter = str_split($soal);
$jumlah = count($karakter);
$lebarSel = 17;
$mulaiX = (int) floor(($w - ($jumlah * $lebarSel)) / 2);

for ($i = 0; $i < $jumlah; $i++) {
    $ch = $karakter[$i];
    if ($ch === " ") {
        continue;
    }
    $tile = imagecreatetruecolor(20, 26);
    $transparan = imagecolorallocatealpha($tile, 0, 0, 0, 127);
    imagefill($tile, 0, 0, $transparan);
    imagealphablending($tile, false);
    imagesavealpha($tile, true);
    $warnaChar = imagecolorallocatealpha($tile, random_int(15, 40), random_int(35, 65), random_int(100, 165), 0);
    imagestring($tile, 5, 5, 5, $ch, $warnaChar);
    $rotasi = imagerotate($tile, random_int(-12, 12), $transparan);
    if ($rotasi !== false) {
        imagecopyresized(
            $img,
            $rotasi,
            $mulaiX + $i * $lebarSel,
            15 + random_int(-2, 2),
            0,
            0,
            18,
            28,
            imagesx($rotasi),
            imagesy($rotasi)
        );
        imagedestroy($rotasi);
    }
    imagedestroy($tile);
}

// Bingkai tipis
$bingkai = imagecolorallocate($img, 231, 236, 244);
imagerectangle($img, 0, 0, $w - 1, $h - 1, $bingkai);

header("Content-Type: image/png");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("X-Content-Type-Options: nosniff");
imagepng($img);
imagedestroy($img);
