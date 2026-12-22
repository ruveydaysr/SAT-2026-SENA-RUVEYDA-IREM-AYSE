<?php
$host = getenv('ARIS_DB_HOST') ?: 'localhost';
$user = getenv('ARIS_DB_USER') ?: 'root';
$pass = getenv('ARIS_DB_PASSWORD');
$db = getenv('ARIS_DB_NAME') ?: 'hayvan_sahiplendirme';
try {
    $baglanti = mysqli_connect($host, $user, $pass === false ? '' : $pass, $db);
    if (!$baglanti || !mysqli_set_charset($baglanti, 'utf8mb4')) throw new RuntimeException('DB connection failed');
} catch (Throwable $e) {
    error_log('ARIS: database connection failed');
    http_response_code(503); exit('Veritabanina baglanilamadi.');
}

if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['uye_id'])) {
    $uid=(int)$_SESSION['uye_id'];
    $st=$baglanti->prepare('SELECT uye_id FROM aris_uye_engel WHERE uye_id=?');
    $st->bind_param('i',$uid); $st->execute(); $blocked=$st->get_result()->num_rows>0; $st->close();
    if($blocked){unset($_SESSION['uye_id'],$_SESSION['uye_adsoyad'],$_SESSION['uye_email']); if(empty($_SESSION['admin'])){http_response_code(403);exit('Hesabınız kısıtlanmıştır.');}}
}
