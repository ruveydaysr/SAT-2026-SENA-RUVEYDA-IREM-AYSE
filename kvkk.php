<?php
session_start();
if (!empty($_SESSION["uye_id"])) {
    require_once __DIR__ . "/baglanti.php";
}

if (in_array($_GET["lang"] ?? null, ["tr", "en"], true)) {
    $_SESSION["dil"] = $_GET["lang"];
    header("Location: kvkk.php");
    exit();
}

$dil = ($_SESSION["dil"] ?? "tr") === "en" ? "en" : "tr";
$baslik = $dil === "en" ? "Personal Data Notice" : "KVKK Aydınlatma Metni";

?>
<!DOCTYPE html>
<html lang="<?= $dil ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $baslik ?> | Aris Pati Yuvası</title>
    <link rel="stylesheet" href="site-ust.css">
    <link rel="stylesheet" href="site-alt.css">
    <style>
        body { margin: 0; font-family: system-ui, sans-serif; }
        .kvkk-metin { max-width: 760px; margin: 2rem auto 3rem; padding: 0 1rem; line-height: 1.65; }
        .kvkk-metin h2 { font-size: 1.2rem; margin-top: 1.65rem; }
    </style>
<style id="aris-ortak-arka-plan">html body { background-color: #f5f0e6 !important; }</style>
</head>
<body>
<?php require __DIR__ . "/site-ust.php"; ?>
<main class="kvkk-metin">
    <h1><?= $baslik ?></h1>
    <?php require __DIR__ . "/kvkk-metin.php"; ?>
</main>
<?php require __DIR__ . "/site-alt.php"; ?>
</body>
</html>
