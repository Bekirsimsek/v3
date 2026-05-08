<?php
// Güvenlik ve oturum işlemleri
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../db.php';

// --- 1. KULLANICI DURUMU GÜNCELLEME (AKTİF/PASİF) ---
if (isset($_GET['durum_degistir']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $yeni_durum = (int)$_GET['durum_degistir'];
    
    // Güvenlik Önlemi: Yönetici yanlışlıkla kendi hesabını kapatmasın!
    if ($id === (int)$_SESSION['user_id']) {
        header("Location: kullanicilar.php?hata=kendini_kapatamazsin");
        exit();
    }
    
    $pdo->prepare("UPDATE Users SET IsActive = ? WHERE Id = ?")->execute([$yeni_durum, $id]);
    header("Location: kullanicilar.php");
    exit();
}

require_once 'header_admin.php';

$mesaj = '';
$mesajTur = '';

// Kendi kendini kapatma hatası
if (isset($_GET['hata']) && $_GET['hata'] === 'kendini_kapatamazsin') {
    $mesaj = "Güvenlik İhlali: Kendi oturumunuzu pasife alamazsınız!";
    $mesajTur = "alert-danger";
}

// --- 2. YENİ KULLANICI / PERSONEL EKLEME ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'ekle') {
    $fname   = trim($_POST['fname']);
    $lname   = trim($_POST['lname']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $sifre   = trim($_POST['password']);
    $role_id = (int)$_POST['role_id'];

    $kontrol = $pdo->prepare("SELECT Id FROM Users WHERE Email = ?");
    $kontrol->execute([$email]);
    
    if ($kontrol->rowCount() > 0) {
        $mesaj = "Hata: Bu e-posta adresi sistemde zaten kayıtlı!";
        $mesajTur = "alert-warning";
    } else {
        $hashli_sifre = password_hash($sifre, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO Users (RoleId, FName, LName, Email, Phone, Password_hash, IsActive) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$role_id, $fname, $lname, $email, $phone, $hashli_sifre]);
            $mesaj = "Kullanıcı başarıyla eklendi ve yetkilendirildi!";
            $mesajTur = "alert-success";
        } catch (Exception $e) {
            $mesaj = "Kayıt Hatası: " . $e->getMessage();
            $mesajTur = "alert-danger";
        }
    }
}

// Rolleri Veritabanından Çek
$roller = [];
try {
    $roller = $pdo->query("SELECT * FROM Roles ORDER BY Id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $roller = [
        ['Id' => 1, 'Name' => 'admin'],
        ['Id' => 2, 'Name' => 'staff'],
        ['Id' => 3, 'Name' => 'customer']
    ];
}

// --- 3. ARAMA (FİLTRELEME) MANTIĞI ---
$arama_mail = isset($_GET['arama']) ? trim($_GET['arama']) : '';
$where_kodu = "";
$parametreler = [];

if ($arama_mail !== '') {
    // Eğer arama yapıldıysa, e-posta adresinde o kelimeyi arayan SQL kodu ekle
    $where_kodu = " WHERE u.Email LIKE ? ";
    $parametreler[] = "%" . $arama_mail . "%";
}
?>

<header class="topbar">
    <div class="topbar-left">
        <h1>Kullanıcı ve Personel Yönetimi</h1>
        <div class="breadcrumb">Yönetim Paneli / Yönetim / Kullanıcılar</div>
    </div>
</header>

