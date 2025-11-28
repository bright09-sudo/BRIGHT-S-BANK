<?php
<?php
require __DIR__ . '/helpers.php';
$db = require __DIR__ . '/db.php';

$user = auth_user($db);
if (!$user) send_json(['error'=>'Unauthenticated'], 401);
if (empty($user['is_admin'])) send_json(['error'=>'Admin only'], 403);

$stmt = $db->prepare('SELECT id,name,email,is_admin FROM users ORDER BY name');
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

send_json(['ok'=>true,'users'=>$rows]);