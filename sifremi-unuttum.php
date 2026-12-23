<?php
session_start();
if (!empty($_SESSION["uye_id"])) {
    require_once __DIR__ . "/baglanti.php";
}
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

require_once __DIR__ . '/site-ust-ayar.php';
require_once __DIR__ . '/eposta-kodu.php';
require_once __DIR__ . '/giris-siniri.php';

$dil = ($_SESSION['dil'] ?? 'tr') === 'en' ? 'en' : 'tr';
$en = $dil === 'en';
$yazi = static function (string $tr, string $english) use ($en): string {
    return $en ? $english : $tr;
};
$h = static function (string $metin): string {
    return htmlspecialchars($metin, ENT_QUOTES, 'UTF-8');
};

function sifirlama_tokeni_gecerli($token): bool
{
    return is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;
}

$istek = $_SERVER['REQUEST_METHOD'];
if ($istek === 'GET' && array_key_exists('token', $_GET)) {
    $_SESSION['sifirlama_baglantisi'] = sifirlama_tokeni_gecerli($_GET['token'])
        ? hash('sha256', $_GET['token'])
        : '';
    header('Location: sifremi-unuttum.php', true, 303);
    exit();
}

$_SESSION['sifirlama_csrf'] ??= bin2hex(random_bytes(32));
$eposta_kontrolu = $istek === 'GET' && ($_GET['durum'] ?? null) === 'eposta';
$gecersiz = $yazi('Bu bağlantı geçersiz, kullanılmış veya süresi dolmuş. Yeni bir bağlantı isteyebilirsiniz.', 'This link is invalid, used, or expired. You can request a new link.');
$mesaj = '';
$hesap = null;
$tamamlandi = ($_SESSION['sifirlama_sonuc'] ?? null) === 'tamamlandi';
unset($_SESSION['sifirlama_sonuc']);
$token_hash = $_SESSION['sifirlama_baglantisi'] ?? null;

// Bağlantı, e-posta veya şifre değiştiğinde de geçersiz olur.
$hesap_eslesmesi = "s.hesap_hash = UNHEX(SHA2(CONCAT(u.email, '|', u.sifre), 256))";
$token_kosulu = "s.token_hash = UNHEX(?) AND s.kullanildi = 0
    AND s.bitis > UNIX_TIMESTAMP() AND $hesap_eslesmesi";

