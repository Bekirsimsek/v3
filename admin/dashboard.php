<?php
require_once 'header_admin.php'; // Admin header dosyan
require_once '../db.php';        // Veritabanı bağlantın

// === VERİLERİ ÇEK ===
// 1. Sayaçlar
$toplam_urun = $pdo->query("SELECT COUNT(*) FROM Products WHERE IsActive=1")->fetchColumn();
$kritik_stok = $pdo->query("SELECT COUNT(*) FROM Stocks s JOIN Products p ON s.ProductId = p.Id WHERE s.Quantity <= s.MinStock AND p.IsActive = 1")->fetchColumn();
$bekleyen_siparis = $pdo->query("SELECT COUNT(*) FROM Orders WHERE Status = 'pending'")->fetchColumn();
$toplam_personel = $pdo->query("SELECT COUNT(*) FROM Users u JOIN Roles r ON u.RoleId = r.Id WHERE r.Name IN ('admin','staff') AND u.IsActive = 1")->fetchColumn();

// 2. Tablolar (Son 5 Sipariş)
$son_siparisler = $pdo->query("SELECT o.Id, o.TotalPrice, o.Status, o.OrderAt, CONCAT(u.FName, ' ', u.LName) as Musteri FROM Orders o LEFT JOIN Users u ON o.UserId = u.Id ORDER BY o.OrderAt DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// 3. Tablolar (Kritik Stoktaki İlk 5 Ürün)
$kritik_urunler = $pdo->query("SELECT p.Name, s.Quantity, s.MinStock FROM Stocks s JOIN Products p ON s.ProductId = p.Id WHERE s.Quantity <= s.MinStock AND p.IsActive = 1 LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-content" style="padding: 20px;">
    
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;">
        
        <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-left: 5px solid #ff6600;">
            <div style="color: #888; font-size: 12px; font-weight: bold;">TOPLAM ÜRÜN</div>
            <div style="font-size: 28px; font-weight: bold; margin-top: 5px;"><?= $toplam_urun ?></div>
        </div>

        <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-left: 5px solid #d32f2f;">
            <div style="color: #888; font-size: 12px; font-weight: bold;">KRİTİK STOK</div>
            <div style="font-size: 28px; font-weight: bold; color: #d32f2f; margin-top: 5px;"><?= $kritik_stok ?></div>
        </div>

        <div id="order-card" style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-left: 5px solid #f57f17; transition: 0.3s;">
            <div style="color: #888; font-size: 12px; font-weight: bold;">BEKLEYEN SİPARİŞ</div>
            <div id="order-count" style="font-size: 28px; font-weight: bold; color: #f57f17; margin-top: 5px;"><?= $bekleyen_siparis ?></div>
        </div>

        <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-left: 5px solid #1976d2;">
            <div style="color: #888; font-size: 12px; font-weight: bold;">PERSONEL</div>
            <div style="font-size: 28px; font-weight: bold; margin-top: 5px;"><?= $toplam_personel ?></div>
        </div>

    </div>

    <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px;">
        
        <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
            <h4 style="margin-top: 0; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px;">Son Siparişler</h4>
            <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                <thead>
                    <tr style="text-align: left; color: #888;">
                        <th style="padding: 10px;">ID</th>
                        <th>Müşteri</th>
                        <th>Tutar</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($son_siparisler as $s): ?>
                    <tr style="border-top: 1px solid #eee;">
                        <td style="padding: 10px;">#<?= $s['Id'] ?></td>
                        <td><?= htmlspecialchars($s['Musteri'] ?? 'Misafir') ?></td>
                        <td><?= number_format($s['TotalPrice'], 2) ?> TL</td>
                        <td><span style="background: #fff3e0; color: #f57f17; padding: 3px 8px; border-radius: 5px; font-size: 12px;"><?= $s['Status'] ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
            <h4 style="margin-top: 0; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px; color: #d32f2f;">Kritik Stoktaki Ürünler</h4>
            <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                <thead>
                    <tr style="text-align: left; color: #888;">
                        <th style="padding: 10px;">Ürün</th>
                        <th>Mevcut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($kritik_urunler as $k): ?>
                    <tr style="border-top: 1px solid #eee;">
                        <td style="padding: 10px;"><?= htmlspecialchars($k['Name']) ?></td>
                        <td style="color: #d32f2f; font-weight: bold;"><?= $k['Quantity'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>

</div>

<script>
setInterval(function() {
    fetch('api_siparis_kontrol.php')
    .then(res => res.json())
    .then(data => {
        let el = document.getElementById('order-count');
        let card = document.getElementById('order-card');
        if(parseInt(el.innerText) < data.count) {
            el.innerText = data.count;
            card.style.backgroundColor = '#fff3e0';
            setTimeout(() => { card.style.backgroundColor = '#fff'; }, 2000);
        }
    });
}, 5000);
</script>

<?php require_once 'footer_admin.php'; ?>