<?php
session_start();
require_once __DIR__ . "/site-ust-ayar.php";

require_once __DIR__ . "/baglanti.php";
require_once __DIR__ . "/uye-bilgileri.php";
require_once __DIR__ . "/eposta-kodu.php";
require_once __DIR__ . "/giris-siniri.php";

/* Dil tercihi */
$post_istegi = $_SERVER["REQUEST_METHOD"] === "POST";

$istenen_dil = $post_istegi
    ? ($_POST["dil_secimi"] ?? null)
    : ($_GET["lang"] ?? null);

$dil_degisti = is_string($istenen_dil)
    && in_array($istenen_dil, ["tr", "en"], true);

if ($dil_degisti) {
    $_SESSION["dil"] = $istenen_dil;

    if (!$post_istegi) {
        header("Location: kayit.php");
        exit();
    }
}

$dil = in_array($_SESSION["dil"] ?? "", ["tr", "en"], true)
    ? $_SESSION["dil"]
    : "tr";

function guvenli($deger)
{
    return htmlspecialchars((string)$deger, ENT_QUOTES, "UTF-8");
}

function ceviri($tr, $en)
{
    global $dil;

    return $dil === "en" ? $en : $tr;
}

function form_degeri($alan)
{
    return is_string($_POST[$alan] ?? null)
        ? trim($_POST[$alan])
        : "";
}

$mesaj = "";
$adsoyad = form_degeri("adsoyad");
$email = form_degeri("email");
$telefon = $post_istegi ? form_degeri("telefon") : "0";
$telefon_kodu = form_degeri("telefon_kodu");
$kayit_telefonu = uye_telefon_secimini_duzenle($telefon, $telefon_kodu);

if (
    !isset($_SESSION["kayit_token"])
    || !is_string($_SESSION["kayit_token"])
    || $_SESSION["kayit_token"] === ""
) {
    $_SESSION["kayit_token"] = bin2hex(random_bytes(32));
}

$kvkk_okundu = $post_istegi && !$dil_degisti && ($_POST["kvkk_okundu"] ?? null) === "1";

