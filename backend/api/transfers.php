<?php
<?php
require __DIR__ . '/helpers.php';
$db = require __DIR__ . '/db.php';
$user = auth_user($db);
if (!$user) {
    $logger->warning('transfer.unauthenticated', ['ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);
    send_json(['error'=>'Unauthenticated'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'GET') {
    $stmt = $db->prepare('SELECT * FROM transfers WHERE user_id = :uid ORDER BY ts DESC');
    $stmt->execute([':uid'=>$user['id']]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    send_json(['ok'=>true,'transfers'=>$rows]);
}
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $from = $body['fromId'] ?? $body['from'] ?? null;
    $to = $body['toId'] ?? $body['to'] ?? null;
    $amount = floatval($body['amount'] ?? 0);
    $note = trim($body['note'] ?? '');
    if (!$from || !$to || $amount <= 0) {
        $logger->warning('transfer.invalid_data', ['user_id'=>$user['id'],'from'=>$from,'to'=>$to,'amount'=>$amount,'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);
        send_json(['error'=>'Invalid data'], 400);
    }
    if ($from === $to) {
        $logger->warning('transfer.same_account', ['user_id'=>$user['id'],'account'=>$from,'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);
        send_json(['error'=>'Cannot transfer to same account'], 400);
    }
    // fetch accounts and validate ownership
    $stmt = $db->prepare('SELECT * FROM accounts WHERE id = :id AND user_id = :uid');
    $stmt->execute([':id'=>$from,':uid'=>$user['id']]);
    $accFrom = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->execute([':id'=>$to,':uid'=>$user['id']]);
    $accTo = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$accFrom || !$accTo) {
        $logger->warning('transfer.account_missing', ['user_id'=>$user['id'],'from'=>$from,'to'=>$to,'ip'=>$_SERVER['REMOTE_ADDR'] ?? 'cli']);
        send_json(['error'=>'Accounts must belong to you and exist'], 404);
    }
    if ($accFrom['balance'] < $amount) {
        $logger->warning('transfer.insufficient_funds', ['user_id'=>$user['id'],'from'=>$from,'balance'=>$accFrom['balance'],'amount'=>$amount]);
        send_json(['error'=>'Insufficient funds'], 400);
    }

    // transaction
    $db->beginTransaction();
    try {
        $newFrom = $accFrom['balance'] - $amount;
        $newTo = $accTo['balance'] + $amount;
        $stmt = $db->prepare('UPDATE accounts SET balance = :b WHERE id = :id');
        $stmt->execute([':b'=>$newFrom,':id'=>$from]);
        $stmt->execute([':b'=>$newTo,':id'=>$to]);
        $id = gen_id();
        $stmt = $db->prepare('INSERT INTO transfers (id,user_id,from_id,to_id,amount,note,ts) VALUES (:id,:uid,:from,:to,:amt,:note,:ts)');
        $stmt->execute([':id'=>$id,':uid'=>$user['id'],':from'=>$from,':to'=>$to,':amt'=>$amount,':note'=>$note,':ts'=>time()*1000]);
        $db->commit();

        $logger->info('transfer.success', ['transfer_id'=>$id,'user_id'=>$user['id'],'from'=>$from,'to'=>$to,'amount'=>$amount]);

        send_json(['ok'=>true,'transfer'=>['id'=>$id,'fromId'=>$from,'toId'=>$to,'amount'=>$amount,'note'=>$note,'ts'=>time()*1000]]);
    } catch (Exception $e) {
        $db->rollBack();
        $logger->error('transfer.failed', ['user_id'=>$user['id'],'error'=>$e->getMessage()]);
        send_json(['error'=>'Transfer failed','detail'=>$e->getMessage()], 500);
    }
}
send_json(['error'=>'Method not allowed'], 405);