<?php
$host = 'localhost';
$db   = 'dental_clinic';
$user = 'root';   // الافتراضي في XAMPP
$pass = '';       // الافتراضي في XAMPP فاضي

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Database connection failed.');
}

// دالة تحمي من هجمات XSS: بنستخدمها كل ما نطبع أي بيانات جاية من مستخدم
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}