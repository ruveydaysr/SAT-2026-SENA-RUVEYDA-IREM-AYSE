<?php
require_once __DIR__ . "/admin-dil.php";
require_once __DIR__ . "/../baglanti.php";

require_once __DIR__ . '/admin-foto.php';
$menu_admin = null;
if (is_string($_SESSION['admin'] ?? null)) {
    $st = mysqli_prepare($baglanti, 'SELECT id, ad_soyad, kullanici_adi FROM admin WHERE kullanici_adi = ? LIMIT 1');
    mysqli_stmt_bind_param($st, 's', $_SESSION['admin']);
    mysqli_stmt_execute($st);
    $menu_admin = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
}
$aktif_sayfa = basename($_SERVER["SCRIPT_NAME"] ?? "");

$sayac_sonuc = mysqli_query(
    $baglanti,
    "SELECT
        (SELECT COUNT(*) FROM ilanlar
         WHERE durum = 'Bekliyor') AS ilan,
        (SELECT COUNT(*) FROM sahiplenme_basvurulari
         WHERE durum = 'Bekliyor') AS basvuru"
);

$sayaclar = $sayac_sonuc
    ? mysqli_fetch_assoc($sayac_sonuc)
    : ["ilan" => 0, "basvuru" => 0];

$af_pending = (int)mysqli_fetch_assoc(mysqli_query($baglanti,"SELECT COUNT(*) AS n FROM ilan_sikayetleri WHERE durum='Bekliyor'"))["n"];
$menu = [
    "admin-genel-bakis.php" => [
        "baslik" => "Genel Bakış",
        "sayi" => 0
    ],
    "admin-anasayfa.php" => [
        "baslik" => "Ana Sayfa Yönetimi",
        "sayi" => 0
    ],
    "admin-panel.php" => [
        "baslik" => "İlan Yönetimi",
        "sayi" => (int) $sayaclar["ilan"]
    ],
    "admin-basvurular.php" => [
        "baslik" => "Sahiplenme Başvuruları",
        "sayi" => (int) $sayaclar["basvuru"]
    ],
    "admin-uyeler.php" => [
        "baslik" => "Üye Yönetimi",
        "sayi" => 0
    ],
    "admin-sikayetler.php" => ["baslik" => $admin_dil === "en" ? "Reports" : "Şikayetler", "sayi" => $af_pending],
    "admin-blog.php" => ["baslik" => $admin_dil === "en" ? "Blog Management" : "Blog Yönetimi", "sayi" => 0],
    "admin-mesajlar.php" => [
        "baslik" => "Gelen Mesajlar",
        "sayi" => 0
    ],
    "admin-profil.php" => [
        "baslik" => "Profilim",
        "sayi" => 0
    ]
];
?>

