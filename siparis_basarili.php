<?php
ob_start();
session_start();
require_once 'db.php';

// Sipariş numarasını güvenli bir şekilde alalım
$siparis_no = isset($_GET['no']) ? htmlspecialchars($_GET['no']) : '0';

// Eğer giriş yapılmamışsa ana sayfaya at
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once 'header.php';
?>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<div class="container" style="padding: 100px 0; min-height: 70vh; display: flex; justify-content: center; align-items: center;">
    <div style="background: white; padding: 50px; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); text-align: center; max-width: 500px; width: 100%;">
        
        <div style="width: 100px; height: 100px; background: #e8f5e9; color: #2e7d32; border-radius: 50%; display: flex; justify-content: center; align-items: center; margin: 0 auto 25px;">
            <i class="fa-solid fa-check" style="font-size: 50px;"></i>
        </div>

        <h2 style="color: #1e2a3a; margin-bottom: 10px; font-weight: 700;">Siparişiniz Alındı!</h2>
        <p style="color: #5a7a99; font-size: 16px; margin-bottom: 5px;">Harika bir seçim yaptınız.</p>
        <p style="color: #1e2a3a; font-size: 18px;">Sipariş Numaranız: <strong style="color: #ff6600;">#<?php echo $siparis_no; ?></strong></p>
        
        <div style="height: 1px; background: #eee; margin: 30px 0;"></div>
        
        <p style="color: #8899aa; font-size: 14px; margin-bottom: 30px;">
            Siparişinizin durumunu "Hesabım" sayfasındaki "Siparişlerim" bölümünden anlık olarak takip edebilirsiniz.
        </p>

        <div style="display: flex; flex-direction: column; gap: 15px;">
            <a href="siparisler.php" style="background: #ff6600; color: white; padding: 15px; border-radius: 10px; text-decoration: none; font-weight: bold; transition: 0.3s;">
                <i class="fa-solid fa-box-open"></i> Siparişlerime Git
            </a>
            <a href="index.php" style="background: #f8f9fa; color: #5a7a99; padding: 12px; border-radius: 10px; text-decoration: none; font-weight: 600; font-size: 14px;">
                Alışverişe Devam Et
            </a>
        </div>
    </div>
</div>

<?php 
require_once 'footer.php'; 
ob_end_flush();
?>