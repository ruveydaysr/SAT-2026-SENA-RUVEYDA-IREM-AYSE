<?php

/**
 * Şifre kontrolünden önce hesap ve IP kotalarından birer deneme ayırır.
 * Her kota ilk denemeden itibaren beş dakika sonra sıfırlanır.
 */
function giris_denemesine_izin_ver(mysqli $db, string $alan, string $hesap): bool
{
    $hesap = mb_strtolower(trim($hesap), "UTF-8");
    $ip = $_SERVER["REMOTE_ADDR"] ?? "";
    $adres = inet_pton($ip);
    $ip = $adres === false ? "bilinmiyor" : inet_ntop($adres);

    $kotalar = [
        [hash("sha256", "$alan:ip:$ip"), 30],
        [hash("sha256", "$alan:hesap:$hesap"), 8],
    ];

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

        foreach ($kotalar as [$anahtar, $sinir]) {
            $sorgu->bind_param("siiiii", $anahtar, $bitis, $simdi, $sinir, $simdi, $bitis);
            $sorgu->execute();

            if ($sorgu->affected_rows === 0) {
                $sorgu->close();
                $db->rollback();
                return false;
            }
        }

        $sorgu->close();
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
