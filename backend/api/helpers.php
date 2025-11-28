<?php
<?php
// Replace or merge with following improved helpers:

$config = include __DIR__ . '/config.php';
$logger = $config['logger'];

function send_json($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS, DELETE, PUT');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

function gen_id() {
    return bin2hex(random_bytes(8)) . dechex(time());
}

function bearer_token() {
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) $h = trim($_SERVER['HTTP_AUTHORIZATION']);
    else if (function_exists('apache_request_headers')) {
        $req = apache_request_headers();
        $h = $req['Authorization'] ?? $req['authorization'] ?? null;
    } else $h = null;
    if (!$h) return null;
    if (stripos($h, 'Bearer ') === 0) return substr($h, 7);
    return null;
}

function auth_user($db) {
    global $config, $logger;
    $token = bearer_token();
    if (!$token) return null;
    $stmt = $db->prepare('SELECT u.*, s.created_at FROM sessions s JOIN users u ON s.user_id = u.id WHERE s.token = :t');
    $stmt->execute([':t'=>$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    $now = time();
    $ttl = $config['token_ttl'] ?? 604800;
    if ((int)$row['created_at'] + $ttl < $now) {
        // expired: tidy up
        $del = $db->prepare('DELETE FROM sessions WHERE token = :t');
        $del->execute([':t'=>$token]);
        $logger->info('Expired session removed', ['token' => $token, 'user' => $row['id']]);
        return null;
    }
    unset($row['password']);
    unset($row['created_at']);
    return $row;
}

function require_admin($user) {
    if (!$user || empty($user['is_admin'])) send_json(['error'=>'Admin only'], 403);
}

// Simple file-backed rate limiter per IP & key
function rate_limit($key, $max = 10, $window = 60) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
    $dir = __DIR__ . '/../data/ratelimit';
    @mkdir($dir, 0755, true);
    $file = $dir . '/' . preg_replace('/[^a-z0-9_.-]/i','_', $key . '_' . $ip);
    $now = time();
    $data = ['count'=>0,'start'=>$now];
    if (file_exists($file)) {
        $raw = @file_get_contents($file);
        $d = json_decode($raw, true);
        if (is_array($d)) $data = $d;
    }
    if ($now - $data['start'] > $window) {
        $data = ['count'=>0,'start'=>$now];
    }
    $data['count']++;
    file_put_contents($file, json_encode($data), LOCK_EX);
    if ($data['count'] > $max) send_json(['error'=>'Too many requests'], 429);
}

// Lightweight validation helper (extend or use Respect/Validation)
function v_required($v){ return isset($v) && $v !== ''; }
function v_email($v){ return filter_var($v, FILTER_VALIDATE_EMAIL) !== false; }
function v_minlen($v,$n){ return is_string($v) && mb_strlen($v) >= $n; }