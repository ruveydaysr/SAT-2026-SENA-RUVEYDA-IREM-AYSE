<?php
session_start();
header("Cache-Control: no-store");
require_once __DIR__ . "/eposta-kodu.php";

$dil = ($_SESSION["dil"] ?? "tr") === "en" ? "en" : "tr";
$yazi = static fn(string $tr, string $en): string => $dil === "en" ? $en : $tr;
$profil = ($_GET["islem"] ?? null) === "profil";
$oturum_anahtari = $profil ? "bekleyen_uye_eposta" : "bekleyen_uye_kaydi";
$donus = $profil ? "profil.php?bolum=hesap#bilgilerim" : "kayit.php";
$donus_yazisi = $profil
    ? $yazi("Profiline dön", "Back to your profile")
    : $yazi("Kayıt formuna dön", "Back to registration");
$kayit = $_SESSION[$oturum_anahtari] ?? null;
if ($profil && ($kayit["uye_id"] ?? 0) !== (int) ($_SESSION["uye_id"] ?? 0)) {
    $kayit = null;
}
// Eski oturumlarda kalan uzun doğrulama süresini de sınırla.
if (is_array($kayit) && isset($kayit['bitis'])) {
    $kayit['bitis'] = min((int) $kayit['bitis'], time() + 120);
    $_SESSION[$oturum_anahtari]['bitis'] = $kayit['bitis'];
}
$mesaj = "";
$tamamlandi = false;

if ($kayit && empty($kayit['bekleme_bitis']) && ($kayit['yenileme_sayisi'] ?? 0) >= 3 && ($kayit['deneme'] >= 3 || $kayit['bitis'] <= time())) {
    $_SESSION[$oturum_anahtari]['bekleme_bitis'] = $kayit['bekleme_bitis'] = time()+300;
}
if ($kayit && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? null;
    $kod = $_POST['kod'] ?? null;
    $bekleme = (int)($kayit['bekleme_bitis'] ?? 0);
    if (!is_string($token) || !hash_equals($kayit['token'], $token)) {
        $mesaj = $yazi('Sayfayı yenileyip tekrar dene.', 'Refresh and try again.');
    } elseif ($bekleme > time()) {
        $mesaj = $yazi('Bekleme süresinin dolmasını bekleyin.', 'Please wait until the cooldown ends.');
    } elseif (($_POST['islem'] ?? '') === 'yenile') {
        if (!$bekleme && $kayit['deneme'] < 3 && $kayit['bitis'] > time()) {
            $mesaj = $yazi('Mevcut kod hâlâ geçerli.', 'The current code is still valid.');
        } elseif (time() - (int)($_SESSION['uye_eposta_gonderim'] ?? 0) < 60) {
            $mesaj = $yazi('Yeni kod için bir dakika bekleyin.', 'Wait one minute before resending.');
        } else {
            $_SESSION['uye_eposta_gonderim'] = time();
            $yeni = (string)random_int(100000,999999);
            if (eposta_dogrulama_kodu_gonder($kayit['email'], $yeni, $dil === 'en')) {
                $kayit['kod_hash'] = password_hash($yeni,PASSWORD_DEFAULT);
                $kayit['bitis'] = time()+120;
                $kayit['deneme'] = 0;
                $kayit['yenileme_sayisi'] = $bekleme ? 1 : ($kayit['yenileme_sayisi'] ?? 0)+1;
                unset($kayit['bekleme_bitis']);
                $_SESSION[$oturum_anahtari] = $kayit;
                header('Location: uye-eposta-dogrula.php'.($profil?'?islem=profil':'')); exit;
            }
            $mesaj = $yazi('Yeni kod gönderilemedi. Gönderim hakkınız korunuyor.', 'Could not send code. Your resend allowance is unchanged.');
        }
    } elseif ($bekleme || $kayit['bitis'] <= time() || $kayit['deneme'] >= 3) {
        $mesaj = $yazi('Yeni kod isteyin.', 'Request a new code.');
    } elseif (!is_string($kod) || !preg_match('/\A[0-9]{6}\z/', $kod) || !password_verify($kod,$kayit['kod_hash'])) {
        $kayit['deneme'] = ++$_SESSION[$oturum_anahtari]['deneme'];
        if ($kayit['deneme'] >= 3 && ($kayit['yenileme_sayisi'] ?? 0) >= 3) {
            $_SESSION[$oturum_anahtari]['bekleme_bitis'] = $kayit['bekleme_bitis'] = time()+300;
        }
        $mesaj = $yazi('Kod hatalı.', 'Incorrect code.');
    } else {
        try {
            require __DIR__ . "/baglanti.php";
            if ($profil) {
                $sorgu = $baglanti->prepare(
                    "UPDATE uyeler SET email = ? WHERE id = ? AND BINARY email = BINARY ? AND sifre = ?"
                );
                $sorgu->bind_param("siss", $kayit["email"], $kayit["uye_id"], $kayit["eski_email"], $kayit["sifre_hash"]);
            } else {
                $sorgu = $baglanti->prepare(
                    "INSERT INTO uyeler (ad_soyad, email, telefon, sifre) VALUES (?, ?, ?, ?)"
                );
                $sorgu->bind_param("ssss", $kayit["ad"], $kayit["email"], $kayit["telefon"], $kayit["sifre"]);
            }
            $sorgu->execute();
            $tamamlandi = $sorgu->affected_rows === 1;
            if ($profil && $tamamlandi) {
                $_SESSION["uye_email"] = $kayit["email"];
            }
            if (!$tamamlandi) {
                $mesaj = $yazi("Hesap bilgileri değişmiş. Yeni bir kod iste.", "Your account details changed. Request a new code.");
            }
            $sorgu->close();
            unset($_SESSION[$oturum_anahtari]);
            $kayit = null;
        } catch (mysqli_sql_exception $hata) {
            if ((int) $hata->getCode() === 1062) {
                unset($_SESSION[$oturum_anahtari]);
                $kayit = null;
                $mesaj = $yazi("Bu bilgilerle zaten bir hesap bulunuyor.", "An account with these details already exists.");
            } else {
                error_log("Aris: üyelik kaydı tamamlanamadı (" . $hata->getCode() . ").");
                $mesaj = $yazi("Kayıt tamamlanamadı. Lütfen tekrar dene.", "Registration could not be completed. Please try again.");
            }
        }
    }
}