<div class="page-content">

    <?php if ($mesaj): ?>
        <div class="alert <?= $mesajTur ?>"><?= $mesaj ?></div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
        
        <div class="card">
            <div class="card-title"><i class="fa-solid fa-user-plus" style="color: #ff6600;"></i> Yeni Personel Ekle</div>
            <form method="POST">
                <input type="hidden" name="islem" value="ekle">
                <div class="form-grid-2">
                    <div class="form-group"><label>Ad</label><input type="text" name="fname" class="form-control" required></div>
                    <div class="form-group"><label>Soyad</label><input type="text" name="lname" class="form-control" required></div>
                </div>
                <div class="form-group">
                    <label>E-posta Adresi</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-grid-2">
                    <div class="form-group"><label>Telefon</label><input type="text" name="phone" class="form-control"></div>
                    <div class="form-group"><label>Şifre</label><input type="password" name="password" class="form-control" required></div>
                </div>
                <div class="form-group">
                    <label>Yetki (Rol)</label>
                    <select name="role_id" class="form-control" required>
                        <option value="">Seçiniz...</option>
                        <?php foreach($roller as $r): ?>
                            <option value="<?= $r['Id'] ?>"><?= strtoupper($r['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;"><i class="fa-solid fa-save"></i> Kaydet</button>
            </form>
        </div>

        <div class="card">
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 15px;">
                <div class="card-title" style="margin:0; border:none; padding:0;"><i class="fa-solid fa-users" style="color: #1e2a3a;"></i> Sistemdeki Kullanıcılar</div>
                
                <form method="GET" style="display: flex; gap: 10px; width: 350px;">
                    <input type="text" name="arama" class="form-control" placeholder="E-posta ile ara..." value="<?= htmlspecialchars($arama_mail) ?>" style="margin-bottom: 0;">
                    <button type="submit" class="btn btn-primary" style="padding: 10px 15px;"><i class="fa-solid fa-magnifying-glass"></i></button>
                    <?php if($arama_mail): ?>
                        <a href="kullanicilar.php" class="btn btn-danger" style="padding: 10px 15px; text-decoration: none;" title="Aramayı Temizle"><i class="fa-solid fa-xmark"></i></a>
                    <?php endif; ?>
                </form>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Ad Soyad</th>
                        <th>İletişim Bilgisi</th>
                        <th>Kayıt Tarihi</th>
                        <th>Yetki</th>
                        <th>Durum</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Dinamik Arama Sorgusu (Arama varsa LIKE kodunu ekler, yoksa tümünü çeker)
                    $sorgu = "SELECT u.*, r.Name as RoleName FROM Users u LEFT JOIN Roles r ON u.RoleId = r.Id " . $where_kodu . " ORDER BY u.Id DESC";
                    
                    $stmtList = $pdo->prepare($sorgu);
                    $stmtList->execute($parametreler);
                    $kullanicilar = $stmtList->fetchAll(PDO::FETCH_ASSOC);

                    if($kullanicilar):
                        foreach($kullanicilar as $k):
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($k['FName'] . ' ' . $k['LName']) ?></strong>
                            <?php if($k['Id'] === (int)$_SESSION['user_id']): ?>
                                <span style="font-size: 10px; color: #ff6600; margin-left: 5px;">(Siz)</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size: 13px;">
                            <i class="fa-solid fa-envelope" style="color: #8899aa;"></i> <?= htmlspecialchars($k['Email']) ?><br>
                            <i class="fa-solid fa-phone" style="color: #8899aa;"></i> <?= htmlspecialchars($k['Phone'] ?: '-') ?>
                        </td>
                        <td><?= date('d.m.Y', strtotime($k['CreateAt'])) ?></td>
                        <td>
                            <?php 
                            $rol_ismi = strtolower($k['RoleName'] ?? 'Bilinmiyor');
                            if($rol_ismi === 'admin') echo '<span class="badge badge-danger">Admin</span>';
                            elseif($rol_ismi === 'staff') echo '<span class="badge badge-warning">Personel</span>';
                            else echo '<span class="badge badge-info">Müşteri</span>';
                            ?>
                        </td>
                        <td>
                            <?php if($k['IsActive']): ?>
                                <span class="badge badge-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Engelli</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($k['Id'] !== (int)$_SESSION['user_id']): ?>
                                <?php if($k['IsActive']): ?>
                                    <a href="?durum_degistir=0&id=<?= $k['Id'] ?>" class="btn btn-warning btn-sm" title="Hesabı Engelle" onclick="return confirm('Bu kişinin sisteme girişini engellemek istiyor musunuz?');">
                                        <i class="fa-solid fa-ban"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="?durum_degistir=1&id=<?= $k['Id'] ?>" class="btn btn-success btn-sm" title="Hesabı Aktifleştir">
                                        <i class="fa-solid fa-check"></i>
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color:#ccc; font-size:12px;"><i class="fa-solid fa-shield"></i> Koruma</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        endforeach; 
                    else: 
                    ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 20px; color: #8899aa;">
                                Aradığınız e-posta adresine ait bir kullanıcı bulunamadı.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<?php require_once 'footer_admin.php'; ?>