<?php require_once __DIR__ . "/admin-ust-ortak.php"; ?>
<header id="aris-site-header" class="aris-site-header aris-admin-header">
    <?php admin_ortak_logo(); ?>
    <div class="aris-header-right">
        <div class="aris-admin-account-row" style="display:flex;align-items:center;justify-content:flex-end;gap:14px;flex-wrap:wrap">
        <?php admin_ortak_diller(); ?>
        <?php if ($menu_admin): ?>
        <details class="aris-profile-dropdown" style="position:relative;color:inherit">
            <summary style="cursor:pointer;display:flex;align-items:center;gap:9px;list-style:none">
                <img src="<?= admin_h(admin_foto_url($menu_admin['id'])) ?>" alt="" style="width:42px;height:42px;border-radius:50%;object-fit:cover">
                <span><?= admin_h($menu_admin['ad_soyad'] ?: $menu_admin['kullanici_adi']) ?></span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div style="position:absolute;right:0;top:calc(100% + 8px);z-index:10000;background:#fffdf8;color:#284b32;padding:6px;border:1px solid #d6dfce;border-radius:10px;min-width:190px;box-shadow:0 8px 24px #0002">
                <a style="display:block;padding:12px;color:#284b32;text-decoration:none" href="admin-profil.php"><?= admin_h(admin_t('Profilim')) ?></a>
                <a style="display:block;padding:12px;color:#284b32;text-decoration:none" href="admin-islem-gecmisi.php"><?= $admin_dil === "en" ? "Activity log" : "İşlem Geçmişi" ?></a>
                <a style="display:block;padding:12px;border-top:1px solid #e3e7dd;color:#b83d3d;text-decoration:none" href="admin-cikis.php" onclick="return confirm(<?= admin_h(admin_json('Çıkış yapmak istediğinize emin misiniz?')) ?>); "><?= admin_h(admin_t('Çıkış Yap')) ?></a>
            </div>
        </details>
        <style>.aris-profile-dropdown summary::-webkit-details-marker{display:none}.aris-profile-dropdown[open] summary svg{transform:rotate(180deg)}.aris-profile-dropdown a:hover{background:#edf1e8;border-radius:6px}</style>
        <script>document.addEventListener('click',function(e){document.querySelectorAll('.aris-profile-dropdown[open]').forEach(function(d){if(!d.contains(e.target))d.open=false;});});document.addEventListener('keydown',function(e){if(e.key==='Escape')document.querySelectorAll('.aris-profile-dropdown[open]').forEach(function(d){d.open=false;});});</script>
        <?php endif; ?>
        </div>
        <button type="button" class="aris-menu-toggle" hidden aria-expanded="false" aria-controls="aris-admin-navigation" aria-label="<?= $admin_dil === 'en' ? 'Menu' : 'Menü' ?>"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <nav id="aris-admin-navigation" class="aris-navigation" aria-label="<?= admin_h(admin_t('Yönetim menüsü')) ?>">
            <?php foreach ($menu as $dosya => $oge): ?>
                <a href="<?= admin_h($dosya) ?>" <?= $aktif_sayfa === $dosya ? 'aria-current="page"' : '' ?>>
                    <?= admin_h(admin_t($oge["baslik"])) ?>
                    <?php if ($oge["sayi"] > 0): ?>
                        <span class="aris-admin-counter" aria-label="<?= (int) $oge['sayi'] ?> <?= admin_h(admin_t('bekleyen kayıt')) ?>"><?= (int) $oge["sayi"] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <a href="../index.php" onclick="return confirm(<?= admin_h(admin_json('Siteye gitmek istediğinize emin misiniz?')) ?>);">
                <?= admin_h(admin_t("Siteye Git")) ?>
            </a>
            <?php if (!$menu_admin): ?>
            <a href="admin-cikis.php" onclick="return confirm(<?= admin_h(admin_json('Çıkış yapmak istediğinize emin misiniz?')) ?>);">
                <?= admin_h(admin_t("Çıkış Yap")) ?>
            </a>
            <?php endif; ?>
        </nav>

    </div>
</header>

<style>
@media(max-width:800px){
#aris-site-header.aris-admin-header{position:sticky;top:0;z-index:1000;display:grid;grid-template-columns:minmax(0,1fr) 44px;gap:8px;padding:10px 14px;align-items:center}
#aris-site-header.aris-admin-header .aris-brand{grid-column:1;grid-row:1;min-width:0;gap:8px}
#aris-site-header.aris-admin-header .aris-brand img{width:40px;height:40px}
#aris-site-header.aris-admin-header .aris-brand strong{font-size:17px;line-height:21px}
#aris-site-header.aris-admin-header .aris-brand small{font-size:10px;line-height:14px}
#aris-site-header.aris-admin-header .aris-header-right{display:contents}
#aris-site-header.aris-admin-header .aris-admin-account-row{grid-column:1/-1;grid-row:2;width:100%;justify-content:space-between!important;gap:8px!important;flex-wrap:nowrap!important}
#aris-site-header.aris-admin-header .aris-profile-dropdown{min-width:0;margin:0}
#aris-site-header.aris-admin-header .aris-profile-dropdown summary span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:120px}
#aris-site-header.aris-admin-header .aris-menu-toggle:not([hidden]){grid-column:2;grid-row:1;width:44px;height:44px;padding:0;justify-content:center}
#aris-site-header.aris-admin-header .aris-navigation{grid-column:1/-1;grid-row:3;display:flex;flex-direction:column;flex-wrap:nowrap;align-items:stretch;justify-content:flex-start;max-height:50vh;max-height:50dvh;overflow-y:auto;overscroll-behavior:contain;width:100%}
#aris-site-header.aris-admin-header .aris-navigation>a{justify-content:flex-start;min-height:44px;padding:10px 12px;white-space:normal}
#aris-site-header.aris-admin-header .aris-menu-toggle[aria-expanded="false"]+.aris-navigation{display:none}
main.icerik .istatistikler{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
main.icerik .istatistik-karti{padding:14px;gap:9px;overflow-wrap:anywhere}
main.icerik .istatistik-karti span{font-size:14px}main.icerik .istatistik-karti strong{font-size:28px}
.aris-mobile-table{max-width:100%;overflow-x:auto;overscroll-behavior-x:contain}
main.icerik input:not([type=checkbox]):not([type=radio]),main.icerik select,main.icerik textarea{max-width:100%;min-width:0;box-sizing:border-box}
}
</style>
<script>
(()=>{const h=document.getElementById('aris-site-header');const b=h.querySelector('.aris-menu-toggle');b.hidden=false;const close=()=>b.setAttribute('aria-expanded','false');b.addEventListener('click',()=>b.setAttribute('aria-expanded',String(b.getAttribute('aria-expanded')!=='true')));document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});document.addEventListener('click',e=>{if(!h.contains(e.target))close()});const wrap=()=>document.querySelectorAll('main.icerik table').forEach(t=>{if(t.parentElement.classList.contains('aris-mobile-table'))return;const d=document.createElement('div');d.className='aris-mobile-table';t.before(d);d.append(t)});const mq=matchMedia('(max-width:800px)');const sync=()=>{if(mq.matches)wrap();else document.querySelectorAll('.aris-mobile-table').forEach(d=>d.replaceWith(...d.childNodes));};document.addEventListener('DOMContentLoaded',sync);mq.addEventListener('change',sync);})();
</script>
