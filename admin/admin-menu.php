<?php
require_once __DIR__ . "/admin-dil.php";
require_once __DIR__ . "/../baglanti.php";

require_once __DIR__ . '/admin-foto.php';
$aris_menu_menu_admin = null;
if (is_string($_SESSION['admin'] ?? null)) {
    $aris_menu_st = mysqli_prepare($baglanti, 'SELECT id, ad_soyad, kullanici_adi FROM admin WHERE kullanici_adi = ? LIMIT 1');
    mysqli_stmt_bind_param($aris_menu_st, 's', $_SESSION['admin']);
    mysqli_stmt_execute($aris_menu_st);
    $aris_menu_menu_admin = mysqli_fetch_assoc(mysqli_stmt_get_result($aris_menu_st));
    mysqli_stmt_close($aris_menu_st);
}
$aris_menu_aktif_sayfa = basename($_SERVER["SCRIPT_NAME"] ?? "");

$aris_menu_sayac_sonuc = mysqli_query(
    $baglanti,
    "SELECT
        (SELECT COUNT(*) FROM ilanlar
         WHERE durum = 'Bekliyor') AS ilan,
        (SELECT COUNT(*) FROM sahiplenme_basvurulari
         WHERE durum = 'Bekliyor') AS basvuru"
);

$aris_menu_sayaclar = $aris_menu_sayac_sonuc
    ? mysqli_fetch_assoc($aris_menu_sayac_sonuc)
    : ["ilan" => 0, "basvuru" => 0];

$aris_menu_af_pending = (int)mysqli_fetch_assoc(mysqli_query($baglanti,"SELECT COUNT(*) AS n FROM ilan_sikayetleri WHERE durum='Bekliyor'"))["n"];
$aris_menu_mesaj_okunmamis = null;
try {
    $aris_menu_kolon = mysqli_query($baglanti, "SHOW COLUMNS FROM mesajlar LIKE 'okundu'");
    if ($aris_menu_kolon && mysqli_num_rows($aris_menu_kolon)) {
        $aris_menu_mesaj_okunmamis = (int) mysqli_fetch_assoc(mysqli_query($baglanti, "SELECT COUNT(*) AS n FROM mesajlar WHERE okundu=0"))['n'];
    }
} catch (mysqli_sql_exception $aris_menu_e) { /* Eski şemalarda okunma bilgisi yok. */ }
$aris_menu_bildirimler = [
    ['admin-panel.php?durum=Bekliyor', 'Bekleyen ilanlar', 'Pending listings', (int)$aris_menu_sayaclar['ilan']],
    ['admin-basvurular.php?durum=Bekliyor', 'Bekleyen başvurular', 'Pending applications', (int)$aris_menu_sayaclar['basvuru']],
    ['admin-sikayetler.php?durum=Bekliyor', 'Bekleyen şikayetler', 'Pending reports', $aris_menu_af_pending],
    ['admin-mesajlar.php', 'Okunmamış mesajlar', 'Unread messages', $aris_menu_mesaj_okunmamis]
];
$aris_menu_bildirim_toplam = array_sum(array_column($aris_menu_bildirimler, 3));
$aris_menu_menu = [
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
        "sayi" => (int) $aris_menu_sayaclar["ilan"]
    ],
    "admin-basvurular.php" => [
        "baslik" => "Sahiplenme Başvuruları",
        "sayi" => (int) $aris_menu_sayaclar["basvuru"]
    ],
    "admin-uyeler.php" => [
        "baslik" => "Üye Yönetimi",
        "sayi" => 0
    ],
    "admin-sikayetler.php" => ["baslik" => $admin_dil === "en" ? "Reports" : "Şikayetler", "sayi" => $aris_menu_af_pending],
    "admin-blog.php" => ["baslik" => $admin_dil === "en" ? "Blog Management" : "Blog Yönetimi", "sayi" => 0],


];
?>

