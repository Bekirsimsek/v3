<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['urun_id']) ? (int)$_POST['urun_id'] : 0;
    $adet = isset($_POST['adet']) ? (int)$_POST['adet'] : 1;

    if ($id > 0) {
        if (!isset($_SESSION['sepet'])) { $_SESSION['sepet'] = []; }
        
        // Ürün varsa ekle, yoksa yeni yarat
        if (isset($_SESSION['sepet'][$id])) {
            $_SESSION['sepet'][$id] += $adet;
        } else {
            $_SESSION['sepet'][$id] = $adet;
        }
    }
}
header("Location: sepet.php");
exit();