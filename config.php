<?php
$host = 'localhost';
$dbname = 'lab_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("<h3 style='color:red; font-family:Arial; text-align:center; margin-top:50px;'>
        Database Connection Failed: " . $e->getMessage() . "
    </h3>");
}
?>
