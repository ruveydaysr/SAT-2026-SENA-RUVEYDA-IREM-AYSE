<?php
// Keep the old bookmarked address working without a second management screen.
require_once __DIR__ . '/admin-dil.php';
if (!isset($_SESSION['admin'])) { header('Location: admin-giris.php'); exit; }
header('Location: admin-panel.php?durum=Sahiplendirildi');
exit;
