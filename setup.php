<?php
require 'db.php';

$username = 'admin';
$password = 'ChangeMe@123';   // غيّرها قبل ما تشغل الملف!

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
$stmt->execute([$username, $hash]);

echo "Admin created. DELETE this file now.";