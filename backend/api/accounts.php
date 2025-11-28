<?php
<?php
require __DIR__ . '/helpers.php';
$db = require __DIR__ . '/db.php';
$user = auth_user($db);
if (!$user) send_json(['error'=>'Unauthenticated'], 401);

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    $stmt = $db->prepare('SELECT * FROM accounts WHERE user_id = :uid');
    $stmt->execute([':uid'=>$user['id']]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    send_json(['ok'=>true,'accounts'=>$rows]);
}
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $name = trim($body['name'] ?? '');
    $type = trim($body['type'] ?? 'checking');
    $deposit = floatval($body['deposit'] ?? 0);
    if (!$name) send_json(['error'=>'Name required'], 400);
    $id = gen_id();
    $stmt = $db->prepare('INSERT INTO accounts (id,user_id,name,type,balance) VALUES (:id,:uid,:name,:type,:bal)');
    $stmt->execute([':id'=>$id,':uid'=>$user['id'],':name'=>$name,':type'=>$type,':bal'=>$deposit]);
    send_json(['ok'=>true,'account'=>['id'=>$id,'name'=>$name,'type'=>$type,'balance'=>$deposit]]);
}
if ($method === 'DELETE') {
    parse_str(file_get_contents("php://input"), $d);
    $id = $d['id'] ?? $_GET['id'] ?? null;
    if (!$id) send_json(['error'=>'id required'], 400);
    // ensure account belongs to user
    $stmt = $db->prepare('SELECT * FROM accounts WHERE id = :id AND user_id = :uid');
    $stmt->execute([':id'=>$id,':uid'=>$user['id']]);
    $acct = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$acct) send_json(['error'=>'Not found or permission denied'], 404);
    $stmt = $db->prepare('DELETE FROM accounts WHERE id = :id');
    $stmt->execute([':id'=>$id]);
    send_json(['ok'=>true]);
}
send_json(['error'=>'Method not allowed'], 405);