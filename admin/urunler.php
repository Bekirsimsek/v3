<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../db.php';

// --- DURUM DEĞİŞTİRME (HIZLI İŞLEM) ---
if (isset($_GET['durum_degistir']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $yeni_durum = (int)$_GET['durum_degistir'];
    $pdo->prepare("UPDATE products SET IsActive = ? WHERE Id = ?")->execute([$yeni_durum, $id]);
    
    $_SESSION['flash_mesaj'] = "Ürün durumu güncellendi!";
    $_SESSION['flash_tur'] = "alert-success";
    header("Location: urunler.php");
    exit();
}

require_once 'header_admin.php';

$mesaj = '';
$mesajTur = '';

// Yönlendirmeden (urun_duzenle.php veya durum değiştirme) gelen flash mesajları yakala
if (isset($_SESSION['flash_mesaj'])) {
    $mesaj = $_SESSION['flash_mesaj'];
    $mesajTur = $_SESSION['flash_tur'];
    unset($_SESSION['flash_mesaj'], $_SESSION['flash_tur']);
}

// --- ÜRÜN EKLEME (ÜRÜN + STOK) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'ekle') {
    $ad           = trim($_POST['urun_adi'] ?? '');
    $kat_id       = (int)($_POST['kategori_id'] ?? 0);
    $fiyat        = (float)($_POST['fiyat'] ?? 0);
    $birim        = $_POST['birim'] ?? 'Adet';
    $sku          = trim($_POST['sku'] ?? '');
    $aciklama     = trim($_POST['aciklama'] ?? '');
    $stok_miktari = (int)($_POST['stok_miktari'] ?? 0);
    $min_stok     = (int)($_POST['min_stok'] ?? 5);
    $aktif_mi     = isset($_POST['aktif_mi']) ? 1 : 0;
    
    $resim_yolu = 'uploads/default.png'; 

    // Resim Yükleme İşlemi
    if (isset($_FILES['urun_resim']) && $_FILES['urun_resim']['error'] === 0) {
        $dosya_adi = $_FILES['urun_resim']['name'];
        $dosya_uzanti = strtolower(pathinfo($dosya_adi, PATHINFO_EXTENSION));
        $yeni_dosya_adi = uniqid('urun_') . '.' . $dosya_uzanti;
        
        if (!file_exists('../uploads')) { mkdir('../uploads', 0777, true); }

        $hedef_klasor = '../uploads/' . $yeni_dosya_adi;
        if (move_uploaded_file($_FILES['urun_resim']['tmp_name'], $hedef_klasor)) {
            $resim_yolu = 'uploads/' . $yeni_dosya_adi;
        }
    }

    try {
        $pdo->beginTransaction();
        
        $stmtProd = $pdo->prepare("INSERT INTO products (CategoryId, Name, Description, ImageUrl, Price, Unit, SKU, IsActive) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtProd->execute([$kat_id, $ad, $aciklama, $resim_yolu, $fiyat, $birim, $sku, $aktif_mi]);
        
        $yeni_urun_id = $pdo->lastInsertId();

        $stmtStock = $pdo->prepare("INSERT INTO stocks (ProductId, Quantity, MinStock) VALUES (?, ?, ?)");
        $stmtStock->execute([$yeni_urun_id, $stok_miktari, $min_stok]);

        $pdo->commit();
        $mesaj = "Ürün ve stok bilgileri başarıyla kaydedildi!";
        $mesajTur = "alert-success";
    } catch (Exception $e) {
        $pdo->rollBack();
        $mesaj = "Kayıt Hatası: " . $e->getMessage();
        $mesajTur = "alert-danger";
    }
}

$kategoriler = $pdo->query("SELECT Id, Name FROM categories WHERE IsActive = 1 ORDER BY Name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<header class="topbar">
    <div class="topbar-left">
        <h1>Ürün Yönetimi</h1>
        <div class="breadcrumb">Yönetim Paneli / Ürünler</div>
    </div>
</header>

<div class="page-content">
    <?php if ($mesaj): ?>
        <div class="alert <?= $mesajTur ?> alert-success" style="padding: 15px; border-radius: 5px; margin-bottom: 20px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb;">
            <i class="fa-solid fa-circle-check"></i> <?= $mesaj ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-title"><i class="fa-solid fa-plus" style="color: #ff6600;"></i> Yeni Ürün Ekle</div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="islem" value="ekle">
            
            <div class="form-grid-3">
                <div class="form-group"><label>Ürün Adı</label><input type="text" name="urun_adi" class="form-control" required></div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori_id" class="form-control" required>
                        <option value="">Seçiniz...</option>
                        <?php foreach($kategoriler as $k): ?>
                            <option value="<?= $k['Id'] ?>"><?= htmlspecialchars($k['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Ürün Resmi</label><input type="file" name="urun_resim" class="form-control" accept="image/*"></div>
            </div>

            <div class="form-grid-3">
                <div class="form-group"><label>SKU (Stok Kodu)</label><input type="text" name="sku" class="form-control" required></div>
                <div class="form-group"><label>Satış Fiyatı (TL)</label><input type="number" step="0.01" name="fiyat" class="form-control" required></div>
                <div class="form-group">
                    <label>Birim</label>
                    <select name="birim" class="form-control">
                        <option value="Adet">Adet</option>
                        <option value="KG">KG</option>
                        <option value="Metre">Metre</option>
                    </select>
                </div>
            </div>

            <div class="form-grid-3" style="background: #f8f9fa; padding: 15px; border-radius: 5px; border: 1px solid #ddd; margin-bottom: 20px;">
                <div class="form-group">
                    <label style="color: #1e2a3a; font-weight: bold;"><i class="fa-solid fa-boxes-stacked"></i> Başlangıç Stoğu</label>
                    <input type="number" name="stok_miktari" class="form-control" value="0" min="0" required>
                </div>
                <div class="form-group">
                    <label style="color: #dc3545; font-weight: bold;"><i class="fa-solid fa-bell"></i> Kritik (Minimum) Stok</label>
                    <input type="number" name="min_stok" class="form-control" value="5" min="1" required>
                </div>
                <div class="form-group" style="padding-top: 30px;">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" name="aktif_mi" value="1" checked style="width: 20px; height: 20px;">
                        Müşterilere Göster (Yayına Al)
                    </label>
                </div>
            </div>

            <div class="form-group"><label>Açıklama</label><input type="text" name="aciklama" class="form-control"></div>

            <button type="submit" class="btn btn-primary" style="width:100%; padding: 15px; font-size: 16px;">
                <i class="fa-solid fa-save"></i> Ürünü Kaydet
            </button>
        </form>
    </div>

    <div class="card" style="margin-top:20px;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Görsel</th>
                    <th>Ürün</th>
                    <th>Kategori</th>
                    <th>Stok Durumu</th>
                    <th>Fiyat</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $urunler = $pdo->query("
                    SELECT p.*, c.Name as CatName, s.Quantity, s.MinStock 
                    FROM products p 
                    LEFT JOIN categories c ON p.CategoryId = c.Id 
                    LEFT JOIN stocks s ON p.Id = s.ProductId 
                    ORDER BY p.Id DESC
                ")->fetchAll(PDO::FETCH_ASSOC);

                foreach($urunler as $u):
                ?>
                <tr>
                    <td><img src="../<?= htmlspecialchars($u['ImageUrl']) ?>" width="40" height="40" style="object-fit: cover; border-radius: 4px;"></td>
                    <td>
                        <span style="font-size: 12px; color: #8899aa;"><?= htmlspecialchars($u['SKU']) ?></span><br>
                        <strong><?= htmlspecialchars($u['Name']) ?></strong>
                    </td>
                    <td><?= htmlspecialchars($u['CatName']) ?></td>
                    <td>
                        <?php 
                        $stok = $u['Quantity'] ?? 0;
                        $minStok = $u['MinStock'] ?? 0;
                        if ($stok <= 0) {
                            echo '<span class="badge badge-danger" style="background:#dc3545; color:white; padding:3px 8px; border-radius:3px; font-size:12px;">Tükendi (0)</span>';
                        } elseif ($stok <= $minStok) {
                            echo '<span class="badge badge-warning" style="background:#ffc107; color:#212529; padding:3px 8px; border-radius:3px; font-size:12px;">Kritik (' . $stok . ')</span>';
                        } else {
                            echo '<span class="badge badge-success" style="background:#28a745; color:white; padding:3px 8px; border-radius:3px; font-size:12px;">Yeterli (' . $stok . ')</span>';
                        }
                        ?>
                    </td>
                    <td><?= number_format($u['Price'], 2) ?> TL</td>
                    <td>
                        <?php if($u['IsActive']): ?>
                            <span class="badge badge-success" style="background:#28a745; color:white; padding:3px 8px; border-radius:3px; font-size:12px;">Açık</span>
                        <?php else: ?>
                            <span class="badge badge-danger" style="background:#dc3545; color:white; padding:3px 8px; border-radius:3px; font-size:12px;">Kapalı</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($u['IsActive']): ?>
                            <a href="?durum_degistir=0&id=<?= $u['Id'] ?>" class="btn btn-warning btn-sm" style="background:#ffc107; color:#212529; padding:5px 10px; border-radius:4px; text-decoration:none;" title="Satışa Kapat"><i class="fa-solid fa-eye-slash"></i></a>
                        <?php else: ?>
                            <a href="?durum_degistir=1&id=<?= $u['Id'] ?>" class="btn btn-success btn-sm" style="background:#28a745; color:white; padding:5px 10px; border-radius:4px; text-decoration:none;" title="Satışa Aç"><i class="fa-solid fa-eye"></i></a>
                        <?php endif; ?>
                        
                        <a href="urun_duzenle.php?id=<?= $u['Id'] ?>" class="btn btn-primary btn-sm" style="background: #007bff; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none;" title="Düzenle">
                             <i class="fa-solid fa-pen"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer_admin.php'; ob_end_flush(); ?>