try {
    if ($istek === 'POST' || $token_hash !== null) {
        require_once __DIR__ . '/baglanti.php';
    }

    if ($token_hash !== null) {
        $sorgu = $baglanti->prepare(
            "SELECT u.email
             FROM uye_sifre_sifirlama s JOIN uyeler u ON u.id = s.uye_id
             WHERE $token_kosulu LIMIT 1"
        );
        $sorgu->bind_param('s', $token_hash);
        $sorgu->execute();
        $hesap = $sorgu->get_result()->fetch_assoc();
        $sorgu->close();

        if (!$hesap) {
            unset($_SESSION['sifirlama_baglantisi']);
            $mesaj = $gecersiz;
        }
    }

    if ($istek === 'POST') {
        $token = $_POST['csrf'] ?? '';
        $islem = $_POST['islem'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['sifirlama_csrf'], $token)) {
            http_response_code(403);
            $mesaj = $yazi('Sayfayı yenileyip tekrar deneyiniz.', 'Refresh the page and try again.');
        } elseif ($islem === 'istek') {
            $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $mesaj = $yazi('Geçerli bir e-posta adresi giriniz.', 'Enter a valid email address.');
            } else {
                if (time() - ($_SESSION['sifirlama_gonderim'] ?? 0) >= 60
                    && giris_denemesine_izin_ver($baglanti, 'sifre-sifirlama', $email)) {
                    $_SESSION['sifirlama_gonderim'] = time();
                    $sorgu = $baglanti->prepare(
                        "SELECT id, email, SHA2(CONCAT(email, '|', sifre), 256) AS hesap_hash
                         FROM uyeler WHERE email = ? LIMIT 2"
                    );
                    $sorgu->bind_param('s', $email);
                    $sorgu->execute();
                    $sonuc = $sorgu->get_result();
                    $uye = $sonuc->num_rows === 1 ? $sonuc->fetch_assoc() : null;
                    $sorgu->close();

                    if ($uye) {
                        $kod = bin2hex(random_bytes(32));
                        $kod_hash = hash('sha256', $kod);
                        $uye_id = (int)$uye['id'];
                        $sorgu = $baglanti->prepare(
                            "INSERT INTO uye_sifre_sifirlama (uye_id, token_hash, hesap_hash, bitis)
                             VALUES (?, UNHEX(?), UNHEX(?), UNIX_TIMESTAMP() + 1800)
                             ON DUPLICATE KEY UPDATE
                                token_hash = VALUES(token_hash), hesap_hash = VALUES(hesap_hash),
                                bitis = VALUES(bitis), kullanildi = 0"
                        );
                        $sorgu->bind_param('iss', $uye_id, $kod_hash, $uye['hesap_hash']);
                        $sorgu->execute();
                        $sorgu->close();

                        $site = rtrim(eposta_ayarlari()['site_adresi'] ?? 'http://localhost/hayvan', '/');
                        $link = $site . '/sifremi-unuttum.php?token=' . $kod;
                        $konu = $yazi('Şifrenizi sıfırlayın', 'Reset your password');
                        $metin = $yazi(
                            "Yeni şifre belirlemek için bu bağlantıyı açın:\n$link\n\nBağlantı 30 dakika geçerlidir.",
                            "Open this link to choose a new password:\n$link\n\nThe link expires in 30 minutes."
                        );
                        if (!aris_eposta_gonder($uye['email'], $konu, $metin)) {
                            $sorgu = $baglanti->prepare(
                                "DELETE FROM uye_sifre_sifirlama WHERE uye_id = ? AND token_hash = UNHEX(?)"
                            );
                            $sorgu->bind_param('is', $uye_id, $kod_hash);
                            $sorgu->execute();
                            $sorgu->close();
                        }
                    }
                }
                if (http_response_code() !== 503) {
                    header('Location: sifremi-unuttum.php?durum=eposta', true, 303);
                    exit();
                }
                $mesaj = $yazi('İşlem şu anda yapılamıyor. Daha sonra tekrar deneyiniz.', 'This service is temporarily unavailable. Please try again later.');
            }
        } elseif ($islem === 'yenile' && $hesap) {
            $sifre = is_string($_POST['sifre'] ?? null) ? $_POST['sifre'] : '';
            if (strlen($sifre) < 8 || strlen($sifre) > 72 || strpos($sifre, "\0") !== false) {
                $mesaj = $yazi('8–72 bayt uzunluğunda bir şifre giriniz.', 'Enter a password between 8 and 72 bytes long.');
            } elseif ($sifre !== ($_POST['sifre_tekrar'] ?? null)) {
                $mesaj = $yazi('Şifreler eşleşmiyor.', 'The passwords do not match.');
            } else {
                $hash = password_hash($sifre, PASSWORD_DEFAULT);
                $sorgu = $baglanti->prepare(
                    "UPDATE uye_sifre_sifirlama s JOIN uyeler u ON u.id = s.uye_id
                     SET u.sifre = ?, s.kullanildi = 1 WHERE $token_kosulu"
                );
                $sorgu->bind_param('ss', $hash, $token_hash);
                $sorgu->execute();
                $degisti = $sorgu->affected_rows > 0;
                $sorgu->close();

                unset($_SESSION['sifirlama_baglantisi'], $_SESSION['sifirlama_csrf']);
                if ($degisti) {
                    $_SESSION['sifirlama_sonuc'] = 'tamamlandi';
                    session_write_close();
                    aris_eposta_gonder(
                        $hesap['email'],
                        $yazi('Şifreniz değiştirildi', 'Your password was changed'),
                        $yazi('Aris Pati Yuvası hesabınızın şifresi değiştirildi.', 'Your Aris Pati Yuvası password was changed.')
                    );
                    header('Location: sifremi-unuttum.php', true, 303);
                    exit();
                }
                $hesap = null;
                $mesaj = $gecersiz;
                $_SESSION['sifirlama_csrf'] = bin2hex(random_bytes(32));
            }
        }
    }
} catch (mysqli_sql_exception $hata) {
    error_log('Aris: şifre sıfırlama veritabanı hatası (' . $hata->getCode() . ').');
    http_response_code(503);
    $mesaj = $yazi('İşlem şu anda yapılamıyor. Daha sonra tekrar deneyiniz.', 'This service is temporarily unavailable. Please try again later.');
}

