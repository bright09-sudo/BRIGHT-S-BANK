<?php
<?php
// Run once via browser or CLI to create the SQLite DB and tables.
$dbFile = __DIR__ . '/../data/db.sqlite';
@mkdir(dirname($dbFile), 0755, true);
if (file_exists($dbFile)) {
    echo json_encode(['ok' => true, 'msg' => 'DB already exists', 'path' => $dbFile]);
    exit;
}
$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$db->exec('PRAGMA foreign_keys = ON;');

$db->exec("
CREATE TABLE users (
  id TEXT PRIMARY KEY,
  name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  password TEXT NOT NULL,
  is_admin INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE sessions (
  token TEXT PRIMARY KEY,
  user_id TEXT NOT NULL,
  created_at INTEGER NOT NULL,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE accounts (
  id TEXT PRIMARY KEY,
  user_id TEXT NOT NULL,
  name TEXT NOT NULL,
  type TEXT NOT NULL,
  balance REAL NOT NULL DEFAULT 0,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE transfers (
  id TEXT PRIMARY KEY,
  user_id TEXT NOT NULL,
  from_id TEXT NOT NULL,
  to_id TEXT NOT NULL,
  amount REAL NOT NULL,
  note TEXT,
  ts INTEGER NOT NULL,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(from_id) REFERENCES accounts(id) ON DELETE CASCADE,
  FOREIGN KEY(to_id) REFERENCES accounts(id) ON DELETE CASCADE
);
");

echo json_encode(['ok' => true, 'msg' => 'DB created', 'path' => $dbFile]);