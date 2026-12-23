<?php
// Shared profile image validation and optimization.
function aris_profil_resim_kaydet(array $f, string $path): void {
    if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) throw new RuntimeException('GD');
    if (($f['error'] ?? -1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'] ?? '') || filesize($f['tmp_name']) > 20 * 1024 * 1024) throw new RuntimeException('UPLOAD');
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0]*$info[1] > 25000000) throw new RuntimeException('FORMAT');
    $im = @imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$im) throw new RuntimeException('FORMAT');
    $scale = min(1, 512/max($info[0], $info[1]));
    $w = max(1,(int)round($info[0]*$scale)); $h = max(1,(int)round($info[1]*$scale));
    $dst = imagecreatetruecolor($w,$h);
    if (!$dst) { imagedestroy($im); throw new RuntimeException('SAVE'); }
    $tmp = null;
    try {
        imagefill($dst,0,0,imagecolorallocate($dst,255,255,255));
        if (!imagecopyresampled($dst,$im,0,0,0,0,$w,$h,$info[0],$info[1])) throw new RuntimeException('SAVE');
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir,0755,true)) throw new RuntimeException('SAVE');
        $tmp = tempnam($dir, 'avatar-');
        if (!$tmp || !imagejpeg($dst,$tmp,85) || !rename($tmp,$path)) throw new RuntimeException('SAVE');
    } finally {
        if ($tmp && is_file($tmp)) @unlink($tmp);
        imagedestroy($im); imagedestroy($dst);
    }
}
