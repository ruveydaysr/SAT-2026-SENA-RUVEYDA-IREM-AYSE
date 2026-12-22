<?php
require_once __DIR__.'/eposta-kodu.php';
function aris_bildirim_eposta(string $alici,string $ad,string $baslik,string $mesaj): bool {
 try {
  $ayar=eposta_ayarlari(); $gmail=$ayar['gmail']??''; $sifre=str_replace(' ','',$ayar['uygulama_sifresi']??'');
  if(!filter_var($gmail,FILTER_VALIDATE_EMAIL)||!filter_var($alici,FILTER_VALIDATE_EMAIL)||$sifre==='')return false;
  require_once __DIR__.'/vendor/autoload.php';
  $m=new PHPMailer\PHPMailer\PHPMailer(true); $m->isSMTP(); $m->Host='smtp.gmail.com'; $m->Port=587; $m->SMTPAuth=true; $m->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; $m->Username=$gmail; $m->Password=$sifre; $m->Timeout=10; $m->CharSet='UTF-8';
  $m->setFrom($gmail,'Aris Pati Yuvası'); $m->addReplyTo($gmail,'Aris Pati Yuvası'); $m->addAddress($alici); $m->Subject=$baslik; $m->isHTML(true);
  $h=static function($s){return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');};
  $m->Body='<div style="background:#f3f0e5;padding:24px;font-family:Arial,sans-serif;color:#284b32"><table role="presentation" style="width:100%;max-width:600px;margin:auto;background:#fffdf8;border:1px solid #ded6c6;border-radius:12px"><tr><td style="background:#416648;color:white;padding:24px;font-size:22px;font-weight:bold">ARİS Pati Yuvası</td></tr><tr><td style="padding:28px;line-height:1.65"><h2 style="color:#416648">'.$h($baslik).'</h2><p>Sayın '.$h($ad).',</p><p>'.nl2br($h($mesaj)).'</p><p>Destek almak veya itiraz etmek için bu e-postayı yanıtlayabilirsiniz.</p><a style="display:inline-block;background:#416648;color:white;padding:12px 20px;border-radius:7px;text-decoration:none" href="mailto:'.$h($gmail).'">Yönetimle iletişime geç</a></td></tr><tr><td style="padding:20px;background:#e5ebdf;font-size:13px">Her can dostuna bir yuva.</td></tr></table></div>';
  $m->AltBody="Sayın $ad,\n$mesaj\nDestek için bu e-postayı yanıtlayabilirsiniz."; return $m->send();
 }catch(Throwable $e){error_log('Aris bildirim e-postası gönderilemedi.');return false;}
}
