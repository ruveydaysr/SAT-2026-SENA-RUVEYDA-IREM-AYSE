<?php
require_once __DIR__ . '/site-ust-ayar.php';

function aris_ust_goster($db)
{
    $page = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    $lang = ($_SESSION['dil'] ?? 'tr') === 'en' ? 'en' : 'tr';
    $member = (int) ($_SESSION['uye_id'] ?? 0);
    $unread = 0;
    $memberName = trim((string) ($_SESSION['uye_adsoyad'] ?? '')) ?: aris_ust_t('Profilim', 'My profile');
    $memberPhoto = '';
    $noticeCount=0;
    if ($db && $member > 0) {
        try {
            $q = $db->prepare('SELECT * FROM uyeler WHERE id=? LIMIT 1');
            $q->bind_param('i', $member); $q->execute();
            $u = $q->get_result()->fetch_assoc(); $q->close();
            $memberName = $u['ad_soyad'] ?? $memberName;

            $photo = trim((string)($u['profil_fotografi'] ?? ''));
            // Resolve the same stored relative path used by profil.php.
            $photo = str_replace('\\', '/', $photo);
            $photo = preg_replace('~^/?(?:hayvan/|\./)~i', '', $photo);
            if ($photo !== '' && !str_contains($photo, '..') && !preg_match('~[:?#\x00-\x1f]~', $photo)) {
                $root = realpath(__DIR__);
                foreach ([$photo, 'uploads/' . $photo, 'images/' . $photo] as $relative) {
                    $file = realpath(__DIR__ . '/' . ltrim($relative, '/'));
                    if ($file === false || !is_file($file) || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) continue;
                    if (!preg_match('~\.(jpg|jpeg|png|webp|gif|avif|bmp)$~i', $file)) continue;
                    $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($root) + 1));
                    $memberPhoto = implode('/', array_map('rawurlencode', explode('/', $relative))) . '?v=' . filemtime($file);
                    break;
                }
            }
        } catch (Throwable $e) { error_log('ARIS header profile unavailable'); }
    }
    // Count independently of the profile query, including legacy NULL read flags.
    if ($member > 0 && $db) {
        foreach (['aris_ilan_bildirim', 'aris_sahiplenme_bildirim'] as $table) {
            try {
                $n = $db->prepare("SELECT COUNT(*) FROM $table WHERE uye_id=? AND COALESCE(okundu,0)=0");
                $n->bind_param('i', $member); $n->execute();
                $n->bind_result($count); $n->fetch(); $noticeCount += (int)$count; $n->close();
            } catch (Throwable $e) { error_log('ARIS notice count unavailable: '.$table); }
        }
    }
    $categories = [
        'Kedi' => ['Cat', 'kedi.png'],
        'Köpek' => ['Dog', 'kopek.png'],
        'Kuş' => ['Bird', 'kus.png'],
        'Balık' => ['Fish', 'balik.png'],
        'Tavşan' => ['Rabbit', 'tavsan.png'],
        'Kemirgen' => ['Rodent', 'kemirgen.png'],
        'Sürüngen' => ['Reptile', 'surungen.png'],
        'Diğer' => ['Other', 'diger.png']
    ];
    $categoryImages = [];
    if ($db) {
        try {
            $result = mysqli_query($db, 'SELECT icerik_json FROM anasayfa_bolumler WHERE id = 1');
            if ($result) {
                $row = mysqli_fetch_assoc($result);
                $sections = json_decode((string) ($row['icerik_json'] ?? ''), true);
                $categoryImages = is_array($sections) ? ($sections['kategoriler']['ogeler'] ?? []) : [];
                mysqli_free_result($result);
            }
        } catch (mysqli_sql_exception $e) {
            // Bölüm tablosu yoksa varsayılan kategori görsellerini kullan.
        }
        if ($member > 0) {
            try {
                $stmt = mysqli_prepare($db, 'SELECT COUNT(*) AS toplam FROM ilan_mesajlari WHERE alici_id = ? AND COALESCE(okundu,0) = 0');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'i', $member);
                    mysqli_stmt_execute($stmt);
                    $unread = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['toplam'] ?? 0);
                    mysqli_stmt_close($stmt);
                }
            } catch (mysqli_sql_exception $e) {
                // Mesaj tablosu kullanılamazsa menü yine görüntülenir.
            }
        }
    }
    $links = [
        ['index.php', 'Ana Sayfa', 'Home'],
        ['ilanlar.php', 'İlanlar', 'Listings'],
        ['categories', 'Hayvan Kategorileri', 'Animal Categories'],
        ['ilan-ver.php', 'İlan Ver', 'Post a Listing'],
        ['blog.php', 'Blog', 'Blog'],
        ['hakkimizda.php', 'Hakkımızda', 'About Us'],
        ['iletisim.php', 'İletişim', 'Contact']
    ];
    if ($member <= 0) {
        $links[] = ['giris.php', 'Giriş Yap', 'Sign In'];
        $links[] = ['kayit.php', 'Kayıt Ol', 'Register'];
    }
    ?>
        <header id="aris-site-header" class="aris-site-header">
        <a class="aris-brand" href="index.php">
            <img src="images/aris-logoo.png" width="54" height="54"
                 alt="<?= aris_ust_h(aris_ust_t('Aris Pati Yuvası logosu', 'Aris Pati Yuvası logo')) ?>">
            <span class="aris-brand-text">
                <strong>Aris Pati Yuvası</strong>
                <small><?= aris_ust_h(aris_ust_t('Her can dostuna bir yuva', 'A home for every companion')) ?></small>
            </span>
        </a>
        <div class="aris-header-right">
            <div class="aris-account-row"><nav class="aris-language" aria-label="<?= aris_ust_h(aris_ust_t('Dil seçimi', 'Language selection')) ?>">
                <?php foreach (['tr' => 'TR', 'en' => 'EN'] as $code => $label): ?>
                    <a href="<?= aris_ust_h(aris_ust_dil_linki($code)) ?>"
                       lang="<?= $code ?>" hreflang="<?= $code ?>"
                       aria-label="<?= $code === 'tr' ? 'Türkçe' : 'English' ?>"
                       <?= $lang === $code ? 'aria-current="true"' : '' ?>><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
            <?php if ($member > 0): ?>
            <a href="final-merkez.php" style="position:relative;color:white;display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;overflow:visible;text-decoration:none" aria-label="<?=aris_ust_h(aris_ust_t('Bildirimler','Notifications'))?>"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><?php if($noticeCount):?><span style="position:absolute;top:-3px;right:-5px;z-index:2;background:#dc2626;color:#fff;border:2px solid #416647;border-radius:999px;min-width:19px;height:19px;padding:0 3px;box-sizing:border-box;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;line-height:1"><?=$noticeCount > 99 ? "99+" : $noticeCount?></span><?php endif;?></a>
            <details class="aris-account"><summary>
            <?php if ($memberPhoto): ?><img src="<?=aris_ust_h($memberPhoto)?>" alt="" style="width:40px;height:40px;border-radius:50%;object-fit:cover"><?php else: ?><img src="admin/admin-avatar.svg" alt="" aria-hidden="true"><?php endif; ?>
            <span><?=aris_ust_h($memberName)?></span><span aria-hidden="true">⌄</span></summary>
            <div class="aris-account-list">
            <a href="profil.php"><svg class="aris-account-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg><span class="aris-account-label"><?=aris_ust_h(aris_ust_t('Profilim','My profile'))?></span></a>
            <a href="mesajlar.php" <?= $page === 'mesajlar.php' ? 'aria-current="page"' : '' ?>><svg class="aris-account-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.9L3 21l1.9-5.5a9 9 0 0 1-.9-4A8.5 8.5 0 0 1 12.5 3 8.5 8.5 0 0 1 21 11.5Z"/></svg><span class="aris-account-label"><?=aris_ust_h(aris_ust_t('Mesajlarım','Messages'))?></span><?php if ($unread): ?><span class="aris-message-count" aria-label="<?=aris_ust_h(aris_ust_t('Okunmamış mesajlar','Unread messages'))?>"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?></a>
            <a href="profil.php?bolum=ilanlar"><svg class="aris-account-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="5" y="4" width="14" height="18" rx="2"/><rect x="9" y="2" width="6" height="4" rx="1" fill="#fffdf8"/><path d="M9 11h6m-6 4h6m-6 4h4"/></svg><span class="aris-account-label"><?=aris_ust_h(aris_ust_t('İlanlarım','My listings'))?></span></a>
            <a href="profil.php?bolum=favoriler"><svg class="aris-account-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/></svg><span class="aris-account-label"><?=aris_ust_h(aris_ust_t('Favorilerim','My favourites'))?></span></a>
            <a href="profil.php?bolum=basvurular"><svg class="aris-account-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z M14 2v6h6M8 13h8m-8 4h8"/></svg><span class="aris-account-label"><?=aris_ust_h(aris_ust_t('Başvurularım','My applications'))?></span></a>

            <a href="cikis.php"><svg class="aris-account-icon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg><span class="aris-account-label"><?=aris_ust_h(aris_ust_t('Çıkış Yap','Sign out'))?></span></a>
            </div></details><?php endif; ?></div>
            <button class="aris-menu-toggle" type="button" aria-expanded="false"
                    aria-controls="aris-navigation" aria-label="<?= aris_ust_h(aris_ust_t('Menü', 'Menu')) ?>" hidden><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
            <nav id="aris-navigation" class="aris-navigation" aria-label="<?= aris_ust_h(aris_ust_t('Ana menü', 'Main navigation')) ?>">
                <?php foreach ($links as [$url, $tr, $en]): ?>
                    <?php if ($url === 'categories'): ?>
                        <details class="aris-categories">
                            <summary><?= aris_ust_h(aris_ust_t($tr, $en)) ?> <span aria-hidden="true">▾</span></summary>
                            <div class="aris-category-list">
                                <?php foreach ($categories as $name => [$english, $file]): ?>
                                    <?php
                                    $img = $categoryImages[$name]['gorsel'] ?? '';
                                    if (!is_string($img)
                                        || !preg_match('~^(images/[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp)|uploads/kategori_[a-f0-9]{32}\.(?:jpg|png|webp))$~i', $img)
                                        || !is_file(__DIR__ . '/' . $img)) {
                                        $img = 'images/' . $file;
                                    }
                                    ?>
                                    <a href="ilanlar.php?tur=<?= rawurlencode($name) ?>">
                                        <img src="<?= aris_ust_h($img) ?>" alt="" width="32" height="32">
                                        <span><?= aris_ust_h(aris_ust_t($name, $english)) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php else: ?>
                        <a href="<?= aris_ust_h($url) ?>"
                           <?= $page === $url ? 'aria-current="page"' : '' ?>
