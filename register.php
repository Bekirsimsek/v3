<?php
session_start();
require_once 'db.php';
require_once 'header.php';

// 1. SEPETİ BOŞALTMA MANTIĞI
if (isset($_GET['islem']) && $_GET['islem'] === 'sepeti_bosalt') {
    unset($_SESSION['sepet']);
    header("Location: sepet.php");
    exit();
}

// Ürün silme mantığı eklendi (Tekil ürün silme)
if (isset($_GET['islem']) && $_GET['islem'] === 'sil' && isset($_GET['id'])) {
    $sil_id = (int)$_GET['id'];
    unset($_SESSION['sepet'][$sil_id]);
    header("Location: sepet.php");
    exit();
}

$genelToplam = 0;
$sepetUrunleri = [];

// 2. SEPETTEKİ ÜRÜNLERİ VERİTABANINDAN ÇEK
if (!empty($_SESSION['sepet'])) {
    // Sepetteki ürünlerin ID'lerini alıyoruz (Örn: 5, 12, 45)
    $urun_idleri = array_keys($_SESSION['sepet']);
    
    // SQL için (?, ?, ?) şeklinde yer tutucu hazırlıyoruz
    $yer_tutucular = implode(',', array_fill(0, count($urun_idleri), '?'));
    
    // Sadece sepetteki ürünleri veritabanından tek seferde çekiyoruz
    $stmt = $pdo->prepare("SELECT Id, Name, Price, ImageUrl FROM Products WHERE Id IN ($yer_tutucular)");
    $stmt->execute($urun_idleri);
    $sepetUrunleri = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="container" style="margin-top: 50px; margin-bottom: 50px; min-height: 50vh;">
    <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
        <h2 style="color: #1e2a3a; margin-top: 0;"><i class="fa-solid fa-cart-shopping" style="color: #ff6600;"></i> Alışveriş Sepetiniz</h2>
        <hr style="margin: 20px 0; border: 0; border-top: 2px solid #eee;">

        <?php if (!empty($sepetUrunleri)): ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
                    <thead>
                        <tr style="text-align: left; background: #f8f9fa; border-bottom: 2px solid #ddd;">
                            <th style="padding: 15px;">Ürün Görseli</th>
                            <th style="padding: 15px;">Ürün Adı</th>
                            <th style="padding: 15px;">Birim Fiyat</th>
                            <th style="padding: 15px; text-align: center;">Adet</th>
                            <th style="padding: 15px; text-align: right;">Toplam</th>
                            <th style="padding: 15px; text-align: center;">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        foreach ($sepetUrunleri as $urun): 
                            $adet = $_SESSION['sepet'][$urun['Id']];
                            $araToplam = $urun['Price'] * $adet;
                            $genelToplam += $araToplam;
                        ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 15px; width: 80px;">
                                    <img src="<?= htmlspecialchars($urun['ImageUrl'] ?? 'uploads/default.png') ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 5px; border: 1px solid #ddd;">
                                </td>
                                <td style="padding: 15px; font-weight: 500; color: #1e2a3a;">
                                    <?= htmlspecialchars($urun['Name']) ?>
                                </td>
                                <td style="padding: 15px; color: #5a7a99;">
                                    <?= number_format($urun['Price'], 2, ',', '.') ?> TL
                                </td>
                                <td style="padding: 15px; text-align: center; font-weight: bold;">
                                    <?= $adet ?>
                                </td>
                                <td style="padding: 15px; text-align: right; color: #ff6600; font-weight: bold; font-size: 16px;">
                                    <?= number_format($araToplam, 2, ',', '.') ?> TL
                                </td>
                                <td style="padding: 15px; text-align: center;">
                                    <a href="?islem=sil&id=<?= $urun['Id'] ?>" style="color: #dc3545; text-decoration: none; padding: 5px 10px; border: 1px solid #dc3545; border-radius: 4px;" title="Ürünü Sepetten Çıkar">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; background: #fff8f5; padding: 25px; border-radius: 8px; border-left: 5px solid #ff6600;">
                <div>
                    <a href="sepet.php?islem=sepeti_bosalt" style="text-decoration: none; color: #dc3545; font-weight: 500; margin-right: 20px;">
                        <i class="fa-solid fa-trash-can"></i> Sepeti Komple Boşalt
                    </a>
                    <a href="index.php" style="text-decoration: none; color: #5a7a99; font-weight: 500;">
                        <i class="fa-solid fa-arrow-left"></i> Alışverişe Devam Et
                    </a>
                </div>
                <div style="text-align: right;">
                    <span style="font-size: 16px; color: #5a7a99;">Ödenecek Tutar:</span><br>
                    <span style="color: #1e2a3a; font-size: 32px; font-weight: 800;"><?= number_format($genelToplam, 2, ',', '.') ?> TL</span>
                    
                    <div style="margin-top: 15px;">
                        <a href="odeme.php" style="background: #28a745; color: white; padding: 15px 40px; border-radius: 5px; text-decoration: none; font-weight: bold; font-size: 18px; display: inline-block;">
                            Siparişi Tamamla <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div style="text-align: center; padding: 60px 20px;">
                <i class="fa-solid fa-basket-shopping" style="font-size: 60px; color: #ddd; margin-bottom: 20px;"></i>
                <h3 style="color: #1e2a3a;">Sepetiniz şu an boş.</h3>
                <p style="color: #8899aa; margin-bottom: 30px;">NalburDükkan'ın binlerce ürünü arasından ihtiyacınız olanları hemen bulabilirsiniz.</p>
                <a href="index.php" style="background: #ff6600; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; font-weight: 600;">
                    Alışverişe Başla
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer.php'; ?>