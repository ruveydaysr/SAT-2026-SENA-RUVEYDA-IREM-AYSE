<?php

function giris_deneme_kotalari(string $alan, string $hesap): array
{
    $hesap = mb_strtolower(trim($hesap), "UTF-8");
    $adres = inet_pton($_SERVER["REMOTE_ADDR"] ?? "");
    $ip = $adres === false ? "bilinmiyor" : inet_ntop($adres);

    return [
        [hash("sha256", "$alan:ip:$ip"), 30],
        [hash("sha256", "$alan:hesap:$hesap"), 5],
    ];
}

/**
 * Şifre kontrolünden önce hesap ve IP kotalarından birer deneme ayırır.
 * Denemeler beş dakikalık bir pencerede sayılır.
 * Üye ve yönetici girişinde sınır dolunca üç dakikalık bekleme başlar.
 */
function giris_denemesine_izin_ver(mysqli $db, string $alan, string $hesap): bool
{
    $kotalar = giris_deneme_kotalari($alan, $hesap);
    $simdi = time();
    $bitis = $simdi + 300;

    try {
        if (random_int(1, 100) === 1) {
            $db->query("DELETE FROM giris_deneme_sinirlari WHERE bitis <= UNIX_TIMESTAMP() LIMIT 500");
        }

        $db->begin_transaction();
        $sorgu = $db->prepare(
            "INSERT INTO giris_deneme_sinirlari (anahtar, deneme, bitis)
             VALUES (UNHEX(?), 1, ?)
             ON DUPLICATE KEY UPDATE
                deneme = CASE
                    WHEN bitis <= ? THEN 1
                    WHEN deneme < ? THEN deneme + 1
                    ELSE deneme
                END,
                bitis = IF(bitis <= ?, ?, bitis)"
        );

        $beklemeSorgusu = in_array($alan, ["uye", "admin"], true)
            ? $db->prepare(
                "UPDATE giris_deneme_sinirlari
                 SET bitis = UNIX_TIMESTAMP() + 180
                 WHERE anahtar = UNHEX(?) AND deneme = ?"
            )
            : null;

        foreach ($kotalar as [$anahtar, $sinir]) {
            $sorgu->bind_param("siiiii", $anahtar, $bitis, $simdi, $sinir, $simdi, $bitis);
            $sorgu->execute();

            if ($sorgu->affected_rows === 0) {
                $sorgu->close();
                $beklemeSorgusu?->close();
                $db->rollback();
                return false;
            }

            if ($beklemeSorgusu !== null) {
                $beklemeSorgusu->bind_param("si", $anahtar, $sinir);
                $beklemeSorgusu->execute();
            }
        }

        $sorgu->close();
        $beklemeSorgusu?->close();
        $db->commit();
        return true;
    } catch (mysqli_sql_exception $hata) {
        $db->rollback();
        error_log("Giriş denemesi sınırı veritabanı hatası: " . $hata->getCode());
        http_response_code(503);
        return false;
    }
}

function giris_siniri_mesaji(bool $ingilizce): string
{
    if (http_response_code() === 503) {
        return $ingilizce
            ? "Sign-in is temporarily unavailable. Please try again later."
            : "Giriş işlemi geçici olarak kullanılamıyor. Lütfen daha sonra tekrar deneyin.";
    }

    http_response_code(429);
    return $ingilizce
        ? "Too many sign-in attempts. Please try again in a few minutes."
        : "Çok fazla giriş denemesi yapıldı. Lütfen birkaç dakika sonra tekrar deneyin.";
}

function giris_siniri_sayacini_kaydet(mysqli $db, string $alan, string $hesap): void
{
    [[$ipAnahtari, $ipSiniri], [$hesapAnahtari, $hesapSiniri]] = giris_deneme_kotalari($alan, $hesap);

    try {
        $sorgu = $db->prepare(
            "SELECT COALESCE(MAX(bitis), 0)
             FROM giris_deneme_sinirlari
             WHERE bitis > ?
               AND ((anahtar = UNHEX(?) AND deneme >= ?)
                 OR (anahtar = UNHEX(?) AND deneme >= ?))"
        );
        $simdi = time();
        $sorgu->bind_param("isisi", $simdi, $ipAnahtari, $ipSiniri, $hesapAnahtari, $hesapSiniri);
        $sorgu->execute();
        $sorgu->bind_result($bitis);
        $sorgu->fetch();
        $sorgu->close();

        $_SESSION["giris_sayaci"][$alan] = (int) $bitis;
    } catch (mysqli_sql_exception $hata) {
        error_log("Giriş sayacı veritabanı hatası: " . $hata->getCode());
    }
}

function giris_siniri_kalan_sure(string $alan): int
{
    return max(0, ($_SESSION["giris_sayaci"][$alan] ?? 0) - time());
}