<?php require_once __DIR__ . "/admin-ust-ortak.php"; ?>
<header id="aris-site-header" class="aris-site-header aris-admin-header">
    <?php admin_ortak_logo(); ?>
    <div class="aris-header-right">
        <div class="aris-admin-account-row" style="display:flex;align-items:center;justify-content:flex-end;gap:14px;flex-wrap:wrap">
        <?php admin_ortak_diller(); ?>
        <details class="aris-admin-bell">
            <summary aria-label="<?= $admin_dil === 'en' ? 'Notifications' : 'Bildirimler' ?>"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><?php if ($aris_menu_bildirim_toplam > 0): ?><span class="aris-bell-count"><?= $aris_menu_bildirim_toplam ?></span><?php endif; ?></summary>
            <div class="aris-bell-panel"><strong><?= $admin_dil === 'en' ? 'Notifications' : 'Bildirimler' ?></strong>
            <?php foreach ($aris_menu_bildirimler as [$aris_menu_url,$aris_menu_tr,$aris_menu_en,$aris_menu_n]): ?>
                <a href="<?= admin_h($aris_menu_url) ?>"><span><?= admin_h($aris_menu_n === null ? ($admin_dil === 'en' ? 'Messages' : 'Mesajlar') : ($admin_dil === 'en' ? $aris_menu_en : $aris_menu_tr)) ?></span><?php if ($aris_menu_n !== null): ?><span><?= $aris_menu_n ?></span><?php endif; ?></a>
            <?php endforeach; ?></div>
        </details>

        <?php if ($aris_menu_menu_admin): ?>
        <details class="aris-profile-dropdown" style="position:relative;color:inherit">
            <summary style="cursor:pointer;display:flex;align-items:center;gap:9px;list-style:none">
                <img src="<?= admin_h(admin_foto_url($aris_menu_menu_admin['id'])) ?>" alt="" style="width:42px;height:42px;border-radius:50%;object-fit:cover">
                <span><?= admin_h($aris_menu_menu_admin['ad_soyad'] ?: $aris_menu_menu_admin['kullanici_adi']) ?></span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div style="position:absolute;right:0;top:calc(100% + 8px);z-index:10000;background:#fffdf8;color:#284b32;padding:6px;border:1px solid #d6dfce;border-radius:10px;min-width:190px;box-shadow:0 8px 24px #0002">
                <a style="display:block;padding:12px;color:#284b32;text-decoration:none" href="admin-profil.php"><svg class="ap-nav-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg><?= admin_h(admin_t('Profilim')) ?></a>
                <a style="display:block;padding:12px;color:#284b32;text-decoration:none" href="admin-mesajlar.php"><svg class="ap-nav-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H4l2-4a8.5 8.5 0 1 1 15-4.5Z"/></svg><?= $admin_dil === 'en' ? 'Messages' : 'Mesajlar' ?><?php if ($aris_menu_mesaj_okunmamis > 0): ?><span class="aris-message-count"><?= $aris_menu_mesaj_okunmamis ?></span><?php endif; ?></a>
                <a style="display:block;padding:12px;color:#284b32;text-decoration:none" href="admin-islem-gecmisi.php"><svg class="ap-nav-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 9h6M9 13h6M9 17h6"/></svg><?= $admin_dil === "en" ? "Activity log" : "İşlem Geçmişi" ?></a>
                <a style="display:block;padding:12px;color:#284b32;text-decoration:none" href="../index.php"><svg class="ap-nav-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/></svg><?= admin_h(admin_t('Siteye Git')) ?></a>
                <a style="display:block;padding:12px;border-top:1px solid #e3e7dd;color:#b83d3d;text-decoration:none" href="admin-cikis.php"><svg class="ap-nav-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg><?= admin_h(admin_t('Çıkış Yap')) ?></a>
            </div>
        </details>
        <style>.aris-profile-dropdown summary::-webkit-details-marker{display:none}.aris-profile-dropdown[open] summary svg{transform:rotate(180deg)}.aris-profile-dropdown a:hover{background:#edf1e8;border-radius:6px}</style>
        <script>document.addEventListener('click',function(e){document.querySelectorAll('.aris-profile-dropdown[open]').forEach(function(d){if(!d.contains(e.target))d.open=false;});});document.addEventListener('keydown',function(e){if(e.key==='Escape')document.querySelectorAll('.aris-profile-dropdown[open]').forEach(function(d){d.open=false;});});</script>
        <?php endif; ?>
        </div>
        <button type="button" class="aris-menu-toggle" hidden aria-expanded="false" aria-controls="aris-admin-navigation" aria-label="<?= $admin_dil === 'en' ? 'Menu' : 'Menü' ?>"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <nav id="aris-admin-navigation" class="aris-navigation" aria-label="<?= admin_h(admin_t('Yönetim menüsü')) ?>">
            <?php foreach ($aris_menu_menu as $aris_menu_dosya => $aris_menu_oge): ?>
                <a href="<?= admin_h($aris_menu_dosya) ?>" <?= $aris_menu_aktif_sayfa === $aris_menu_dosya ? 'aria-current="page"' : '' ?>>
                    <?= admin_h(admin_t($aris_menu_oge["baslik"])) ?>
                    <?php if ($aris_menu_oge["sayi"] > 0): ?>
                        <span class="aris-admin-counter" aria-label="<?= (int) $aris_menu_oge['sayi'] ?> <?= admin_h(admin_t('bekleyen kayıt')) ?>"><?= (int) $aris_menu_oge["sayi"] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <?php if (!$aris_menu_menu_admin): ?>
            <a href="admin-mesajlar.php"><?= $admin_dil === 'en' ? 'Messages' : 'Mesajlar' ?></a>
            <a href="admin-profil.php"><?= admin_h(admin_t("Profilim")) ?></a>
            <a href="../index.php">
                <?= admin_h(admin_t("Siteye Git")) ?>
            </a>
            <a href="admin-cikis.php">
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

    <dialog id="aris-logout-dialog" aria-labelledby="aris-logout-title" aria-describedby="aris-logout-description">
        <div class="aris-logout-symbol"><svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg></div>
        <h2 id="aris-logout-title"><?= admin_h($admin_dil === 'en' ? 'Sign out' : 'Çıkış Yap') ?></h2>
        <p id="aris-logout-description"><?= admin_h($admin_dil === 'en' ? 'Are you sure you want to sign out of your administrator account?' : 'Yönetici hesabınızdan çıkış yapmak istediğinizden emin misiniz?') ?></p>
        <div class="aris-logout-actions">
            <button type="button" id="aris-logout-cancel" autofocus><?= admin_h($admin_dil === 'en' ? 'Cancel' : 'Vazgeç') ?></button>
            <a href="admin-cikis.php" id="aris-logout-confirm"><?= admin_h($admin_dil === 'en' ? 'Sign out' : 'Çıkış Yap') ?></a>
        </div>
    </dialog>

    <style>
    #aris-logout-dialog{box-sizing:border-box;width:min(420px,calc(100% - 32px));max-width:none;margin:auto;padding:28px;border:1px solid #e4ded2;border-radius:18px;background:#fff;color:#263c2b;text-align:center;box-shadow:0 18px 65px #0003;position:fixed;inset:0;height:fit-content}
    #aris-logout-dialog::backdrop{background:rgba(15,25,18,.48)}
    #aris-logout-dialog .aris-logout-symbol{display:grid;place-items:center;width:52px;height:52px;border-radius:50%;background:#f5f0e6;color:#406646;margin:0 auto 14px}
    #aris-logout-dialog h2{font-size:22px;margin:0 0 10px;color:#263c2b}
    #aris-logout-dialog p{font-size:15px;line-height:1.6;margin:0 0 24px;color:#626762}
    #aris-logout-dialog .aris-logout-actions{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    #aris-logout-dialog .aris-logout-actions>*{box-sizing:border-box;display:flex;align-items:center;justify-content:center;width:100%;min-height:44px;padding:10px;border-radius:9px;font:inherit;font-weight:600;text-decoration:none;cursor:pointer;margin:0}
    #aris-logout-cancel{background:#fff;color:#35463a;border:1px solid #d9ddd7}
    #aris-logout-confirm{background:#a94442;color:#fff;border:1px solid #a94442}
    #aris-logout-confirm:hover{background:#913735;color:#fff}
    #aris-logout-cancel:hover{background:#f5f0e6}
    </style>
    <script>
    (()=>{
        const dialog=document.getElementById('aris-logout-dialog');
        if(!dialog)return;
        let trigger=null;
        document.addEventListener('click',event=>{
            const link=event.target.closest('a[href="admin-cikis.php"]');
            if(!link || dialog.contains(link))return;
            event.preventDefault();
            trigger=link;
            if(!dialog.open)dialog.showModal();
        },true);
        document.getElementById('aris-logout-cancel').addEventListener('click',()=>dialog.close());
        dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();}});
        dialog.addEventListener('close',()=>{if(trigger){const menu=trigger.closest('details');if(menu)menu.open=true;trigger.focus();trigger=null;}});
    })();
    </script>
    <dialog id="aris-visit-dialog" aria-labelledby="aris-visit-title" aria-describedby="aris-visit-description">
        <div class="aris-visit-symbol"><svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/></svg></div>
        <h2 id="aris-visit-title"><?= admin_h($admin_dil === 'en' ? 'Visit website' : 'Siteye Git') ?></h2>
        <p id="aris-visit-description"><?= admin_h($admin_dil === 'en' ? 'Are you sure you want to visit the Aris Pati Yuvası website?' : 'Aris Pati Yuvası sitesine gitmek istediğinizden emin misiniz?') ?></p>
        <div class="aris-visit-actions">
            <button type="button" id="aris-visit-cancel" autofocus><?= admin_h($admin_dil === 'en' ? 'Cancel' : 'Vazgeç') ?></button>
            <a href="../index.php" id="aris-visit-confirm"><?= admin_h($admin_dil === 'en' ? 'Visit website' : 'Siteye Git') ?></a>
        </div>
    </dialog>
    <style>
    #aris-visit-dialog{box-sizing:border-box;width:min(420px,calc(100% - 32px));max-width:none;margin:auto;padding:28px;border:1px solid #e4ded2;border-radius:18px;background:#fff;color:#263c2b;text-align:center;box-shadow:0 18px 65px #0003;position:fixed;inset:0;height:fit-content}
    #aris-visit-dialog::backdrop{background:rgba(15,25,18,.48)}
    #aris-visit-dialog .aris-visit-symbol{display:grid;place-items:center;width:52px;height:52px;border-radius:50%;background:#f5f0e6;color:#406646;margin:0 auto 14px}
    #aris-visit-dialog h2{font-size:22px;margin:0 0 10px;color:#263c2b}
    #aris-visit-dialog p{font-size:15px;line-height:1.6;margin:0 0 24px;color:#626762}
    #aris-visit-dialog .aris-visit-actions{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    #aris-visit-dialog .aris-visit-actions>*{box-sizing:border-box;display:flex;align-items:center;justify-content:center;width:100%;min-height:44px;padding:10px;border-radius:9px;font:inherit;font-weight:600;text-decoration:none;cursor:pointer;margin:0}
    #aris-visit-cancel{background:#fff;color:#35463a;border:1px solid #d9ddd7}
    #aris-visit-confirm{background:#406646;color:#fff;border:1px solid #406646}
    #aris-visit-confirm:hover{background:#315238;color:#fff}
    #aris-visit-cancel:hover{background:#f5f0e6}
    </style>
    <script>
    (()=>{
        const dialog=document.getElementById('aris-visit-dialog');
        if(!dialog)return;
        let trigger=null;
        document.addEventListener('click',event=>{
            const link=event.target.closest('a[href="../index.php"]');
            if(!link || dialog.contains(link))return;
            event.preventDefault();
            trigger=link;
            if(!dialog.open)dialog.showModal();
        },true);
        document.getElementById('aris-visit-cancel').addEventListener('click',()=>dialog.close());
        dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)dialog.close();}});
        dialog.addEventListener('close',()=>{if(trigger){const menu=trigger.closest('details');if(menu)menu.open=true;trigger.focus();trigger=null;}});
    })();
    </script>

