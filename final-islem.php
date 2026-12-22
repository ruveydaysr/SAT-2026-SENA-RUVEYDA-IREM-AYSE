<?php
session_start();require __DIR__.'/baglanti.php';require __DIR__.'/final-ortak.php';
$uid=(int)($_SESSION['uye_id']??0);if(!$uid){header('Location: giris.php');exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}af_check();
$id=(int)($_POST['id']??0);$a=$_POST['action']??'';$back='final-merkez.php';
try{
if($a==='report'){$back='ilan-detay.php?id='.$id;$reason=$_POST['reason']??'';if(!in_array($reason,['Sahte ilan','Yanlis bilgi','Hayvan satisi','Hayvan istismari','Uygunsuz icerik','Diger'],true))throw new Exception();$s=af_q("INSERT IGNORE INTO ilan_sikayetleri(ilan_id,uye_id,sikayet_nedeni,aciklama) SELECT id,?,?,? FROM ilanlar WHERE id=? AND uye_id<>? AND durum='Onaylandı'",'issii',$uid,$reason,substr((string)($_POST['message']??''),0,4000),$id,$uid);}
elseif($a==='adopted'){$back='ilan-detay.php?id='.$id;$baglanti->begin_transaction();$s=af_q("UPDATE ilanlar SET durum='Sahiplendirildi' WHERE id=? AND uye_id=? AND durum='Onaylandı'",'ii',$id,$uid);if($s->affected_rows)af_q("UPDATE sahiplenme_basvurulari SET durum='Reddedildi' WHERE ilan_id=? AND durum='Bekliyor'",'i',$id);$baglanti->commit();}
elseif($a==='cancel'){$s=af_q("UPDATE sahiplenme_basvurulari SET durum='İptal Edildi' WHERE id=? AND uye_id=? AND durum='Bekliyor'",'ii',$id,$uid);}
elseif($a==='feedback'){$m=trim((string)($_POST['message']??''));if(!$m||strlen($m)>4000)throw new Exception();$s=af_q('INSERT INTO aris_geri_bildirim(uye_id,mesaj) VALUES(?,?)','is',$uid,$m);}
elseif($a==='photo'){$back='ilan-detay.php?id='.$id;if(!af_rows('SELECT id FROM ilanlar WHERE id=? AND uye_id=?','ii',$id,$uid))throw new Exception();$f=$_FILES['photos']??[];$count=count(af_rows('SELECT id FROM aris_fotograf WHERE ilan_id=?','i',$id));foreach(($f['tmp_name']??[]) as $k=>$tmp){if($count>=8)break;if(($f['error'][$k]??1)!==0||!is_uploaded_file($tmp)||filesize($tmp)>5000000)continue;$info=@getimagesize($tmp);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime']??'']??null;if(!$ext)continue;$path='uploads/af_'.bin2hex(random_bytes(16)).'.'.$ext;if(move_uploaded_file($tmp,__DIR__.'/'.$path)){try{$s=af_q('INSERT INTO aris_fotograf(ilan_id,yol) VALUES(?,?)','is',$id,$path);$count++;}catch(Throwable $e){unlink(__DIR__.'/'.$path);throw $e;}}}}
else throw new Exception();
$_SESSION['af_flash']=isset($s)&&$s->affected_rows>0?af_t('İşlem tamamlandı.','Completed.'):af_t('Değişiklik yapılmadı.','No change.');
}catch(Throwable $e){$baglanti->rollback();$_SESSION['af_flash']=af_t('İşlem tamamlanamadı.','Operation failed.');}header('Location: '.$back);exit;
