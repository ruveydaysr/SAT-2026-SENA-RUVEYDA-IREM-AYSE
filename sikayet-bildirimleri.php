<?php
// Only the authenticated report author may see public management replies.
(function () {
    global $baglanti;
    $uid = (int)($_SESSION['uye_id'] ?? 0);
    if ($uid < 1) return;
    $en = ($_SESSION['dil'] ?? 'tr') === 'en';
    $h = static function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
    try {
        $stmt = $baglanti->prepare('SELECT s.durum, i.ilan_basligi, c.cevap, c.tarih FROM ilan_sikayetleri s INNER JOIN aris_sikayet_cevap c ON c.sikayet_id=s.id LEFT JOIN ilanlar i ON i.id=s.ilan_id WHERE s.uye_id=? ORDER BY c.tarih DESC');
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } catch (Throwable $e) {
        error_log('ARIS complaint replies: query failed');
        echo '<p role="alert">'.$h($en?'Report replies are temporarily unavailable.':'Şikayet cevapları şu anda görüntülenemiyor.').'</p>';
        return;
    }
    ?>
    <section aria-label="<?= $h($en?'Report replies':'Şikayet cevapları') ?>" style="margin:0 0 20px;padding:18px;border:1px solid #d6dfce;border-radius:14px;background:#fffdf8;color:#284b32;box-sizing:border-box">
      <h2 style="font-size:18px;margin:0 0 12px"><?= $h($en?'Report replies':'Şikayet Cevaplarım') ?></h2>
      <?php if (!$rows): ?><p><?= $h($en?'No management replies yet.':'Henüz yönetim cevabı bulunmuyor.') ?></p><?php endif; ?>
      <?php foreach ($rows as $r): ?>
      <article style="border-top:1px solid #d6dfce;padding:12px 0;overflow-wrap:anywhere">
        <strong><?= $h($r['ilan_basligi'] ?? ($en?'Deleted listing':'Silinmiş ilan')) ?></strong>
        <p><?= $h($en?(['İncelendi'=>'Reviewed','Reddedildi'=>'Rejected','Bekliyor'=>'Pending'][$r['durum']]??$r['durum']):$r['durum']) ?> · <?= $h($r['tarih']) ?></p>
        <div style="background:#e6eddf;border-radius:8px;padding:12px"><strong><?= $h($en?'Management reply':'Yönetim cevabı') ?></strong><p style="white-space:pre-wrap;margin:8px 0 0"><?= $h($r['cevap']) ?></p></div>
      </article>
      <?php endforeach; ?>
    </section>
    <?php
})();
