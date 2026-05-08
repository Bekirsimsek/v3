<?php
session_start();
require_once 'db.php';

// 1. Sepet boşsa ana sayfaya veya sepete geri gönder
if (empty($_SESSION['sepet'])) {
    header("Location: index.php");
    exit();
}

$mesaj = '';
$mesajTur = '';
$siparis_basarili = false;

// 2. Sepetteki ürünlerin verilerini ve genel toplamı hesapla
$urun_idleri = array_keys($_SESSION['sepet']);
$yer_tutucular = implode(',', array_fill(0, count($urun_idleri), '?'));
$stmt = $pdo->prepare("INSERT INTO Orders (UserId, TotalPrice, Channel, Status) VALUES (?, ?, 'online', 'pending')");
$stmt->execute([$kullanici_id, $genelToplam]);
$sepetUrunleri = $stmt->fetchAll(PDO::FETCH_ASSOC);

$genelToplam = 0;
foreach ($sepetUrunleri as $urun) {
    $genelToplam += $urun['Price'] * $_SESSION['sepet'][$urun['Id']];
}

// 3. Form Gönderildiğinde (Siparişi Tamamlama İşlemi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'siparis_ver') {
    
    // Müşteri girişi yapılmışsa ID'sini al, yoksa misafir kullanıcı (Örn: 1) olarak ata
    $kullanici_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1; 

    try {
        // İşlemi garantiye almak için Transaction başlatıyoruz
        $pdo->beginTransaction();

        // A. Ana Siparişi Oluştur (Orders tablosu)
        // Not: Şimdilik Adres ID'sini boş (NULL) geçiyoruz.
        $stmtOrder = $pdo->prepare("INSERT INTO Orders (UserId, TotalPrice, Status) VALUES (?, ?, 'pending')");
        $stmtOrder->execute([$kullanici_id, $genelToplam]);
        $yeni_siparis_id = $pdo->lastInsertId();

        // B. Sipariş Kalemlerini Ekle (OrderDetails tablosu)
        $stmtDetail = $pdo->prepare("INSERT INTO OrderDetails (OrderId, ProductId, Quantity, UnitPrice, SubTotal) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($sepetUrunleri as $urun) {
            $adet = $_SESSION['sepet'][$urun['Id']];
            $alt_toplam = $urun['Price'] * $adet;
            
            $stmtDetail->execute([
                $yeni_siparis_id, 
                $urun['Id'], 
                $adet, 
                $urun['Price'], 
                $alt_toplam
            ]);
        }

        // C. Veritabanı kayıtlarını onayla ve sepeti boşalt
        $pdo->commit();
        unset($_SESSION['sepet']);
        
        $siparis_basarili = true;
        $siparis_no = "#ORD-" . str_pad($yeni_siparis_id, 5, '0', STR_PAD_LEFT);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $mesaj = "Siparişiniz oluşturulurken bir hata meydana geldi: " . $e->getMessage();
        $mesajTur = "alert-danger";
    }
}

require_once 'header.php';
?>

<div class="container" style="margin-top: 50px; margin-bottom: 50px; min-height: 50vh;">
    
    <?php if ($siparis_basarili): ?>
        <div style="background: white; padding: 50px; border-radius: 10px; text-align: center; box-shadow: 0 5px 25px rgba(0,0,0,0.05);">
            <i class="fa-solid fa-circle-check" style="font-size: 80px; color: #28a745; margin-bottom: 20px;"></i>
            <h1 style="color: #1e2a3a; margin-bottom: 10px;">Siparişiniz Alındı!</h1>
            <p style="font-size: 18px; color: #5a7a99; margin-bottom: 30px;">
                Teşekkür ederiz. Siparişiniz başarıyla sistemimize ulaştı ve hazırlanma sürecine girdi.
            </p>
            <div style="display: inline-block; background: #f8f9fa; padding: 15px 30px; border-radius: 8px; border: 1px dashed #ccc; font-size: 20px; font-weight: bold; color: #ff6600; margin-bottom: 30px;">
                Sipariş Numaranız: <?= $siparis_no ?>
            </div>
            <br>
            <a href="index.php" style="background: #ff6600; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; font-weight: bold;">
                <i class="fa-solid fa-house"></i> Ana Sayfaya Dön
            </a>
        </div>

    <?php else: ?>
        <div style="display: flex; gap: 30px; flex-wrap: wrap;">
            
            <div style="flex: 2; min-width: 300px; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
                <h2 style="color: #1e2a3a; margin-top: 0; border-bottom: 2px solid #eee; padding-bottom: 10px;">
                    <i class="fa-solid fa-truck-fast" style="color: #ff6600;"></i> Teslimat Bilgileri
                </h2>
                
                <?php if ($mesaj): ?>
                    <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <?= $mesaj ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="odemeFormu">
                    <input type="hidden" name="islem" value="siparis_ver">
                    
                    <p style="color: #8899aa; font-size: 14px; margin-bottom: 20px;">
                        <i class="fa-solid fa-circle-info"></i> Bu bir okul projesi olduğu için adres ve kredi kartı aşamaları simüle edilmektedir. Siparişi onayladığınızda doğrudan sisteme düşecektir.
                    </p>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; font-weight: bold; margin-bottom: 5px; color: #1e2a3a;">Teslimat Adresi Notu (Opsiyonel)</label>
                        <textarea name="adres_notu" rows="4" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;" placeholder="Örn: Kapıyı çalmayın, zile basmayın..."></textarea>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label style="display: block; font-weight: bold; margin-bottom: 5px; color: #1e2a3a;">Ödeme Yöntemi</label>
                        <select style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; background: #f8f9fa;">
                            <option>Kapıda Nakit Ödeme</option>
                            <option>Kapıda Kredi Kartı ile Ödeme</option>
                            <option>Havale / EFT (Test)</option>
                        </select>
                    </div>
                </form>
            </div>

            <div style="flex: 1; min-width: 300px; background: #f8f9fa; padding: 30px; border-radius: 10px; border: 1px solid #ddd; align-self: flex-start;">
                <h3 style="margin-top: 0; color: #1e2a3a; border-bottom: 2px solid #ccc; padding-bottom: 10px;">Sipariş Özeti</h3>
                
                <div style="margin-bottom: 20px; max-height: 250px; overflow-y: auto;">
                    <?php foreach ($sepetUrunleri as $urun): ?>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; color: #5a7a99;">
                            <span><?= $_SESSION['sepet'][$urun['Id']] ?>x <?= htmlspecialchars($urun['Name']) ?></span>
                            <span style="font-weight: bold; color: #1e2a3a; white-space: nowrap;">
                                <?= number_format($urun['Price'] * $_SESSION['sepet'][$urun['Id']], 2, ',', '.') ?> TL
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <hr style="border: 0; border-top: 1px solid #ccc; margin: 20px 0;">
                
                <div style="display: flex; justify-content: space-between; font-size: 18px;">
                    <span style="font-weight: bold; color: #1e2a3a;">Ödenecek Tutar:</span>
                    <span style="font-weight: 800; color: #ff6600; font-size: 24px;"><?= number_format($genelToplam, 2, ',', '.') ?> TL</span>
                </div>

                <button type="submit" form="odemeFormu" style="width: 100%; background: #28a745; color: white; padding: 15px; border: none; border-radius: 5px; font-size: 18px; font-weight: bold; cursor: pointer; margin-top: 25px; transition: 0.3s;">
                    <i class="fa-solid fa-check"></i> Siparişi Onayla
                </button>
            </div>

        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>