<style>.aris-profile-dropdown a .ap-nav-icon{vertical-align:middle;margin-right:9px}</style>

<style>@media(min-width:801px){#aris-site-header.aris-admin-header .aris-header-right{min-width:0}#aris-site-header.aris-admin-header .aris-navigation{gap:4px;flex-wrap:nowrap;overflow-x:auto;max-width:100%}#aris-site-header.aris-admin-header .aris-navigation>a{flex-shrink:0;white-space:nowrap;padding-inline:5px;font-size:13px}}</style>

<style>
.aris-admin-bell{position:relative;color:inherit;flex-shrink:0}.aris-admin-bell summary{position:relative;display:grid;place-items:center;width:36px;height:40px;cursor:pointer;list-style:none}.aris-admin-bell summary::-webkit-details-marker{display:none}.aris-bell-count,.aris-message-count{background:#b83d3d;color:white;border-radius:20px;font-size:11px;padding:2px 6px;line-height:16px}.aris-bell-count{position:absolute;top:0;right:0}.aris-message-count{float:right}.aris-bell-panel{position:absolute;right:0;top:calc(100% + 8px);z-index:10001;width:min(270px,80vw);background:#fffdf8;color:#284b32;border:1px solid #d6dfce;border-radius:10px;padding:8px;box-shadow:0 8px 24px #0002}.aris-bell-panel strong{display:block;padding:10px}.aris-bell-panel a{display:flex;justify-content:space-between;gap:10px;padding:12px;color:#284b32;text-decoration:none;border-radius:6px}.aris-bell-panel a:hover{background:#edf1e8}@media(max-width:800px){.aris-bell-panel{right:auto;left:50%;transform:translateX(-50%)}}
</style>
<script>
(()=>{const bell=document.querySelector('.aris-admin-bell');const profile=document.querySelector('.aris-profile-dropdown');if(!bell)return;bell.addEventListener('toggle',()=>{if(bell.open&&profile)profile.open=false});if(profile)profile.addEventListener('toggle',()=>{if(profile.open)bell.open=false});document.addEventListener('click',e=>{if(!bell.contains(e.target))bell.open=false});document.addEventListener('keydown',e=>{if(e.key==='Escape'&&bell.open){bell.open=false;bell.querySelector('summary').focus()}})})();
</script>
