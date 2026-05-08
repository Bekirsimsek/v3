<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../db.php';

// --- FLASH MESAJ KONTROLÜ ---
$mesaj = '';
$mesajTur = '';
if (isset($_SESSION['flash_mesaj'])) {
    $mesaj = $_SESSION['flash_mesaj'];
    $mesajTur = $_SESSION['flash_tur'];
    unset($_SESSION['flash_mesaj'], $_SESSION['flash_tur']); 
}

// --- 1. SİPARİŞ DURUMU GÜNCELLEME VE OTOMATİK STOK ARTIŞI ---
if (isset($_GET['islem']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $islem = $_GET['islem'];

    if ($islem === 'tamamla') {
        try {
            $pdo->beginTransaction();
            
            // ÇÖZÜM: 'delivered' yerine 'completed' yazıyoruz
            $pdo->prepare("UPDATE PurchaseOrders SET Status = 'received' WHERE Id = ?")->execute([$id]);
            
            // Siparişin içindeki ürünleri bul
            $urunler_sorgu = $pdo->prepare("SELECT ProductId, OrderedQty FROM PurchaseOrderProducts WHERE PurchaseOrderId = ?");
            $urunler_sorgu->execute([$id]);
            $siparis_urunleri = $urunler_sorgu->fetchAll(PDO::FETCH_ASSOC);

            // Teslim Alınan miktarı ve Stoğu güncelle
            foreach ($siparis_urunleri as $u) {
                $pdo->prepare("UPDATE PurchaseOrderProducts SET ReceivedQty = ? WHERE PurchaseOrderId = ? AND ProductId = ?")
                    ->execute([$u['OrderedQty'], $id, $u['ProductId']]);
                
                $pdo->prepare("UPDATE Stocks SET Quantity = Quantity + ? WHERE ProductId = ?")
                    ->execute([$u['OrderedQty'], $u['ProductId']]);
            }
            
            $pdo->commit();
            $_SESSION['flash_mesaj'] = "Harika! Ürünler teslim alındı ve stoklar otomatik artırıldı.";
            $_SESSION['flash_tur'] = "alert-success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_mesaj'] = "SİSTEM HATASI: " . $e->getMessage();
            $_SESSION['flash_tur'] = "alert-danger";
        }
    } elseif ($islem === 'iptal') {
        try {
            $pdo->prepare("UPDATE PurchaseOrders SET Status = 'cancelled' WHERE Id = ?")->execute([$id]);
            $_SESSION['flash_mesaj'] = "Sipariş başarıyla iptal edildi.";
            $_SESSION['flash_tur'] = "alert-warning";
        } catch (Exception $e) {
            $_SESSION['flash_mesaj'] = "İptal Hatası: " . $e->getMessage();
            $_SESSION['flash_tur'] = "alert-danger";
        }
    }
    
    header("Location: tedarik_siparisleri.php");
    exit();
}

require_once 'header_admin.php';

// --- 2. YENİ TEDARİK SİPARİŞİ OLUŞTURMA ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'ekle') {
    $tedarikci_id = (int)$_POST['tedarikci_id'];
    $urun_id      = (int)$_POST['urun_id'];
    $miktar       = (int)$_POST['miktar'];
    $maliyet      = (float)$_POST['maliyet'];
    
    $kullanici_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1; 
    $toplam_tutar = $miktar * $maliyet;

    if ($tedarikci_id > 0 && $urun_id > 0 && $miktar > 0) {
        try {
            $pdo->beginTransaction();

            $stmtPO = $pdo->prepare("INSERT INTO PurchaseOrders (SupplierId, CreatedByUserId, Status, TotalAmount) VALUES (?, ?, 'pending', ?)");
            $stmtPO->execute([$tedarikci_id, $kullanici_id, $toplam_tutar]);
            $yeni_siparis_id = $pdo->lastInsertId();

            $stmtPOP = $pdo->prepare("INSERT INTO PurchaseOrderProducts (PurchaseOrderId, ProductId, OrderedQty, ReceivedQty, UnitCost) VALUES (?, ?, ?, 0, ?)");
            $stmtPOP->execute([$yeni_siparis_id, $urun_id, $miktar, $maliyet]);

            $pdo->commit();
            $_SESSION['flash_mesaj'] = "Sipariş toptancıya geçildi! Durumu: Bekliyor.";
            $_SESSION['flash_tur'] = "alert-warning";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_mesaj'] = "Kayıt Hatası: " . $e->getMessage();
            $_SESSION['flash_tur'] = "alert-danger";
        }
        header("Location: tedarik_siparisleri.php");
        exit();
    }
}

