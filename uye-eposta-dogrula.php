<?php
session_start();

$dil = ($_SESSION["dil"] ?? "tr") === "en" ? "en" : "tr";
$yazi = static fn(string $tr, string $en): string => $dil === "en" ? $en : $tr;
$profil = ($_GET["islem"] ?? null) === "profil";
$oturum_anahtari = $profil ? "bekleyen_uye_eposta" : "bekleyen_uye_kaydi";
$donus = $profil ? "profil.php?bolum=hesap#bilgilerim" : "kayit.php";
$donus_yazisi = $profil
    ? $yazi("Profiline dön", "Back to your profile")
    : $yazi("Kayıt formuna dön", "Back to registration");
$kayit = $_SESSION[$oturum_anahtari] ?? null;
if ($profil && ($kayit["uye_id"] ?? 0) !== (int) ($_SESSION["uye_id"] ?? 0)) {
    $kayit = null;
}
$mesaj = "";
$tamamlandi = false;

if ($kayit && $kayit["bitis"] <= time()) {
    unset($_SESSION[$oturum_anahtari]);
    $kayit = null;
    $mesaj = $yazi("Kodun süresi doldu. Yeni bir kod iste.", "The code expired. Request a new code.");
}

if ($kayit && $_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["token"] ?? null;
    $kod = $_POST["kod"] ?? null;

    if (!is_string($token) || !hash_equals($kayit["token"], $token)) {
        $mesaj = $yazi("Sayfayı yenileyip tekrar dene.", "Refresh the page and try again.");
    } elseif (!is_string($kod) || !preg_match('/\A[0-9]{6}\z/', $kod)) {
        $mesaj = $yazi("Altı haneli kodu gir.", "Enter the six-digit code.");
    } elseif (!password_verify($kod, $kayit["kod_hash"])) {
        $deneme = ++$_SESSION[$oturum_anahtari]["deneme"];
        if ($deneme >= 5) {
            unset($_SESSION[$oturum_anahtari]);
            $kayit = null;
            $mesaj = $yazi("Deneme sınırına ulaştın. Yeni bir kod iste.", "Attempt limit reached. Request a new code.");
        } else {
            $mesaj = $yazi("Doğrulama kodu yanlış.", "The verification code is incorrect.");
        }
    } else {
        try {
            require __DIR__ . "/baglanti.php";
            if ($profil) {
                $sorgu = $baglanti->prepare(
                    "UPDATE uyeler SET email = ? WHERE id = ? AND BINARY email = BINARY ? AND sifre = ?"
                );
                $sorgu->bind_param("siss", $kayit["email"], $kayit["uye_id"], $kayit["eski_email"], $kayit["sifre_hash"]);
            } else {
                $sorgu = $baglanti->prepare(
                    "INSERT INTO uyeler (ad_soyad, email, telefon, sifre) VALUES (?, ?, ?, ?)"
                );
                $sorgu->bind_param("ssss", $kayit["ad"], $kayit["email"], $kayit["telefon"], $kayit["sifre"]);
            }
            $sorgu->execute();
            $tamamlandi = $sorgu->affected_rows === 1;
            if ($profil && $tamamlandi) {
                $_SESSION["uye_email"] = $kayit["email"];
            }
            if (!$tamamlandi) {
                $mesaj = $yazi("Hesap bilgileri değişmiş. Yeni bir kod iste.", "Your account details changed. Request a new code.");
            }
            $sorgu->close();
            unset($_SESSION[$oturum_anahtari]);
            $kayit = null;
        } catch (mysqli_sql_exception $hata) {
            if ((int) $hata->getCode() === 1062) {
                unset($_SESSION[$oturum_anahtari]);
                $kayit = null;
                $mesaj = $yazi("Bu bilgilerle zaten bir hesap bulunuyor.", "An account with these details already exists.");
            } else {
                error_log("Aris: üyelik kaydı tamamlanamadı (" . $hata->getCode() . ").");
                $mesaj = $yazi("Kayıt tamamlanamadı. Lütfen tekrar dene.", "Registration could not be completed. Please try again.");
            }
        }
    }
}

$baslik = $yazi("E-posta Adresini Doğrula", "Verify Your Email Address");
?>
<!DOCTYPE html>
<html lang="<?= $dil ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $baslik ?> | Aris Pati Yuvası</title>
    <link rel="stylesheet" href="site-alt.css?v=20261104-1">
    <style>
        body { margin: 0; font: 1rem/1.5 system-ui, sans-serif; background: #f2eee4; color: #274a34; }
        main { max-width: 440px; margin: 8vh auto; width: calc(100% - 2rem); box-sizing: border-box; padding: 1.5rem; background: #fffdf8; border: 1px solid #ded6c6; border-radius: 16px; }
        main img { width: 64px; height: 64px; object-fit: contain; }
        h1 { font-size: 1.55rem; }
        main input, main button { display: block; box-sizing: border-box; width: 100%; margin: .4rem 0 1rem; padding: .65rem; font: inherit; border-radius: 6px; border: 1px solid #6a8665; }
        main button { color: #fff; background: #426b46; cursor: pointer; }
        main a { color: #274a34; }
        .mesaj { color: #8b2929; }
    </style>
</head>
<body>
<main>
    <a href="index.php"><img src="images/aris-logoo.png" alt="Aris Pati Yuvası"></a>
    <h1><?= $baslik ?></h1>

    <?php if ($mesaj !== ""): ?>
        <p class="mesaj" role="alert"><?= htmlspecialchars($mesaj, ENT_QUOTES, "UTF-8") ?></p>
    <?php endif; ?>

    <?php if ($tamamlandi): ?>
        <p role="status"><?= $profil
            ? $yazi("Yeni e-posta adresin doğrulandı ve kaydedildi.", "Your new email address was verified and saved.")
            : $yazi("E-postan doğrulandı ve hesabın oluşturuldu.", "Your email was verified and your account was created.") ?></p>
        <a href="<?= $profil ? $donus : "giris.php" ?>"><?= $profil ? $donus_yazisi : $yazi("Giriş Yap", "Sign In") ?></a>
    <?php elseif ($kayit): ?>
        <p><?= $yazi("Şu adrese gönderdiğimiz kodu gir. Kod 10 dakika geçerli.", "Enter the code we sent to this address. It expires in 10 minutes.") ?></p>
        <p><strong><?= htmlspecialchars($kayit["email"], ENT_QUOTES, "UTF-8") ?></strong></p>
        <form method="post">
            <input type="hidden" name="token" value="<?= htmlspecialchars($kayit["token"], ENT_QUOTES, "UTF-8") ?>">
            <label for="kod"><?= $yazi("Doğrulama kodu", "Verification code") ?></label>
            <input id="kod" name="kod" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
            <button type="submit"><?= $profil ? $yazi("Doğrula ve Kaydet", "Verify and Save") : $yazi("Doğrula ve Kaydol", "Verify and Register") ?></button>
        </form>
        <a href="<?= $donus ?>"><?= $donus_yazisi ?></a>
    <?php else: ?>
        <a href="<?= $donus ?>"><?= $donus_yazisi ?></a>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/site-alt.php"; ?>
</body>
</html>
