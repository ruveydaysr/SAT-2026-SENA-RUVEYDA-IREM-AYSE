<?php
function aris_audit($db, string $event, ?string $actor=null): void {
    $actor = $actor ?? (string)($_SESSION['admin'] ?? 'unknown');
    try { $s=$db->prepare('INSERT INTO aris_log(admin,islem) VALUES (?,?)'); $s->bind_param('ss',$actor,$event); $s->execute(); $s->close(); } catch(Throwable $e) { error_log('ARIS audit write failed: '.$e->getMessage()); }
}
