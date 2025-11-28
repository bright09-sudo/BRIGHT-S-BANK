<?php
require __DIR__ . '/../vendor/autoload.php';

// Shared config
return [
    'db_file'    => $_ENV['DB_FILE'] ?? __DIR__ . '/../data/db.sqlite',
    'app_env'    => $_ENV['APP_ENV'] ?? 'production',
    'app_url'    => $_ENV['APP_URL'] ?? 'http://localhost',
    'secret_key' => $_ENV['SECRET_KEY'] ?? 'change-me',
    'token_ttl'  => (int)($_ENV['TOKEN_TTL'] ?? 604800),
    'logger'     => $logger
];

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

$logPath = __DIR__ . '/../logs';
@mkdir($logPath, 0755, true);
$logger = new Logger('bright-bank');
$logger->pushHandler(new StreamHandler($logPath . '/app.log', Logger::DEBUG));