<?php
ob_start();
session_start();
require_once '../db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guncelle'])) {
    $ad = trim($_POST['kategori_adi']);
    $ust_id = empty($_POST['ust_kategori']) ? NULL : (int)$_POST['ust_kategori'];
    $durum = (int)$_POST['aktif_mi'];

    try {
        $stmt = $pdo->prepare("UPDATE categories SET Name=?, ParentCategoryId=?, IsActive=? WHERE Id=?");
        $stmt->execute([$ad, $ust_id, $durum, $id]);
        
        $_SESSION['flash_mesaj'] = "Kategori bilgileri başarıyla güncellendi!";
        $_SESSION['flash_tur'] = "alert-success";
        header("Location: kategoriler.php");
        exit();
    } catch (Exception $e) {
        $mesaj = "Hata: " . $e->getMessage();
    }
}

// Kategoriyi Çek
$stmt = $pdo->prepare("SELECT * FROM categories WHERE Id=?");
$stmt->execute([$id]);
$kategori = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$kategori) { header("Location: kategoriler.php"); exit(); }

$digerKategoriler = $pdo->query("SELECT Id, Name FROM categories WHERE Id != $id ORDER BY Name ASC")->fetchAll(PDO::FETCH_ASSOC);
require_once 'header_admin.php';
?>

<div class="page-content" style="padding: 20px;">
    <h2 style="color: #1e2a3a;"><i class="fa-solid fa-pen-to-square"></i> Kategoriyi Düzenle: <?= htmlspecialchars($kategori['Name']) ?></h2>
    
    <div class="card" style="background: white; padding: 25px; border-radius: 10px; max-width: 600px; margin-top: 20px;">
        <form method="POST">
            <div class="form-group" style="margin-bottom: 15px;">
                <label style="font-weight: bold; display: block; margin-bottom: 5px;">Kategori Adı</label>
                <input type="text" name="kategori_adi" value="<?= htmlspecialchars($kategori['Name']) ?>" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label style="font-weight: bold; display: block; margin-bottom: 5px;">Üst Kategori</label>
                <select name="ust_kategori" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                    <option value="">(Bu Bir Ana Kategoridir)</option>
                    <?php foreach($digerKategoriler as $d): ?>
                        <option value="<?= $d['Id'] ?>" <?= $kategori['ParentCategoryId'] == $d['Id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['Name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label style="font-weight: bold; display: block; margin-bottom: 5px;">Durum</label>
                <select name="aktif_mi" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                    <option value="1" <?= $kategori['IsActive'] == 1 ? 'selected' : '' ?>>Aktif (Göster)</option>
                    <option value="0" <?= $kategori['IsActive'] == 0 ? 'selected' : '' ?>>Pasif (Gizle)</option>
                </select>
            </div>

            <button type="submit" name="guncelle" class="btn btn-primary" style="background: #ff6600; color: white; padding: 12px 25px; border: none; border-radius: 5px; cursor: pointer;">Kaydet</button>
            <a href="kategoriler.php" style="margin-left: 15px; color: #888; text-decoration: none;">İptal</a>
        </form>
    </div>
</div>
<?php require_once 'footer_admin.php'; ob_end_flush(); ?>