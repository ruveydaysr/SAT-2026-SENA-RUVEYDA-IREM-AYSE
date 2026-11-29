<?php

session_start();
unset(
    $_SESSION['admin'],
    $_SESSION['admin_profil_csrf'],
    $_SESSION['admin_profil_basari'],
    $_SESSION['anasayfa_token'],
    $_SESSION['anasayfa_bildirim'],
    $_SESSION['basvuru_token'],
    $_SESSION['basvuru_bildirimi'],
    $_SESSION['ilan_bildirimi'],
    $_SESSION['aris_kod']['admin']
);
session_write_close();

header('Location: admin-giris.php');
exit();
