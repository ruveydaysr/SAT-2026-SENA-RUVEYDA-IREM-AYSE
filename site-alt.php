<?php
/* Ortak kullanıcı sayfası alt bölümü. */
$alt_cerez_oturumu = 'ziyaretci';
if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['uye_id'])) {
    $alt_oturum_imzasi = hash('sha256', session_id());
    if (($_SESSION['cerez_oturumu']['imza'] ?? '') !== $alt_oturum_imzasi) {
        $_SESSION['cerez_oturumu'] = [
            'imza' => $alt_oturum_imzasi,
            'anahtar' => bin2hex(random_bytes(16))
        ];
    }
    $alt_cerez_oturumu = $_SESSION['cerez_oturumu']['anahtar'];
} elseif (session_status() === PHP_SESSION_ACTIVE) {
    unset($_SESSION['cerez_oturumu']);
}
$alt_site_yolu = $alt_site_yolu ?? '';
$alt_en = ($alt_dil ?? $dil ?? ($_SESSION['dil'] ?? 'tr')) === 'en';
$alt_yazi = static function ($tr, $en) use ($alt_en) {
    return htmlspecialchars($alt_en ? $en : $tr, ENT_QUOTES, 'UTF-8');
};
?>
<footer class="aris-footer" aria-label="<?= $alt_yazi('Site alt bilgisi', 'Site footer') ?>">
    <div class="aris-footer-grid">
        <div class="aris-footer-brand">
            <a href="<?= $alt_site_yolu ?>index.php" class="aris-footer-logo">
                <img src="<?= $alt_site_yolu ?>images/aris-logoo.png" width="52" height="52" alt="Aris Pati Yuvası">
                <strong>Aris Pati Yuvası</strong>
            </a>
            <p><?= $alt_yazi('Her can dostuna bir yuva.', 'A home for every animal.') ?></p>
            <p><?= $alt_yazi('Yeni bir dostla tanışın, bir hayata sevgiyle dokunun. Sahiplenme yolculuğunuzda yanınızdayız.', 'Meet a new companion and make a difference with love. We are here for your adoption journey.') ?></p>
        </div>
        <nav aria-label="<?= $alt_yazi('Kurumsal', 'About us') ?>">
            <h2><?= $alt_yazi('Kurumsal', 'About Us') ?></h2>
            <a href="<?= $alt_site_yolu ?>hakkimizda.php"><?= $alt_yazi('Hakkımızda', 'Our Story') ?></a>
            <a href="<?= $alt_site_yolu ?>iletisim.php"><?= $alt_yazi('İletişim', 'Contact') ?></a>
            <a href="#cerez-baslik" data-cerez-ayar hidden><?= $alt_yazi('Çerez tercihleri', 'Cookie preferences') ?></a>
            <a href="<?= $alt_site_yolu ?>kvkk.php"><?= $alt_yazi('KVKK Aydınlatma Metni', 'Personal Data Notice') ?></a>
        </nav>
        <nav aria-label="<?= $alt_yazi('Sahiplenme', 'Adoption') ?>">
            <h2><?= $alt_yazi('Sahiplenme', 'Adoption') ?></h2>
            <a href="<?= $alt_site_yolu ?>ilanlar.php"><?= $alt_yazi('Dostunu Bul', 'Find a Companion') ?></a>
            <a href="<?= $alt_site_yolu ?>ilan-ver.php"><?= $alt_yazi('İlan Ver', 'Post a Listing') ?></a>
            <a href="<?= $alt_site_yolu ?>ilanlar.php?tur=Kedi"><?= $alt_yazi('Kedi İlanları', 'Cats') ?></a>
            <a href="<?= $alt_site_yolu ?>ilanlar.php?tur=<?= rawurlencode('Köpek') ?>"><?= $alt_yazi('Köpek İlanları', 'Dogs') ?></a>
        </nav>
        <nav aria-label="<?= $alt_yazi('Faydalı Bağlantılar', 'Useful links') ?>">
            <h2><?= $alt_yazi('Faydalı Bağlantılar', 'Useful Links') ?></h2>
            <a href="<?= $alt_site_yolu ?>blog.php"><?= $alt_yazi('Blog ve Bakım Bilgileri', 'Blog and Pet Care') ?></a>
            <a href="<?= $alt_site_yolu ?>profil.php"><?= $alt_yazi('Hesabım', 'My Account') ?></a>
            <a href="<?= $alt_site_yolu ?>mesajlar.php"><?= $alt_yazi('Mesajlarım', 'My Messages') ?></a>
            <a href="<?= $alt_site_yolu ?>profil.php?bolum=hesap#hesabi-sil"><?= $alt_yazi('Hesap Silme', 'Delete Account') ?></a>
            <a href="<?= $alt_site_yolu ?>iletisim.php"><?= $alt_yazi('Yardım ve Destek', 'Help and Support') ?></a>
        </nav>
    </div>
    <div class="aris-footer-bottom">
        <span>© <?= date('Y') ?> Aris Pati Yuvası. <?= $alt_yazi('Tüm hakları saklıdır.', 'All rights reserved.') ?></span>
        <span><?= $alt_yazi('Satın alma, sahiplen.', 'Adopt a friend.') ?></span>
    </div>
</footer>

<link rel="stylesheet" href="<?= $alt_site_yolu ?>cerez-tercihleri.css?v=3">
<section class="cerez-panel" aria-labelledby="cerez-baslik" data-cerez-panel data-cerez-oturumu="<?= htmlspecialchars($alt_cerez_oturumu, ENT_QUOTES, 'UTF-8') ?>" hidden>
    <h2 id="cerez-baslik" tabindex="-1"><?= $alt_yazi('Çerez tercihleri', 'Cookie preferences') ?></h2>
    <p><?= $alt_yazi('Siteye giriş ve dil tercihi için gerekli çerezler kullanılır. İzin verirseniz ana sayfadaki şehir haritası gösterilir ve iletişim sayfasındaki Google Haritalar yüklenir. Google çerez kullanabilir. Tercihinizi sayfanın altından değiştirebilirsiniz.', 'Essential cookies support sign-in and language preferences. If you allow maps, the city map appears on the home page and Google Maps loads on the contact page. Google may use cookies. You can change your choice in the footer.') ?></p>
    <div class="cerez-eylemler">
        <button type="button" data-cerez-secim="ret"><?= $alt_yazi('İzin verme', 'Don’t allow') ?></button>
        <button type="button" data-cerez-secim="kabul"><?= $alt_yazi('İzin ver', 'Allow') ?></button>
    </div>
</section>
<script src="<?= $alt_site_yolu ?>cerez-tercihleri.js?v=6" defer></script>

<link rel="stylesheet" href="<?= $alt_site_yolu ?>aris-liste-son.css?v=1"><script src="<?= $alt_site_yolu ?>aris-liste-son.js?v=1" defer></script>
