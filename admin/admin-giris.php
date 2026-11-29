<?php
session_start();

require_once __DIR__ . "/admin-dil.php";
require_once __DIR__ . "/../baglanti.php";
require_once __DIR__ . "/../eposta-kodu.php";
require_once __DIR__ . "/../giris-siniri.php";

$hata = "";
$kullanici_adi = "";

if (isset($_SESSION["admin"])) {
    header("Location: admin-genel-bakis.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $kullanici_adi = is_string($_POST["kullanici_adi"] ?? null)
        ? trim($_POST["kullanici_adi"])
        : "";

    $sifre = is_string($_POST["sifre"] ?? null)
        ? $_POST["sifre"]
        : "";

    if ($kullanici_adi === "" || $sifre === "") {
        $hata = admin_t("Kullanıcı adı veya şifre yanlış.");
    } elseif (!giris_denemesine_izin_ver($baglanti, "admin", $kullanici_adi)) {
        $hata = giris_siniri_mesaji($admin_dil === "en");
    } else {
        $sorgu = mysqli_prepare(
            $baglanti,
            "SELECT kullanici_adi, sifre
             FROM admin
             WHERE kullanici_adi = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($sorgu, "s", $kullanici_adi);
        mysqli_stmt_execute($sorgu);

        $sonuc = mysqli_stmt_get_result($sorgu);
        $admin = mysqli_fetch_assoc($sonuc);

        mysqli_stmt_close($sorgu);

        $dogru = false;

        if ($admin && $kullanici_adi !== "" && $sifre !== "") {
            $kayitli_sifre = (string) $admin["sifre"];
            $bilgi = password_get_info($kayitli_sifre);

            if (!empty($bilgi["algo"])) {
                $dogru = password_verify($sifre, $kayitli_sifre);
            } else {
                // Eski açık şifreyi başarılı girişte hash'e dönüştür.
                $dogru = hash_equals($kayitli_sifre, $sifre);

                if ($dogru) {
                    $hash = password_hash($sifre, PASSWORD_DEFAULT);

                    $guncelle = mysqli_prepare(
                        $baglanti,
                        "UPDATE admin
                         SET sifre = ?
                         WHERE kullanici_adi = ? AND sifre = ?
                         LIMIT 1"
                    );

                    mysqli_stmt_bind_param(
                        $guncelle,
                        "sss",
                        $hash,
                        $admin["kullanici_adi"],
                        $kayitli_sifre
                    );

                    mysqli_stmt_execute($guncelle);
                    mysqli_stmt_close($guncelle);
                }
            }
        }

        if ($dogru) {
            $ayar = eposta_ayarlari();
            if (($ayar["admin_kullanici_adi"] ?? null) === $admin["kullanici_adi"]
                && eposta_kodu_baslat($admin["kullanici_adi"], $admin_dil === "en")) {
                header("Location: ../eposta-dogrula.php");
                exit();
            }
            $hata = $admin_dil === "en"
                ? "The code could not be sent. Check your email settings and try again in a minute."
                : "Kod gönderilemedi. E-posta ayarlarını kontrol edip bir dakika sonra tekrar dene.";
        } else {
            $hata = admin_t("Kullanıcı adı veya şifre yanlış.");
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?= admin_h($admin_dil) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= admin_h(admin_t("Yönetici Girişi | Aris Pati Yuvası")) ?>
    </title>

    <style>
        * {
            box-sizing: border-box;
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

        .giris-ust {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            padding: 16px 5%;
            border-bottom: 1px solid #ded6c6;
            background: #fffdf8;
        }

        .admin-logo {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: #284b32;
            text-decoration: none;
        }

        .admin-logo img {
            width: 48px;
            height: 48px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .admin-logo strong {
            display: block;
            font-size: 19px;
        }

        .admin-logo small {
            display: block;
            margin-top: 5px;
            color: #687361;
            font-size: 11px;
        }

        .giris-ust nav {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 6px;
        }

        .giris-ust nav a {
            padding: 10px 13px;
            border-radius: 8px;
            color: #284b32;
            font-size: 14px;
            text-decoration: none;
        }

        .giris-ust nav a:hover {
            background: #e6eddf;
        }

        .giris-ana {
            display: flex;
            flex: 1;
            align-items: center;
            justify-content: center;
            padding: 24px 20px;
            background: #879273 url("../images/anasayfa-kapak.png") center top / 100% auto no-repeat;
        }

        .giris-kart {
            width: 100%;
            position: relative;
            box-sizing: border-box;
            max-width: 380px;
            padding: 24px 26px;
            border: 1px solid #ded6c6;
            border-radius: 16px;
            background: #fffdf8;
        }

        .giris-kart > img {
            display: block;
            width: 60px;
            height: 60px;
            margin: 0 auto 20px;
            object-fit: contain;
        }

        .giris-kart h1 {
            margin: 0 0 12px;
            font-size: 28px;
            line-height: 1.4;
            text-align: center;
        }

        .giris-aciklama {
            margin: 0 0 25px;
            color: #687361;
            font-size: 14px;
            line-height: 1.7;
            text-align: center;
        }

        .giris-kart label {
            display: block;
            margin: 18px 0 8px;
            font-size: 14px;
            font-weight: bold;
        }

        .giris-kart input:not([type="hidden"]) {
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

        .giris-kart input:focus {
            border-color: #426b46;
            outline: 2px solid #d5e2cd;
            outline-offset: 1px;
        }

        .giris-buton {
            display: block;
            width: 100%;
            min-height: 45px;
            margin-top: 25px;
            padding: 12px;
            border: 0;
            border-radius: 8px;
            background: #426b46;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .giris-buton:hover {
            background: #284b32;
        }

        .hata {
            padding: 13px 15px;
            border: 1px solid #e1bdb5;
            border-radius: 8px;
            background: #fff0ec;
            color: #8c3931;
            font-size: 14px;
            line-height: 1.6;
        }

        input:focus-visible,
        button:focus-visible,
        a:focus-visible {
            outline: 2px solid #426b46;
            outline-offset: 3px;
        }

        @media (max-width: 650px) {
            .giris-ust {
                justify-content: center;
                padding: 16px;
            }

            .giris-ust nav {
                width: 100%;
            }

            .giris-ust nav a {
                padding: 8px 10px;
                font-size: 13px;
            }

            .giris-ust .admin-dil-secimi {
                margin-left: 0 !important;
            }

            .giris-kart {
                padding: 25px;
            }

            .giris-kart h1 {
                font-size: 25px;
            }
        }
        @media (min-width: 801px) {
            .giris-ana {
                position: relative;
                isolation: isolate;
                box-sizing: border-box;
                /* Giriş ekranıyla aynı görsel yüksekliği, form uzadığında sabit kalır. */
                --admin-gorsel-yuksekligi: max(637px, calc(100vw / 3));
                min-height: var(--admin-gorsel-yuksekligi);
                align-items: flex-start;
                background: #e3cab1;
            }

            /* Görseli esnetmeden hayvanları kartın iki yanında tut. */
            .giris-ana::before,
            .giris-ana::after {
                content: "";
                position: absolute;
                z-index: -1;
                top: 0;
                width: 50%;
                height: var(--admin-gorsel-yuksekligi);
                background: url("../images/anasayfa-kapak.png") left top / auto 100% no-repeat;
            }

            .giris-ana::before {
                left: 0;
            }

            .giris-ana::after {
                right: 0;
                background-position: right top;
            }
        }

        @media (max-width: 800px) {
            .giris-ana {
                padding: 35vw 16px 28px;
            }
        }
    </style>
<link rel="stylesheet" href="../site-ust.css?v=20261102-1">
<link rel="stylesheet" href="admin-ust.css?v=20261102-1">
<link rel="stylesheet" href="../sifre-goster.css">
</head>

<body>

<?php require_once __DIR__ . "/admin-ust-ortak.php"; ?>
<header id="aris-site-header" class="aris-site-header aris-admin-header">
    <?php admin_ortak_logo(); ?>
    <div class="aris-header-right">
        <?php admin_ortak_diller(); ?>
    </div>
</header>

<main class="giris-ana">

    <section class="giris-kart" aria-labelledby="giris-baslik">

        <img
            src="../images/aris-logoo.png"
            alt=""
            width="60"
            height="60"
        >

        <h1 id="giris-baslik">
            <?= admin_h(admin_t("Yönetici Girişi")) ?>
        </h1>

        <p class="giris-aciklama">
            <?= admin_h(admin_t(
                "Aris Pati Yuvası yönetim paneline giriş yapın."
            )) ?>
        </p>

        <?php if ($hata !== ""): ?>
            <p class="hata" role="alert">
                <?= admin_h($hata) ?>
            </p>
        <?php endif; ?>

        <form action="admin-giris.php" method="POST">

            <div>
                <label for="kullanici_adi">
                    <?= admin_h(admin_t("Kullanıcı Adı")) ?>
                </label>

                <input
                    type="text"
                    id="kullanici_adi"
                    name="kullanici_adi"
                    value="<?= admin_h($kullanici_adi) ?>"
                    placeholder="<?= admin_h(admin_t('Kullanıcı adınızı yazınız')) ?>"
                    autocomplete="username"
                    required
                >
            </div>

            <div>
                <label for="sifre">
                    <?= admin_h(admin_t("Şifre")) ?>
                </label>

                <input
                    type="password" data-sifre-goster
                    id="sifre"
                    name="sifre"
                    placeholder="<?= admin_h(admin_t('Şifrenizi yazınız')) ?>"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button class="giris-buton" type="submit" name="giris" value="1">
                <?= admin_h(admin_t("Giriş Yap")) ?>
            </button>

        </form>

    </section>

</main>

<script src="../sifre-goster.js" defer></script>
</body>
</html>