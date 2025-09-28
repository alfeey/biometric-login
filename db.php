<?php
$dsn = 'mysql:host=localhost;dbname=digitalpro;charset=utf8mb4';
$user = 'root';
$pass = '';
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
try {
    $db = new PDO($dsn, $user, $pass, $options);
} catch (Exception $e) {
    die('DB connection failed: '.$e->getMessage());
}
