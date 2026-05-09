<?php
session_start();
require_once 'db.php';

// Kullanıcı giriş yapmamışsa login sayfasına at
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $product_id = (int)$_GET['id'];

    $stmt = $pdo->prepare("SELECT Id FROM favorites WHERE UserId = ? AND ProductId = ?");
    $stmt->execute([$user_id, $product_id]);
    
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM favorites WHERE UserId = ? AND ProductId = ?")->execute([$user_id, $product_id]);
    } else {
        $pdo->prepare("INSERT INTO favorites (UserId, ProductId) VALUES (?, ?)")->execute([$user_id, $product_id]);
    }
}

// GÜVENLİ YÖNLENDİRME (Anasayfa yerine ürünlere atar)
$geldigi_sayfa = $_SERVER['HTTP_REFERER'] ?? 'urunler.php';
header("Location: " . $geldigi_sayfa);
exit();
?>