// Dropdown Verileri
$tedarikciler = $pdo->query("SELECT Id, Name FROM Suppliers WHERE IsActive = 1 ORDER BY Name ASC")->fetchAll(PDO::FETCH_ASSOC);
$urunler = $pdo->query("SELECT Id, Name, SKU FROM Products WHERE IsActive = 1 ORDER BY Name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<header class="topbar">
    <div class="topbar-left">
        <h1>Tedarik Siparişleri</h1>
        <div class="breadcrumb">Yönetim Paneli / Tedarik / Siparişler</div>
    </div>
</header>

<div class="page-content">

    <?php if ($mesaj): ?>
        <div class="alert <?= $mesajTur ?>"><?= $mesaj ?></div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
        
        <div class="card">
            <div class="card-title"><i class="fa-solid fa-cart-plus" style="color: #ff6600;"></i> Mal Alımı Yap</div>
            <form method="POST">
                <input type="hidden" name="islem" value="ekle">
                
                <div class="form-group">
                    <label>Tedarikçi (Toptancı)</label>
                    <select name="tedarikci_id" class="form-control" required>
                        <option value="">Seçiniz...</option>
                        <?php foreach($tedarikciler as $t): ?>
                            <option value="<?= $t['Id'] ?>"><?= htmlspecialchars($t['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Sipariş Edilecek Ürün</label>
                    <select name="urun_id" class="form-control" required>
                        <option value="">Seçiniz...</option>
                        <?php foreach($urunler as $u): ?>
                            <option value="<?= $u['Id'] ?>">[<?= htmlspecialchars($u['SKU']) ?>] <?= htmlspecialchars($u['Name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Sipariş Adedi</label>
                        <input type="number" name="miktar" class="form-control" min="1" value="10" required>
                    </div>
                    <div class="form-group">
                        <label>Birim Maliyeti (TL)</label>
                        <input type="number" step="0.01" name="maliyet" class="form-control" value="0.00" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fa-solid fa-paper-plane"></i> Siparişi Oluştur
                </button>
            </form>
        </div>

        <div class="card" style="background: #fff8e1; border-left: 5px solid #f57f17;">
            <div class="card-title" style="color: #f57f17;"><i class="fa-solid fa-circle-info"></i> Sistem Nasıl Çalışır?</div>
            <p style="color: #5a7a99; line-height: 1.6;">
                1. Toptancınıza sipariş geçtiğinizde sipariş <b>"Bekliyor"</b> statüsüne girer.<br><br>
                2. Toptancı malları getirdiğinde tablodan <b>"Teslim Alındı"</b> butonuna basmalısınız.<br><br>
                3. Teslim aldığınız an, sistem o ürünün miktarını <b>Stocks</b> tablonuzdaki mevcut stoğunuzun üzerine ekler.
            </p>
        </div>
    </div>

    <div class="card" style="margin-top: 20px;">
        <div class="card-title"><i class="fa-solid fa-list-check"></i> Sipariş Geçmişi</div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sipariş No</th>
                    <th>Tarih</th>
                    <th>Toptancı</th>
                    <th>Ürün</th>
                    <th>İstenen</th>
                    <th>Gelen</th>
                    <th>Toplam Tutar</th>
                    <th>Oluşturan</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $siparisler = $pdo->query("
                    SELECT po.Id, po.CreatedAt, po.Status, po.TotalAmount, 
                           s.Name as SupplierName, p.Name as ProductName, 
                           pop.OrderedQty, pop.ReceivedQty,
                           CONCAT(u.FName, ' ', u.LName) as PersonelAdSoyad
                    FROM PurchaseOrders po
                    JOIN Suppliers s ON po.SupplierId = s.Id
                    JOIN PurchaseOrderProducts pop ON po.Id = pop.PurchaseOrderId
                    JOIN Products p ON pop.ProductId = p.Id
                    LEFT JOIN Users u ON po.CreatedByUserId = u.Id
                    ORDER BY po.Id DESC
                ")->fetchAll(PDO::FETCH_ASSOC);

                foreach($siparisler as $s):
                ?>
                <tr>
                    <td>#PO-<?= str_pad($s['Id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td><?= date('d.m.Y H:i', strtotime($s['CreatedAt'])) ?></td>
                    <td><strong><?= htmlspecialchars($s['SupplierName']) ?></strong></td>
                    <td><?= htmlspecialchars($s['ProductName']) ?></td>
                    <td style="font-weight: bold;">+<?= $s['OrderedQty'] ?></td>
                    <td style="color: #1e2a3a;"><?= $s['ReceivedQty'] ?></td>
                    <td><?= number_format($s['TotalAmount'], 2, ',', '.') ?> TL</td>
                    
                    <td>
                        <span style="font-size: 13px; color: #5a7a99;">
                            <i class="fa-solid fa-user-tie"></i> <?= htmlspecialchars($s['PersonelAdSoyad'] ?? 'Bilinmiyor') ?>
                        </span>
                    </td>

                    <td>
                        <?php if($s['Status'] === 'pending'): ?>
                            <span class="badge badge-warning">Bekliyor</span>
                        <?php elseif($s['Status'] === 'received'): ?>
    <span class="badge badge-success">Teslim Alındı</span>
                        <?php elseif($s['Status'] === 'cancelled'): ?>
                            <span class="badge badge-danger">İptal Edildi</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($s['Status'] === 'pending'): ?>
                            <a href="?islem=tamamla&id=<?= $s['Id'] ?>" class="btn btn-success btn-sm" title="Teslim Al ve Stoğa Ekle" onclick="return confirm('Ürünleri teslim aldınız mı? Stok miktarı artırılacaktır.');">
                                <i class="fa-solid fa-box-open"></i>
                            </a>
                            <a href="?islem=iptal&id=<?= $s['Id'] ?>" class="btn btn-danger btn-sm" title="Siparişi İptal Et" onclick="return confirm('İptal etmek istiyor musunuz?');">
                                <i class="fa-solid fa-xmark"></i>
                            </a>
                        <?php else: ?>
                            <span style="color:#ccc; font-size: 12px;"><i class="fa-solid fa-lock"></i> Kapalı</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

<?php require_once 'footer_admin.php'; ?>