$baslik = $hesap ? $yazi('Yeni Şifre Belirle', 'Set a New Password') : $yazi('Şifremi Unuttum', 'Forgot Password');
?>
<!doctype html>
<html lang="<?= $dil ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($baslik) ?> – Aris Pati Yuvası</title>
    <link rel="stylesheet" href="site-ust.css">
    <link rel="stylesheet" href="site-alt.css">
    <link rel="stylesheet" href="sifre-goster.css?v=20261223-3">
    <style>
        body { margin: 0; background: #f5f8f4; color: #183a2b; font-family: system-ui, sans-serif; }
        .sifirlama { box-sizing: border-box; max-width: 29rem; margin: 3rem auto; padding: 1.5rem; border-radius: 1rem; background: white; }
        .sifirlama label, .sifirlama input { display: block; }
        .sifirlama input { box-sizing: border-box; width: 100%; margin: .35rem 0 1rem; padding: .75rem; border: 1px solid #73877b; border-radius: .4rem; font: inherit; }
        .sifirlama .sifre-simgeli { margin: .35rem 0 1rem; }
        .sifirlama .sifre-simgeli input { margin: 0; }
        .sifirlama [type=submit] { background: #24553e; color: white; border: 0; padding: .75rem 1rem; border-radius: .4rem; font: inherit; cursor: pointer; }
        .sifirlama a { color: #24553e; }
    </style>
<style id="aris-ortak-arka-plan">html body { background-color: #f5f0e6 !important; }</style>
</head>
<body>
<?php require __DIR__ . '/site-ust.php'; ?>
<main class="sifirlama">
    <h1><?= $h($baslik) ?></h1>
    <?php if ($tamamlandi): ?>
        <p role="status"><?= $h($yazi('Şifreniz güncellendi. Yeni şifrenizle giriş yapabilirsiniz.', 'Your password was updated. You can now sign in with your new password.')) ?></p>
    <?php elseif ($eposta_kontrolu && !$hesap): ?>
        <p role="status"><strong><?= $h($yazi('E-postanızı kontrol ediniz.', 'Check your email.')) ?></strong></p>
        <p><?= $h($yazi(
            'Adresiniz kayıtlıysa şifre sıfırlama bağlantısı e-postanıza gönderilir. Gelen kutusunda bulamazsanız spam klasörüne de bakınız.',
            'If your address is registered, a password reset link will be sent to it. Check your spam folder if you cannot find it in your inbox.'
        )) ?></p>
    <?php else: ?>
        <?php if ($mesaj !== ''): ?>
            <p role="status"><?= $h($mesaj) ?></p>
        <?php endif; ?>
        <form action="sifremi-unuttum.php" method="post">
            <input type="hidden" name="csrf" value="<?= $h($_SESSION['sifirlama_csrf']) ?>">
            <?php if ($hesap): ?>
                <label for="yeni-sifre"><?= $h($yazi('Yeni şifre', 'New password')) ?></label>
                <input id="yeni-sifre" name="sifre" type="password" autocomplete="new-password" minlength="8" maxlength="72" data-sifre-goster="simge" required>
                <label for="sifre-tekrar"><?= $h($yazi('Yeni şifre tekrar', 'Confirm new password')) ?></label>
                <input id="sifre-tekrar" name="sifre_tekrar" type="password" autocomplete="new-password" minlength="8" maxlength="72" data-sifre-goster="simge" required>
                <button type="submit" name="islem" value="yenile"><?= $h($yazi('Şifreyi güncelle', 'Update password')) ?></button>
            <?php else: ?>
                <label for="email"><?= $h($yazi('E-posta adresi', 'Email address')) ?></label>
                <input id="email" name="email" type="email" autocomplete="email" maxlength="150" required>
                <button type="submit" name="islem" value="istek"><?= $h($yazi('Bağlantı gönder', 'Send reset link')) ?></button>
            <?php endif; ?>
        </form>
    <?php endif; ?>
    <p><a href="giris.php"><?= $h($yazi('Girişe dön', 'Back to sign in')) ?></a></p>
</main>
<?php require __DIR__ . '/site-alt.php'; ?>
<script src="sifre-goster.js?v=20261223-3" defer></script>
</body>
</html>
