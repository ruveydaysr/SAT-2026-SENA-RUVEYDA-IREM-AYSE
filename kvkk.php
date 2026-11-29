<?php
session_start();

if (in_array($_GET["lang"] ?? null, ["tr", "en"], true)) {
    $_SESSION["dil"] = $_GET["lang"];
    header("Location: kvkk.php");
    exit();
}

$dil = ($_SESSION["dil"] ?? "tr") === "en" ? "en" : "tr";
$baslik = $dil === "en" ? "Personal Data Notice" : "KVKK Aydınlatma Metni";

// Yayın öncesinde veri sorumlusunu, başvuru kanallarını, hukuki sebepleri
// ve sahiplenme, yönetim ve dış hizmetlere ilişkin aktarım bilgilerini doğrulayın.
$veriSorumlusu = "";
$basvuruAdresi = "";
$basvuruEpostasi = "";
$kacis = static function (string $deger): string {
    return htmlspecialchars($deger, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
};
?>
<!DOCTYPE html>
<html lang="<?= $dil ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $baslik ?> | Aris Pati Yuvası</title>
    <link rel="stylesheet" href="site-ust.css">
    <link rel="stylesheet" href="site-alt.css">
    <style>
        body { margin: 0; font-family: system-ui, sans-serif; }
        .kvkk-metin { max-width: 760px; margin: 2rem auto 3rem; padding: 0 1rem; line-height: 1.65; }
        .kvkk-metin h2 { font-size: 1.2rem; margin-top: 1.65rem; }
    </style>
</head>
<body>
<?php require __DIR__ . "/site-ust.php"; ?>
<main class="kvkk-metin">
    <h1><?= $baslik ?></h1>
    <?php if ($dil === "en"): ?>
        <?php if ($veriSorumlusu !== ""): ?>
            <h2>Data controller</h2>
            <p><?= $kacis($veriSorumlusu) ?> is the controller for personal data processed through Aris Pati Yuvası.</p>
        <?php endif; ?>

        <h2>What data do we process and why?</h2>
        <ul>
            <li>Your name, email address, phone number and password hash are used to create, access and manage your account.</li>
            <li>Listing information and uploaded photographs are used to create, publish and manage listings.</li>
            <li>Messages are processed to enable communication between users. Your name, phone number, email address, type of residence and any additional information you provide are processed to handle your adoption application.</li>
            <li>The name, email address and message you submit through the contact form are used to respond to your enquiry.</li>
            <li>Login attempt counters derived from account information and IP addresses are used to limit repeated login attempts and protect accounts.</li>
        </ul>

        <h2>How do we collect data and what are the legal grounds?</h2>
        <p>We collect data electronically through website forms, file uploads and login requests. Data necessary to provide account, listing, messaging and adoption application features is processed under Article 5(2)(c) of Law No. 6698 insofar as processing is directly related to entering into or performing the membership agreement. Data necessary to respond to enquiries and protect accounts is processed under Article 5(2)(f) for the controller’s legitimate interests, provided this does not harm your fundamental rights and freedoms.</p>

        <h2>Who can see your data?</h2>
        <p>Listing details are displayed to visitors. A published listing may show the owner’s name and phone number so that visitors can contact them. Messages are displayed to their recipients. Opening the WhatsApp link on a listing takes you to WhatsApp to contact the owner. Opening the embedded map loads Google Maps to display the location.</p>

        <h2>Your rights and how to apply</h2>
        <p>Under Article 11 of Law No. 6698, you may ask whether your data is processed and request information about that processing, its purpose, whether your data is used for that purpose and the third parties who receive it in Türkiye or abroad. You may ask for inaccurate or incomplete data to be corrected, or for data to be erased or destroyed when the legal conditions are met. You may ask for these actions to be communicated to third-party recipients, object to an adverse result of exclusively automated analysis and claim compensation for damage caused by unlawful processing.</p>
        <?php if ($basvuruAdresi !== ""): ?>
            <p>You may submit a written request to <?= $kacis($basvuruAdresi) ?>.</p>
        <?php endif; ?>
        <?php if ($basvuruEpostasi !== ""): ?>
            <p>You may also email <?= $kacis($basvuruEpostasi) ?> from the email address you previously provided to the controller and that is registered in the system.</p>
        <?php endif; ?>
    <?php else: ?>
        <?php if ($veriSorumlusu !== ""): ?>
            <h2>Veri sorumlusu</h2>
            <p>Aris Pati Yuvası üzerinden işlenen kişisel veriler bakımından veri sorumlusu <?= $kacis($veriSorumlusu) ?>.</p>
        <?php endif; ?>

        <h2>Hangi verileri, ne amaçla işliyoruz?</h2>
        <ul>
            <li>Ad soyad, e-posta adresi, telefon numarası ve şifre özeti, hesabınızı oluşturmak, siteye giriş yapmanızı sağlamak ve hesabınızı yönetmek için işlenir.</li>
            <li>İlan bilgileri ve yüklediğiniz fotoğraflar, ilanınızı oluşturmak, yayımlamak ve yönetmek için kullanılır.</li>
            <li>Mesaj içerikleri kullanıcıların iletişim kurması için işlenir. Sahiplenme başvurusunda verdiğiniz ad soyad, telefon, e-posta, konut türü ve ek bilgiler başvurunuzun işleme alınması için kullanılır.</li>
            <li>İletişim formunda paylaştığınız ad soyad, e-posta adresi ve mesaj içeriği, talebinizi yanıtlamak için kullanılır.</li>
            <li>Hesap bilgisi ve IP adresinden türetilen giriş denemesi sayaçları, tekrarlanan giriş denemelerini sınırlamak ve hesapları korumak için kullanılır.</li>
        </ul>

        <h2>Verileri nasıl ve hangi hukuki sebeplerle topluyoruz?</h2>
        <p>Kişisel veriler site formları, yüklenen dosyalar ve giriş istekleri aracılığıyla elektronik ortamda toplanır. Üyelik, ilan, mesajlaşma ve sahiplenme başvurusu için gerekli veriler, üyelik sözleşmesinin kurulması veya yerine getirilmesiyle doğrudan ilgili olduğu ölçüde 6698 sayılı Kanun’un 5/2-c maddesi kapsamında işlenir. İletişim taleplerini yanıtlamak ve hesapları korumak için gerekli veriler, temel hak ve özgürlüklerinize zarar vermemek kaydıyla veri sorumlusunun meşru menfaati kapsamında Kanun’un 5/2-f maddesine dayanılarak işlenir.</p>

        <h2>Veriler kimlerle paylaşılır?</h2>
        <p>Yayımlanan ilan bilgileri ziyaretçilere gösterilir. Ziyaretçilerin ilan sahibiyle iletişim kurabilmesi için ilan detayında sahibinin adı ve telefon numarası yer alabilir. Mesajlar, ilgili mesajın alıcısına gösterilir. İlandaki WhatsApp bağlantısını açtığınızda ilan sahibiyle iletişim kurmak üzere WhatsApp’a yönlendirilirsiniz. İletişim sayfasındaki haritayı açtığınızda konumu göstermek üzere Google Haritalar yüklenir.</p>

        <h2>Haklarınız ve başvuru</h2>
        <p>6698 sayılı Kanun’un 11. maddesi uyarınca verilerinizin işlenip işlenmediğini öğrenebilir ve işlenmişse bilgi isteyebilirsiniz. İşleme amacını, verilerin amacına uygun kullanılıp kullanılmadığını ve yurt içinde veya yurt dışında aktarıldığı üçüncü kişileri öğrenebilirsiniz. Eksik veya yanlış verilerin düzeltilmesini, Kanun’daki şartlar oluştuğunda verilerin silinmesini veya yok edilmesini ve bu işlemlerin ilgili üçüncü kişilere bildirilmesini isteyebilirsiniz. Yalnızca otomatik sistemlerle yapılan analiz sonucunda aleyhinize ortaya çıkan sonuca itiraz edebilir ve hukuka aykırı işleme nedeniyle uğradığınız zararın giderilmesini talep edebilirsiniz.</p>
        <?php if ($basvuruAdresi !== ""): ?>
            <p>Yazılı başvurunuzu <?= $kacis($basvuruAdresi) ?> adresine iletebilirsiniz.</p>
        <?php endif; ?>
        <?php if ($basvuruEpostasi !== ""): ?>
            <p>Veri sorumlusuna daha önce bildirdiğiniz ve sistemde kayıtlı olan e-posta adresinizden <?= $kacis($basvuruEpostasi) ?> adresine de başvurabilirsiniz.</p>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/site-alt.php"; ?>
</body>
</html>
