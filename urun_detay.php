<?php
session_start();
require_once 'db.php';
require_once 'header.php';

// 1. URL'den gelen ID'yi al
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 2. Ürünü veritabanından çek (Kategori adıyla birlikte)
$stmt = $pdo->prepare("
    SELECT p.*, c.Name as KategoriAdi 
    FROM products p 
    LEFT JOIN categories c ON p.CategoryId = c.Id 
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

// 3. Bu ürün kullanıcının favorilerinde var mı kontrolü
$isFav = false;
if (isset($_SESSION['user_id'])) {
    $stmtFav = $pdo->prepare("SELECT Id FROM favorites WHERE UserId = ? AND ProductId = ?");
    $stmtFav->execute([$_SESSION['user_id'], $id]);
    $isFav = $stmtFav->fetch() ? true : false;
}
$heartColor = $isFav ? '#e74c3c' : '#ccc';
$heartIcon = $isFav ? 'fa-solid' : 'fa-regular';

// Veritabanı sütun isimlerini değişkenlere atayalım
$urunAdi   = $urun['Name'];
$aciklama  = $urun['Description'] ?? 'Bu ürün için detaylı bir açıklama girilmemiş.';
$fiyat     = $urun['Price'];
$resim     = $urun['ImageUrl'] ?: 'assets/default.png'; // Eğer resim yoksa varsayılan
$kategori  = $urun['KategoriAdi'];
$sku       = $urun['SKU'] ?? 'Belirtilmemiş';
?>

<div class="container" style="margin-top: 40px; margin-bottom: 50px;">
    
    <div style="font-size: 14px; color: #888; margin-bottom: 20px;">
        <a href="index.php" style="color: #888; text-decoration: none;">Anasayfa</a> > 
        <a href="urunler.php" style="color: #888; text-decoration: none;">Ürünler</a> > 
        <a href="urunler.php?kat=<?= $urun['CategoryId'] ?>" style="color: #888; text-decoration: none;"><?= htmlspecialchars($kategori) ?></a> > 
        <span style="color: #ff6600; font-weight: bold;"><?= htmlspecialchars($urunAdi) ?></span>
    </div>

    <div style="display: flex; gap: 40px; flex-wrap: wrap; background: #fff; padding: 30px; border-radius: 15px; box-shadow: 0 5px 25px rgba(0,0,0,0.05);">
        
        <div style="flex: 1; min-width: 300px; position: relative;">
            <a href="favori_islem.php?id=<?= $urun['Id'] ?>" title="<?= $isFav ? 'Favorilerden Çıkar' : 'Favorilere Ekle' ?>" style="position: absolute; top: 10px; right: 10px; font-size: 30px; color: <?= $heartColor ?>; transition: 0.3s; z-index: 2; background: white; border-radius: 50%; padding: 5px;" onmouseover="this.style.color='#e74c3c'" onmouseout="this.style.color='<?= $heartColor ?>'">
                <i class="<?= $heartIcon ?> fa-heart"></i>
            </a>

            <img src="<?= htmlspecialchars($resim) ?>" alt="<?= htmlspecialchars($urunAdi) ?>" style="width: 100%; border-radius: 10px; object-fit: cover; border: 1px solid #eee;">
        </div>

        <div style="flex: 1; min-width: 300px; display: flex; flex-direction: column; justify-content: center;">
            
            <div style="margin-bottom: 15px;">
                <span style="background: #fff8f5; color: #ff6600; padding: 5px 12px; border-radius: 5px; font-size: 13px; font-weight: bold; border: 1px solid #ffebe0;">
                    Stok Kodu: <?= htmlspecialchars($sku) ?>
                </span>
            </div>

            <span style="color: #888; font-weight: 700; text-transform: uppercase; font-size: 14px;"><?= htmlspecialchars($kategori) ?></span>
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
                <input type="hidden" name="islem" value="ekle">
                <div style="display: flex; gap: 15px; align-items: center;">
                    <input type="number" name="adet" value="1" min="1" style="width: 80px; padding: 15px; border: 2px solid #eee; border-radius: 8px; text-align: center; font-size: 16px; font-weight: bold; outline: none;">
                    
                    <button type="submit" class="btn-primary" style="flex: 1; padding: 15px; border: none; border-radius: 8px; background: #1e2a3a; color: #fff; font-size: 16px; font-weight: 700; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px;" onmouseover="this.style.background='#ff6600'" onmouseout="this.style.background='#1e2a3a'">
                        <i class="fa-solid fa-cart-plus"></i> SEPETE EKLE
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>