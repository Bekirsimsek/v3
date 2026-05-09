<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'header.php';
$user_id = $_SESSION['user_id'];

// Kullanıcının favori ürünlerini çek
$stmt = $pdo->prepare("
    SELECT p.*, c.Name as CatName 
    FROM products p 
    JOIN favorites f ON p.Id = f.ProductId 
    LEFT JOIN categories c ON p.CategoryId = c.Id 
    WHERE f.UserId = ? AND p.IsActive = 1
    ORDER BY f.CreatedAt DESC
");
$stmt->execute([$user_id]);
$favoriler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container" style="padding: 40px 0; min-height: 70vh;">
    <div style="display: flex; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 30px;">
        <h2 style="color: #1e2a3a; margin: 0;">
            <i class="fa-solid fa-heart" style="color: #e74c3c;"></i> Favorilerim
        </h2>
    </div>

    <?php if (count($favoriler) > 0): ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px;">
            <?php foreach ($favoriler as $u): ?>
                <div style="background: white; border: 1px solid #eee; border-radius: 8px; padding: 15px; text-align: center; position: relative;">
                    
                    <a href="favori_islem.php?id=<?= $u['Id'] ?>" style="position: absolute; top: 15px; right: 15px; color: #e74c3c; font-size: 22px; text-decoration: none;">
                        <i class="fa-solid fa-heart"></i>
                    </a>

                    <a href="urun_detay.php?id=<?= $u['Id'] ?>">
                        <img src="<?= htmlspecialchars($u['ImageUrl'] ?: 'assets/default.png') ?>" alt="<?= htmlspecialchars($u['Name']) ?>" style="max-width: 100%; height: 200px; object-fit: contain; margin-bottom: 15px;">
                    </a>
                    
                    <div style="font-size: 12px; color: #888; margin-bottom: 5px;"><?= htmlspecialchars($u['CatName']) ?></div>
                    <h4 style="font-size: 14px; margin: 0 0 10px 0; height: 40px; overflow: hidden;"><a href="urun_detay.php?id=<?= $u['Id'] ?>" style="color: #333; text-decoration: none;"><?= htmlspecialchars($u['Name']) ?></a></h4>
                    <div style="font-size: 20px; font-weight: bold; color: #ff6600; margin-bottom: 15px;"><?= number_format($u['Price'], 2, ',', '.') ?> TL</div>
                    
                    <form action="sepet_islem.php" method="POST">
                        <input type="hidden" name="urun_id" value="<?= $u['Id'] ?>">
                        <input type="hidden" name="islem" value="ekle">
                        <button type="submit" style="width: 100%; background: #1e2a3a; color: white; border: none; padding: 10px; border-radius: 5px; cursor: pointer;"><i class="fa-solid fa-cart-plus"></i> Sepete Ekle</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 50px; background: white; border-radius: 8px;">
            <i class="fa-regular fa-heart" style="font-size: 50px; color: #ccc; margin-bottom: 15px;"></i>
            <h3 style="color: #555;">Henüz favorilere eklediğiniz bir ürün bulunmuyor.</h3>
            <a href="urunler.php" style="color: #ff6600; text-decoration: none; font-weight: bold;">Hemen Ürünleri Keşfet</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>