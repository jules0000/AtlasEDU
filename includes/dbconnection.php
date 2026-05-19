<?php

declare(strict_types=1);

$DB_HOST = (string) env('DB_HOST', 'localhost');
$DB_USER = (string) env('DB_USER', 'root');
$DB_PASS = (string) env('DB_PASS', '');
$DB_NAME = (string) env('DB_NAME', 'AtlasEDU');

define('DB_HOST', $DB_HOST);
define('DB_USER', $DB_USER);
define('DB_PASS', $DB_PASS);
define('DB_NAME', $DB_NAME);

try {
    $dbh = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        ]
    );
} catch (PDOException $e) {
    if (env('APP_DEBUG', 'true') === 'true') {
        exit('Database connection error: ' . $e->getMessage());
    }
    exit('Database connection error. Check configuration.');
}