/* Dil değiştirme isteği hesap oluşturmaz. */
if ($post_istegi && !$dil_degisti) {
    $sifre = is_string($_POST["sifre"] ?? null)
        ? $_POST["sifre"]
        : "";

    $token = $_POST["token"] ?? "";

    if (
        !is_string($token)
        || !hash_equals($_SESSION["kayit_token"], $token)
    ) {
        $mesaj = ceviri(
            "Sayfayı yenileyip tekrar deneyiniz.",
            "Please refresh the page and try again."
        );
    } elseif ($adsoyad === "" || $sifre === "") {
        $mesaj = ceviri(
            "Lütfen tüm alanları doldurunuz.",
            "Please complete all fields."
        );
    } elseif (
        mb_strlen($adsoyad, "UTF-8") > 100
        || mb_strlen($email, "UTF-8") > 150
    ) {
        $mesaj = ceviri(
            "Ad soyad veya e-posta adresi izin verilen uzunluğu aşıyor.",
            "Your full name or email address exceeds the allowed length."
        );
    } elseif (preg_match('/\A\p{L}[\p{L}\p{M}]*(?: +\p{L}[\p{L}\p{M}]*)*\z/u', $adsoyad) !== 1) {
        $mesaj = ceviri(
            "Ad soyad alanında yalnızca harf ve boşluk kullanınız.",
            "Use only letters and spaces in your full name."
        );
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mesaj = ceviri(
            "Lütfen geçerli bir e-posta adresi giriniz.",
            "Please enter a valid email address."
        );
    } elseif ($kayit_telefonu === null) {
        $mesaj = ceviri(
            "Seçtiğiniz ülke için geçerli bir telefon numarası giriniz.",
            "Enter a valid phone number for the selected country."
        );
    } elseif (!$kvkk_okundu) {
        $mesaj = ceviri(
            "Lütfen KVKK Aydınlatma Metni’ni okuduğunuzu işaretleyiniz.",
            "Please confirm that you have read the Personal Data Notice."
        );
    } else {
        $kontrol = null;
        try {
            $kontrol = $baglanti->prepare("SELECT id FROM uyeler WHERE email = ? LIMIT 1");
            $kontrol->bind_param("s", $email);
            $kontrol->execute();
            $email_kayitli = $kontrol->get_result()->num_rows > 0;
            $kontrol->close();

            if ($email_kayitli) {
                $mesaj = ceviri("Bu e-posta adresi zaten kullanılıyor.", "This email address is already in use.");
            } elseif (time() - ($_SESSION["uye_eposta_gonderim"] ?? 0) < 60) {
                $mesaj = ceviri("Yeni kod için bir dakika bekleyiniz.", "Wait one minute before requesting another code.");
            } elseif (!giris_denemesine_izin_ver($baglanti, "uye-eposta", $email)) {
                $mesaj = ceviri("Şu anda yeni kod gönderilemiyor. Birkaç dakika sonra tekrar deneyiniz.", "A new code cannot be sent right now. Try again in a few minutes.");
            } else {
                $kod = (string) random_int(100000, 999999);
                $bekleyen = [
                    "ad" => $adsoyad,
                    "email" => $email,
                    "telefon" => $kayit_telefonu,
                    "sifre" => password_hash($sifre, PASSWORD_DEFAULT),
                    "kod_hash" => password_hash($kod, PASSWORD_DEFAULT),
                    "token" => bin2hex(random_bytes(32)),
                    "deneme" => 0,
                ];
                $_SESSION["uye_eposta_gonderim"] = time();

                if (eposta_dogrulama_kodu_gonder($email, $kod, $dil === "en")) {
                    $bekleyen["bitis"] = time() + 120;
                    $_SESSION["bekleyen_uye_kaydi"] = $bekleyen;
                    unset($_SESSION["kayit_token"]);
                    header("Location: uye-eposta-dogrula.php");
                    exit();
                }

                $mesaj = ceviri("Doğrulama kodu gönderilemedi. Lütfen tekrar deneyiniz.", "The verification code could not be sent. Please try again.");
            }
        } catch (mysqli_sql_exception $hata) {
            error_log("Aris: üyelik kaydı başlatılamadı (" . $hata->getCode() . ").");
            $mesaj = ceviri("Kayıt başlatılamadı. Lütfen tekrar deneyiniz.", "Registration could not be started. Please try again.");
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?= guvenli($dil) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= guvenli(ceviri(
        "Kayıt Ol | Aris Pati Yuvası",
        "Sign Up | Aris Pati Yuvası"
    )) ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        html {
            scrollbar-gutter: stable;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            background: #f5f0e6;
            color: #284b32;
            font-family: Arial, sans-serif;
        }

        .kayit-ust {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            padding: 16px 5%;
            border-bottom: 1px solid #ded6c6;
            background: #fffdf8;
        }

        .kayit-logo {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: #284b32;
            text-decoration: none;
        }

        .kayit-logo img {
            display: block;
            flex-shrink: 0;
            width: 48px;
            height: 48px;
            object-fit: contain;
        }

        .kayit-logo strong {
            display: block;
            font-size: 19px;
        }

        .kayit-logo small {
            display: block;
            margin-top: 5px;
            color: #687361;
            font-size: 11px;
        }

        .ust-sag {
            display: flex;
            flex: 1;
            min-width: 0;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
        }

        .dil-secici {
            display: inline-flex;
            gap: 4px;
            padding: 3px;
            border: 1px solid #cbd7c3;
            border-radius: 8px;
        }

        .dil-secici button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 37px;
            min-height: 30px;
            margin: 0;
            padding: 5px 9px;
            border: 0;
            border-radius: 5px;
            background: transparent;
            color: #284b32;
            font: bold 12px Arial, sans-serif;
            cursor: pointer;
        }

        .dil-secici button:hover {
            background: #e6eddf;
        }

        .dil-secici button[aria-current="true"] {
            background: #426b46;
            color: white;
        }

        .kayit-menu {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 6px;
        }

        .kayit-menu a {
            padding: 10px 13px;
            border-radius: 8px;
            color: #284b32;
            font-size: 14px;
            text-decoration: none;
        }

        .kayit-menu a:hover {
            background: #e6eddf;
        }

        .kayit-kart {
            width: 100%;
            position: relative;
            box-sizing: border-box;
            max-width: 380px;
            padding: 24px 26px;
            border: 1px solid #ded6c6;
            border-radius: 16px;
            background: #fffdf8;
        }

        .kayit-kart > img {
            display: block;
            width: 60px;
            height: 60px;
            margin: 0 auto 20px;
            object-fit: contain;
        }

        .kayit-kart h1 {
            margin: 0 0 12px;
            font-size: 28px;
            line-height: 1.4;
            text-align: center;
        }

        .kayit-aciklama {
            margin: 0 0 25px;
            color: #687361;
            font-size: 14px;
            line-height: 1.7;
            text-align: center;
        }

        #telefon-aciklama {
            display: block;
            margin: 4px 0 0;
            color: #687361;
            font-size: 12px;
            line-height: 1.5;
        }

        .kayit-kart label {
            display: block;
            margin: 10px 0 6px;
            font-size: 14px;
            font-weight: bold;
        }

        .kayit-kart input:not([type="hidden"]):not([type="checkbox"]) {
            display: block;
            width: 100%;
            min-height: 45px;
            padding: 12px;
            border: 1px solid #d6d0c2;
            border-radius: 8px;
            background: white;
            color: #284b32;
            font-size: 14px;
        }

        .kayit-kart input:focus {
            border-color: #426b46;
            outline: 2px solid #d5e2cd;
            outline-offset: 1px;
        }

        .kayit-buton {
            display: block;
            width: 100%;
            min-height: 45px;
            margin-top: 12px;
            padding: 12px;
            border: 0;
            border-radius: 8px;
            background: #426b46;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .kayit-buton:hover {
            background: #284b32;
        }

        .kayit-mesaj {
            padding: 13px 15px;
            border: 1px solid #e1bdb5;
            border-radius: 8px;
            background: #fff0ec;
            color: #8c3931;
            font-size: 14px;
            line-height: 1.6;
        }

        .kayit-bilgi {
            padding: 13px 15px;
            border: 1px solid #c8d9bc;
            border-radius: 8px;
            background: #eaf2e4;
            color: #35583b;
            font-size: 13px;
            line-height: 1.6;
        }

        .kayit-giris {
            margin: 24px 0 0;
            color: #687361;
            font-size: 14px;
            line-height: 1.8;
            text-align: center;
        }

        .kayit-giris a {
            color: #426b46;
            font-weight: bold;
            text-decoration: none;
        }

        .kayit-giris a:hover {
            text-decoration: underline;
        }


        .kayit-alt {
            padding: 20px;
            color: #687361;
            font-size: 12px;
            line-height: 1.6;
            text-align: center;
        }

        @media (max-width: 1100px) {
            .ust-sag {
                flex-basis: 100%;
            }

            .kayit-menu {
                width: 100%;
            }
        }

        @media (max-width: 650px) {
            .kayit-ust {
                padding: 16px;
            }

            .kayit-menu a {
                padding: 8px 10px;
                font-size: 13px;
            }

            .kayit-kart {
                padding: 25px;
            }

            .kayit-kart h1 {
                font-size: 25px;
            }
        }
        .kayit-kart .kayit-kvkk {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin: 12px 0 0;
            font-size: 14px;
            font-weight: normal;
            line-height: 1.5;
        }

        .kayit-kvkk input {
            flex: none;
            width: 16px;
            height: 16px;
            margin: 2px 0 0;
            accent-color: #426b46;
        }

        .kayit-kvkk label {
            display: inline;
            margin: 0;
            font: inherit;
            cursor: pointer;
        }

        .kvkk-pencere {
            box-sizing: border-box;
            width: min(560px, calc(100% - 32px));
            max-height: 80vh;
            overflow: auto;
            padding: 24px;
            border: 1px solid #ded6c6;
            border-radius: 16px;
            background: #fffdf8;
            color: #284b32;
            line-height: 1.6;
        }

        .kvkk-pencere::backdrop {
            background: rgba(20, 40, 25, 0.55);
        }

        .kvkk-pencere h2 {
            font-size: 20px;
            margin-top: 0;
        }

        .kvkk-pencere button {
            width: auto;
            padding-inline: 24px;
        }

        .kayit-kvkk a {
            color: #426b46;
        }

        .kayit-kart .sifre-simgeli {
            margin-bottom: 6px;
        }

    </style>
<link rel="stylesheet" href="site-ust.css?v=20261124-1">
<link rel="stylesheet" href="site-alt.css?v=20261104-1">
<link rel="stylesheet" href="uye-telefon.css">
<link rel="stylesheet" href="sifre-goster.css?v=20261223-3">
<link rel="stylesheet" href="hesap-karti.css?v=2">
<style id="aris-ortak-arka-plan">html body { background-color: #f5f0e6 !important; }</style>
</head>

<body>

<?php require __DIR__ . "/site-ust.php"; ?>

<main class="hesap-arkaplani">
    <section class="kayit-kart hesap-karti" aria-labelledby="kayit-baslik">
        <img
            src="images/aris-logoo.png"
            alt=""
            width="60"
            height="60"
        >

        <h1 id="kayit-baslik">
            <?= guvenli(ceviri("Aramıza Katıl!", "Join Us!")) ?>
        </h1>

        <p class="kayit-aciklama">
            <?= guvenli(ceviri(
                "Aris Pati Yuvası ailesine katılmak için bilgilerinizi doldurun.",
                "Complete your details to join the Aris Pati Yuvası family."
            )) ?>
        </p>

        <?php if ($mesaj !== ""): ?>
            <p class="kayit-mesaj" role="alert">
                <?= guvenli($mesaj) ?>
            </p>
        <?php endif; ?>

        <?php if ($dil_degisti && $post_istegi): ?>
            <p class="kayit-bilgi" role="status">
                <?= guvenli(ceviri(
                    "Dil değiştirildi. Bilgileriniz korundu. Lütfen şifrenizi yeniden giriniz.",
                    "Language changed. Your details have been kept. Please enter your password again."
                )) ?>
            </p>
        <?php endif; ?>

        <?php if (($_SESSION["bekleyen_uye_kaydi"]["bitis"] ?? 0) > time()): ?>
            <p><a href="uye-eposta-dogrula.php"><?= ceviri("Bekleyen kaydın kodunu gir", "Enter the code for your pending registration") ?></a></p>
        <?php endif; ?>

        <form id="kayit-form" action="kayit.php" method="POST">
            <input
                type="hidden"
                name="token"
                value="<?= guvenli($_SESSION["kayit_token"]) ?>"
            >

            <label for="adsoyad">
                <?= guvenli(ceviri("Ad Soyad", "Full Name")) ?>
            </label>

            <input
                type="text"
                id="adsoyad"
                name="adsoyad"
                placeholder="<?= guvenli(ceviri(
                    "Adınızı ve soyadınızı giriniz",
                    "Enter your full name"
                )) ?>"
                maxlength="100"
                pattern="\p{L}[\p{L}\p{M}]*(?: +\p{L}[\p{L}\p{M}]*)*"
                title="<?= guvenli(ceviri("Yalnızca harf ve boşluk kullanınız.", "Use only letters and spaces.")) ?>"
                autocomplete="name"
                value="<?= guvenli($adsoyad) ?>"
                required
            >

            <label for="email">
                <?= guvenli(ceviri(
                    "E-posta Adresi",
                    "Email Address"
                )) ?>
            </label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="<?= guvenli(ceviri(
                    "E-posta adresinizi giriniz",
                    "Enter your email address"
                )) ?>"
                maxlength="150"
                autocomplete="email"
                value="<?= guvenli($email) ?>"
                required
            >

            <?php require __DIR__ . "/uye-telefon-alani.php"; ?>

            <label for="sifre">
                <?= guvenli(ceviri("Şifre", "Password")) ?>
            </label>

            <input
                type="password" data-sifre-goster="simge"
                id="sifre"
                name="sifre"
                placeholder="<?= guvenli(ceviri(
                    "Şifrenizi oluşturunuz",
                    "Create your password"
                )) ?>"
                autocomplete="new-password"
                required
            >

            <div class="kayit-kvkk">
                <input type="checkbox" id="kvkk-okundu" aria-labelledby="kvkk-okundu-metni" name="kvkk_okundu" value="1" required<?= $kvkk_okundu ? ' checked' : '' ?>>
                <span id="kvkk-okundu-metni">
                    <?php if ($dil === "en"): ?><label for="kvkk-okundu">I have read the</label><?php endif; ?>
                    <a href="kvkk.php" id="kvkk-metnini-ac" target="_blank" rel="noopener"><?= guvenli(ceviri("KVKK Aydınlatma Metni", "Personal Data Notice")) ?></a><label for="kvkk-okundu"><?= $dil === "en" ? '.' : '’ni okudum.' ?></label>
                </span>
            </div>
            <button
                type="submit"
                name="kayit"
                value="1"
                class="kayit-buton"
            >
                <?= guvenli(ceviri("Kayıt Ol", "Sign Up")) ?>
            </button>
        </form>

        <p class="kayit-giris">
            <?= guvenli(ceviri(
                "Zaten hesabınız var mı?",
                "Already have an account?"
            )) ?>

            <a href="giris.php">
                <?= guvenli(ceviri("Giriş Yap", "Sign In")) ?>
            </a>
        </p>
    </section>
</main>

<dialog id="kvkk-pencere" class="kvkk-pencere" aria-labelledby="kvkk-baslik">
    <h2 id="kvkk-baslik" tabindex="-1" autofocus><?= guvenli(ceviri("KVKK Aydınlatma Metni", "Personal Data Notice")) ?></h2>
    <?php require __DIR__ . "/kvkk-metin.php"; ?>
    <form method="dialog">
        <button type="submit" class="kayit-buton"><?= guvenli(ceviri("Kapat", "Close")) ?></button>
    </form>
</dialog>

<?php require __DIR__ . "/site-alt.php"; ?>

<script src="uye-formu.js?v=3" defer></script>
<script src="sifre-goster.js?v=20261223-3" defer></script>
<script src="kvkk-pencere.js" defer></script>
</body>
</html>