<?php
session_start();
require_once __DIR__ . "/../aris-guvenlik.php";

require_once __DIR__ . "/admin-dil.php";

if (!isset($_SESSION["admin"])) {
    header("Location: admin-giris.php");
    exit();
}

require_once __DIR__ . "/../baglanti.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: admin-panel.php");
    exit();
}

aris_csrf_check();

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

$bildirim = admin_t("Geçersiz ilan numarası.");

if ($id && $id > 0) {
    $sql = "UPDATE ilanlar
            SET durum = 'Onaylandı',
                red_nedeni = NULL
            WHERE id = ? AND durum = 'Bekliyor'";

    $sorgu = mysqli_prepare($baglanti, $sql);

    mysqli_stmt_bind_param($sorgu, "i", $id);

    if (mysqli_stmt_execute($sorgu)) {
        if (mysqli_stmt_affected_rows($sorgu)>0) { require_once __DIR__.'/../final-ortak.php'; try { $owner=af_rows('SELECT uye_id FROM ilanlar WHERE id=?','i',$id)[0]??null; if($owner) af_notice($owner['uye_id'],$id,'İlan onaylandı','İlanınız yayınlandı.'); } catch(Throwable $e) { error_log('ARIS notice failed'); } }
        if (mysqli_stmt_affected_rows($sorgu)>0) { try { $log=$baglanti->prepare("INSERT INTO aris_log(admin,islem) VALUES(?,?)"); $actor=(string)$_SESSION["admin"]; $event="onayla #".$id; $log->bind_param("ss",$actor,$event); $log->execute(); $log->close(); } catch (Throwable $e) { error_log("ARIS audit write failed"); } }
        $bildirim = mysqli_stmt_affected_rows($sorgu) > 0
            ? admin_t("İlan başarıyla onaylandı.")
            : admin_t("İlan bulunamadı veya zaten değerlendirilmiş.");
    } else {
        $bildirim = admin_t("İlan onaylanamadı.");
    }

    mysqli_stmt_close($sorgu);
}

$_SESSION["ilan_bildirimi"] = $bildirim;

header("Location: admin-panel.php", true, 303);
exit();