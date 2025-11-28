<?php
<?php
require __DIR__ . '/helpers.php';
$db = require __DIR__ . '/db.php';
$u = auth_user($db);
if (!$u) send_json(['error'=>'Unauthenticated'], 401);
unset($u['password']);
send_json(['ok'=>true,'user'=>$u]);