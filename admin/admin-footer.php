<?php $footer_en = ($admin_dil ?? 'tr') === 'en'; ?>
<style>
body { display:flex !important; flex-direction:column; min-height:100vh; }
body > .aris-admin-footer { margin-top:auto; flex-shrink:0; width:100%; background:#406647; color:#fffdf8; padding:24px 5% 16px; }
.aris-admin-footer-inner { max-width:1200px; margin:0 auto; }
.aris-admin-footer-top,.aris-admin-footer-bottom { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; }
.aris-admin-footer strong { display:block; font-size:18px; margin-bottom:5px; }
.aris-admin-footer small { color:#e2eadd; font-size:12px; }
.aris-admin-footer-right { text-align:right; }
.aris-admin-footer-bottom { border-top:1px solid #79937b; margin-top:18px; padding-top:14px; }
@media(max-width:600px){.aris-admin-footer-right{text-align:left;}.aris-admin-footer-top,.aris-admin-footer-bottom{align-items:flex-start;flex-direction:column;}}
</style>
<footer class="aris-admin-footer">
 <div class="aris-admin-footer-inner">
  <div class="aris-admin-footer-top">
   <div><strong>Aris Pati Yuvası</strong><small><?= admin_h(admin_t('Her can dostuna bir yuva')) ?></small></div>
   <div class="aris-admin-footer-right"><strong><?= $footer_en ? 'Admin Panel' : 'Yönetim Paneli' ?></strong><small><?= $footer_en ? 'Version' : 'Sürüm' ?> 1.0</small></div>
  </div>
  <div class="aris-admin-footer-bottom">
   <small>© <?= date('Y') ?> Aris Pati Yuvası. <?= $footer_en ? 'All rights reserved.' : 'Tüm hakları saklıdır.' ?></small>
   <small><?= $footer_en ? 'Admin Panel' : 'Yönetici Paneli' ?></small>
  </div>
 </div>
</footer>

<link rel="stylesheet" href="../aris-liste-son.css?v=3"><script src="../aris-liste-son.js?v=1" defer></script>
