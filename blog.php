<?php
session_start();
require_once __DIR__ . "/site-ust-ayar.php";
require_once __DIR__ . "/baglanti.php";

/* Dil tercihi bütün iki dilli sayfalarda aynı oturumdan okunur. */
$istenen_dil = $_GET["lang"] ?? null;

if (
    is_string($istenen_dil)
    && in_array($istenen_dil, ["tr", "en"], true)
) {
    $_SESSION["dil"] = $istenen_dil;
}

$dil = $_SESSION["dil"] ?? "tr";

if (!is_string($dil) || !in_array($dil, ["tr", "en"], true)) {
    $dil = "tr";
}

$_SESSION["dil"] = $dil;

function blog_guvenli($deger)
{
    return htmlspecialchars((string)$deger, ENT_QUOTES, "UTF-8");
}

function blog_ceviri($tr, $en)
{
    global $dil;
    return $dil === "en" ? $en : $tr;
}

/* Dil bağlantılarında yalnızca bu sayfanın bilinen parametreleri taşınır. */
function blog_dil_linki($yeni_dil)
{
    $parametreler = [];

    foreach (["id", "kategori", "arama"] as $anahtar) {
        if (isset($_GET[$anahtar]) && is_string($_GET[$anahtar])) {
            $parametreler[$anahtar] = $_GET[$anahtar];
        }
    }

    $parametreler["lang"] = $yeni_dil;

    return "blog.php?" . http_build_query($parametreler);
}

function blog_arama_metni($metin)
{
    return strtolower(strtr($metin, [
        "İ" => "i",
        "I" => "i",
        "ı" => "i",
        "Ş" => "s",
        "ş" => "s",
        "Ğ" => "g",
        "ğ" => "g",
        "Ü" => "u",
        "ü" => "u",
        "Ö" => "o",
        "ö" => "o",
        "Ç" => "c",
        "ç" => "c"
    ]));
}

$kategori_adlari = [
    "Tümü" => blog_ceviri("Tümü", "All"),
    "Sahiplenme" => blog_ceviri("Sahiplenme", "Adoption"),
    "Kedi Bakımı" => blog_ceviri("Kedi Bakımı", "Cat Care"),
    "Köpek Bakımı" => blog_ceviri("Köpek Bakımı", "Dog Care"),
    "Kuş Bakımı" => blog_ceviri("Kuş Bakımı", "Bird Care"),
    "Pet Dünyası" => blog_ceviri("Pet Dünyası", "Pet Life")
];

$menu_kategorileri = [
    ["Kedi", "Cat", "🐱"],
    ["Köpek", "Dog", "🐶"],
    ["Kuş", "Bird", "🐦"],
    ["Balık", "Fish", "🐠"],
    ["Tavşan", "Rabbit", "🐰"],
    ["Kemirgen", "Rodent", "🐹"],
    ["Sürüngen", "Reptile", "🦎"],
    ["Diğer", "Other", "🐾"]
];

/*
 * Her bölüm:
 * [Türkçe başlık, İngilizce başlık, Türkçe metin, İngilizce metin]
 */
require_once __DIR__.'/final-ortak.php';
require_once __DIR__.'/blog-veri.php';
$yazilar=aris_blog_all($dil);

$kategori = is_string($_GET["kategori"] ?? null)
    ? trim($_GET["kategori"])
    : "Tümü";

if (!array_key_exists($kategori, $kategori_adlari)) {
    $kategori = "Tümü";
}

$arama = is_string($_GET["arama"] ?? null)
    ? trim($_GET["arama"])
    : "";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

$secili_yazi = $id && isset($yazilar[$id])
    ? $yazilar[$id]
    : null;

$bulunamadi = isset($_GET["id"]) && !$secili_yazi;

if ($bulunamadi) {
    http_response_code(404);
}

$liste = [];

