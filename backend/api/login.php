<?php
<?php
require __DIR__ . '/helpers.php';
$db = require __DIR__ . '/db.php';

$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$email = strtolower(trim($body['email'] ?? ''));
$password = $body['password'] ?? '';

if (!$email || !$password) {
    $logger->warning('login.missing_fields', ['ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);
    send_json(['error'=>'Missing fields'], 400);
}

$stmt = $db->prepare('SELECT * FROM users WHERE email = :e');
$stmt->execute([':e'=>$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user || !password_verify($password, $user['password'])) {
    $logger->warning('login.failed', ['email'=>$email,'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);
    send_json(['error'=>'Invalid credentials'], 401);
}

// create session token
$token = bin2hex(random_bytes(16));
$stmt = $db->prepare('INSERT INTO sessions (token,user_id,created_at) VALUES (:t,:uid,:ts)');
$stmt->execute([':t'=>$token,':uid'=>$user['id'],':ts'=>time()]);

$logger->info('login.success', ['user_id'=>$user['id'],'email'=>$email,'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);

send_json(['ok'=>true,'user'=>['id'=>$user['id'],'name'=>$user['name'],'email'=>$user['email'],'is_admin'=>$user['is_admin']],'token'=>$token]);