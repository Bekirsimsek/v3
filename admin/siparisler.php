<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../db.php';

// --- SİPARİŞ DURUMUNU GÜNCELLEME İŞLEMİ ---
if (isset($_GET['islem']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $islem = $_GET['islem'];
    $yeni_durum = '';

    if ($islem === 'onayla') $yeni_durum = 'processing';     // Hazırlanıyor
    elseif ($islem === 'kargola') $yeni_durum = 'shipped';   // Kargolandı
    elseif ($islem === 'tamamla') $yeni_durum = 'completed'; // Teslim Edildi
    elseif ($islem === 'iptal') $yeni_durum = 'cancelled';   // İptal Edildi

    if ($yeni_durum !== '') {
        $pdo->prepare("UPDATE Orders SET Status = ? WHERE Id = ?")->execute([$yeni_durum, $id]);
    }
    
    header("Location: siparisler.php");
    exit();
}

require_once 'header_admin.php';
?>

<header class="topbar">
    <div class="topbar-left">
        <h1>Müşteri Siparişleri</h1>
        <div class="breadcrumb">Yönetim Paneli / Satış / Siparişler</div>
    </div>
</header>

<div class="page-content">

    <div class="card" style="border-top: 4px solid #ff6600;">
        <div class="card-title">
            <i class="fa-solid fa-boxes-packing" style="color: #ff6600;"></i> Gelen Siparişler
        </div>
        
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sipariş No</th>
                    <th>Tarih</th>
                    <th>Müşteri</th>
                    <th>Adres Kodu</th>
                    <th>Tutar</th>
                    <th>Durum</th>
                    <th>İşlem (Durum Güncelle)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Senin güncel Orders tablona göre SQL sorgusu
                $siparisler = $pdo->query("
                    SELECT o.Id, o.OrderAt, o.TotalPrice, o.Status, o.ShippingAddressId, 
                           CONCAT(u.FName, ' ', u.LName) as CustomerName 
                    FROM Orders o
                    LEFT JOIN Users u ON o.UserId = u.Id
                    ORDER BY o.Id DESC
                ")->fetchAll(PDO::FETCH_ASSOC);

                if($siparisler):
                    foreach($siparisler as $s):
                ?>
                <tr>
                    <td><strong>#ORD-<?= str_pad($s['Id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                    <td><?= date('d.m.Y H:i', strtotime($s['OrderAt'])) ?></td>
                    <td>
                        <i class="fa-solid fa-user" style="color: #8899aa;"></i> 
                        <?= htmlspecialchars($s['CustomerName'] ?: 'Misafir/Bilinmiyor') ?>
                    </td>
                    <td>
                        Adres Kodu: <?= htmlspecialchars($s['ShippingAddressId'] ?: 'Seçilmedi') ?>
                    </td>
                    <td style="font-size: 15px; font-weight: bold; color: #1e2a3a;">
                        <?= number_format($s['TotalPrice'], 2, ',', '.') ?> TL
                    </td>
                    <td>
                        <?php 
                        // Durum Rozetleri
                        if($s['Status'] === 'pending') {
                            echo '<span class="badge badge-warning">Yeni Sipariş</span>';
                        } elseif($s['Status'] === 'processing') {
                            echo '<span class="badge badge-info" style="background-color: #17a2b8;">Hazırlanıyor</span>';
                        } elseif($s['Status'] === 'shipped') {
                            echo '<span class="badge badge-primary" style="background-color: #007bff;">Kargolandı</span>';
                        } elseif($s['Status'] === 'completed') {
                            echo '<span class="badge badge-success">Teslim Edildi</span>';
                        } elseif($s['Status'] === 'cancelled') {
                            echo '<span class="badge badge-danger">İptal Edildi</span>';
                        } else {
                            echo '<span class="badge badge-secondary">' . htmlspecialchars($s['Status']) . '</span>';
                        }
                        ?>
                    </td>
                    <td>
                        <?php if($s['Status'] === 'pending'): ?>
                            <a href="?islem=onayla&id=<?= $s['Id'] ?>" class="btn btn-info btn-sm" title="Hazırlanıyor Olarak İşaretle"><i class="fa-solid fa-box"></i> Onayla</a>
                            <a href="?islem=iptal&id=<?= $s['Id'] ?>" class="btn btn-danger btn-sm" title="İptal Et" onclick="return confirm('Emin misiniz?');"><i class="fa-solid fa-xmark"></i></a>
                        
                        <?php elseif($s['Status'] === 'processing'): ?>
                            <a href="?islem=kargola&id=<?= $s['Id'] ?>" class="btn btn-primary btn-sm" title="Kargoya Verildi"><i class="fa-solid fa-truck-fast"></i> Kargola</a>
                        
                        <?php elseif($s['Status'] === 'shipped'): ?>
                            <a href="?islem=tamamla&id=<?= $s['Id'] ?>" class="btn btn-success btn-sm" title="Müşteriye Teslim Edildi"><i class="fa-solid fa-check-double"></i> Tamamla</a>
                        
                        <?php else: ?>
                            <span style="color: #aaa; font-size: 12px;"><i class="fa-solid fa-lock"></i> Sipariş Kapandı</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php 
                    endforeach;
                else: 
                ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 30px; color: #8899aa;">
                        <i class="fa-solid fa-basket-shopping" style="font-size: 30px; margin-bottom:10px; opacity: 0.5;"></i><br>
                        Henüz hiç müşteri siparişi bulunmuyor.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<?php require_once 'footer_admin.php'; ?>