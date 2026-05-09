<?php
ob_start();
session_start();
require_once '../db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$mesaj = '';
$mesajTur = '';

// Form Gönderildiyse (Güncelleme İşlemi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guncelle'])) {
    $isim = trim($_POST['name']);
    $kategori = (int)$_POST['category_id'];
    $fiyat = (float)$_POST['price'];
    $sku = trim($_POST['sku']);
    $resim = trim($_POST['image_url']);
    $aciklama = trim($_POST['description']);
    $durum = (int)$_POST['is_active'];

    try {
        $stmt = $pdo->prepare("UPDATE products SET CategoryId=?, Name=?, IsActive=?, Description=?, ImageUrl=?, Price=?, SKU=? WHERE Id=?");
        $stmt->execute([$kategori, $isim, $durum, $aciklama, $resim, $fiyat, $sku, $id]);
        
        $_SESSION['flash_mesaj'] = "Ürün başarıyla güncellendi!";
        $_SESSION['flash_tur'] = "alert-success";
        
        header("Location: urunler.php");
        exit();
    } catch (Exception $e) {
        $mesaj = "Güncelleme Hatası: " . $e->getMessage();
        $mesajTur = "alert-danger";
    }
}

// Ürün Bilgilerini Çek
$stmtUrun = $pdo->prepare("SELECT * FROM products WHERE Id = ?");
$stmtUrun->execute([$id]);
$urun = $stmtUrun->fetch(PDO::FETCH_ASSOC);

// Eğer geçersiz bir ID girildiyse ürünler sayfasına at
if (!$urun) {
    header("Location: urunler.php");
    exit();
}

// Kategorileri Dropdown İçin Çek
$kategoriler = $pdo->query("SELECT Id, Name FROM categories ORDER BY Name ASC")->fetchAll(PDO::FETCH_ASSOC);

require_once 'header_admin.php';
?>

<div class="page-content" style="padding: 20px;">
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2 style="margin: 0; color: #1e2a3a;"><i class="fa-solid fa-pen-to-square" style="color: #ff6600;"></i> Ürün Düzenle</h2>
        <a href="urunler.php" class="btn btn-secondary" style="background: #6c757d; color: white; padding: 10px 15px; border-radius: 5px; text-decoration: none;">
            <i class="fa-solid fa-arrow-left"></i> Listeye Dön
        </a>
    </div>

    <?php if ($mesaj): ?>
        <div class="alert <?= $mesajTur ?>" style="padding: 15px; border-radius: 5px; margin-bottom: 20px; background: #f8d7da; color: #721c24;">
            <?= $mesaj ?>
        </div>
    <?php endif; ?>

    <div class="card" style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <form method="POST">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label style="font-weight: bold; color: #444; display: block; margin-bottom: 5px;">Ürün Adı *</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($urun['Name']) ?>" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                </div>

                <div class="form-group">
                    <label style="font-weight: bold; color: #444; display: block; margin-bottom: 5px;">Kategori *</label>
                    <select name="category_id" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                        <?php foreach($kategoriler as $kat): ?>
                            <option value="<?= $kat['Id'] ?>" <?= $urun['CategoryId'] == $kat['Id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kat['Name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label style="font-weight: bold; color: #444; display: block; margin-bottom: 5px;">Fiyat (TL) *</label>
                    <input type="number" step="0.01" name="price" value="<?= $urun['Price'] ?>" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                </div>

                <div class="form-group">
                    <label style="font-weight: bold; color: #444; display: block; margin-bottom: 5px;">Stok Kodu (SKU)</label>
                    <input type="text" name="sku" value="<?= htmlspecialchars($urun['SKU']) ?>" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                </div>

                <div class="form-group">
                    <label style="font-weight: bold; color: #444; display: block; margin-bottom: 5px;">Görsel Yolu (URL)</label>
                    <input type="text" name="image_url" value="<?= htmlspecialchars($urun['ImageUrl']) ?>" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                </div>

                <div class="form-group">
                    <label style="font-weight: bold; color: #444; display: block; margin-bottom: 5px;">Satış Durumu</label>
                    <select name="is_active" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                        <option value="1" <?= $urun['IsActive'] == 1 ? 'selected' : '' ?>>Açık (Satışta)</option>
                        <option value="0" <?= $urun['IsActive'] == 0 ? 'selected' : '' ?>>Kapalı (Satışa Kapalı)</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-top: 20px;">
                <label style="font-weight: bold; color: #444; display: block; margin-bottom: 5px;">Ürün Açıklaması</label>
                <textarea name="description" rows="5" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; resize: vertical;"><?= htmlspecialchars($urun['Description']) ?></textarea>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" name="guncelle" class="btn btn-primary" style="background: #1e2a3a; color: white; padding: 12px 25px; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; transition: 0.3s;" onmouseover="this.style.background='#ff6600'" onmouseout="this.style.background='#1e2a3a'">
                    <i class="fa-solid fa-save"></i> Değişiklikleri Kaydet
                </button>
            </div>

        </form>
    </div>
</div>

<?php require_once 'footer_admin.php'; ob_end_flush(); ?>