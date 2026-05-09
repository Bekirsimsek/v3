<?php
session_start();
require_once 'db.php';
require_once 'header.php';

// Veritabanından tüm aktif kategorileri dinamik olarak çek
$stmtCats = $pdo->query("SELECT Id, Name, ParentCategoryId FROM Categories WHERE IsActive = 1 ORDER BY Name ASC");
$allCats = $stmtCats->fetchAll(PDO::FETCH_ASSOC);

$anaKats = [];
$altKats = [];

// Kategorileri Ana ve Alt olarak gruplandır
foreach ($allCats as $cat) {
    if (empty($cat['ParentCategoryId'])) {
        $anaKats[] = $cat; // Ana Kategori
    } else {
        $altKats[$cat['ParentCategoryId']][] = $cat; // Alt Kategori
    }
}
?>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<div class="container" style="padding: 50px 0; min-height: 70vh;">
    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 30px;">
        <h2 style="color: #1e2a3a; margin: 0;">
            <i class="fa-solid fa-layer-group" style="color: #ff6600;"></i> Tüm Kategoriler
        </h2>
     <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 30px;">
            <h2 style="color: #1e2a3a; margin: 0;">
                <i class="fa-solid fa-layer-group" style="color: #ff6600;"></i> Tüm Kategoriler
            </h2>
            
            <a href="urunler.php" style="background: #28a745; color: white; padding: 12px 25px; border-radius: 5px; text-decoration: none; font-weight: bold; box-shadow: 0 4px 6px rgba(40,167,69,0.2); transition: 0.3s;">
                <i class="fa-solid fa-boxes-stacked"></i> Tüm Ürünleri Listele
            </a>
      </div>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px;">
        
        <?php foreach ($anaKats as $ana): ?>
            <div style="background: white; border-radius: 10px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); border-top: 5px solid #ff6600; transition: transform 0.3s ease;">
                
                <h4 style="margin-top: 0; margin-bottom: 20px; font-size: 18px;">
                    <a href="kategori.php?kat=<?= $ana['Id'] ?>" style="text-decoration: none; color: #1e2a3a; font-weight: 800;">
                        <?= htmlspecialchars($ana['Name']) ?>
                    </a>
                </h4>
                
                <?php if (isset($altKats[$ana['Id']])): ?>
                    <ul style="list-style: none; padding: 0; margin: 0;">
                        <?php foreach ($altKats[$ana['Id']] as $alt): ?>
                            <li style="margin-bottom: 10px; border-bottom: 1px dashed #f5f5f5; padding-bottom: 5px;">
                                <a href="kategori.php?kat=<?= $alt['Id'] ?>" style="text-decoration: none; color: #5a7a99; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-angle-right" style="font-size: 12px; color: #ff6600;"></i> 
                                    <?= htmlspecialchars($alt['Name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

            </div>
        <?php endforeach; ?>

    </div>
</div>

<style>
/* Hover efektleri için küçük bir CSS dokunuşu */
div[style*="transition"] { transition: transform 0.2s ease, box-shadow 0.2s ease; }
div[style*="transition"]:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1) !important; }
a:hover { color: #ff6600 !important; }
</style>

<?php require_once 'footer.php'; ?>