<?php
require_once '../db.php';

// --- 1. ÖNCE YÖNLENDİRME GEREKTİREN İŞLEMLERİ YAPIYORUZ ---
// (Bu kısım ekrana hiçbir HTML basılmadan çalışmalı)
if (isset($_GET['durum_degistir']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $yeni_durum = (int)$_GET['durum_degistir'];
    $pdo->prepare("UPDATE Suppliers SET IsActive = ? WHERE Id = ?")->execute([$yeni_durum, $id]);
    
    header("Location: tedarikciler.php");
    exit();
}

// --- 2. ARTIK TASARIM DOSYASINI YÜKLEYEBİLİRİZ ---
require_once 'header_admin.php';

$mesaj = '';
$mesajTur = '';

// --- 3. YENİ TEDARİKÇİ EKLEME (Aşağısı sende zaten var, aynı kalacak) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'ekle') {
    // ... form işlemleri kodların ...
    $firma_adi = trim($_POST['firma_adi'] ?? '');
    $yetkili = trim($_POST['yetkili'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $adres = trim($_POST['adres'] ?? '');

    if ($firma_adi !== '') {
        try {
            // Not: Veritabanında Suppliers tablosunda IsActive sütunu olduğunu varsayıyoruz
            $stmt = $pdo->prepare("INSERT INTO Suppliers (Name, ContactPersonName, Phone, Email, Address, IsActive) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$firma_adi, $yetkili, $telefon, $email, $adres]);
            
            $mesaj = "Tedarikçi başarıyla sisteme eklendi!";
            $mesajTur = "alert-success";
        } catch (Exception $e) {
            $mesaj = "Veritabanı Hatası: Belki bu isimde bir firma zaten var. Detay: " . $e->getMessage();
            $mesajTur = "alert-danger";
        }
    } else {
        $mesaj = "Firma adı boş bırakılamaz!";
        $mesajTur = "alert-warning";
    }
}

// --- 2. TEDARİKÇİ DURUM GÜNCELLEME (Aktif/Pasif) ---
// Toptancılar silinmez, pasife alınır ki geçmiş sipariş kayıtları bozulmasın
if (isset($_GET['durum_degistir']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $yeni_durum = (int)$_GET['durum_degistir'];
    $pdo->prepare("UPDATE Suppliers SET IsActive = ? WHERE Id = ?")->execute([$yeni_durum, $id]);
    
    header("Location: tedarikciler.php");
    exit();
}
?>

<header class="topbar">
    <div class="topbar-left">
        <h1>Tedarikçiler (Toptancılar)</h1>
        <div class="breadcrumb">Yönetim Paneli / Tedarik / Tedarikçiler</div>
    </div>
</header>

<div class="page-content">

    <?php if ($mesaj): ?>
        <div class="alert <?= $mesajTur ?>">
            <i class="fa-solid <?= $mesajTur === 'alert-success' ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i> 
            <?= $mesaj ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-title">
            <i class="fa-solid fa-truck-field" style="color: #ff6600;"></i> Yeni Tedarikçi Ekle
        </div>
        <form method="POST">
            <input type="hidden" name="islem" value="ekle">
            
            <div class="form-grid-3">
                <div class="form-group">
                    <label>Firma Adı *</label>
                    <input type="text" name="firma_adi" class="form-control" placeholder="Örn: Bosch Türkiye A.Ş." required>
                </div>
                <div class="form-group">
                    <label>Yetkili Kişi</label>
                    <input type="text" name="yetkili" class="form-control" placeholder="Örn: Ahmet Yılmaz">
                </div>
                <div class="form-group">
                    <label>Telefon</label>
                    <input type="text" name="telefon" class="form-control" placeholder="0555 123 45 67">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label>E-posta Adresi</label>
                    <input type="email" name="email" class="form-control" placeholder="satis@firma.com">
                </div>
                <div class="form-group">
                    <label>Firma Adresi</label>
                    <input type="text" name="adres" class="form-control" placeholder="Açık adres bilgisi...">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="padding: 10px 20px;">
                <i class="fa-solid fa-save"></i> Tedarikçiyi Kaydet
            </button>
        </form>
    </div>

    <div class="card" style="margin-top: 25px;">
        <div class="card-title">
            <i class="fa-solid fa-list" style="color: #1e2a3a;"></i> Kayıtlı Tedarikçiler
        </div>
        
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Firma Adı</th>
                        <th>Yetkili</th>
                        <th>İletişim</th>
                        <th>Adres</th>
                        <th>Durum</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Tüm toptancıları çek
                    $tedarikciler = $pdo->query("SELECT * FROM Suppliers ORDER BY Id DESC")->fetchAll(PDO::FETCH_ASSOC);

                    if ($tedarikciler):
                        foreach ($tedarikciler as $t):
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($t['Name']) ?></strong></td>
                        <td><?= htmlspecialchars($t['ContactPersonName'] ?: '-') ?></td>
                        <td>
                            <div style="font-size: 13px;">
                                <i class="fa-solid fa-phone" style="color: #8899aa; width:15px;"></i> <?= htmlspecialchars($t['Phone'] ?: '-') ?><br>
                                <i class="fa-solid fa-envelope" style="color: #8899aa; width:15px;"></i> <?= htmlspecialchars($t['Email'] ?: '-') ?>
                            </div>
                        </td>
                        <td style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($t['Address']) ?>">
                            <?= htmlspecialchars($t['Address'] ?: '-') ?>
                        </td>
                        <td>
                            <?php if(isset($t['IsActive']) && $t['IsActive']): ?>
                                <span class="badge badge-success">Aktif Çalışılıyor</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Pasif (Çalışılmıyor)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if(isset($t['IsActive']) && $t['IsActive']): ?>
                                <a href="?durum_degistir=0&id=<?= $t['Id'] ?>" class="btn btn-warning btn-sm" title="Firmayı Pasife Al" onclick="return confirm('Bu firmayı pasife almak istediğinize emin misiniz?');">
                                    <i class="fa-solid fa-store-slash"></i>
                                </a>
                            <?php else: ?>
                                <a href="?durum_degistir=1&id=<?= $t['Id'] ?>" class="btn btn-success btn-sm" title="Firmayı Aktifleştir">
                                    <i class="fa-solid fa-check"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        endforeach;
                    else:
                    ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding:20px; color:#8899aa;">Henüz sisteme eklenmiş bir tedarikçi bulunmuyor.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once 'footer_admin.php'; ?>