>
                            <?= aris_ust_h(aris_ust_t($tr, $en)) ?>
                            <?php if ($url === 'mesajlar.php' && $unread): ?>
                                <span class="aris-unread" role="img" aria-label="<?= aris_ust_h(aris_ust_t('Okunmamış mesajınız var', 'You have unread messages')) ?>"></span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>

    <?php if ($member > 0): ?>
    <dialog id="aris-logout-dialog" aria-labelledby="aris-logout-title" aria-describedby="aris-logout-description">
        <div class="aris-logout-symbol"><svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg></div>
        <h2 id="aris-logout-title"><?= aris_ust_h(aris_ust_t('Çıkış Yap','Sign out')) ?></h2>
        <p id="aris-logout-description"><?= aris_ust_h(aris_ust_t('Hesabınızdan çıkış yapmak istediğinizden emin misiniz?','Are you sure you want to sign out of your account?')) ?></p>
        <div class="aris-logout-actions">
            <button type="button" id="aris-logout-cancel" autofocus><?= aris_ust_h(aris_ust_t('Vazgeç','Cancel')) ?></button>
            <a href="cikis.php" id="aris-logout-confirm"><?= aris_ust_h(aris_ust_t('Çıkış Yap','Sign out')) ?></a>
        </div>
    </dialog>
    <?php endif; ?>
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
            const link=event.target.closest('a[href="cikis.php"]');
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
    <style>
    #aris-site-header .aris-account-row{display:flex;align-items:center;gap:12px;max-width:100%}
    #aris-site-header .aris-account{position:relative;margin:0;padding:0;background:none;border:0;color:white}
    #aris-site-header .aris-account summary{display:flex;align-items:center;gap:9px;cursor:pointer;list-style:none;padding:5px 8px;color:white;border-radius:8px;background:transparent;font-size:14px}
    #aris-site-header .aris-account summary::-webkit-details-marker{display:none}
    #aris-site-header .aris-account summary img{width:32px;height:32px;object-fit:cover;border-radius:50%}
    #aris-site-header .aris-account summary span:first-of-type{max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    #aris-site-header .aris-account-list{position:absolute;right:0;top:calc(100% + 8px);z-index:1200;width:205px;padding:7px;background:#fffdf8;border:1px solid #ded6c6;border-radius:12px;box-shadow:0 10px 25px #14281930}
    #aris-site-header .aris-account-list a{display:block;padding:12px;color:#284b32;text-decoration:none;border-radius:7px;background:none;font-size:14px}
    #aris-site-header .aris-account-list a{display:flex;align-items:center;justify-content:flex-start;gap:10px}
    #aris-site-header .aris-account-icon{flex:0 0 19px;color:#406646}
    #aris-site-header .aris-account-label{flex:1;min-width:0}
    #aris-site-header .aris-account-list a:last-child .aris-account-icon{color:#963f3f}
    #aris-site-header .aris-message-count{margin-left:auto;background:#dc2626;color:white;border-radius:999px;padding:2px 6px;font-size:11px;font-weight:700;line-height:16px}
    #aris-site-header .aris-account-list a[aria-current="page"]{background:#e6eddf}
    #aris-site-header .aris-account-list a:hover{background:#e6eddf}
    #aris-site-header .aris-account-list a:last-child{color:#963f3f;border-top:1px solid #e4e1d8}
    @media(max-width:600px){#aris-site-header .aris-account-row{gap:4px}#aris-site-header .aris-account summary span:first-of-type{max-width:75px}}
    @media(max-width:800px){
      #aris-site-header{display:grid;grid-template-columns:minmax(0,1fr) 44px;gap:8px;padding:10px 14px;position:sticky;top:0;z-index:1000}
      #aris-site-header .aris-brand{grid-column:1;grid-row:1;min-width:0;gap:8px}
      #aris-site-header .aris-brand > img{width:40px;height:40px}
      #aris-site-header .aris-brand strong{font-size:17px;line-height:21px}
      #aris-site-header .aris-brand small{margin:0;font-size:10px;line-height:14px}
      #aris-site-header .aris-header-right{display:contents}
      #aris-site-header .aris-account-row{grid-column:1/-1;grid-row:2;width:100%;gap:8px}
      #aris-site-header .aris-account{margin-left:auto;min-width:0}
      #aris-site-header .aris-account summary{padding:3px;min-height:44px;gap:5px}
      #aris-site-header .aris-account summary span:first-of-type{max-width:100px}
      #aris-site-header .aris-menu-toggle:not([hidden]){grid-column:2;grid-row:1;width:44px;height:44px;padding:0;justify-content:center}
      #aris-site-header .aris-navigation{grid-column:1/-1;grid-row:3;display:flex;flex-direction:column;align-items:stretch;width:100%;gap:2px;max-height:50vh;max-height:50dvh;overflow-y:auto;overscroll-behavior:contain}
      #aris-site-header .aris-navigation > a,#aris-site-header .aris-categories > summary{justify-content:flex-start;min-height:44px;padding:10px 12px;font-size:14px;white-space:normal}
      #aris-site-header .aris-menu-toggle[aria-expanded="false"] + .aris-navigation{display:none}
      #aris-site-header .aris-category-list{position:static;width:100%;max-width:100%;box-shadow:none}
    }
    </style>
    <script>
    (() => {
        const header = document.getElementById('aris-site-header');
        const account = header.querySelector('.aris-account');
        if(account){document.addEventListener('click', e=>{if(!account.contains(e.target)) account.open=false;});account.addEventListener('keydown',e=>{if(e.key==='Escape'){account.open=false;account.querySelector('summary').focus();}});}
        const menuDugmesi = header.querySelector('.aris-menu-toggle');
        menuDugmesi.hidden = false;
        menuDugmesi.addEventListener('click', () => {
            const acik = menuDugmesi.getAttribute('aria-expanded') === 'true';
            menuDugmesi.setAttribute('aria-expanded', String(!acik));
        });
        const category = header.querySelector('.aris-categories');
        category.addEventListener('pointerenter', event => {
            if (event.pointerType === 'mouse') category.open = true;
        });
        category.addEventListener('pointerleave', event => {
            if (event.pointerType === 'mouse' && !category.contains(document.activeElement)) category.open = false;
        });
        category.addEventListener('focusout', () => {
            setTimeout(() => { if (!category.contains(document.activeElement)) category.open = false; }, 0);
        });
        document.addEventListener('click', event => {
            if (!category.contains(event.target)) category.open = false;
        });
        category.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                category.open = false;
                category.querySelector('summary').focus();
            }
        });
    })();
    </script>
    <?php
}
aris_ust_goster($baglanti ?? null);
