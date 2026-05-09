<?php
ob_start();
session_start();
require_once 'db.php';

// 1. GİRİŞ VE SEPET KONTROLÜ
if (empty($_SESSION['sepet']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$kargoUcreti = 29.90;

// 2. VERİLERİ ÇEK VE HESAPLA (Sipariş Özeti İçin)
$ids = array_keys($_SESSION['sepet']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT Id, Name, Price FROM Products WHERE Id IN ($placeholders)");
$stmt->execute($ids);
$urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sepetToplam = 0;
foreach($urunler as $u) { 
    $sepetToplam += $u['Price'] * $_SESSION['sepet'][$u['Id']]; 
}
$genelToplam = $sepetToplam + $kargoUcreti;

// 3. ADRESLERİ ÇEK
$stmtAddr = $pdo->prepare("SELECT * FROM Addresses WHERE UserId = ? AND IsDefault = 1");
$stmtAddr->execute([$user_id]);
$varsayilanAdres = $stmtAddr->fetch(PDO::FETCH_ASSOC);

$stmtAlt = $pdo->prepare("SELECT * FROM Addresses WHERE UserId = ? AND IsDefault = 0");
$stmtAlt->execute([$user_id]);
$digerAdresler = $stmtAlt->fetchAll(PDO::FETCH_ASSOC);

// 4. SİPARİŞİ KAYDET VE STOK DÜŞ (POST GELDİYSE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tamamla'])) {
    $adres_id = isset($_POST['adres_id']) ? (int)$_POST['adres_id'] : 0;
    $odeme_yontemi = $_POST['odeme_yontemi'] ?? 'cash';

    if($adres_id > 0) {
        try {
            $pdo->beginTransaction();
            
            // Orders Kaydı
            $stmtOrder = $pdo->prepare("INSERT INTO Orders (UserId, TotalPrice, Channel, Status, ShippingAddressId) VALUES (?, ?, 'online', 'pending', ?)");
            $stmtOrder->execute([$user_id, $genelToplam, $adres_id]);
            $order_id = $pdo->lastInsertId();

            // Details Kaydı ve Stok Güncelleme Sorguları
            $stmtDetail = $pdo->prepare("INSERT INTO OrderDetails (OrderId, ProductId, Quantity, UnitPrice, SubTotal) VALUES (?, ?, ?, ?, ?)");
            $stmtStock = $pdo->prepare("UPDATE Stocks SET Quantity = Quantity - ? WHERE ProductId = ?");

            foreach($urunler as $u) {
                $adet = $_SESSION['sepet'][$u['Id']];
                
                // Sipariş detayını ekle
                $stmtDetail->execute([$order_id, $u['Id'], $adet, $u['Price'], ($u['Price'] * $adet)]);
                
                // Stok miktarını düş
                $stmtStock->execute([$adet, $u['Id']]);
            }

            $pdo->commit();
            unset($_SESSION['sepet']); // Sepeti Temizle
            header("Location: siparis_basarili.php?no=" . $order_id);
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $mesaj = "Hata: " . $e->getMessage();
        }
    } else {
        $mesaj = "Lütfen bir teslimat adresi seçin.";
    }
}

require_once 'header.php';
?>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<div class="container" style="padding: 50px 0; min-height: 70vh;">
    <h2 style="color: #1e2a3a; margin-bottom: 30px;"><i class="fa-solid fa-credit-card" style="color: #ff6600;"></i> Ödeme ve Teslimat</h2>

    <?php if(isset($mesaj)): ?>
        <div style="background:#f8d7da; color:#721c24; padding:15px; border-radius:8px; margin-bottom:20px;"><?= $mesaj ?></div>
    <?php endif; ?>

    <form method="POST">
        <div style="display: flex; gap: 30px;">
            <div style="flex: 2;">
                <div style="background:white; padding:25px; border-radius:10px; box-shadow:0 5px 15px rgba(0,0,0,0.05); margin-bottom:25px;">
                    <h4><i class="fa-solid fa-location-dot" style="color:#ff6600;"></i> 1. Teslimat Adresi</h4>
                    <div style="border:1px solid #eee; border-radius:8px; margin-top:15px; overflow:hidden;">
                        <?php if($varsayilanAdres): ?>
                            <label style="display:flex; padding:15px; background:#fff8f5; border-bottom:1px solid #eee; cursor:pointer; gap:15px;">
                                <input type="radio" name="adres_id" value="<?= $varsayilanAdres['Id'] ?>" checked required>
                                <div><strong><?= htmlspecialchars($varsayilanAdres['Name']) ?></strong> (Varsayılan)<br><small><?= htmlspecialchars($varsayilanAdres['Street']) ?> / <?= htmlspecialchars($varsayilanAdres['City']) ?></small></div>
                            </label>
                        <?php endif; ?>
                        <?php foreach($digerAdresler as $adr): ?>
                            <label style="display:flex; padding:15px; border-bottom:1px solid #eee; cursor:pointer; gap:15px;">
                                <input type="radio" name="adres_id" value="<?= $adr['Id'] ?>">
                                <div><strong><?= htmlspecialchars($adr['Name']) ?></strong><br><small><?= htmlspecialchars($adr['Street']) ?> / <?= htmlspecialchars($adr['City']) ?></small></div>
                            </label>
                        <?php endforeach; ?>
                        <?php if(!$varsayilanAdres && empty($digerAdresler)): ?>
                            <p style="padding:20px;">Adres bulunamadı. <a href="adres.php">Ekle</a></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="background:white; padding:25px; border-radius:10px; box-shadow:0 5px 15px rgba(0,0,0,0.05);">
                    <h4><i class="fa-solid fa-truck" style="color:#ff6600;"></i> 2. Ödeme Yöntemi</h4>
                    <div style="display:flex; gap:20px; margin-top:15px;">
                        <label style="flex:1; border:2px solid #ff6600; padding:15px; border-radius:8px; text-align:center; background:#fff8f5; cursor:pointer;">
                            <input type="radio" name="odeme_yontemi" value="cash" checked> <br><strong>Kapıda Nakit</strong>
                        </label>
                        <label style="flex:1; border:2px solid #eee; padding:15px; border-radius:8px; text-align:center; cursor:pointer;">
                            <input type="radio" name="odeme_yontemi" value="card"> <br><strong>Kredi Kartı</strong>
                        </label>
                    </div>
                </div>
            </div>
            <div style="flex: 1;">
                <div style="background:white; padding:25px; border-radius:10px; box-shadow:0 5px 15px rgba(0,0,0,0.1); position:sticky; top:20px;">
                    <h4>Sipariş Özeti</h4>
                    <div style="display:flex; justify-content:space-between; margin-top:20px;"><span>Ara Toplam:</span><span><?= number_format($sepetToplam, 2) ?> TL</span></div>
                    <div style="display:flex; justify-content:space-between; margin-top:10px;"><span>Kargo:</span><span><?= number_format($kargoUcreti, 2) ?> TL</span></div>
                    <hr>
                    <div style="display:flex; justify-content:space-between; font-size:20px; font-weight:bold; color:#ff6600;"><span>Toplam:</span><span><?= number_format($genelTotal = $sepetToplam + $kargoUcreti, 2) ?> TL</span></div>
                    <button type="submit" name="tamamla" style="width:100%; background:#28a745; color:white; border:none; padding:15px; border-radius:8px; font-weight:bold; margin-top:20px; cursor:pointer;">Siparişi Tamamla</button>
                </div>
            </div>
        </div>
    </form>
</div>
<?php include 'footer.php'; ob_end_flush(); ?>