<?php
$config = include __DIR__ . '/config.php';
$dbFile = $config['db_file'];
@mkdir(dirname($dbFile), 0755, true);
$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON;');
return $db;