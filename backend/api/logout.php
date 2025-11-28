<?php
<?php
require __DIR__ . '/helpers.php';
$db = require __DIR__ . '/db.php';
$token = bearer_token();
if (!$token) {
    $logger->info('logout.no_token', ['ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);
    send_json(['ok'=>true]);
}
$stmt = $db->prepare('DELETE FROM sessions WHERE token = :t');
$stmt->execute([':t'=>$token]);

$logger->info('logout.success', ['token_snippet'=>substr($token,0,8),'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);

send_json(['ok'=>true]);