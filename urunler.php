<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';
require_once 'header.php';
// Kullanıcı giriş yapmışsa favori ürünlerini bir diziye (array) alalım
$user_id = $_SESSION['user_id'] ?? 0;
$favori_urunler = [];
if ($user_id > 0) {
    $stmtFav = $pdo->prepare("SELECT ProductId FROM favorites WHERE UserId = ?");
    $stmtFav->execute([$user_id]);
    $favori_urunler = $stmtFav->fetchAll(PDO::FETCH_COLUMN); // Sadece ID'leri çeker
}

// Kategori Filtresi
$kat_id = isset($_GET['kat']) ? (int)$_GET['kat'] : 0;
$whereSQL = "WHERE p.IsActive = 1";
$params = [];

if ($kat_id > 0) {
    // Hem seçilen kategoriyi hem de onun alt kategorilerini getir
    $whereSQL .= " AND (p.CategoryId = ? OR p.CategoryId IN (SELECT Id FROM categories WHERE ParentCategoryId = ?))";
    $params[] = $kat_id;
    $params[] = $kat_id;
}

// Sıralama (Sorting) Mantığı
$orderBy = "p.Id DESC"; // Varsayılan: En Yeniler
$secili_sira = $_GET['sira'] ?? 'yeni';

switch ($secili_sira) {
    case 'artan':  $orderBy = "p.Price ASC"; break;
    case 'azalan': $orderBy = "p.Price DESC"; break;
    case 'a_z':    $orderBy = "p.Name ASC"; break;
    case 'z_a':    $orderBy = "p.Name DESC"; break;
    case 'yeni':   $orderBy = "p.Id DESC"; break;
}

// Ürünleri Çek
$stmt = $pdo->prepare("SELECT p.*, c.Name as CatName 
                       FROM products p 
                       LEFT JOIN categories c ON p.CategoryId = c.Id 
                       $whereSQL 
                       ORDER BY $orderBy");
$stmt->execute($params);
$urunler_listesi = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container" style="padding: 40px 0; min-height: 70vh;">
    
    <div style="display: flex; justify-content: space-between; align-items: center; background: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 30px;">
        <h3 style="margin: 0; color: #1e2a3a;">
            <?php if($kat_id > 0): ?>
                <i class="fa-solid fa-tag" style="color: #ff6600;"></i> Kategori Ürünleri
            <?php else: ?>
                <i class="fa-solid fa-boxes-stacked" style="color: #ff6600;"></i> Tüm Ürünler
            <?php endif; ?>
            <span style="font-size: 14px; color: #888; font-weight: normal; margin-left: 10px;">(<?= count($urunler_listesi) ?> ürün bulundu)</span>
        </h3>

        <form method="GET" style="margin: 0;">
            <?php if($kat_id > 0): ?>
                <input type="hidden" name="kat" value="<?= $kat_id ?>">
            <?php endif; ?>
            
            <select name="sira" onchange="this.form.submit()" style="padding: 10px; border: 1px solid #ddd; border-radius: 5px; outline: none; cursor: pointer; font-family: inherit;">
                <option value="yeni" <?= $secili_sira == 'yeni' ? 'selected' : '' ?>>En Yeniler</option>
                <option value="artan" <?= $secili_sira == 'artan' ? 'selected' : '' ?>>Fiyata Göre Artan</option>
                <option value="azalan" <?= $secili_sira == 'azalan' ? 'selected' : '' ?>>Fiyata Göre Azalan</option>
                <option value="a_z" <?= $secili_sira == 'a_z' ? 'selected' : '' ?>>İsim: A - Z</option>
                <option value="z_a" <?= $secili_sira == 'z_a' ? 'selected' : '' ?>>İsim: Z - A</option>
            </select>
        </form>
    </div>

    <?php if (count($urunler_listesi) > 0): ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px;">
            <?php foreach ($urunler_listesi as $u): ?>
                <?php 
                // Bu ürün kullanıcının favorilerinde var mı?
                $isFav = in_array($u['Id'], $favori_urunler);
                $heartColor = $isFav ? '#e74c3c' : '#ccc';
                $heartIcon = $isFav ? 'fa-solid' : 'fa-regular';
                ?>
                <div style="background: white; border: 1px solid #eee; border-radius: 8px; padding: 15px; text-align: center; transition: 0.3s; position: relative;">
                    
                    <a href="favori_islem.php?id=<?= $u['Id'] ?>" title="<?= $isFav ? 'Favorilerden Çıkar' : 'Favorilere Ekle' ?>" style="position: absolute; top: 15px; right: 15px; color: <?= $heartColor ?>; font-size: 22px; text-decoration: none; transition: 0.2s; z-index: 2;" onmouseover="this.style.color='#e74c3c'" onmouseout="this.style.color='<?= $heartColor ?>'">
                        <i class="<?= $heartIcon ?> fa-heart"></i>
                    </a>

                    <a href="urun_detay.php?id=<?= $u['Id'] ?>" style="display: block; position: relative; z-index: 1;">
                        <img src="<?= htmlspecialchars($u['ImageUrl'] ?: 'assets/default.png') ?>" alt="<?= htmlspecialchars($u['Name']) ?>" style="max-width: 100%; height: 200px; object-fit: contain; margin-bottom: 15px;">
                    </a>
                    
                    <div style="font-size: 12px; color: #888; margin-bottom: 5px;"><?= htmlspecialchars($u['CatName']) ?></div>
                    
                    <h4 style="font-size: 14px; margin: 0 0 10px 0; height: 40px; overflow: hidden; text-overflow: ellipsis;">
                        <a href="urun_detay.php?id=<?= $u['Id'] ?>" style="color: #333; text-decoration: none;">
                            <?= htmlspecialchars($u['Name']) ?>
                        </a>
                    </h4>
                    
                    <div style="font-size: 20px; font-weight: bold; color: #ff6600; margin-bottom: 15px;">
                        <?= number_format($u['Price'], 2, ',', '.') ?> TL
                    </div>
                    
                    <form action="sepet_islem.php" method="POST">
                        <input type="hidden" name="urun_id" value="<?= $u['Id'] ?>">
                        <input type="hidden" name="islem" value="ekle">
                        <button type="submit" style="width: 100%; background: #1e2a3a; color: white; border: none; padding: 10px; border-radius: 5px; cursor: pointer; transition: 0.3s;" onmouseover="this.style.background='#ff6600'" onmouseout="this.style.background='#1e2a3a'">
                            <i class="fa-solid fa-cart-plus"></i> Sepete Ekle
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 50px; background: white; border-radius: 8px;">
            <i class="fa-solid fa-box-open" style="font-size: 50px; color: #ccc; margin-bottom: 15px;"></i>
            <h3 style="color: #555;">Bu kriterlere uygun ürün bulunamadı.</h3>
            <a href="urunler.php" style="color: #ff6600; text-decoration: none; font-weight: bold;">Tüm Ürünlere Dön</a>
        </div>
    <?php endif; ?>

</div>

<style>
/* Grid Hover Efekti */
div[style*="transition"]:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.08); border-color: #ddd; }
</style>

<?php require_once 'footer.php'; ?>