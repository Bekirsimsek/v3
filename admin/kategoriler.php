<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../db.php';

// Kategori Durumu Değiştirme
if (isset($_GET['durum_degistir']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $yeni_durum = (int)$_GET['durum_degistir'];
    $pdo->prepare("UPDATE categories SET IsActive = ? WHERE Id = ?")->execute([$yeni_durum, $id]);
    
    $_SESSION['flash_mesaj'] = "Kategori durumu güncellendi!";
    $_SESSION['flash_tur'] = "alert-success";
    header("Location: kategoriler.php");
    exit();
}

require_once 'header_admin.php';

$mesaj = '';
$mesajTur = '';

// Flash mesaj kontrolü
if (isset($_SESSION['flash_mesaj'])) {
    $mesaj = $_SESSION['flash_mesaj'];
    $mesajTur = $_SESSION['flash_tur'];
    unset($_SESSION['flash_mesaj'], $_SESSION['flash_tur']);
}

// Yeni Kategori Ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'ekle') {
    $ad = trim($_POST['kategori_adi']);
    $ust_id = empty($_POST['ust_kategori']) ? NULL : (int)$_POST['ust_kategori'];
    $aktif_mi = isset($_POST['aktif_mi']) ? 1 : 0;

    try {
        $stmt = $pdo->prepare("INSERT INTO categories (Name, ParentCategoryId, IsActive) VALUES (?, ?, ?)");
        $stmt->execute([$ad, $ust_id, $aktif_mi]);
        $mesaj = "Kategori başarıyla eklendi!";
        $mesajTur = "alert-success";
    } catch (Exception $e) {
        $mesaj = "Hata: " . $e->getMessage();
        $mesajTur = "alert-danger";
    }
}

$tumKategoriler = $pdo->query("SELECT Id, Name FROM categories ORDER BY Name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-content" style="padding: 20px;">
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2 style="margin: 0; color: #1e2a3a;"><i class="fa-solid fa-tags" style="color: #ff6600;"></i> Kategori Yönetimi</h2>
    </div>

    <?php if ($mesaj): ?>
        <div class="alert <?= $mesajTur ?> alert-success" style="padding: 15px; border-radius: 5px; margin-bottom: 20px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb;">
            <i class="fa-solid fa-circle-check"></i> <?= $mesaj ?>
        </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
        
        <div class="card" style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); align-self: start;">
            <h3 style="margin-top: 0;"><i class="fa-solid fa-plus"></i> Kategori Ekle</h3>
            <form method="POST">
                <input type="hidden" name="islem" value="ekle">
                
                <div class="form-group" style="margin-bottom: 15px;">
                    <label style="font-weight: bold; display: block; margin-bottom: 5px;">Kategori Adı *</label>
                    <input type="text" name="kategori_adi" class="form-control" required style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                </div>

                <div class="form-group" style="margin-bottom: 15px;">
                    <label style="font-weight: bold; display: block; margin-bottom: 5px;">Üst Kategori</label>
                    <select name="ust_kategori" class="form-control" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                        <option value="">(Bu Bir Ana Kategoridir)</option>
                        <?php foreach($tumKategoriler as $k): ?>
                            <option value="<?= $k['Id'] ?>"><?= htmlspecialchars($k['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" name="aktif_mi" value="1" checked style="width: 20px; height: 20px;">
                        Menüde Göster (Aktif)
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; background: #1e2a3a; color: white; border: none; border-radius: 5px; cursor: pointer;"><i class="fa-solid fa-save"></i> Kaydet</button>
            </form>
        </div>

        <div class="card" style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
            <table class="admin-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 2px solid #eee; text-align: left;">
                        <th style="padding: 10px;">ID</th>
                        <th style="padding: 10px;">Kategori Adı</th>
                        <th style="padding: 10px;">Durum</th>
                        <th style="padding: 10px;">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $list_cats = $pdo->query("SELECT c1.*, c2.Name as UstKategori FROM categories c1 LEFT JOIN categories c2 ON c1.ParentCategoryId = c2.Id ORDER BY c1.Id DESC")->fetchAll(PDO::FETCH_ASSOC);
                    foreach($list_cats as $c):
                    ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 10px;">#<?= $c['Id'] ?></td>
                        <td style="padding: 10px;">
                            <strong><?= htmlspecialchars($c['Name']) ?></strong>
                            <?php if($c['UstKategori']): ?>
                                <br><small style="color: #888;">Üst: <?= htmlspecialchars($c['UstKategori']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 10px;">
                            <?php if($c['IsActive']): ?>
                                <span class="badge badge-success" style="background:#28a745; color:white; padding:3px 8px; border-radius:3px; font-size:12px;">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-danger" style="background:#dc3545; color:white; padding:3px 8px; border-radius:3px; font-size:12px;">Pasif</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 10px;">
                            <a href="kategori_urunleri.php?id=<?= $c['Id'] ?>" class="btn btn-info btn-sm" style="background: #17a2b8; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none;" title="Ürünleri Yönet">
                                <i class="fa-solid fa-boxes-stacked"></i> Ürünleri Yönet
                            </a>
                            
                            <a href="kategori_duzenle.php?id=<?= $c['Id'] ?>" class="btn btn-primary btn-sm" style="background: #007bff; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; margin: 0 5px;" title="Düzenle">
                                <i class="fa-solid fa-pen"></i>
                            </a>

                            <?php if($c['IsActive']): ?>
                                <a href="?durum_degistir=0&id=<?= $c['Id'] ?>" class="btn btn-warning btn-sm" style="background:#ffc107; color:#212529; padding:5px 10px; border-radius:4px; text-decoration:none;" title="Pasif Yap"><i class="fa-solid fa-eye-slash"></i></a>
                            <?php else: ?>
                                <a href="?durum_degistir=1&id=<?= $c['Id'] ?>" class="btn btn-success btn-sm" style="background:#28a745; color:white; padding:5px 10px; border-radius:4px; text-decoration:none;" title="Aktif Yap"><i class="fa-solid fa-eye"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'footer_admin.php'; ob_end_flush(); ?>