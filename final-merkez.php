<?php
require_once __DIR__.'/site-ust-ayar.php';
header('Cache-Control: no-store, private');
require __DIR__.'/baglanti.php'; require_once __DIR__.'/final-ortak.php';
$uid=(int)($_SESSION['uye_id']??0); if(!$uid){header('Location: giris.php');exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 af_check();
 $action=$_POST['action']??'';
 $tables=['listing'=>'aris_ilan_bildirim','adoption'=>'aris_sahiplenme_bildirim'];
 if($action==='read_one'){
  $source=$_POST['source']??'';$id=(int)($_POST['id']??0);
  if(!is_string($source)||!isset($tables[$source])||$id<1){http_response_code(400);exit;}
  $table=$tables[$source];af_q("UPDATE $table SET okundu=1 WHERE id=? AND uye_id=?",'ii',$id,$uid);
  $count=af_rows('SELECT (SELECT COUNT(*) FROM aris_ilan_bildirim WHERE uye_id=? AND okundu=0)+(SELECT COUNT(*) FROM aris_sahiplenme_bildirim WHERE uye_id=? AND okundu=0) AS n','ii',$uid,$uid);
  header('Content-Type: application/json');echo json_encode(['unread'=>(int)$count[0]['n']]);exit;
 }
 if($action!=='read_all'){http_response_code(400);exit;}
 foreach($tables as $table)af_q("UPDATE $table SET okundu=1 WHERE uye_id=?",'i',$uid);
 header('Location: final-merkez.php',true,303);exit;
}
$notices=af_rows("SELECT n.*,i.ilan_basligi,i.fotograf,i.hayvan_adi,i.tur,i.sehir,i.yas,i.aciklama,i.durum AS ilan_durum FROM (SELECT id AS notice_id, 'listing' AS source,ilan_id,baslik,mesaj,tarih,okundu FROM aris_ilan_bildirim WHERE uye_id=? UNION ALL SELECT id AS notice_id, 'adoption' AS source,ilan_id,baslik,mesaj,tarih,okundu FROM aris_sahiplenme_bildirim WHERE uye_id=?) n LEFT JOIN ilanlar i ON i.id=n.ilan_id ORDER BY n.okundu ASC,n.tarih DESC","ii",$uid,$uid);
$apps=af_rows('SELECT b.*,i.ilan_basligi,i.fotograf,i.hayvan_adi,i.tur,i.sehir,i.yas,i.aciklama,i.durum AS ilan_durum FROM sahiplenme_basvurulari b LEFT JOIN ilanlar i ON i.id=b.ilan_id WHERE b.uye_id=? ORDER BY b.id DESC','i',$uid);
$listings=af_rows('SELECT id,ilan_basligi,durum,fotograf,hayvan_adi,tur,sehir,yas,aciklama,durum AS ilan_durum FROM ilanlar WHERE uye_id=? ORDER BY id DESC','i',$uid);
$unread=count(array_filter($notices,fn($n)=>!$n['okundu']));
function bm_photo($v){$v=(string)$v;$base=basename($v);foreach([$v,'uploads/'.$base,'images/hayvanlar/'.$base] as $r){if(preg_match('~^(uploads|images/hayvanlar)/[a-z0-9_-]+\.(jpg|jpeg|png|webp)$~i',$r)&&is_file(__DIR__.'/'.$r))return $r;}return '';}
function bm_image($r){$photo=bm_photo($r['fotograf']??'');if($photo)echo '<img class="bm-photo" src="'.af_h($photo).'" alt="'.af_h($r['hayvan_adi']??'').'">';else echo '<div class="bm-photo bm-placeholder" aria-hidden="true">&#9825;</div>';}
function bm_detail($r){
 if(empty($r['ilan_basligi']))return;
 static $seq=0;$id='bm-detail-'.(++$seq);
 echo '<button type="button" class="bm-link" onclick="document.getElementById(\''.$id.'\').showModal()">'.af_h(af_t('İlanı gör','View listing')).' →</button><dialog class="bm-dialog" id="'.$id.'"><form method="dialog"><button class="bm-close" aria-label="'.af_h(af_t('Kapat','Close')).'">×</button></form><h2>'.af_h($r['ilan_basligi']).'</h2>';
 bm_image($r);echo '<dl>';
 foreach(['hayvan_adi'=>af_t('Hayvan adı','Animal name'),'tur'=>af_t('Tür','Species'),'yas'=>af_t('Yaş','Age'),'sehir'=>af_t('Şehir','City')] as $k=>$label){echo '<dt>'.af_h($label).'</dt><dd>'.af_h($r[$k]??'—').'</dd>';}
 echo '<dt>'.af_h(af_t('İlan durumu','Listing status')).'</dt><dd>';bm_status($r['ilan_durum']??'');echo '</dd></dl><p class="bm-description">'.nl2br(af_h($r['aciklama']??'')).'</p></dialog>';
}
function bm_status($s){$en=['Bekliyor'=>'Pending','Onaylandı'=>'Approved','Reddedildi'=>'Rejected','Sahiplendirildi'=>'Adopted','İptal Edildi'=>'Cancelled'];$class=in_array($s,['Onaylandı','Sahiplendirildi'])?'good':($s==='Bekliyor'?'wait':'bad');echo '<span class="bm-pill '.$class.'">'.af_h(af_t($s,$en[$s]??$s)).'</span>';}
function bm_title($s){return af_t($s,['Yeni sahiplenme başvurusu'=>'New adoption application','İlan onaylandı'=>'Listing approved','İlan reddedildi'=>'Listing rejected','Başvuru reddedildi'=>'Application rejected','Sahiplendirme tamamlandı'=>'Adoption completed','Şikayet cevabı'=>'Report reply'][$s]??$s);}
function bm_message($s){return af_t($s,['İlanınıza yeni bir sahiplenme başvurusu geldi.'=>'Your listing has received a new adoption application.','İlanınız yayınlandı.'=>'Your listing has been published.','Hayvan başka bir başvuru ile sahiplendirildi.'=>'The animal was adopted through another application.','Sahiplenme başvurunuz yönetim tarafından reddedildi.'=>'Your adoption application was rejected by management.'][$s]??$s);}
$filter=$_GET['filtre']??'all';if(!in_array($filter,['all','unread','read','apps','listings','reports'],true))$filter='all';
?>
<!doctype html><html lang="<?=af_t('tr','en')?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="site-ust.css"><link rel="stylesheet" href="site-alt.css"><link rel="stylesheet" href="bildirim-merkez.css?v=3"><title><?=af_t('Bildirimler | ARİS','Notifications | ARİS')?></title><style id="aris-ortak-arka-plan">html body { background-color: #f5f0e6 !important; }</style>
</head><body><?php require __DIR__.'/site-ust.php'; ?><main class="bm-wrap"><aside class="bm-side"><h2><?=af_t('Hesabım','My account')?></h2><a href="profil.php"><?=af_t('Profilim','My profile')?></a><a class="active" href="final-merkez.php"><?=af_t('Bildirimlerim','Notifications')?> (<?=$unread?>)</a><a href="?filtre=apps"><?=af_t('Başvurularım','My applications')?></a><a href="?filtre=listings"><?=af_t('İlanlarım','My listings')?></a></aside><div class="bm-main"><div class="bm-head"><div><h1><?=af_t('Bildirimlerim','Notifications')?></h1><p><?=af_t('Başvurularınızı ve ilanlarınızı tek yerden takip edin.','Track your applications and listings in one place.')?></p></div><form method="post"><input type="hidden" name="action" value="read_all"><input type="hidden" name="token" value="<?=af_h(af_token())?>"><button><?=af_t('Tümünü okundu işaretle','Mark all as read')?></button></form></div><?php af_flash();?><nav class="bm-tabs"><?php foreach(['all'=>af_t('Tümü','All'),'unread'=>af_t('Okunmamış','Unread').' ('.$unread.')','read'=>af_t('Okunmuş','Read'),'apps'=>af_t('Başvurular','Applications'),'listings'=>af_t('İlanlar','Listings'),'reports'=>af_t('Şikayetler','Reports')] as $k=>$label):?><a class="<?=$filter===$k?'active':''?>" href="?filtre=<?=$k?>"><?=af_h($label)?></a><?php endforeach;?></nav>
<?php if(in_array($filter,['all','unread','read'])):?><section><h2><?=af_t('Son bildirimler','Recent notifications')?></h2><?php $shown=0;foreach($notices as $n):if(($filter==='unread'&&$n['okundu'])||($filter==='read'&&!$n['okundu']))continue;$shown++;?><article class="bm-card <?=$n['okundu']?'read':'new'?>" data-notice="<?=(int)$n['notice_id']?>" data-source="<?=af_h($n['source'])?>"><?php bm_image($n);?><div class="bm-content"><strong><?=af_h(bm_title($n['baslik']))?></strong><p><?=af_h($n['ilan_basligi']??'')?></p><p><?=af_h(bm_message($n['mesaj']))?></p><small><?=af_h($n['tarih'])?></small></div><span class="bm-pill bm-read-state <?=$n['okundu']?'seen':'good'?>"><?=$n['okundu']?af_t('Okundu','Read'):af_t('Yeni','New')?></span><?php if(!$n['okundu']):?><button type="button" class="bm-mark"><?=af_t('Okundu işaretle','Mark as read')?></button><?php endif;?><?php if($n['ilan_basligi']):?><?php bm_detail($n);?><?php endif;?></article><?php endforeach;if(!$shown):?><p class="bm-empty"><?=af_t('Henüz bildirim yok.','No notifications yet.')?></p><?php endif;?></section><?php endif;?>
<?php if(in_array($filter,['all','apps'])):?><section><h2><?=af_t('Başvurularım','My applications')?></h2><?php foreach($apps as $r):?><article class="bm-card"><?php bm_image($r);?><div class="bm-content"><strong><?=af_h($r['ilan_basligi']??af_t('Silinmiş ilan','Deleted listing'))?></strong><p><?=af_h(($r['hayvan_adi']??'').' · '.($r['sehir']??''))?></p><small><?=af_h($r['basvuru_tarihi']??'')?></small></div><?php bm_status($r['durum']);?><?php if($r['durum']==='Bekliyor'){af_form('cancel',$r['id']);?><button><?=af_t('İptal et','Cancel')?></button></form><?php }?><?php bm_detail($r);?></article><?php endforeach;if(!$apps):?><p class="bm-empty"><?=af_t('Henüz başvurunuz yok.','No applications yet.')?></p><?php endif;?></section><?php endif;?>
<?php if(in_array($filter,['all','listings'])):?><section><h2><?=af_t('İlanlarım ve durumları','My listings and status')?></h2><?php foreach($listings as $r):?><article class="bm-card"><?php bm_image($r);?><div class="bm-content"><strong><?=af_h($r['ilan_basligi'])?></strong><p><?=af_h($r['hayvan_adi'].' · '.$r['sehir'])?></p></div><?php bm_status($r['durum']);?><?php bm_detail($r);?></article><?php endforeach;if(!$listings):?><p class="bm-empty"><?=af_t('Henüz ilanınız yok.','No listings yet.')?></p><?php endif;?></section><?php endif;?>
<?php if(in_array($filter,['all','reports']))require __DIR__.'/sikayet-bildirimleri.php';?></div></main><?php require __DIR__.'/site-alt.php';?><script>
const bmToken=<?=json_encode(af_token())?>;
const bmReadLabel=<?=json_encode(af_t('Okundu','Read'))?>;
const bmError=<?=json_encode(af_t('Bildirim güncellenemedi. Tekrar deneyin.','Could not update notification. Try again.'))?>;
document.querySelectorAll('.bm-card.new[data-notice]').forEach(card=>{
 let busy=false;
 async function mark(){if(busy||!card.classList.contains('new'))return;busy=true;
 try{const response=await fetch('final-merkez.php',{method:'POST',credentials:'same-origin',body:new URLSearchParams({action:'read_one',token:bmToken,id:card.dataset.notice,source:card.dataset.source})});if(!response.ok)throw Error();await response.json();card.classList.replace('new','read');const state=card.querySelector('.bm-read-state');state.classList.replace('good','seen');state.textContent=bmReadLabel;card.querySelector('.bm-mark')?.remove();const dialog=card.querySelector('dialog');if(dialog?.open)dialog.addEventListener('close',()=>location.reload(),{once:true});else location.reload();}catch(e){alert(bmError);}finally{busy=false;}}
 card.querySelector('.bm-link')?.addEventListener('click',mark);card.querySelector('.bm-mark')?.addEventListener('click',mark);
});
</script></body></html>
