<?php
// Veritabanı ve Header (Güvenlik dahil)
require_once '../db.php';
require_once 'header_admin.php';

$mesaj = '';
$mesajTur = '';

// --- 1. KATEGORİ EKLEME İŞLEMİ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'ekle') {
    $ad = trim($_POST['kategori_adi']);
    $aciklama = trim($_POST['aciklama']);
    $ust_id = empty($_POST['ust_kategori']) ? null : (int)$_POST['ust_kategori'];
    $durum = isset($_POST['durum']) ? 1 : 0; // Checkbox işaretliyse 1, değilse 0

    if ($ad !== '') {
        try {
            $stmt = $pdo->prepare("INSERT INTO Categories (Name, Description, ParentCategoryId, IsActive) VALUES (?, ?, ?, ?)");
            $stmt->execute([$ad, $aciklama, $ust_id, $durum]);
            $mesaj = "Kategori başarıyla eklendi!";
            $mesajTur = "alert-success";
        } catch (Exception $e) {
            $mesaj = "Hata: Bu kategori adı zaten var veya sistemsel bir sorun oluştu.";
            $mesajTur = "alert-danger";
        }
    } else {
        $mesaj = "Lütfen kategori adını boş bırakmayın.";
        $mesajTur = "alert-warning";
    }
}

// --- 2. DURUM GÜNCELLEME (AKTİF/PASİF) ---
// Ürünlerin bağlı olduğu kategorileri tamamen silmek veritabanını bozabilir. 
// Bu yüzden e-ticaret sistemlerinde kategori silinmez, "Pasife" alınır.
if (isset($_GET['durum_degistir']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $yeni_durum = (int)$_GET['durum_degistir'];
    $pdo->prepare("UPDATE Categories SET IsActive = ? WHERE Id = ?")->execute([$yeni_durum, $id]);
    
    // İşlem bitince temiz bir sayfa yüklemesi için yönlendir
    header("Location: kategoriler.php");
    exit();
}

// Formda göstermek için sadece "Ana Kategorileri" (ParentCategoryId IS NULL) çekelim
$anaKategoriler = $pdo->query("SELECT Id, Name FROM Categories WHERE ParentCategoryId IS NULL ORDER BY Name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<header class="topbar">
    <div class="topbar-left">
        <h1>Kategori Yönetimi</h1>
        <div class="breadcrumb">Yönetim Paneli / Kategoriler</div>
    </div>
    <div class="topbar-right">
        <a href="../index.php" class="site-link" target="_blank"><i class="fa-solid fa-eye"></i> Siteyi Görüntüle</a>
    </div>
</header>

<div class="page-content">

    <?php if ($mesaj): ?>
        <div class="alert <?= $mesajTur ?>">
            <i class="fa-solid <?= $mesajTur === 'alert-success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
            <?= $mesaj ?>
        </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 25px;">
        
        <div class="card">
            <div class="card-title">
                <i class="fa-solid fa-plus" style="color: #ff6600;"></i> Yeni Kategori Ekle
            </div>
            
            <form method="POST">
                <input type="hidden" name="islem" value="ekle">
                
                <div class="form-group">
                    <label>Kategori Adı *</label>
                    <input type="text" name="kategori_adi" class="form-control" placeholder="Örn: El Aletleri" required>
                </div>

                <div class="form-group">
                    <label>Üst Kategori</label>
                    <select name="ust_kategori" class="form-control">
                        <option value="">-- Ana Kategori (Kendisi) --</option>
                        <?php foreach($anaKategoriler as $ana): ?>
                            <option value="<?= $ana['Id'] ?>"><?= htmlspecialchars($ana['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color:#8899aa; font-size:11px;">Eğer bir alt kategori ekliyorsanız buradan üstünü seçin.</small>
                </div>

                <div class="form-group">
                    <label>Açıklama (Opsiyonel)</label>
                    <textarea name="aciklama" class="form-control" rows="3" placeholder="Kategori açıklaması..."></textarea>
                </div>

                <div class="form-group" style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" name="durum" id="durum" value="1" checked style="width: 18px; height: 18px; cursor: pointer;">
                    <label for="durum" style="margin: 0; cursor: pointer;">Sitede Aktif Olarak Görünsün</label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 10px; padding: 12px;">
                    <i class="fa-solid fa-floppy-disk"></i> Kategoriyi Kaydet
                </button>
            </form>
        </div>

        <div class="card">
            <div class="card-title">
                <i class="fa-solid fa-list" style="color: #1e2a3a;"></i> Kayıtlı Kategoriler
            </div>
            
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Kategori Adı</th>
                            <th>Türü</th>
                            <th>Durum</th>
                            <th>İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Tüm kategorileri çek, yanlarına üst kategori isimlerini de ekle
                        $kategoriler = $pdo->query("
                            SELECT c1.Id, c1.Name, c1.IsActive, c2.Name as ParentName 
                            FROM Categories c1
                            LEFT JOIN Categories c2 ON c1.ParentCategoryId = c2.Id
                            ORDER BY c1.ParentCategoryId ASC, c1.Name ASC
                        ")->fetchAll(PDO::FETCH_ASSOC);

                        if($kategoriler): 
                            foreach($kategoriler as $kat): 
                        ?>
                        <tr>
                            <td>#<?= $kat['Id'] ?></td>
                            <td><strong><?= htmlspecialchars($kat['Name']) ?></strong></td>
                            <td>
                                <?php if($kat['ParentName']): ?>
                                    <span style="font-size:12px; color:#5a7a99;">
                                        ↳ <?= htmlspecialchars($kat['ParentName']) ?> (Alt)
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-admin">Ana Kategori</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($kat['IsActive']): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Pasif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($kat['IsActive']): ?>
                                    <a href="?durum_degistir=0&id=<?= $kat['Id'] ?>" class="btn btn-danger btn-sm" title="Pasife Al" onclick="return confirm('Bu kategoriyi sitede gizlemek istediğinize emin misiniz?');">
                                        <i class="fa-solid fa-eye-slash"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="?durum_degistir=1&id=<?= $kat['Id'] ?>" class="btn btn-success btn-sm" title="Aktif Et">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php 
                            endforeach; 
                        else: 
                        ?>
                        <tr>
                            <td colspan="5" style="text-align:center; color:#8899aa; padding: 20px;">Sistemde henüz kategori bulunmuyor. Sol taraftan ekleyebilirsiniz.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php require_once 'footer_admin.php'; ?>