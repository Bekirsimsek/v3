<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../db.php';

// --- 1. SİPARİŞİ TAMAMLA VE STOĞU ARTIR ---
if (isset($_GET['islem']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $islem = $_GET['islem'];

    if ($islem === 'tamamla') {
        try {
            $pdo->beginTransaction();
            
            // 1. Sipariş Durumunu Güncelle
            $pdo->prepare("UPDATE purchaseorders SET Status = 'received' WHERE Id = ?")->execute([$id]);
            
            // 2. Siparişteki Ürünleri Bul
            $stmtUrunler = $pdo->prepare("SELECT ProductId, OrderedQty FROM purchaseorderproducts WHERE PurchaseOrderId = ?");
            $stmtUrunler->execute([$id]);
            $urunler_listesi = $stmtUrunler->fetchAll(PDO::FETCH_ASSOC);

            // 3. Teslim Alınan Miktarı ve Stocks Tablosunu Güncelle
            foreach ($urunler_listesi as $u) {
                $pdo->prepare("UPDATE purchaseorderproducts SET ReceivedQty = OrderedQty WHERE PurchaseOrderId = ? AND ProductId = ?")->execute([$id, $u['ProductId']]);
                
                // Stok var mı kontrol et, varsa ekle yoksa oluştur
                $stmtStock = $pdo->prepare("INSERT INTO stocks (ProductId, Quantity) VALUES (?, ?) ON DUPLICATE KEY UPDATE Quantity = Quantity + VALUES(Quantity)");
                $stmtStock->execute([$u['ProductId'], $u['OrderedQty']]);
            }
            
            $pdo->commit();
            $_SESSION['flash_mesaj'] = "Sipariş teslim alındı, stoklar güncellendi!";
            $_SESSION['flash_tur'] = "alert-success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_mesaj'] = "Hata: " . $e->getMessage();
            $_SESSION['flash_tur'] = "alert-danger";
        }
    } elseif ($islem === 'iptal') {
        $pdo->prepare("UPDATE purchaseorders SET Status = 'cancelled' WHERE Id = ?")->execute([$id]);
        $_SESSION['flash_mesaj'] = "Sipariş iptal edildi.";
        $_SESSION['flash_tur'] = "alert-warning";
    }
    header("Location: tedarik_siparisleri.php");
    exit();
}

require_once 'header_admin.php';

// Flash Mesajları Göster
$mesaj = ''; $mesajTur = '';
if (isset($_SESSION['flash_mesaj'])) {
    $mesaj = $_SESSION['flash_mesaj']; $mesajTur = $_SESSION['flash_tur'];
    unset($_SESSION['flash_mesaj'], $_SESSION['flash_tur']);
}

// Yeni Sipariş Kaydı (Buradaki INSERT kısımlarını kendi tablo isimlerine (küçük harf) göre jiletledim)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'ekle') {
    $tid = (int)$_POST['tedarikci_id'];
    $uid = (int)$_POST['urun_id'];
    $qty = (int)$_POST['miktar'];
    $cost = (float)$_POST['maliyet'];
    $kid = $_SESSION['user_id'] ?? 1;

    try {
        $pdo->beginTransaction();
        $stmtPO = $pdo->prepare("INSERT INTO purchaseorders (SupplierId, CreatedByUserId, Status, TotalAmount) VALUES (?, ?, 'pending', ?)");
        $stmtPO->execute([$tid, $kid, ($qty * $cost)]);
        $lastId = $pdo->lastInsertId();

        $stmtPOP = $pdo->prepare("INSERT INTO purchaseorderproducts (PurchaseOrderId, ProductId, OrderedQty, ReceivedQty, UnitCost) VALUES (?, ?, ?, 0, ?)");
        $stmtPOP->execute([$lastId, $uid, $qty, $cost]);
        $pdo->commit();
        header("Location: tedarik_siparisleri.php"); exit();
    } catch(Exception $e) { $pdo->rollBack(); die($e->getMessage()); }
}
?>

