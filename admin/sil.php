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
    try {
        $sorgu = mysqli_prepare(
            $baglanti,
            "DELETE FROM ilanlar WHERE id = ?"
        );

        if (!$sorgu) {
            $bildirim = admin_t("Silme işlemi hazırlanamadı.");
        } else {
            mysqli_stmt_bind_param($sorgu, "i", $id);

            if (mysqli_stmt_execute($sorgu)) {
        if (mysqli_stmt_affected_rows($sorgu)>0) { try { $log=$baglanti->prepare("INSERT INTO aris_log(admin,islem) VALUES(?,?)"); $actor=(string)$_SESSION["admin"]; $event="sil #".$id; $log->bind_param("ss",$actor,$event); $log->execute(); $log->close(); } catch (Throwable $e) { error_log("ARIS audit write failed"); } }
                $bildirim = mysqli_stmt_affected_rows($sorgu) > 0
                    ? admin_t("İlan başarıyla silindi.")
                    : admin_t("Silinecek ilan bulunamadı.");
            } else {
                $bildirim = admin_t("İlan silinemedi.");
            }

            mysqli_stmt_close($sorgu);
        }
    } catch (mysqli_sql_exception $hata) {
        $bildirim = admin_t(
            "İlan silinemedi. İlişkili kayıtlar bulunuyor olabilir."
        );
    }
}

$_SESSION["ilan_bildirimi"] = $bildirim;

header("Location: admin-panel.php", true, 303);
exit();