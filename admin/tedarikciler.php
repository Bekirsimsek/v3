<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../db.php';

// --- 1. DURUM DEĞİŞTİRME İŞLEMİ ---
if (isset($_GET['durum_degistir']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $yeni_durum = (int)$_GET['durum_degistir'];
    $pdo->prepare("UPDATE suppliers SET IsActive = ? WHERE Id = ?")->execute([$yeni_durum, $id]);
    header("Location: tedarikciler.php");
    exit();
}

require_once 'header_admin.php';

$mesaj = '';
$mesajTur = '';

// --- 2. YENİ TEDARİKÇİ EKLEME ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'ekle') {
    $firma_adi = trim($_POST['firma_adi'] ?? '');
    $yetkili = trim($_POST['yetkili'] ?? '');
    $tax_number = trim($_POST['tax_number'] ?? ''); // Yeni Alan
    $telefon = trim($_POST['telefon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $adres = trim($_POST['adres'] ?? '');

    if ($firma_adi !== '' && $tax_number !== '') {
        try {
            // Vergi No Çakışma Kontrolü
            $stmtCheck = $pdo->prepare("SELECT Id FROM suppliers WHERE TaxNumber = ?");
            $stmtCheck->execute([$tax_number]);
            
            if ($stmtCheck->rowCount() > 0) {
                $mesaj = "Hata: <b>$tax_number</b> vergi numarası zaten başka bir tedarikçiye kayıtlı!";
                $mesajTur = "alert-danger";
            } else {
                $stmt = $pdo->prepare("INSERT INTO suppliers (Name, ContactPersonName, TaxNumber, Phone, Email, Address, IsActive) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$firma_adi, $yetkili, $tax_number, $telefon, $email, $adres]);
                $mesaj = "Tedarikçi başarıyla sisteme eklendi!";
                $mesajTur = "alert-success";
            }
        } catch (Exception $e) {
            $mesaj = "Hata: " . $e->getMessage();
            $mesajTur = "alert-danger";
        }
    } else {
        $mesaj = "Lütfen Firma Adı ve Vergi No alanlarını doldurun!";
        $mesajTur = "alert-warning";
    }
}
?>

<div class="page-content">
    <?php if ($mesaj): ?>
        <div class="alert <?= $mesajTur ?>"><?= $mesaj ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-title"><i class="fa-solid fa-plus"></i> Yeni Tedarikçi Ekle</div>
        <form method="POST">
            <input type="hidden" name="islem" value="ekle">
            <div class="form-grid-3">
                <div class="form-group"><label>Firma Adı *</label><input type="text" name="firma_adi" class="form-control" required></div>
                <div class="form-group"><label>Vergi No *</label><input type="text" name="tax_number" class="form-control" required placeholder="Aynı vergi no ile kayıt yapılamaz"></div>
                <div class="form-group"><label>Yetkili Kişi</label><input type="text" name="yetkili" class="form-control"></div>
            </div>
            <div class="form-grid-3" style="margin-top:15px;">
                <div class="form-group"><label>Telefon</label><input type="text" name="telefon" class="form-control"></div>
                <div class="form-group"><label>E-posta</label><input type="email" name="email" class="form-control"></div>
                <div class="form-group"><label>Adres</label><input type="text" name="adres" class="form-control"></div>
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top:20px;"><i class="fa-solid fa-save"></i> Kaydet</button>
        </form>
    </div>

    <div class="card" style="margin-top:25px;">
        <div class="card-title">Kayıtlı Tedarikçiler</div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Firma & Vergi No</th>
                    <th>Yetkili</th>
                    <th>İletişim</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $tedarikciler = $pdo->query("SELECT * FROM suppliers ORDER BY Id DESC")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($tedarikciler as $t):
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($t['Name']) ?></strong><br><small style="color:#888">VN: <?= htmlspecialchars($t['TaxNumber'] ?: '-') ?></small></td>
                    <td><?= htmlspecialchars($t['ContactPersonName'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($t['Phone']) ?><br><?= htmlspecialchars($t['Email']) ?></td>
                    <td><span class="badge <?= $t['IsActive'] ? 'badge-success' : 'badge-danger' ?>"><?= $t['IsActive'] ? 'Aktif' : 'Pasif' ?></span></td>
                    <td>
                        <a href="?durum_degistir=<?= $t['IsActive'] ? 0 : 1 ?>&id=<?= $t['Id'] ?>" class="btn <?= $t['IsActive'] ? 'btn-warning' : 'btn-success' ?> btn-sm">
                            <i class="fa-solid <?= $t['IsActive'] ? 'fa-store-slash' : 'fa-check' ?>"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once 'footer_admin.php'; ob_end_flush(); ?>