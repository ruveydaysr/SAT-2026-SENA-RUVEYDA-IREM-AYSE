<?php
function admin_foto_url($id) {
    $id = (int)$id;
    $path = __DIR__ . '/admin-fotograflar/' . $id . '.jpg';
    return $id > 0 && is_file($path) ? 'admin-fotograflar/' . $id . '.jpg?v=' . filemtime($path) : 'admin-avatar.svg';
}
