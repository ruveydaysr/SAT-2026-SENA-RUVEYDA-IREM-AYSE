<?php
session_start();
header('Cache-Control: no-store');
require_once __DIR__.'/eposta-kodu.php';

$geri = 'admin/admin-giris.php';
$istek = $_SESSION['aris_kod']['admin'] ?? null;

if (!$istek) { header('Location: '.$geri); exit; }
$en = $istek['en'];
$metin = static fn (string $tr, string $enMetin): string => $en ? $enMetin : $tr;
$hata = '';
$bekleme = (int)($istek['bekleme_bitis'] ?? 0);
if (!$bekleme && ($istek['yenileme_sayisi'] ?? 0) >= 3 && ($istek['deneme'] >= 3 || time() >= $istek['bitis'])) {
    $bekleme = time()+300;
    $_SESSION['aris_kod']['admin']['bekleme_bitis'] = $bekleme;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    $kod = $_POST['kod'] ?? '';
    if (is_string($token) && hash_equals($istek['token'], $token)) {
        if ($bekleme > time()) {
            $hata = $metin('Lütfen bekleme süresinin dolmasını bekleyin.', 'Please wait until the cooldown ends.');
        } elseif (($_POST['islem'] ?? '') === 'yenile') {
            if (($bekleme || time() >= $istek['bitis'] || $istek['deneme'] >= 3) && eposta_kodu_baslat($istek['kullanici_adi'], $istek['alici_eposta'], $en)) {
                header('Location: eposta-dogrula.php'); exit;
            }
             $kalan = max(0, 60 - (time() - (int)($_SESSION['aris_kod_gonderim']['admin'] ?? 0)));
            $hata = $kalan > 0 ? $metin('Yeni kod için '.$kalan.' saniye bekleyin.', 'Wait '.$kalan.' seconds before resending.') : $metin('Yeni kod gönderilemedi. Gönderim hakkınız korunuyor.', 'Could not send code. Your resend allowance is unchanged.');
        } elseif ($bekleme || time() >= $istek['bitis'] || $istek['deneme'] >= 3) {
            $hata = $metin('Yeni kod isteyin.', 'Request a new code.');
        } else {
            if (is_string($kod) && preg_match('/^[0-9]{6}$/D', $kod) && password_verify($kod, $istek['hash'])) {
                unset($_SESSION['aris_kod']['admin']);
                session_regenerate_id(true);
                $_SESSION['admin'] = $istek['kullanici_adi'];
                require_once __DIR__.'/baglanti.php'; require_once __DIR__.'/admin/audit-helper.php'; aris_audit($baglanti,'login');
                header('Location: admin/admin-genel-bakis.php'); exit;
            }
            require_once __DIR__.'/baglanti.php'; require_once __DIR__.'/admin/audit-helper.php'; aris_audit($baglanti,'login_code_failed',$istek['kullanici_adi']);
            $_SESSION['aris_kod']['admin']['deneme']++;
            $hata = $metin('Kod hatalı.', 'Incorrect code.');
            if ($_SESSION['aris_kod']['admin']['deneme'] >= 3 && ($istek['yenileme_sayisi'] ?? 0) >= 3) {
                $_SESSION['aris_kod']['admin']['bekleme_bitis'] = time()+300;
            }
        }
    }
}
$istek = $_SESSION['aris_kod']['admin'];
$bekleme = (int)($istek['bekleme_bitis'] ?? 0);
$bitti = false;
$yenilemeBekle = max(0, 60 - (time() - (int)($_SESSION['aris_kod_gonderim']['admin'] ?? 0))); 
?>
<!doctype html><html lang="<?= $en ? 'en' : 'tr' ?>"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $metin('E-posta doğrulama','Email verification') ?> | Aris Pati Yuvası</title><style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f5f0e6;color:#284b32;font:16px Arial,sans-serif;padding:16px}main{width:min(440px,100%);padding:32px;background:#fffdf8;border:1px solid #ded6c6;border-radius:20px;box-shadow:0 12px 40px #284b3212;text-align:center}.ikon{margin:auto;width:72px;height:72px;border-radius:50%;background:#e4ebdd;display:grid;place-items:center;color:#406646}.marka{font-size:12px;letter-spacing:2px;font-weight:bold;margin-top:18px}h1{font-size:25px;margin:12px 0}p{line-height:1.5;color:#59695b}form{margin:16px 0}.kutular{display:flex;gap:8px;margin:22px 0}.kutular input{width:0;flex:1;min-width:0;height:54px;border:1px solid #c7cfc2;border-radius:8px;text-align:center;font-size:24px;color:#284b32}.kutular input:focus{outline:2px solid #406646}button{width:100%;min-height:44px;border:1px solid #406646;border-radius:8px;background:#406646;color:white;font:inherit;cursor:pointer}button:disabled{opacity:.5;cursor:not-allowed}.yenile{background:transparent;color:#406646}.sure{font-size:32px;font-weight:bold;font-variant-numeric:tabular-nums;margin:8px}.bar{height:5px;background:#e4ebdd;border-radius:5px;overflow:hidden;margin:12px 0 20px}.bar span{display:block;height:100%;background:#406646}.acil{color:#a94442}.acilbar{background:#a94442!important}a{color:#406646}hr{border:0;border-top:1px solid #ded6c6;margin:22px 0}[role=alert]{color:#a94442}.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
</style></head><body><main><div class="ikon"><svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m2 6 10 7 10-7m-8 10 2 2 4-4"/></svg></div><div class="marka">ARİS PATİ YUVASI</div><h1><?= $metin('E-posta Doğrulama','Email verification') ?></h1><p><?= $metin('E-posta adresinize gönderilen 6 haneli kodu giriniz.','Enter the six-digit code sent to your email.') ?></p>
<?php if ($hata !== ''): ?><p role="alert"><?= $hata ?></p><?php endif; ?>
<?php if (!$bitti): ?><form method="post" id="dogrula"><input type="hidden" name="token" value="<?= htmlspecialchars($istek['token'],ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="kod" id="kod"><div class="kutular"><?php for($i=0;$i<6;$i++): ?><input type="text" inputmode="numeric" maxlength="1" pattern="[0-9]" required aria-label="<?= $metin('Rakam','Digit').' '.($i+1) ?>" autocomplete="<?= $i===0?'one-time-code':'off' ?>"><?php endfor; ?></div><p><?= $metin('Kalan yanlış giriş hakkı: ', 'Attempts remaining: ') . max(0,3-$istek['deneme']) ?></p><div><?= $bekleme ? $metin('Doğrulama sınırına ulaştınız. Bekleme süresi','Verification limit reached. Cooldown') : $metin('Kalan doğrulama süresi','Time remaining') ?></div><div class="sure" id="sure">02:00</div><div class="bar"><span id="bar"></span></div><button id="onay"><?= $metin('E-postamı Doğrula','Verify my email') ?></button></form><form method="post"><input type="hidden" name="token" value="<?= htmlspecialchars($istek['token'],ENT_QUOTES,'UTF-8') ?>"><input type="hidden" name="islem" value="yenile"><button class="yenile" id="yenile" disabled><?= $metin('Yeniden Kod Gönder','Resend code') ?></button></form><?php endif; ?><hr><a href="<?= $geri ?>">← <?= $metin('Geri Dön','Go back') ?></a></main>
<?php if (!$bitti): ?><script>
const boxes=[...document.querySelectorAll('.kutular input')], form=document.getElementById('dogrula');const end=Date.now()+<?= max(0,($bekleme ?: ($istek['deneme']>=3 ? time() : (int)$istek['bitis']))-time()) ?>*1000;const resendAt=Date.now()+<?= $yenilemeBekle ?>*1000;const canResend=<?= json_encode(!empty($istek['alici_eposta'])) ?>;
function fill(value,i){const digits=value.replace(/[^0-9]/g,'').slice(0,6-i);[...digits].forEach((d,j)=>boxes[i+j].value=d);boxes[Math.min(i+digits.length,5)].focus()}
boxes.forEach((b,i)=>{b.addEventListener('input',()=>{const v=b.value.replace(/[^0-9]/g,'');b.value='';if(v)fill(v,i)});b.addEventListener('paste',e=>{e.preventDefault();fill(e.clipboardData.getData('text'),i)});b.addEventListener('keydown',e=>{if(e.key==='Backspace'&&!b.value&&i>0)boxes[i-1].focus()})});form.addEventListener('submit',e=>{const v=boxes.map(b=>b.value).join('');if(locked||!/^\d{6}$/.test(v)||Date.now()>=end)e.preventDefault();else document.getElementById('kod').value=v});const locked=<?= json_encode((bool)$bekleme) ?>; const last=<?= json_encode(($istek['yenileme_sayisi']??0)>=3) ?>; function tick(){const t=Math.max(0,Math.ceil((end-Date.now())/1000));document.getElementById('sure').textContent=String(Math.floor(t/60)).padStart(2,'0')+':'+String(t%60).padStart(2,'0');document.getElementById('sure').classList.toggle('acil',t<=30);if(t===0 && last && !locked){location.reload();return;}const bar=document.getElementById('bar');bar.style.width=Math.min(100,t/(locked?300:120)*100)+'%';bar.classList.toggle('acilbar',t<=30);document.getElementById('onay').disabled=locked||t===0;const rb=document.getElementById('yenile');const wait=Math.max(0,Math.ceil((resendAt-Date.now())/1000));rb.disabled=t>0||wait>0||!canResend;rb.textContent=<?= json_encode($metin('Yeniden Kod Gönder','Resend code')) ?>+(t===0&&wait>0?' ('+wait+' s)':'');boxes.forEach(b=>b.disabled=locked||t===0)}tick();setInterval(tick,250);
</script><?php endif; ?></body></html>