<div class="page-content">
    <?php if ($mesaj): ?><div class="alert <?= $mesajTur ?>"><?= $mesaj ?></div><?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
        <div class="card">
            <div class="card-title">Mal Alımı Yap</div>
            <form method="POST">
                <input type="hidden" name="islem" value="ekle">
                <div class="form-group"><label>Tedarikçi</label>
                    <select name="tedarikci_id" class="form-control" required>
                        <option value="">Seçiniz...</option>
                        <?php foreach($pdo->query("SELECT Id, Name FROM suppliers WHERE IsActive=1")->fetchAll() as $t): ?>
                            <option value="<?= $t['Id'] ?>"><?= $t['Name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Ürün</label>
                    <select name="urun_id" class="form-control" required>
                        <option value="">Seçiniz...</option>
                        <?php foreach($pdo->query("SELECT Id, Name, SKU FROM products WHERE IsActive=1")->fetchAll() as $u): ?>
                            <option value="<?= $u['Id'] ?>">[<?= $u['SKU'] ?>] <?= $u['Name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-grid-2">
                    <div class="form-group"><label>Adet</label><input type="number" name="miktar" class="form-control" value="10"></div>
                    <div class="form-group"><label>Birim Maliyet</label><input type="number" step="0.01" name="maliyet" class="form-control" value="0.00"></div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%; margin-top:15px;">Siparişi Oluştur</button>
            </form>
        </div>
        <div class="card" style="background: #fff8e1; border-left: 5px solid #f57f17;">
            <div class="card-title" style="color: #f57f17;"><i class="fa-solid fa-circle-info"></i> Önemli Not</div>
            <p>Tedarik siparişini "Teslim Alındı" olarak işaretlediğinizde, ürün miktarları <b>stocks</b> tablosuna otomatik olarak eklenecektir.</p>
        </div>
    </div>

    <div class="card" style="margin-top: 20px;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>No</th><th>Tarih</th><th>Tedarikçi</th><th>Ürün</th><th>Miktar</th><th>Tutar</th><th>Durum</th><th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT po.*, s.Name as SN, p.Name as PN, pop.OrderedQty, pop.ReceivedQty, CONCAT(u.FName,' ',u.LName) as UN 
                        FROM purchaseorders po 
                        JOIN suppliers s ON po.SupplierId = s.Id 
                        JOIN purchaseorderproducts pop ON po.Id = pop.PurchaseOrderId 
                        JOIN products p ON pop.ProductId = p.Id 
                        LEFT JOIN users u ON po.CreatedByUserId = u.Id ORDER BY po.Id DESC";
                foreach($pdo->query($sql)->fetchAll() as $s):
                ?>
                <tr>
                    <td>#PO-<?= str_pad($s['Id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td><?= date('d.m.Y', strtotime($s['CreatedAt'])) ?></td>
                    <td><?= $s['SN'] ?></td>
                    <td><?= $s['PN'] ?></td>
                    <td><b>+<?= $s['OrderedQty'] ?></b></td>
                    <td><?= number_format($s['TotalAmount'], 2) ?> TL</td>
                    <td>
                        <?php if($s['Status'] == 'pending'): ?><span class="badge badge-warning">Bekliyor</span>
                        <?php elseif($s['Status'] == 'received'): ?><span class="badge badge-success">Teslim Alındı</span>
                        <?php else: ?><span class="badge badge-danger">İptal</span><?php endif; ?>
                    </td>
                    <td>
                        <?php if($s['Status'] == 'pending'): ?>
                            <a href="?islem=tamamla&id=<?= $s['Id'] ?>" class="btn btn-success btn-sm" onclick="return confirm('Stok artırılsın mı?');"><i class="fa-solid fa-box-open"></i></a>
                            <a href="?islem=iptal&id=<?= $s['Id'] ?>" class="btn btn-danger btn-sm"><i class="fa-solid fa-xmark"></i></a>
                        <?php else: ?>
                            <small style="color:#ccc">Kapalı</small>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once 'footer_admin.php'; ob_end_flush(); ?>