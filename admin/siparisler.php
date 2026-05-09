<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../db.php';

// --- 1. SİPARİŞ DURUMU GÜNCELLEME İŞLEMİ ---
if (isset($_GET['islem']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $islem = $_GET['islem'];
    $yeni_durum = '';

    // Senin SQL CHECK kısıtlamalarına tam uyumlu durumlar
    if ($islem === 'onayla') $yeni_durum = 'confirmed';
    elseif ($islem === 'kargola') $yeni_durum = 'shipped';
    elseif ($islem === 'tamamla') $yeni_durum = 'delivered';
    elseif ($islem === 'iptal') $yeni_durum = 'cancelled';

    if ($yeni_durum !== '') {
        $stmt = $pdo->prepare("UPDATE Orders SET Status = ?, UpdatedAt = NOW() WHERE Id = ?");
        $stmt->execute([$yeni_durum, $id]);
    }
    
    header("Location: siparisler.php");
    exit();
}

require_once 'header_admin.php';

// --- 2. İSTATİSTİKLERİ ÇEKME ---
$stats = [
    'pending'   => $pdo->query("SELECT COUNT(*) FROM Orders WHERE Status = 'pending'")->fetchColumn(),
    'confirmed' => $pdo->query("SELECT COUNT(*) FROM Orders WHERE Status = 'confirmed'")->fetchColumn(),
    'shipped'   => $pdo->query("SELECT COUNT(*) FROM Orders WHERE Status = 'shipped'")->fetchColumn(),
    'total'     => $pdo->query("SELECT SUM(TotalPrice) FROM Orders WHERE Status != 'cancelled'")->fetchColumn()
];
?>

<header class="topbar">
    <div class="topbar-left">
        <h1>Sipariş Yönetimi</h1>
        <div class="breadcrumb">Yönetim Paneli / Satış / Tüm Siparişler</div>
    </div>
</header>

<div class="page-content">

    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;">
        <div class="card" style="border-left: 5px solid #ffc107; padding: 20px;">
            <small style="color: #8899aa;">Bekleyen</small>
            <h2 style="margin: 5px 0;"><?= $stats['pending'] ?></h2>
        </div>
        <div class="card" style="border-left: 5px solid #17a2b8; padding: 20px;">
            <small style="color: #8899aa;">Onaylanan</small>
            <h2 style="margin: 5px 0;"><?= $stats['confirmed'] ?></h2>
        </div>
        <div class="card" style="border-left: 5px solid #007bff; padding: 20px;">
            <small style="color: #8899aa;">Kargodakiler</small>
            <h2 style="margin: 5px 0;"><?= $stats['shipped'] ?></h2>
        </div>
        <div class="card" style="border-left: 5px solid #28a745; padding: 20px;">
            <small style="color: #8899aa;">Toplam Ciro</small>
            <h2 style="margin: 5px 0;"><?= number_format($stats['total'], 2, ',', '.') ?> TL</h2>
        </div>
    </div>

    <div class="card">
        <div class="card-title">
            <i class="fa-solid fa-list-ul" style="color: #ff6600;"></i> Gelen Sipariş Detayları
        </div>
        
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sipariş No</th>
                    <th>Müşteri</th>
                    <th>Teslimat Adresi</th>
                    <th>Ödeme / Kanal</th>
                    <th>Tutar</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Gelişmiş JOIN sorgusu
                $siparisler = $pdo->query("
                    SELECT 
                        o.*, 
                        CONCAT(u.FName, ' ', u.LName) as CustomerName,
                        a.Name as AdresBasligi, a.Street, a.City, a.District,
                        p.PaymentMethod, p.Status as PaymentStatus
                    FROM Orders o
                    LEFT JOIN Users u ON o.UserId = u.Id
                    LEFT JOIN Addresses a ON o.ShippingAddressId = a.Id
                    LEFT JOIN Payments p ON o.Id = p.OrderId
                    ORDER BY o.Id DESC
                ")->fetchAll(PDO::FETCH_ASSOC);

                if($siparisler):
                    foreach($siparisler as $s):
                ?>
                <tr>
                    <td>
                        <strong>#ORD-<?= str_pad($s['Id'], 5, '0', STR_PAD_LEFT) ?></strong><br>
                        <small style="color:#8899aa;"><?= date('d.m.Y H:i', strtotime($s['OrderAt'])) ?></small>
                    </td>
                    <td>
                        <i class="fa-solid fa-user-circle"></i> <?= htmlspecialchars($s['CustomerName'] ?? 'Misafir') ?>
                    </td>
                    <td style="max-width: 250px; font-size: 13px;">
                        <?php if($s['ShippingAddressId']): ?>
                            <strong><?= htmlspecialchars($s['AdresBasligi']) ?></strong><br>
                            <?= htmlspecialchars($s['Street']) ?> <?= htmlspecialchars($s['District']) ?>/<?= htmlspecialchars($s['City']) ?>
                        <?php else: ?>
                            <span style="color:#dc3545;">Adres Seçilmedi</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span style="display:block; font-weight:600;">
                            <i class="fa-solid fa-wallet"></i> <?= $s['PaymentMethod'] == 'cash' ? 'Kapıda Nakit' : 'Kapıda Kart' ?>
                        </span>
                        <small class="badge" style="background:#eee; color:#666;"><?= strtoupper($s['Channel']) ?></small>
                    </td>
                    <td style="font-weight: bold; color: #1e2a3a;">
                        <?= number_format($s['TotalPrice'], 2, ',', '.') ?> TL
                    </td>
                    <td>
                        <?php 
                        $status_map = [
                            'pending'   => ['Bekliyor', '#ffc107'],
                            'confirmed' => ['Onaylandı', '#17a2b8'],
                            'shipped'   => ['Kargoda', '#007bff'],
                            'delivered' => ['Teslim Edildi', '#28a745'],
                            'cancelled' => ['İptal Edildi', '#dc3545']
                        ];
                        $curr = $status_map[$s['Status']] ?? ['Bilinmiyor', '#6c757d'];
                        ?>
                        <span class="badge" style="background: <?= $curr[1] ?>; color: white;"><?= $curr[0] ?></span>
                    </td>
                    <td>
                        <div style="display: flex; gap: 5px;">
                            <?php if($s['Status'] === 'pending'): ?>
                                <a href="?islem=onayla&id=<?= $s['Id'] ?>" class="btn btn-success btn-sm" title="Onayla"><i class="fa-solid fa-check"></i></a>
                                <a href="?islem=iptal&id=<?= $s['Id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('İptal edilsin mi?');"><i class="fa-solid fa-xmark"></i></a>
                            
                            <?php elseif($s['Status'] === 'confirmed'): ?>
                                <a href="?islem=kargola&id=<?= $s['Id'] ?>" class="btn btn-primary btn-sm" title="Kargola"><i class="fa-solid fa-truck-fast"></i></a>
                            
                            <?php elseif($s['Status'] === 'shipped'): ?>
                                <a href="?islem=tamamla&id=<?= $s['Id'] ?>" class="btn btn-dark btn-sm" title="Teslim Edildi"><i class="fa-solid fa-house-chimney-check"></i></a>
                            <?php endif; ?>
                            <a href="siparis_detay.php?id=<?= $s['Id'] ?>" class="btn btn-info btn-sm" title="Detay"><i class="fa-solid fa-eye"></i></a>
                        </div>
                    </td>
                </tr>
                <?php 
                    endforeach;
                else: 
                ?>
                <tr><td colspan="7" style="text-align:center; padding:50px;">Sipariş bulunamadı.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer_admin.php'; ?>