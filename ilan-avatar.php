<?php
function aris_ilan_avatar($value): string
{
    $fallback = 'admin/admin-avatar.svg';
    $path = str_replace('\\', '/', trim((string)$value));
    $path = preg_replace('~^/?(?:hayvan/|\./)~i', '', $path);
    if ($path === '' || strpos($path, '..') !== false || preg_match('~[:?#\x00-\x1f]~', $path)) return $fallback;
    $root = realpath(__DIR__);
    foreach ([$path, 'uploads/'.$path, 'images/'.$path] as $candidate) {
        $file = realpath(__DIR__.'/'.ltrim($candidate, '/'));
        if ($file === false || !is_file($file) || strpos($file, $root.DIRECTORY_SEPARATOR) !== 0) continue;
        if (!preg_match('~\.(?:jpe?g|png|webp|gif|avif|bmp)$~i', $file)) continue;
        if (@getimagesize($file) === false) continue;
        $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($root)+1));
        return implode('/', array_map('rawurlencode', explode('/', $relative))).'?v='.filemtime($file);
    }
    return $fallback;
}
