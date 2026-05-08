<?php
session_start();
require_once 'db.php';
require_once 'header.php';

// Sepet işlemleri (Silme vb.)
if (isset($_GET['islem'])) {
    if ($_GET['islem'] == 'sepeti_bosalt') unset($_SESSION['sepet']);
    if ($_GET['islem'] == 'sil' && isset($_GET['id'])) unset($_SESSION['sepet'][(int)$_GET['id']]);
    header("Location: sepet.php");
    exit();
}

$genelToplam = 0;
$sepetUrunleri = [];

if (!empty($_SESSION['sepet'])) {
    $ids = array_keys($_SESSION['sepet']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    // Senin Products tablandan fiyat ve isim çekiyoruz
    $stmt = $pdo->prepare("SELECT Id, Name, Price, ImageUrl FROM Products WHERE Id IN ($placeholders)");
    $stmt->execute($ids);
    $sepetUrunleri = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<div class="container" style="margin-top:30px;">
    <h2>Sepetim</h2>
    <?php if ($sepetUrunleri): ?>
        <table class="admin-table"> <thead>
                <tr>
                    <th>Ürün</th>
                    <th>Adet</th>
                    <th>Birim Fiyat</th>
                    <th>Toplam</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sepetUrunleri as $urun): 
                    $adet = $_SESSION['sepet'][$urun['Id']];
                    $toplam = $urun['Price'] * $adet;
                    $genelToplam += $toplam;
                ?>
                <tr>
                    <td><?= htmlspecialchars($urun['Name']) ?></td>
                    <td><?= $adet ?></td>
                    <td><?= number_format($urun['Price'], 2) ?> TL</td>
                    <td><?= number_format($toplam, 2) ?> TL</td>
                    <td><a href="?islem=sil&id=<?= $urun['Id'] ?>" class="btn btn-danger btn-sm">Kaldır</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div style="text-align:right; margin-top:20px;">
            <h3>Genel Toplam: <?= number_format($genelToplam, 2) ?> TL</h3>
            <a href="odeme.php" class="btn btn-success" style="padding:15px 30px;">Siparişi Tamamla</a>
        </div>
    <?php else: ?>
        <p>Sepetiniz boş.</p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>