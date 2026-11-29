<?php
session_start();

if (in_array($_GET["lang"] ?? null, ["tr", "en"], true)) {
    $_SESSION["dil"] = $_GET["lang"];
    header("Location: kvkk.php");
    exit();
}

$dil = ($_SESSION["dil"] ?? "tr") === "en" ? "en" : "tr";
$baslik = $dil === "en" ? "Personal Data Notice" : "KVKK Aydınlatma Metni";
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
        .kvkk-taslak { border-inline-start: 3px solid #946526; padding-inline-start: .9rem; }
    </style>
</head>
<body>
<?php require __DIR__ . "/site-ust.php"; ?>
<main class="kvkk-metin">
    <h1><?= $baslik ?></h1>
    <?php if ($dil === "en"): ?>
        <p class="kvkk-taslak"><strong>Student project draft.</strong> The controller’s identity, application channel, legal grounds and transfer details must be confirmed before publication.</p>

        <h2>Data collected and purposes</h2>
        <p>Aris Pati Yuvası collects names, email addresses, phone numbers and password hashes to create and manage member accounts. Information submitted through listing, messaging, adoption and contact forms is used to manage listings, connect people involved in adoption and respond to queries. Login counters derived from the account identifier and IP address are used for account security.</p>

        <h2>Collection method and legal grounds</h2>
        <p>Data is collected electronically from website forms and login requests. The controller will specify the legal ground applicable to each processing purpose under Law No. 6698.</p>

        <h2>Recipients and transfer purposes</h2>
        <p>Listing content can be visible to site visitors. Messages and adoption applications can be seen by the relevant participants or administrators, depending on the operation. The controller will confirm any further recipient groups and transfer purposes.</p>

        <h2>Your rights and applications</h2>
        <p>Under Article 11 of Law No. 6698, you may ask whether your data is processed and request information on the purpose, use and recipients. You may request correction, deletion or destruction where applicable and notification of these actions to recipients. You may object to adverse results of exclusively automated analysis and seek compensation for damage caused by unlawful processing.</p>
        <p>The controller’s name and dedicated application channel will be stated here once confirmed.</p>
    <?php else: ?>
        <p class="kvkk-taslak"><strong>Öğrenci projesi taslağı.</strong> Yayın öncesinde veri sorumlusunun kimliği, başvuru kanalı, işleme şartları ve aktarım bilgileri doğrulanmalıdır.</p>

        <h2>İşlenen veriler ve amaçlar</h2>
        <p>Aris Pati Yuvası’nda üyelik hesabı oluşturmak ve yönetmek için ad soyad, e-posta adresi, telefon numarası ve şifre özeti işlenir. İlan, mesajlaşma, sahiplenme ve iletişim formlarında girilen bilgiler ilanları yönetmek, sahiplenme sürecindeki tarafları buluşturmak ve iletileri yanıtlamak için kullanılır. Hesap bilgisi ve IP adresinden türetilen giriş denemesi sayaçları hesap güvenliği amacıyla tutulur.</p>

        <h2>Toplama yöntemi ve hukuki sebep</h2>
        <p>Veriler site formları ve giriş istekleri üzerinden elektronik ortamda toplanır. Veri sorumlusu, her işleme amacına karşılık gelen 6698 sayılı Kanun kapsamındaki işleme şartını belirleyerek bu bölümde açıklayacaktır.</p>

        <h2>Alıcılar ve aktarım amaçları</h2>
        <p>Yayımlanan ilan içeriği site ziyaretçilerine gösterilebilir. Mesajları ve sahiplenme başvurularını, işlemin türüne göre ilgili taraflar veya site yöneticileri görebilir. Diğer alıcı grupları ve aktarım amaçları veri sorumlusu tarafından doğrulanacaktır.</p>

        <h2>Haklarınız ve başvuru</h2>
        <p>6698 sayılı Kanun’un 11. maddesi uyarınca verilerinizin işlenip işlenmediğini, işleme amacını, amacına uygun kullanılıp kullanılmadığını ve aktarıldığı kişileri öğrenebilirsiniz. Düzeltme, koşulları oluştuğunda silme veya yok etme ve bu işlemlerin alıcılara bildirilmesini talep edebilirsiniz. Münhasıran otomatik analizle ortaya çıkan aleyhinize sonuçlara itiraz edebilir ve hukuka aykırı işleme nedeniyle uğradığınız zararın giderilmesini isteyebilirsiniz.</p>
        <p>Veri sorumlusunun adı ve başvuru kanalı doğrulandığında burada belirtilecektir.</p>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/site-alt.php"; ?>
</body>
</html>
