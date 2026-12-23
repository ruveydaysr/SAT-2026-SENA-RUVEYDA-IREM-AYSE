<?php
session_start();
require_once __DIR__ . "/../aris-guvenlik.php";
header("Cache-Control: no-store");

require_once __DIR__ . "/admin-dil.php";
require_once __DIR__ . "/../baglanti.php";
require_once __DIR__ . "/../eposta-kodu.php";
require_once __DIR__ . "/../giris-siniri.php";

$hata = "";
$email = "";

if (isset($_SESSION["admin"])) {
    header("Location: admin-genel-bakis.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    aris_csrf_check();
    $email = is_string($_POST["email"] ?? null)
        ? strtolower(trim($_POST["email"]))
        : "";

    $sifre = is_string($_POST["sifre"] ?? null)
        ? $_POST["sifre"]
        : "";

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $sifre === "") {
        $hata = admin_t("E-posta veya şifre yanlış.");
    } elseif (!giris_denemesine_izin_ver($baglanti, "admin", $email)) {
        $hata = giris_siniri_mesaji($admin_dil === "en");
        if (http_response_code() === 429) {
            giris_siniri_sayacini_kaydet($baglanti, "admin", $email);
        }
    } else {
        $sorgu = mysqli_prepare(
            $baglanti,
            "SELECT kullanici_adi, sifre, email
             FROM admin
             WHERE email = ?
             LIMIT 2"
        );

        mysqli_stmt_bind_param($sorgu, "s", $email);
        mysqli_stmt_execute($sorgu);

        $sonuc = mysqli_stmt_get_result($sorgu);
        $admin = mysqli_num_rows($sonuc) === 1 ? mysqli_fetch_assoc($sonuc) : null;

        mysqli_stmt_close($sorgu);

        $dogru = false;

        if ($admin && $email !== "" && $sifre !== "") {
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

            if (
                eposta_kodu_baslat(
                    $admin["kullanici_adi"],
                    $admin["email"],
                    $admin_dil === "en"
                )
            ) {
                header("Location: ../eposta-dogrula.php");
                exit();
            }

            $hata = $admin_dil === "en"
                ? "The code could not be sent. Check your email settings and try again in a minute."
                : "Kod gönderilemedi. E-posta ayarlarını kontrol edip bir dakika sonra tekrar dene.";
        }
 else {
            require_once __DIR__.'/audit-helper.php'; aris_audit($baglanti,'login_failed',$admin['kullanici_adi']??'unknown');
            giris_siniri_sayacini_kaydet($baglanti, "admin", $email);
            $hata = admin_t("E-posta veya şifre yanlış.");
        }
    }
}
$giris_kalan_sure = giris_siniri_kalan_sure("admin");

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

        .giris {
            width: 100%;
            max-width: 380px;
            padding: 26px;
            border: 1px solid #ded6c6;
            border-radius: 18px;
            background: rgba(255, 253, 248, 0.97);
            text-align: center;
            box-shadow: 0 15px 45px rgba(20, 40, 25, 0.22);
        }

        .giris-logo-resim {
            display: block;
            width: 65px;
            height: 65px;
            margin: 0 auto 14px;
            object-fit: contain;
        }

        .giris h1 {
            margin: 0 0 10px;
            font-size: 25px;
        }

        .giris-aciklama {
            margin: 8px 0 22px;
            color: #687361;
            font-size: 13px;
            line-height: 1.6;
        }

        .giris form {
            display: grid;
            gap: 16px;
            text-align: left;
        }

        .giris label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
        }

        .giris input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d6d9c9;
            border-radius: 9px;
            background: white;
            color: #284b32;
            font: inherit;
        }

        .giris button {
            width: 100%;
            margin-top: 4px;
            padding: 13px;
            border: 0;
            border-radius: 9px;
            background: #426b46;
            color: white;
            font: inherit;
            font-weight: bold;
            cursor: pointer;
        }

        .giris button:hover {
            background: #284b32;
        }

        input:focus-visible,
        button:focus-visible,
        a:focus-visible {
            outline: 2px solid #426b46;
            outline-offset: 3px;
        }

        .hata {
            margin: 0 0 20px;
            padding: 12px;
            border: 1px solid #edccc7;
            border-radius: 8px;
            background: #f9ecea;
            color: #a63c35;
            font-size: 14px;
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

            .giris {
                padding: 24px 20px;
            }
        }
    </style>
<link rel="stylesheet" href="../site-ust.css?v=20261102-1">
<link rel="stylesheet" href="admin-ust.css?v=20261102-1">
<link rel="stylesheet" href="../sifre-goster.css?v=20261223-3">
<link rel="stylesheet" href="../hesap-karti.css?v=2">
<link rel="stylesheet" href="../site-alt.css?v=20261104-1">
</head>

<body>

<?php require_once __DIR__ . "/admin-ust-ortak.php"; ?>
<header id="aris-site-header" class="aris-site-header aris-admin-header">
    <?php admin_ortak_logo(); ?>
    <div class="aris-header-right">
        <?php admin_ortak_diller(); ?>
    </div>
</header>

<main class="hesap-arkaplani">

    <section class="giris hesap-karti" aria-labelledby="giris-baslik">

        <img
            src="../images/aris-logoo.png"
            alt=""
            class="giris-logo-resim"
            width="65"
            height="65"
        >

        <h1 id="giris-baslik">
            <?= admin_h(admin_t("Yönetici Girişi")) ?>
        </h1>

        <p class="giris-aciklama">
            <?= admin_h(admin_t(
                "Aris Pati Yuvası yönetim paneline giriş yapın."
            )) ?>
        </p>

        <?php if ($giris_kalan_sure > 0 && http_response_code() !== 503): ?>
            <p class="hata" role="status" data-giris-sayaci="<?= $giris_kalan_sure ?>">
                <?= admin_h($admin_dil === "en" ? "Too many sign-in attempts. Try again in" : "Çok fazla giriş denemesi yapıldı. Tekrar denemek için bekleyin:") ?>
                <strong data-giris-suresi><?= gmdate("i:s", $giris_kalan_sure === 180 ? 179 : $giris_kalan_sure) ?></strong>
            </p>
        <?php elseif ($hata !== ""): ?>
            <p class="hata" role="alert">
                <?= admin_h($hata) ?>
            </p>
        <?php endif; ?>

        <form action="admin-giris.php" method="POST">
<?= aris_csrf_field() ?>

            <div>
                <label for="email">
                    <?= admin_h(admin_t("E-posta Adresi")) ?>
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= admin_h($email) ?>"
                    placeholder="<?= admin_h(admin_t('E-posta adresinizi yazınız')) ?>"
                    autocomplete="username"
                    required
                >
            </div>

            <div>
                <label for="sifre">
                    <?= admin_h(admin_t("Şifre")) ?>
                </label>

                <input
                    type="password" data-sifre-goster="simge"
                    id="sifre"
                    name="sifre"
                    placeholder="<?= admin_h(admin_t('Şifrenizi yazınız')) ?>"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" name="giris" value="1">
                <?= admin_h(admin_t("Giriş Yap")) ?>
            </button>

        </form>

    </section>

</main>

<?php
$alt_site_yolu = "../";
$alt_dil = $admin_dil;
require __DIR__ . "/../site-alt.php";
?>

<script src="../sifre-goster.js?v=20261223-3" defer></script>
<script src="../giris-sayaci.js?v=2" defer></script>
</body>
</html>