foreach ($yazilar as $yazi_id => $yazi) {
    if ($kategori !== "Tümü" && $yazi["kategori"] !== $kategori) {
        continue;
    }

    $aranacak = $yazi["baslik"] . " " . $yazi["ozet"]
        . " " . $kategori_adlari[$yazi["kategori"]];

    /* Bölüm metinleri her iki dilde de aranabilir. */
    foreach ($yazi["bolumler"] as $bolum) {
        $aranacak .= " " . implode(" ", $bolum);
    }

    if (
        $arama !== ""
        && strpos(
            blog_arama_metni($aranacak),
            blog_arama_metni($arama)
        ) === false
    ) {
        continue;
    }

    $liste[$yazi_id] = $yazi;
}
?>
<!DOCTYPE html>
<html lang="<?= blog_guvenli($dil) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= blog_guvenli(
        $secili_yazi
            ? $secili_yazi["baslik"] . " | Aris Blog"
            : "Blog | Aris Pati Yuvası"
    ) ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        html {
            scrollbar-gutter: stable;
        }

        body {
            margin: 0;
            background: #f5f0e6;
            color: #284b32;
            font-family: Arial, sans-serif;
        }

        a {
            color: inherit;
        }

        a:focus-visible,
        button:focus-visible,
        input:focus-visible {
            outline: 3px solid #8fa97d;
            outline-offset: 3px;
        }

        .ilan-ust {
            position: relative;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 24px;
            min-height: 88px;
            padding: 16px 24px;
            border-bottom: 1px solid #35583b;
            background: #426b46;
        }

        .ilan-logo {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
            color: white;
            text-decoration: none;
        }

        .ilan-logo img {
            width: 54px;
            height: 54px;
            padding: 5px;
            border: 1px solid #eee5d3;
            border-radius: 12px;
            background: #fffdf8;
            object-fit: contain;
        }

        .ilan-logo strong {
            display: block;
            font-size: 20px;
            line-height: 1.3;
        }

        .ilan-logo small {
            display: block;
            margin-top: 5px;
            font-size: 11px;
            line-height: 1.4;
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
            border: 1px solid rgba(255, 255, 255, .35);
            border-radius: 8px;
        }

        .dil-secici a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 37px;
            min-height: 30px;
            padding: 5px 9px;
            border-radius: 5px;
            color: white;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
        }

        .dil-secici a:hover {
            background: #35583b;
        }

        .dil-secici a.aktif {
            background: #eee5d3;
            color: #284b32;
        }

        .ilan-menu {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 4px;
            margin-left: auto;
        }

        .ilan-menu > a,
        .kategori-baslik {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 40px;
            padding: 10px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: white;
            font: normal 14px/20px Arial, sans-serif;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
        }

        .ilan-menu > a:hover,
        .kategori-menu:hover .kategori-baslik,
        .kategori-menu:focus-within .kategori-baslik {
            background: #284b32;
        }

        .ilan-menu > a[aria-current="page"] {
            background: #eee5d3;
            color: #284b32;
            font-weight: bold;
        }

        .kategori-menu {
            position: relative;
        }

        .kategori-acilir {
            position: absolute;
            top: 100%;
            right: 0;
            z-index: 200;
            display: none;
            width: 205px;
            max-width: calc(100vw - 36px);
            padding: 8px;
            border: 1px solid #ded6c6;
            border-radius: 12px;
            background: #fffdf8;
            box-shadow: 0 12px 28px rgba(40, 75, 50, .16);
        }

        .kategori-menu:hover .kategori-acilir,
        .kategori-menu:focus-within .kategori-acilir {
            display: block;
        }

        .kategori-acilir a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 7px;
            font-size: 14px;
            text-decoration: none;
        }

        .kategori-acilir a:hover {
            background: #e6eddf;
        }

        main {
            width: min(1200px, calc(100% - 40px));
            margin: 28px auto 60px;
        }

        .sayfa-yolu {
            margin-bottom: 22px;
            color: #687361;
            font-size: 13px;
            line-height: 1.7;
        }

        .sayfa-yolu a {
            text-decoration: none;
        }

        .blog-giris {
            margin-bottom: 28px;
            padding: 35px;
            border: 1px solid #d7dfcc;
            border-radius: 16px;
            background: #e6eddf;
        }

        .blog-giris small {
            color: #426b46;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .blog-giris h1 {
            margin: 12px 0;
            font-size: clamp(28px, 4vw, 42px);
        }

        .blog-giris p {
            margin: 0;
            color: #687361;
            line-height: 1.8;
        }

        .blog-duzen {
            display: grid;
            grid-template-columns: 225px minmax(0, 1fr);
            align-items: start;
            gap: 25px;
        }

        .yan-panel {
            padding: 20px;
            border: 1px solid #dedccd;
            border-radius: 12px;
            background: #fffdf8;
        }

        .yan-panel h2 {
            margin: 0 0 15px;
            font-size: 18px;
        }

        .blog-kategori {
            display: block;
            margin-bottom: 6px;
            padding: 12px;
            border-radius: 8px;
            color: #687361;
            font-size: 14px;
            text-decoration: none;
        }

        .blog-kategori:hover,
        .blog-kategori.secili {
            background: #e6eddf;
            color: #284b32;
        }

        .blog-kategori.secili {
            font-weight: bold;
        }

        .blog-sonuclar {
            min-width: 0;
        }

        .arama {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
        }

        .arama input {
            flex: 1;
            min-width: 0;
            padding: 13px;
            border: 1px solid #dedccd;
            border-radius: 8px;
            background: #fffdf8;
            color: #284b32;
            font: inherit;
        }

        .arama button {
            padding: 12px 18px;
            border: 0;
            border-radius: 8px;
            background: #426b46;
            color: white;
            font: inherit;
            cursor: pointer;
        }

        .arama button:hover {
            background: #284b32;
        }

        .yazi-sayisi {
            margin: 0 0 18px;
            color: #687361;
            font-size: 13px;
        }

        .blog-kartlar {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .blog-kart {
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow: hidden;
            border: 1px solid #dedccd;
            border-radius: 12px;
            background: #fffdf8;
        }

        .blog-kart:hover {
            box-shadow: 0 8px 24px rgba(40, 75, 50, .12);
        }

        .kart-resim {
            display: block;
            background: #e6eddf;
        }

        .kart-resim img {
            display: block;
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
        }

        .kart-icerik {
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 20px;
        }

        .yazi-kategori {
            align-self: flex-start;
            display: inline-block;
            padding: 5px 8px;
            border-radius: 6px;
            background: #e6eddf;
            color: #426b46;
            font-size: 11px;
        }

        .kart-icerik h2 {
            margin: 14px 0 12px;
            font-size: 18px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .kart-icerik h2 a {
            text-decoration: none;
        }

        .kart-icerik p {
            margin: 0 0 20px;
            color: #687361;
            font-size: 13px;
            line-height: 1.8;
        }

        .incele {
            display: block;
            margin-top: auto;
            padding-top: 15px;
            border-top: 1px solid #dedccd;
            color: #426b46;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
        }

        .incele:hover {
            text-decoration: underline;
        }

        .bos-sonuc {
            grid-column: 1 / -1;
            padding: 35px;
            border: 1px solid #dedccd;
            border-radius: 12px;
            background: #fffdf8;
            line-height: 1.8;
            text-align: center;
        }

        .yazi-detay {
            max-width: 850px;
            margin: auto;
            overflow: hidden;
            border: 1px solid #dedccd;
            border-radius: 16px;
            background: #fffdf8;
        }

        .detay-resim {
            display: block;
            width: 100%;
            max-height: 440px;
            object-fit: cover;
            background: #e6eddf;
        }

        .detay-icerik {
            padding: 35px;
        }

        .detay-icerik h1 {
            margin: 18px 0;
            font-size: clamp(25px, 4vw, 36px);
            line-height: 1.4;
        }

        .detay-ozet {
            margin: 25px 0;
            padding: 18px;
            border-left: 4px solid #426b46;
            background: #e6eddf;
            line-height: 1.8;
        }

        .detay-icerik h2 {
            margin: 34px 0 12px;
            font-size: 21px;
            line-height: 1.5;
        }

        .detay-icerik p {
            margin: 0;
            color: #53634e;
            line-height: 1.9;
            overflow-wrap: anywhere;
        }

        .geri-buton {
            display: inline-block;
            margin-top: 30px;
            padding: 12px 18px;
            border-radius: 8px;
            background: #426b46;
            color: white;
            text-decoration: none;
        }

        .geri-buton:hover {
            background: #284b32;
        }


        @media (max-width: 1100px) {
            .ust-sag {
                flex-basis: 100%;
            }

            .ilan-menu {
                width: 100%;
            }
        }

        @media (max-width: 1000px) {
            .blog-kartlar {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 750px) {
            .blog-duzen {
                grid-template-columns: 1fr;
            }

            .yan-panel {
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
            }

            .yan-panel h2 {
                width: 100%;
            }

            .blog-kategori {
                margin: 0;
            }

            .blog-giris,
            .detay-icerik {
                padding: 24px;
            }
        }

        @media (max-width: 700px) {
            .ilan-ust {
                padding: 15px 18px;
                gap: 16px;
            }

            .ilan-menu > a,
            .kategori-baslik {
                padding: 8px;
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            .blog-kartlar {
                grid-template-columns: 1fr;
            }

            .detay-icerik {
                padding: 22px 18px;
            }
        }
    </style>
<link rel="stylesheet" href="site-ust.css?v=20261124-1">
<link rel="stylesheet" href="site-alt.css?v=20261104-1">
</head>

<body>

<?php require __DIR__ . "/site-ust.php"; ?>

<main>
    <div class="sayfa-yolu">
        <a href="index.php">
            <?= blog_ceviri("Ana Sayfa", "Home") ?>
        </a>
        ›
        <a href="blog.php">Blog</a>

        <?php if ($secili_yazi): ?>
            › <?= blog_guvenli(
                $kategori_adlari[$secili_yazi["kategori"]]
            ) ?>
        <?php endif; ?>
    </div>

    <?php if ($secili_yazi): ?>

        <article class="yazi-detay">
            <img
                src="<?= blog_guvenli($secili_yazi["resim"]) ?>"
                alt="<?= blog_guvenli($secili_yazi["baslik"]) ?>"
                class="detay-resim"
            >

            <div class="detay-icerik">
                <span class="yazi-kategori">
                    <?= blog_guvenli(
                        $kategori_adlari[$secili_yazi["kategori"]]
                    ) ?>
                </span>

                <h1><?= blog_guvenli($secili_yazi["baslik"]) ?></h1>

                <div class="detay-ozet">
                    <?= blog_guvenli($secili_yazi["ozet"]) ?>
                </div>

                <?php foreach ($secili_yazi["bolumler"] as $bolum): ?>
                    <section>
                        <h2>
                            <?= blog_guvenli(
                                blog_ceviri($bolum[0], $bolum[1])
                            ) ?>
                        </h2>

                        <p>
                            <?= blog_guvenli(
                                blog_ceviri($bolum[2], $bolum[3])
                            ) ?>
                        </p>
                    </section>
                <?php endforeach; ?>

                <a href="blog.php" class="geri-buton">
                    <?= blog_ceviri(
                        "← Tüm Blog Yazıları",
                        "← All Blog Posts"
                    ) ?>
                </a>
            </div>
        </article>

    <?php elseif ($bulunamadi): ?>

        <div class="bos-sonuc">
            <h1>
                <?= blog_ceviri("Yazı bulunamadı.", "Post not found.") ?>
            </h1>

            <a href="blog.php">
                <?= blog_ceviri(
                    "Blog yazılarına dön",
                    "Return to blog posts"
                ) ?>
            </a>
        </div>

    <?php else: ?>

        <section class="blog-giris">
            <small>ARİS BLOG</small>

            <h1>
                <?= blog_ceviri(
                    "Minik dostlar, faydalı bilgiler.",
                    "Little companions, helpful advice."
                ) ?>
            </h1>

            <p>
                <?= blog_ceviri(
                    "Sahiplenme, bakım ve birlikte yaşam hakkında yazılarımızı keşfet.",
                    "Explore our articles about adoption, everyday care and living together."
                ) ?>
            </p>
        </section>

        <div class="blog-duzen">
            <aside
                class="yan-panel"
                aria-label="<?= blog_ceviri(
                    "Blog kategorileri",
                    "Blog categories"
                ) ?>"
            >
                <h2>
                    <?= blog_ceviri("Kategoriler", "Categories") ?>
                </h2>

                <?php foreach ($kategori_adlari as $deger => $gorunen_ad): ?>
                    <a
                        href="blog.php?<?= blog_guvenli(http_build_query([
                            "kategori" => $deger,
                            "arama" => $arama
                        ])) ?>"
                        class="blog-kategori <?= $kategori === $deger ? "secili" : "" ?>"
                        <?= $kategori === $deger ? 'aria-current="page"' : "" ?>
                    >
                        <?= blog_guvenli($gorunen_ad) ?>
                    </a>
                <?php endforeach; ?>
            </aside>

            <section
                class="blog-sonuclar"
                aria-label="<?= blog_ceviri("Blog yazıları", "Blog posts") ?>"
            >
                <form action="blog.php" method="GET" class="arama">
                    <input
                        type="hidden"
                        name="kategori"
                        value="<?= blog_guvenli($kategori) ?>"
                    >

                    <input
                        type="search"
                        name="arama"
                        value="<?= blog_guvenli($arama) ?>"
                        placeholder="<?= blog_ceviri(
                            "Blog yazılarında ara...",
                            "Search blog posts..."
                        ) ?>"
                        aria-label="<?= blog_ceviri(
                            "Blog yazılarında ara",
                            "Search blog posts"
                        ) ?>"
                    >

                    <button type="submit">
                        <?= blog_ceviri("Ara", "Search") ?>
                    </button>
                </form>

                <p class="yazi-sayisi">
                    <?php
                    $adet = count($liste);

                    if ($dil === "tr") {
                        echo $adet . " yazı bulundu.";
                    } else {
                        echo $adet . ($adet === 1
                            ? " post found."
                            : " posts found.");
                    }
                    ?>
                </p>

                <div class="blog-kartlar">
                    <?php foreach ($liste as $yazi_id => $yazi): ?>
                        <article class="blog-kart">
                            <a
                                href="blog.php?id=<?= (int)$yazi_id ?>"
                                class="kart-resim"
                                aria-label="<?= blog_guvenli($yazi["baslik"]) ?>"
                            >
                                <img
                                    src="<?= blog_guvenli($yazi["resim"]) ?>"
                                    alt="<?= blog_guvenli($yazi["baslik"]) ?>"
                                    loading="lazy"
                                >
                            </a>

                            <div class="kart-icerik">
                                <span class="yazi-kategori">
                                    <?= blog_guvenli(
                                        $kategori_adlari[$yazi["kategori"]]
                                    ) ?>
                                </span>

                                <h2>
                                    <a href="blog.php?id=<?= (int)$yazi_id ?>">
                                        <?= blog_guvenli($yazi["baslik"]) ?>
                                    </a>
                                </h2>

                                <p><?= blog_guvenli($yazi["ozet"]) ?></p>

                                <a
                                    href="blog.php?id=<?= (int)$yazi_id ?>"
                                    class="incele"
                                >
                                    <?= blog_ceviri(
                                        "Detaylı İncele →",
                                        "Read More →"
                                    ) ?>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <?php if (!$liste): ?>
                        <div class="bos-sonuc">
                            <h2>
                                <?= blog_ceviri(
                                    "Aradığın yazı bulunamadı.",
                                    "No matching posts were found."
                                ) ?>
                            </h2>

                            <p>
                                <?= blog_ceviri(
                                    "Başka bir kelime veya kategori deneyebilirsin.",
                                    "Try another search term or category."
                                ) ?>
                            </p>

                            <a href="blog.php">
                                <?= blog_ceviri(
                                    "Tüm yazıları göster",
                                    "Show all posts"
                                ) ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

    <?php endif; ?>
</main>

<?php require __DIR__ . "/site-alt.php"; ?>

</body>
</html>