<?php
require_once 'db.php';
require_once 'header.php';

// 1. URL'den gelen ID'yi al
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 2. Ürünü veritabanından çek (Kategori adıyla birlikte)
$stmt = $pdo->prepare("
    SELECT p.*, c.Name as KategoriAdi 
    FROM Products p 
    LEFT JOIN Categories c ON p.CategoryId = c.Id 
    WHERE p.Id = ? AND p.IsActive = 1
");
$stmt->execute([$id]);
$urun = $stmt->fetch(PDO::FETCH_ASSOC);

// Ürün bulunamadıysa ana sayfaya gönder
if (!$urun) {
    echo "<div class='container'><p style='padding:50px; text-align:center;'>Ürün bulunamadı veya satışta değil.</p></div>";
    require_once 'footer.php';
    exit;
}

// Hataları önlemek için veritabanı sütun isimlerini değişkenlere atayalım
// Senin tablona göre: Description, ImageUrl, Price vb.
$urunAdi   = $urun['Name'];
$aciklama  = $urun['Description'] ?? 'Bu ürün için bir açıklama girilmemiş.';
$fiyat     = $urun['Price'];
$resim     = $urun['ImageUrl'] ?? 'uploads/default.png';
$kategori  = $urun['KategoriAdi'];
?>

<div class="container" style="margin-top: 50px; margin-bottom: 50px;">
    <div style="display: flex; gap: 40px; flex-wrap: wrap; background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 5px 25px rgba(0,0,0,0.05);">
        
        <div style="flex: 1; min-width: 300px;">
            <img src="<?= htmlspecialchars($resim) ?>" alt="<?= htmlspecialchars($urunAdi) ?>" style="width: 100%; border-radius: 10px; object-fit: cover;">
        </div>

        <div style="flex: 1; min-width: 300px;">
            <span style="color: #ff6600; font-weight: 700; text-transform: uppercase; font-size: 14px;"><?= htmlspecialchars($kategori) ?></span>
            <h1 style="font-size: 32px; color: #1e2a3a; margin: 10px 0;"><?= htmlspecialchars($urunAdi) ?></h1>
            
            <div style="font-size: 28px; color: #ff6600; font-weight: 800; margin-bottom: 20px;">
                <?= number_format($fiyat, 2, ',', '.') ?> TL
            </div>

            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; border-left: 5px solid #ff6600; margin-bottom: 25px;">
                <h4 style="margin-top: 0; margin-bottom: 10px; color: #1e2a3a;">Ürün Açıklaması</h4>
                <p style="color: #5a7a99; line-height: 1.6; margin: 0;">
                    <?= nl2br(htmlspecialchars($aciklama)) ?>
                </p>
            </div>

            <form action="sepet_islem.php" method="POST">
                <input type="hidden" name="urun_id" value="<?= $urun['Id'] ?>">
                <div style="display: flex; gap: 15px; align-items: center;">
                    <input type="number" name="adet" value="1" min="1" style="width: 70px; padding: 12px; border: 1px solid #ddd; border-radius: 8px; text-align: center;">
                    <button type="submit" class="btn-primary" style="flex: 1; padding: 15px; border: none; border-radius: 8px; background: #ff6600; color: #fff; font-weight: 700; cursor: pointer; transition: 0.3s;">
                        <i class="fa-solid fa-cart-plus"></i> SEPETE EKLE
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>