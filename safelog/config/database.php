<?php

$host     = "YOUR_DB_HOST";     
$dbname   = "YOUR_DB_NAME";    
$username = "YOUR USERNAME";                
$password = "YOUR_DB_PASSWORD";                


try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $e) {
    die("Database connection failed. Please check config/database.php");
}