$istek = $kayit;
$en = $dil === 'en';
$metin = $yazi;
$hata = htmlspecialchars($mesaj, ENT_QUOTES, 'UTF-8');
$geri = $donus;
$bitti = !$kayit;
$bekleme = (int)($kayit['bekleme_bitis'] ?? 0);
$yenilemeBekle = max(0,60-(time()-(int)($_SESSION['uye_eposta_gonderim'] ?? 0)));
?>
<!doctype html><html lang="<?= $en ? 'en' : 'tr' ?>"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $metin('E-posta doğrulama','Email verification') ?> | Aris Pati Yuvası</title><style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f5f0e6;color:#284b32;font:16px Arial,sans-serif;padding:16px}main{width:min(440px,100%);padding:24px;background:#fffdf8;border:1px solid #ded6c6;border-radius:20px;box-shadow:0 12px 40px #284b3212;text-align:center}.ikon{margin:auto;width:56px;height:56px;border-radius:50%;background:#e4ebdd;display:grid;place-items:center;color:#406646}.marka{font-size:12px;letter-spacing:2px;font-weight:bold;margin-top:18px}h1{font-size:25px;margin:12px 0}p{line-height:1.5;color:#59695b}form{margin:16px 0}.kutular{display:flex;gap:8px;margin:14px 0}.kutular input{width:0;flex:1;min-width:0;height:46px;border:1px solid #c7cfc2;border-radius:8px;text-align:center;font-size:24px;color:#284b32}.kutular input:focus{outline:2px solid #406646}button{width:100%;min-height:44px;border:1px solid #406646;border-radius:8px;background:#406646;color:white;font:inherit;cursor:pointer}button:disabled{opacity:.5;cursor:not-allowed}.yenile{background:transparent;color:#406646}.sure{font-size:32px;font-weight:bold;font-variant-numeric:tabular-nums;margin:8px}.bar{height:5px;background:#e4ebdd;border-radius:5px;overflow:hidden;margin:12px 0 20px}.bar span{display:block;height:100%;background:#406646}.acil{color:#a94442}.acilbar{background:#a94442!important}a{color:#406646}hr{border:0;border-top:1px solid #ded6c6;margin:14px 0}[role=alert]{color:#a94442}.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
.basari-aksiyon{display:flex;flex-direction:column;gap:12px;margin-top:24px}.basari-aksiyon a{display:flex;align-items:center;justify-content:center;gap:9px;min-height:46px;padding:12px;border:1px solid #406646;border-radius:8px;text-decoration:none;font-weight:600}.basari-ana{background:#406646;color:#fff}.basari-ana:hover{background:#315237}.basari-geri:hover{background:#e4ebdd}.basari-aksiyon svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}</style></head><body><main><div class="ikon"><?php if ($tamamlandi): ?><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg><?php else: ?><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m2 6 10 7 10-7m-8 10 2 2 4-4"/></svg><?php endif; ?></div><div class="marka">ARİS PATİ YUVASI</div><h1><?= $tamamlandi ? ($profil ? $metin('E-posta Adresiniz Güncellendi!','Email Updated!') : $metin('Hesabınız Oluşturuldu!','Account Created!')) : $metin('E-posta Doğrulama','Email verification') ?></h1><?php if (!$tamamlandi && !$bitti): ?><p><?= $metin('E-posta adresinize gönderilen 6 haneli kodu giriniz.','Enter the six-digit code sent to your email.') ?></p><?php endif; ?>
<?php if ($hata !== ''): ?><p role="alert"><?= $hata ?></p><?php endif; ?>
<?php if ($tamamlandi): ?><p role="status"><?= $profil ? $metin('E-posta adresiniz başarıyla doğrulandı ve güncellendi.','Your email has been verified and updated.') : $metin("E-posta adresiniz başarıyla doğrulandı. Aris Pati Yuvası’na hoş geldiniz.",'Your email has been verified. Welcome to Aris Pati Yuvası.') ?></p><div class="basari-aksiyon"><a class="basari-ana" href="<?= $profil ? $donus : 'giris.php' ?>"><svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M3 12h12m-5-5 5 5-5 5"/></svg><?= $profil ? $donus_yazisi : $metin('Giriş Yap','Sign In') ?></a><a class="basari-geri" href="index.php"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10H3zM9 20v-7h6v7"/></svg><?= $metin('Ana Sayfaya Dön','Back to Home') ?></a></div><?php endif; ?>
<?php if (!$bitti): ?><p><strong><?= htmlspecialchars($kayit['email'],ENT_QUOTES,'UTF-8') ?></strong></p><form method="post" id="dogrula"><input type="hidden" name="token" value="<?= htmlspecialchars($istek['token'],ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="kod" id="kod"><div class="kutular"><?php for($i=0;$i<6;$i++): ?><input type="text" inputmode="numeric" maxlength="1" pattern="[0-9]" required aria-label="<?= $metin('Rakam','Digit').' '.($i+1) ?>" autocomplete="<?= $i===0?'one-time-code':'off' ?>"><?php endfor; ?></div><p><?= $metin('Kalan yanlış giriş hakkı: ', 'Attempts remaining: ') . max(0,3-$istek['deneme']) ?></p><div><?= $bekleme ? $metin('Doğrulama sınırına ulaştınız. Bekleme süresi','Verification limit reached. Cooldown') : $metin('Kalan doğrulama süresi','Time remaining') ?></div><div class="sure" id="sure">02:00</div><div class="bar"><span id="bar"></span></div><button id="onay"><?= $profil ? $metin('Doğrula ve Kaydet','Verify and Save') : $metin('Doğrula ve Kaydol','Verify and Register') ?></button></form><form method="post"><input type="hidden" name="token" value="<?= htmlspecialchars($istek['token'],ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="islem" value="yenile"><button class="yenile" id="yenile" disabled><?= $metin('Yeniden Kod Gönder','Resend code') ?></button></form><?php endif; ?><?php if (!$tamamlandi): ?><hr><a href="<?= $geri ?>">← <?= $metin('Geri Dön','Go back') ?></a><?php endif; ?></main>
<?php if (!$bitti): ?><script>
const boxes=[...document.querySelectorAll('.kutular input')], form=document.getElementById('dogrula');const end=Date.now()+<?= max(0,($bekleme ?: ($istek['deneme']>=3 ? time() : (int)$istek['bitis']))-time()) ?>*1000;const resendAt=Date.now()+<?= $yenilemeBekle ?>*1000;const canResend=<?= json_encode(!empty($istek['email'])) ?>;
function fill(value,i){const digits=value.replace(/[^0-9]/g,'').slice(0,6-i);[...digits].forEach((d,j)=>boxes[i+j].value=d);boxes[Math.min(i+digits.length,5)].focus()}
boxes.forEach((b,i)=>{b.addEventListener('input',()=>{const v=b.value.replace(/[^0-9]/g,'');b.value='';if(v)fill(v,i)});b.addEventListener('paste',e=>{e.preventDefault();fill(e.clipboardData.getData('text'),i)});b.addEventListener('keydown',e=>{if(e.key==='Backspace'&&!b.value&&i>0)boxes[i-1].focus()})});form.addEventListener('submit',e=>{const v=boxes.map(b=>b.value).join('');if(locked||!/^\d{6}$/.test(v)||Date.now()>=end)e.preventDefault();else document.getElementById('kod').value=v});const locked=<?= json_encode((bool)$bekleme) ?>; const last=<?= json_encode(($istek['yenileme_sayisi']??0)>=3) ?>; function tick(){const t=Math.max(0,Math.ceil((end-Date.now())/1000));document.getElementById('sure').textContent=String(Math.floor(t/60)).padStart(2,'0')+':'+String(t%60).padStart(2,'0');document.getElementById('sure').classList.toggle('acil',t<=30);if(t===0 && last && !locked){location.reload();return;}const bar=document.getElementById('bar');bar.style.width=Math.min(100,t/(locked?300:120)*100)+'%';bar.classList.toggle('acilbar',t<=30);document.getElementById('onay').disabled=locked||t===0;const rb=document.getElementById('yenile');const wait=Math.max(0,Math.ceil((resendAt-Date.now())/1000));rb.disabled=t>0||wait>0||!canResend;rb.textContent=<?= json_encode($metin('Yeniden Kod Gönder','Resend code')) ?>+(t===0&&wait>0?' ('+wait+' s)':'');boxes.forEach(b=>b.disabled=locked||t===0)}tick();setInterval(tick,250);
</script><?php endif; ?></body></html>