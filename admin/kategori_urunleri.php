<?php
ob_start();
session_start();
require_once '../db.php';

$kat_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Kategori adını bul
$stmtKat = $pdo->prepare("SELECT Name FROM categories WHERE Id=?");
$stmtKat->execute([$kat_id]);
$kategoriAdi = $stmtKat->fetchColumn();

if (!$kategoriAdi) {
    header("Location: kategoriler.php");
    exit();
}

// Ürünleri Toplu Güncelleme (Form Gönderildiğinde)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['urunleri_kaydet'])) {
    $secilen_urunler = $_POST['urunler'] ?? []; // İşaretlenen ürünlerin ID dizisi

    try {
        $pdo->beginTransaction();

        // 1. Bu kategoriye ait olan tüm ürünlerin kategorisini sıfırla (NULL yap)
        $pdo->prepare("UPDATE products SET CategoryId = NULL WHERE CategoryId = ?")->execute([$kat_id]);

        // 2. Sadece kutucuğu işaretlenen ürünleri bu kategoriye ata
        if (!empty($secilen_urunler)) {
            $placeholders = implode(',', array_fill(0, count($secilen_urunler), '?'));
            $sql = "UPDATE products SET CategoryId = ? WHERE Id IN ($placeholders)";
            
            $params = array_merge([$kat_id], $secilen_urunler);
            $pdo->prepare($sql)->execute($params);
        }

        $pdo->commit();
        $_SESSION['flash_mesaj'] = "<b>$kategoriAdi</b> kategorisindeki ürünler başarıyla güncellendi!";
        $_SESSION['flash_tur'] = "alert-success";
        header("Location: kategoriler.php");
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $mesaj = "Hata: " . $e->getMessage();
    }
}

// Tüm Ürünleri Çek (Hangi kategoride olduklarını da getir)
$urunler = $pdo->query("SELECT p.Id, p.Name, p.SKU, p.CategoryId, c.Name as EskiKategori 
                        FROM products p 
                        LEFT JOIN categories c ON p.CategoryId = c.Id 
                        ORDER BY p.Name ASC")->fetchAll(PDO::FETCH_ASSOC);

require_once 'header_admin.php';
?>

<div class="page-content" style="padding: 20px;">
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2 style="margin: 0; color: #1e2a3a;"><i class="fa-solid fa-boxes-stacked" style="color: #ff6600;"></i> Kategori Ürünleri: <span style="color: #ff6600;"><?= htmlspecialchars($kategoriAdi) ?></span></h2>
        <a href="kategoriler.php" class="btn btn-secondary" style="background: #6c757d; color: white; padding: 10px 15px; border-radius: 5px; text-decoration: none;">
            <i class="fa-solid fa-arrow-left"></i> Geri Dön
        </a>
    </div>

    <div class="card" style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <p style="color: #666; margin-top: 0; margin-bottom: 20px;">
            Aşağıdaki listeden bu kategoriye eklemek istediğiniz ürünleri <b>işaretleyin</b>. 
            İşaretini kaldırdığınız ürünler bu kategoriden çıkartılır.
        </p>

        <input type="text" id="urunAra" placeholder="Ürün adı veya SKU ile hızlıca ara..." style="width: 100%; padding: 12px; margin-bottom: 20px; border: 2px solid #eee; border-radius: 8px; font-size: 16px; outline: none;">

        <form method="POST">
            <div style="max-height: 500px; overflow-y: auto; border: 1px solid #eee; border-radius: 8px; margin-bottom: 20px;">
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead style="position: sticky; top: 0; background: #f8f9fa; box-shadow: 0 2px 2px rgba(0,0,0,0.1); z-index: 1;">
                        <tr>
                            <th style="padding: 15px; width: 50px; text-align: center;"><i class="fa-solid fa-check-double"></i></th>
                            <th style="padding: 15px;">Stok Kodu (SKU)</th>
                            <th style="padding: 15px;">Ürün Adı</th>
                            <th style="padding: 15px;">Mevcut Kategorisi</th>
                        </tr>
                    </thead>
                    <tbody id="urunListesi">
                        <?php foreach($urunler as $u): ?>
                            <?php $buKategorideMi = ($u['CategoryId'] == $kat_id); ?>
                            
                            <tr class="urun-satiri" style="border-bottom: 1px solid #eee; transition: 0.2s; background: <?= $buKategorideMi ? '#fff8f5' : 'white' ?>;">
                                <td style="padding: 15px; text-align: center;">
                                    <input type="checkbox" name="urunler[]" value="<?= $u['Id'] ?>" <?= $buKategorideMi ? 'checked' : '' ?> style="width: 18px; height: 18px; cursor: pointer;">
                                </td>
                                <td style="padding: 15px; color: #888; font-size: 14px;" class="urun-sku"><?= htmlspecialchars($u['SKU']) ?></td>
                                <td style="padding: 15px; font-weight: 500; color: #333;" class="urun-isim"><?= htmlspecialchars($u['Name']) ?></td>
                                <td style="padding: 15px; color: #888; font-size: 13px;">
                                    <?= htmlspecialchars($u['EskiKategori'] ?: 'Kategorisiz') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <button type="submit" name="urunleri_kaydet" style="background: #28a745; color: white; padding: 15px 30px; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s;" onmouseover="this.style.background='#218838'" onmouseout="this.style.background='#28a745'">
                <i class="fa-solid fa-save"></i> Seçili Ürünleri Kategoriye Kaydet
            </button>
        </form>
    </div>
</div>

<script>
document.getElementById('urunAra').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('.urun-satiri');

    rows.forEach(function(row) {
        let isim = row.querySelector('.urun-isim').textContent.toLowerCase();
        let sku = row.querySelector('.urun-sku').textContent.toLowerCase();
        
        if (isim.includes(filter) || sku.includes(filter)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});
</script>

<?php require_once 'footer_admin.php'; ob_end_flush(); ?>