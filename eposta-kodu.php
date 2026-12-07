
<?php

function eposta_ayarlari(): array
{
    $dosya = dirname(__DIR__, 2) . '/aris-eposta-ayarlari.php';
    return is_file($dosya) ? require $dosya : [];
}

function eposta_dogrulama_kodu_gonder(
    string $alici,
    string $kod,
    bool $ingilizce
): bool {
    $konu = $ingilizce ? 'Your verification code' : 'Dogrulama kodunuz';

    $metin = $ingilizce
        ? "Your verification code is $kod. It expires in 10 minutes."
        : "Dogrulama kodunuz $kod. Kod 10 dakika gecerlidir.";

    return aris_eposta_gonder($alici, $konu, $metin);
}

function aris_eposta_gonder(
    string $alici,
    string $konu,
    string $metin
): bool {
    try {
        $ayar = eposta_ayarlari();
        $gonderen = $ayar['gmail'] ?? '';
        $sifre = str_replace(' ', '', $ayar['uygulama_sifresi'] ?? '');

        if (!filter_var($gonderen, FILTER_VALIDATE_EMAIL) || $sifre === '') {
            return false;
        }

        if (!filter_var($alici, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $autoload = __DIR__ . '/vendor/autoload.php';

        if (!is_file($autoload)) {
            return false;
        }

        require_once $autoload;

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->Port = 587;
        $mail->SMTPAuth = true;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Username = $gonderen;
        $mail->Password = $sifre;
        $mail->Timeout = 10;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom($gonderen, 'Aris Pati Yuvası');
        $mail->addAddress($alici);
        $mail->Subject = $konu;
        $mail->Body = $metin;

        $mail->send();

        return true;

    } catch (Throwable $hata) {
        error_log('Aris: e-posta gönderilemedi (' . get_class($hata) . ').');
        return false;
    }
}

function eposta_kodu_baslat(
    string $kullanici_adi,
    string $alici_eposta,
    bool $ingilizce
): bool {

    $simdi = time();

    if (($simdi - ($_SESSION['aris_kod_gonderim']['admin'] ?? 0)) < 60) {
        return false;
    }

    if (!filter_var($alici_eposta, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    try {
        $kod = (string) random_int(100000, 999999);

        if (!eposta_dogrulama_kodu_gonder(
            $alici_eposta,
            $kod,
            $ingilizce
        )) {
            return false;
        }

        $_SESSION['aris_kod_gonderim']['admin'] = $simdi;

        $_SESSION['aris_kod']['admin'] = [
            'hash' => password_hash($kod, PASSWORD_DEFAULT),
            'token' => bin2hex(random_bytes(32)),
            'bitis' => $simdi + 600,
            'deneme' => 0,
            'kullanici_adi' => $kullanici_adi,
            'en' => $ingilizce,
        ];

        return true;

    } catch (Throwable $hata) {
        error_log('Aris: doğrulama kodu oluşturulamadı.');
        return false;
    }
}
