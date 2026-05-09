<?php
session_start();
require_once 'db.php';

// --- 1. MANTIKSAL İŞLEMLER (HTML ÇIKTISINDAN ÖNCE) ---

// Adet Güncelleme
if (isset($_POST['guncelle'])) {
    if (isset($_POST['adetler'])) {
        foreach ($_POST['adetler'] as $id => $adet) {
            $id = (int)$id; 
            $adet = (int)$adet;
            if ($adet > 0) { 
                $_SESSION['sepet'][$id] = $adet; 
            } else { 
                unset($_SESSION['sepet'][$id]); 
            }
        }
    }
    header("Location: sepet.php");
    exit();
}

// Ürün Silme
if (isset($_GET['sil'])) {
    $sil_id = (int)$_GET['sil'];
    unset($_SESSION['sepet'][$sil_id]);
    header("Location: sepet.php");
    exit();
}

// --- 2. TASARIM BAŞLANGICI ---
require_once 'header.php';

$sepetUrunleri = [];
$araToplam = 0;
$kargoUcreti = 29.90;

// Sepette ürün varsa veritabanından bilgilerini çek
if (!empty($_SESSION['sepet'])) {
    $ids = array_keys($_SESSION['sepet']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT Id, Name, Price, ImageUrl FROM Products WHERE Id IN ($placeholders)");
    $stmt->execute($ids);
    $sepetUrunleri = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<div class="container" style="padding: 50px 0; min-height: 70vh;">
    <h2 style="color: #1e2a3a; margin-bottom: 30px; display: flex; align-items: center; gap: 12px;">
        <i class="fa-solid fa-basket-shopping" style="color: #ff6600;"></i> Alışveriş Sepetim
    </h2>
    
    <?php if ($sepetUrunleri): ?>
    <form method="POST">
        <div style="background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #eee;">
            
            <table style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="background: #f8f9fa; border-bottom: 2px solid #eee;">
                        <th style="padding: 20px; color: #8899aa; font-weight: 600; font-size: 13px; text-transform: uppercase;">Görsel</th>
                        <th style="padding: 20px; color: #8899aa; font-weight: 600; font-size: 13px; text-transform: uppercase;">Ürün Adı</th>
                        <th style="padding: 20px; color: #8899aa; font-weight: 600; font-size: 13px; text-transform: uppercase;">Birim Fiyat</th>
                        <th style="padding: 20px; color: #8899aa; font-weight: 600; font-size: 13px; text-transform: uppercase;">Adet</th>
                        <th style="padding: 20px; color: #8899aa; font-weight: 600; font-size: 13px; text-transform: uppercase;">Toplam</th>
                        <th style="padding: 20px; color: #8899aa; font-weight: 600; font-size: 13px; text-transform: uppercase; text-align: center;">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sepetUrunleri as $urun): 
                        $adet = $_SESSION['sepet'][$urun['Id']];
                        $satirToplam = $urun['Price'] * $adet;
                        $araToplam += $satirToplam;
                        $gorsel = !empty($urun['ImageUrl']) ? $urun['ImageUrl'] : 'uploads/default.png';
                    ?>
                    <tr style="border-bottom: 1px solid #f5f5f5; transition: 0.2s;" onmouseover="this.style.background='#fcfcfc'" onmouseout="this.style.background='white'">
                        <td style="padding: 15px 20px;">
                            <img src="<?= htmlspecialchars($gorsel) ?>" style="width: 70px; height: 70px; object-fit: cover; border-radius: 10px; border: 1px solid #eee;">
                        </td>
                        <td style="padding: 15px 20px;">
                            <span style="font-weight: 600; color: #1e2a3a; font-size: 16px;"><?= htmlspecialchars($urun['Name']) ?></span>
                        </td>
                        <td style="padding: 15px 20px; color: #5a7a99;"><?= number_format($urun['Price'], 2, ',', '.') ?> TL</td>
                        <td style="padding: 15px 20px;">
                            <input type="number" name="adetler[<?= $urun['Id'] ?>]" value="<?= $adet ?>" min="1" 
                                   style="width: 70px; padding: 10px; border: 2px solid #edf2f7; border-radius: 8px; text-align: center; font-weight: bold; color: #1e2a3a;">
                        </td>
                        <td style="padding: 15px 20px; font-weight: 700; color: #ff6600; font-size: 18px;"><?= number_format($satirToplam, 2, ',', '.') ?> TL</td>
                        <td style="padding: 15px 20px; text-align: center;">
                            <a href="?sil=<?= $urun['Id'] ?>" style="color: #e53e3e; font-size: 1.3rem; transition: 0.3s;" title="Ürünü Kaldır">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="padding: 35px; background: #fafafa; border-top: 2px solid #eee; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 30px;">
                
                <div>
                    <button type="submit" name="guncelle" style="background: white; color: #4a5568; border: 2px solid #cbd5e0; padding: 14px 28px; border-radius: 10px; font-weight: 600; cursor: pointer; transition: 0.3s; display: flex; align-items: center; gap: 10px;">
                        <i class="fa-solid fa-arrows-rotate"></i> Adetleri Güncelle
                    </button>
                    <p style="color: #a0aec0; font-size: 12px; margin-top: 12px;">* Değişikliklerin kaydedilmesi için butona basın.</p>
                </div>

                <div style="min-width: 320px; background: white; padding: 25px; border-radius: 12px; border: 1px solid #eee; box-shadow: 0 4px 10px rgba(0,0,0,0.02);">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; color: #718096; font-size: 15px;">
                        <span>Ara Toplam:</span>
                        <span style="font-weight: 600; color: #1e2a3a;"><?= number_format($araToplam, 2, ',', '.') ?> TL</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 20px; color: #718096; font-size: 15px;">
                        <span>Kargo Ücreti:</span>
                        <span style="font-weight: 600; color: #1e2a3a;"><?= number_format($kargoUcreti, 2, ',', '.') ?> TL</span>
                    </div>
                    <hr style="border: 0; border-top: 1px solid #eee; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                        <span style="font-size: 18px; font-weight: 600; color: #1e2a3a;">Genel Toplam:</span>
                        <span style="font-size: 30px; font-weight: 900; color: #ff6600;"><?= number_format($araToplam + $kargoUcreti, 2, ',', '.') ?> TL</span>
                    </div>

                    <a href="odeme.php" style="display: block; text-align: center; background: #28a745; color: white; padding: 18px; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 18px; transition: 0.3s; box-shadow: 0 5px 20px rgba(40, 167, 69, 0.2);">
                        Güvenli Ödeme'ye Geç <i class="fa-solid fa-chevron-right" style="margin-left: 10px;"></i>
                    </a>
                </div>

            </div>
        </div>
    </form>

    <?php else: ?>
        <div style="text-align: center; padding: 80px 20px; background: white; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.05); border: 1px solid #f0f0f0;">
            <div style="background: #fff5f0; width: 130px; height: 130px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 30px;">
                <i class="fa-solid fa-cart-plus" style="font-size: 60px; color: #ff6600; opacity: 0.9;"></i>
            </div>
            <h3 style="color: #1e2a3a; font-size: 26px; margin-bottom: 15px; font-weight: 700;">Sepetiniz Şu An Boş</h3>
            <p style="color: #718096; font-size: 16px; margin-bottom: 35px; max-width: 450px; margin-left: auto; margin-right: auto; line-height: 1.6;">
                Nalbur dükkanımızdaki binlerce kaliteli ürünü kaçırmayın! Hemen göz atmaya ne dersiniz?
            </p>
            <a href="index.php" class="btn btn-primary" style="background: #1e2a3a; border: none; padding: 18px 45px; border-radius: 12px; font-weight: 700; font-size: 16px; transition: 0.3s; color: white; text-decoration: none; display: inline-block;">
                <i class="fa-solid fa-arrow-left" style="margin-right: 12px;"></i> Alışverişe Dön
            </a>
        </div>

        <div style="margin-top: 70px;">
            <h3 style="color: #1e2a3a; margin-bottom: 30px; border-left: 6px solid #ff6600; padding-left: 18px; font-weight: 700;">Sizin İçin Seçtiklerimiz</h3>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 25px;">
                <?php
                // Rastgele 4 ürün çek
                $onerilenler = $pdo->query("SELECT Id, Name, Price, ImageUrl FROM Products WHERE IsActive = 1 ORDER BY RAND() LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
                foreach($onerilenler as $oUrun):
                    $oGorsel = !empty($oUrun['ImageUrl']) ? $oUrun['ImageUrl'] : 'uploads/default.png';
                ?>
                <div style="background: white; border-radius: 15px; padding: 20px; text-align: center; box-shadow: 0 5px 20px rgba(0,0,0,0.02); transition: 0.3s; border: 1px solid #f0f0f0;" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 10px 25px rgba(0,0,0,0.07)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 5px 20px rgba(0,0,0,0.02)'">
                    <img src="<?= htmlspecialchars($oGorsel) ?>" style="width: 100%; height: 180px; object-fit: contain; margin-bottom: 15px; border-radius: 8px;">
                    <h4 style="font-size: 16px; color: #2d3748; margin-bottom: 12px; height: 42px; overflow: hidden; line-height: 1.4;"><?= htmlspecialchars($oUrun['Name']) ?></h4>
                    <p style="color: #ff6600; font-weight: 800; font-size: 20px; margin-bottom: 18px;"><?= number_format($oUrun['Price'], 2, ',', '.') ?> TL</p>
                    
                    <form action="sepet_islem.php" method="POST">
                        <input type="hidden" name="urun_id" value="<?= $oUrun['Id'] ?>">
                        <input type="hidden" name="adet" value="1">
                        <button type="submit" style="width: 100%; background: #f8f9fa; color: #1e2a3a; border: 1px solid #e2e8f0; padding: 12px; border-radius: 10px; font-weight: 700; cursor: pointer; transition: 0.2s;">
                            <i class="fa-solid fa-cart-plus" style="margin-right: 5px;"></i> Sepete Ekle
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>