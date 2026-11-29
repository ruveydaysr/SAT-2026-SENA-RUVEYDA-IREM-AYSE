<?php

session_start();
require_once __DIR__ . '/uye-oturumu.php';

uye_oturumunu_temizle();
session_write_close();

header('Location: index.php');
exit();
