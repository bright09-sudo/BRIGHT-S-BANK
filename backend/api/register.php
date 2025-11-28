<?php
require __DIR__ . '/helpers.php';
$db = require __DIR__ . '/db.php';

$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$name = trim($body['name'] ?? '');
$email = strtolower(trim($body['email'] ?? ''));
$password = $body['password'] ?? '';

if (!$name || !$email || !$password) {
    $logger->warning('register.missing_fields', ['ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);
    send_json(['error'=>'Missing fields'], 400);
}

$stmt = $db->prepare('SELECT COUNT(1) FROM users');
$stmt->execute();
$usersCount = (int)$stmt->fetchColumn();

try {
    $id = gen_id();
    $isAdmin = $usersCount === 0 ? 1 : 0;
    $pw = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare('INSERT INTO users (id,name,email,password,is_admin) VALUES (:id,:name,:email,:pw,:admin)');
    $stmt->execute([':id'=>$id,':name'=>$name,':email'=>$email,':pw'=>$pw,':admin'=>$isAdmin]);
    // create a default checking account
    $acctId = gen_id();
    $stmt = $db->prepare('INSERT INTO accounts (id,user_id,name,type,balance) VALUES (:id,:uid,:name,:type,:bal)');
    $stmt->execute([':id'=>$acctId,':uid'=>$id,':name'=>'Checking',':type'=>'checking',':bal'=>0]);

    // create session token
    $token = bin2hex(random_bytes(16));
    $stmt = $db->prepare('INSERT INTO sessions (token,user_id,created_at) VALUES (:t,:uid,:ts)');
    $stmt->execute([':t'=>$token,':uid'=>$id,':ts'=>time()]);

    $logger->info('register.success', ['user_id'=>$id,'email'=>$email,'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);

    send_json(['ok'=>true,'user'=>['id'=>$id,'name'=>$name,'email'=>$email,'is_admin'=>$isAdmin],'token'=>$token]);
} catch (PDOException $e) {
    if (strpos($e->getMessage(),'UNIQUE') !== false) {
        $logger->warning('register.duplicate_email', ['email'=>$email,'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);
        send_json(['error'=>'Email already registered'], 409);
    }
    $logger->error('register.db_error', ['error'=>$e->getMessage(), 'email'=>$email]);
    send_json(['error'=>'DB error','detail'=>$e->getMessage()], 500);
}