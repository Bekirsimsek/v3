<?php
session_start();
require_once 'db.php';
require_once 'header.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];

// Kullanıcının siparişlerini çekiyoruz
$stmt = $pdo->prepare("SELECT * FROM Orders WHERE UserId = ? ORDER BY OrderAt DESC");
$stmt->execute([$user_id]);
$siparis_listesi = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<div class="container" style="padding:50px 0; min-height:70vh;">
    <h2 style="margin-bottom:30px; color:#1e2a3a;"><i class="fa-solid fa-boxes-stacked" style="color:#ff6600;"></i> Sipariş Geçmişim</h2>

    <?php if(empty($siparis_listesi)): ?>
        <div style="background:#f8f9fa; padding:40px; text-align:center; border-radius:10px;">
            <p style="color:#8899aa;">Henüz bir siparişiniz bulunmuyor.</p>
            <a href="index.php" style="color:#ff6600; font-weight:bold; text-decoration:none;">Alışverişe Başla</a>
        </div>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; background:white; border-radius:10px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.05);">
                <thead>
                    <tr style="background:#1e2a3a; color:white; text-align:left;">
                        <th style="padding:15px;">Sipariş No</th>
                        <th>Tarih</th>
                        <th>Toplam Tutar</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($siparis_listesi as $sip): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:15px;"><b>#<?= $sip['Id'] ?></b></td>
                        <td style="color:#5a7a99;"><?= date('d.m.Y H:i', strtotime($sip['OrderAt'])) ?></td>
                        <td style="font-weight:bold;"><?= number_format($sip['TotalPrice'], 2) ?> TL</td>
                        <td>
                            <?php 
                                $renk = $sip['Status'] == 'pending' ? '#ff9800' : '#4caf50';
                                $metin = $sip['Status'] == 'pending' ? 'Hazırlanıyor' : $sip['Status'];
                            ?>
                            <span style="background:<?= $renk ?>; color:white; padding:4px 10px; border-radius:5px; font-size:12px; font-weight:bold;">
                                <?= $metin ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    
    <div style="margin-top:30px;">
        <a href="hesabim.php" style="color:#5a7a99; text-decoration:none;"><i class="fa-solid fa-chevron-left"></i> Hesabıma Dön</a>
    </div>
</div>

<?php include 'footer.php'; ?>