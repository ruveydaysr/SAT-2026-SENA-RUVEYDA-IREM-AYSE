<?php
function af_h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function af_t($tr,$en){return ($_SESSION['dil']??$_SESSION['admin_dil']??'tr')==='en'?$en:$tr;}
function af_q($sql,$types='',...$args){global $baglanti;$s=$baglanti->prepare($sql);if($types)$s->bind_param($types,...$args);$s->execute();return $s;}
function af_rows($sql,$types='',...$args){return af_q($sql,$types,...$args)->get_result()->fetch_all(MYSQLI_ASSOC);}
function af_notice($uid,$ilan,$title,$message){if((int)$uid>0) af_q('INSERT INTO aris_sahiplenme_bildirim (uye_id,ilan_id,baslik,mesaj) VALUES (?,?,?,?)','iiss',(int)$uid,(int)$ilan,$title,$message);}
function af_token(){if(empty($_SESSION['af_token']))$_SESSION['af_token']=bin2hex(random_bytes(32));return $_SESSION['af_token'];}
function af_form($action,$id=0,$admin=false){echo '<form method="post" enctype="multipart/form-data" action="'.($admin?'admin-final.php':'final-islem.php').'" class="af-form"><input type="hidden" name="token" value="'.af_h(af_token()).'"><input type="hidden" name="action" value="'.af_h($action).'"><input type="hidden" name="id" value="'.(int)$id.'">';}
function af_check(){if(!is_string($_POST['token']??null)||!hash_equals(af_token(),$_POST['token'])){http_response_code(403);exit('Invalid token');}}
function af_style(){echo '<style>.af-panel{max-width:1100px;margin:24px auto;padding:22px;background:#fffdf8;color:#284b32;border:1px solid #d6dfce;border-radius:14px;overflow-wrap:anywhere}.af-form{margin:12px 0}.af-panel input:not([type=hidden]),.af-panel textarea,.af-panel select{max-width:100%;box-sizing:border-box;padding:10px;margin:5px 0;border:1px solid #b8c9b5;border-radius:7px}.af-panel textarea{width:100%}.af-panel button,.af-panel .af-link{display:inline-block;background:#426b46;color:white;padding:10px 15px;border:0;border-radius:7px;text-decoration:none;cursor:pointer}.af-panel article{border-top:1px solid #d6dfce;padding:14px 0}.af-panel img{max-width:160px;max-height:130px;object-fit:cover;margin:5px}</style>';}
function af_flash(){if(isset($_SESSION['af_flash'])){echo '<p role="status">'.af_h($_SESSION['af_flash']).'</p>';unset($_SESSION['af_flash']);}}
