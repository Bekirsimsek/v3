<?php
require_once 'db.php';
require_once 'header.php';

// Tüm aktif kategorileri çek
$stmt = $pdo->query("SELECT * FROM Categories WHERE IsActive = 1 ORDER BY ParentCategoryId ASC, Name ASC");
$allCats = $stmt->fetchAll(PDO::FETCH_ASSOC);

$anaKategoriler = [];
$altKategoriler = [];

foreach ($allCats as $cat) {
    if (!$cat['ParentCategoryId']) {
        $anaKategoriler[] = $cat;
    } else {
        $altKategoriler[$cat['ParentCategoryId']][] = $cat;
    }
}
?>
<link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<div class="container" style="margin-top: 40px; margin-bottom: 60px;">
    <h2 style="margin-bottom: 30px; border-bottom: 2px solid #ff6600; padding-bottom: 10px;">
        <i class="fa-solid fa-layer-group"></i> Tüm Kategoriler
    </h2>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px;">
        <?php foreach ($anaKategoriler as $ana): ?>
            <div class="category-card" style="background: #fff; border: 1px solid #eee; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: 0.3s;">
                <h3 style="color: #1e2a3a; display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                    <i class="fa-solid fa-tags" style="color: #ff6600;"></i>
                    <a href="kategori.php?id=<?= $ana['Id'] ?>" style="text-decoration: none; color: inherit;">
                        <?= htmlspecialchars($ana['Name']) ?>
                    </a>
                </h3>
                
                <ul style="list-style: none; padding: 0;">
                    <?php if (isset($altKategoriler[$ana['Id']])): ?>
                        <?php foreach ($altKategoriler[$ana['Id']] as $alt): ?>
                            <li style="margin-bottom: 8px;">
                                <a href="kategori.php?id=<?= $alt['Id'] ?>" style="color: #5a7a99; text-decoration: none; font-size: 14px; display: flex; align-items: center; gap: 5px;">
                                    <i class="fa-solid fa-chevron-right" style="font-size: 10px; color: #ccc;"></i>
                                    <?= htmlspecialchars($alt['Name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li style="color: #bbb; font-size: 13px; font-style: italic;">Bu kategoride henüz alt dal bulunmuyor.</li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
.category-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); border-color: #ff6600; }
</style>

<?php require_once 'footer.php'; ?>