<?php
function aris_csrf_field(): string {
    if (empty($_SESSION['aris_csrf'])) $_SESSION['aris_csrf'] = bin2hex(random_bytes(32));
    return '<input type="hidden" name="aris_csrf" value="'.htmlspecialchars($_SESSION['aris_csrf'], ENT_QUOTES, 'UTF-8').'">';
}
function aris_csrf_check(): void {
    $token = $_POST['aris_csrf'] ?? null;
    if (!is_string($token) || empty($_SESSION['aris_csrf']) || !hash_equals($_SESSION['aris_csrf'], $token)) {
        http_response_code(403); exit('Gecersiz istek / Invalid request');
    }
}
