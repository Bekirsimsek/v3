<?php
session_start();
require_once 'db.php';

// Hata ayıklama için (Ürün eklenmiyorsa hatayı görmek için açıyoruz)
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'ekle') {
    
    $id = (int)$_POST['urun_id'];
    $adet = (int)$_POST['adet'];

    if ($id > 0 && $adet > 0) {
        // Sepet dizisi yoksa oluştur
        if (!isset($_SESSION['sepet'])) {
            $_SESSION['sepet'] = [];
        }

        // Ürün zaten varsa adedi topla, yoksa yeni ata
        if (isset($_SESSION['sepet'][$id])) {
            $_SESSION['sepet'][$id] += $adet;
        } else {
            $_SESSION['sepet'][$id] = $adet;
        }
        
        // Başarılıysa sepete git
        header("Location: sepet.php");
        exit();
    } else {
        die("Hata: Ürün ID veya Adet geçersiz. Gelen ID: $id, Gelen Adet: $adet");
    }
} else {
    // Eğer buraya doğrudan girilirse ana sayfaya at
    header("Location: index.php");
    exit();
}