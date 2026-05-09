<?php
require_once 'header_admin.php';
require_once '../db.php';

$mesaj = "";

// POS FORMU GÖNDERİLDİYSE (SATIŞ TAMAMLANIRSA)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tamamla'])) {
    $cartData = json_decode($_POST['cart_data'], true);
    $staff_id = $_SESSION['user_id'] ?? 1; // İşlemi yapan yetkili
    
    if (!empty($cartData)) {
        try {
            $pdo->beginTransaction();
            
            $totalPrice = 0;
            foreach($cartData as $item) {
                $totalPrice += $item['price'] * $item['qty'];
            }

            // 1. Siparişi 'in-store' (Mağaza İçi) ve 'completed' (Tamamlandı) olarak kaydet
            $stmtOrder = $pdo->prepare("INSERT INTO Orders (TotalPrice, Channel, Status, CreatedByStaffId) VALUES (?, 'in-store', 'completed', ?)");
            $stmtOrder->execute([$totalPrice, $staff_id]);
            $order_id = $pdo->lastInsertId();

            // 2. Sipariş Detaylarını ve Stok Düşümünü İşle
            $stmtDetail = $pdo->prepare("INSERT INTO OrderDetails (OrderId, ProductId, Quantity, UnitPrice, SubTotal) VALUES (?, ?, ?, ?, ?)");
            $stmtStock = $pdo->prepare("UPDATE Stocks SET Quantity = Quantity - ? WHERE ProductId = ?");

            foreach($cartData as $item) {
                $subTotal = $item['price'] * $item['qty'];
                $stmtDetail->execute([$order_id, $item['id'], $item['qty'], $item['price'], $subTotal]);
                $stmtStock->execute([$item['qty'], $item['id']]);
            }

            $pdo->commit();
            $mesaj = "<div style='background:#d4edda; color:#155724; padding:15px; border-radius:5px; margin-bottom:20px;'><i class='fa-solid fa-check-circle'></i> Satış başarıyla tamamlandı ve stoklar düşüldü! Sipariş No: #$order_id</div>";
        } catch(Exception $e) {
            $pdo->rollBack();
            $mesaj = "<div style='background:#f8d7da; color:#721c24; padding:15px; border-radius:5px; margin-bottom:20px;'>Satış Hatası: " . $e->getMessage() . "</div>";
        }
    }
}

// ÜRÜNLERİ VE MEVCUT STOKLARI ÇEK
$stmt = $pdo->query("SELECT p.Id, p.Name, p.Price, p.SKU, IFNULL(s.Quantity, 0) as Stock 
                     FROM Products p 
                     LEFT JOIN Stocks s ON p.Id = s.ProductId 
                     WHERE p.IsActive = 1");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-content" style="padding: 20px;">
    <h2><i class="fa-solid fa-cash-register" style="color: #ff6600;"></i> Mağaza İçi Satış (POS)</h2>
    <?= $mesaj ?>
    
    <div style="display: flex; gap: 20px; align-items: flex-start;">
        
        <div style="flex: 2; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
            <input type="text" id="posSearch" placeholder="Ürün adı veya SKU ara..." style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; margin-bottom: 20px; font-size: 16px;">
            
            <div style="max-height: 60vh; overflow-y: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                    <thead style="position: sticky; top: 0; background: white; box-shadow: 0 2px 2px rgba(0,0,0,0.1);">
                        <tr style="text-align: left; color: #666;">
                            <th style="padding: 10px; border-bottom: 2px solid #eee;">SKU</th>
                            <th style="padding: 10px; border-bottom: 2px solid #eee;">Ürün Adı</th>
                            <th style="padding: 10px; border-bottom: 2px solid #eee;">Stok</th>
                            <th style="padding: 10px; border-bottom: 2px solid #eee;">Fiyat</th>
                            <th style="padding: 10px; border-bottom: 2px solid #eee;">Ekle</th>
                        </tr>
                    </thead>
                    <tbody id="productTable">
                        <?php foreach($products as $p): ?>
                        <tr class="product-row" style="border-bottom: 1px solid #f5f5f5;">
                            <td style="padding: 10px;"><?= htmlspecialchars($p['SKU']) ?></td>
                            <td style="padding: 10px;" class="p-name"><?= htmlspecialchars($p['Name']) ?></td>
                            <td style="padding: 10px;"><span style="background: <?= $p['Stock'] > 5 ? '#e8f5e9; color:#2e7d32' : '#ffebee; color:#c62828' ?>; padding: 3px 8px; border-radius: 4px; font-weight: bold;"><?= $p['Stock'] ?></span></td>
                            <td style="padding: 10px; font-weight: bold;"><?= number_format($p['Price'], 2) ?> TL</td>
                            <td style="padding: 10px;">
                                <button type="button" onclick="addToCart(<?= $p['Id'] ?>, '<?= addslashes($p['Name']) ?>', <?= $p['Price'] ?>, <?= $p['Stock'] ?>)" style="background: #1976d2; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;"><i class="fa-solid fa-plus"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div style="flex: 1; background: #f8f9fa; padding: 20px; border-radius: 10px; border: 1px solid #ddd; position: sticky; top: 20px;">
            <h3 style="margin-top: 0; color: #333;"><i class="fa-solid fa-cart-shopping"></i> Satış Sepeti</h3>
            <div id="cartItems" style="min-height: 200px; margin-bottom: 20px;">
                <p style="color: #888; text-align: center; margin-top: 50px;">Sepetiniz boş.</p>
            </div>
            <hr style="border: 1px solid #ddd;">
            <div style="display: flex; justify-content: space-between; font-size: 22px; font-weight: bold; margin-bottom: 20px;">
                <span>Toplam:</span>
                <span id="cartTotal">0.00 TL</span>
            </div>
            
            <form method="POST">
                <input type="hidden" name="cart_data" id="cartDataInput">
                <button type="submit" name="tamamla" id="completeBtn" style="width: 100%; background: #28a745; color: white; border: none; padding: 15px; border-radius: 8px; font-size: 18px; font-weight: bold; cursor: not-allowed;" disabled>
                    Satışı Tamamla
                </button>
            </form>
        </div>

    </div>
</div>

<script>
let cart = {};

function updateCartUI() {
    let cartDiv = document.getElementById('cartItems');
    let totalSpan = document.getElementById('cartTotal');
    let input = document.getElementById('cartDataInput');
    let btn = document.getElementById('completeBtn');
    
    let total = 0;
    cartDiv.innerHTML = '';
    
    let itemsArr = Object.values(cart);
    
    if(itemsArr.length === 0) {
        cartDiv.innerHTML = '<p style="color: #888; text-align: center; margin-top: 50px;">Sepetiniz boş.</p>';
        btn.disabled = true;
        btn.style.cursor = 'not-allowed';
        input.value = '';
    } else {
        itemsArr.forEach(item => {
            total += item.price * item.qty;
            cartDiv.innerHTML += `
                <div style="background: white; padding: 10px; border-radius: 5px; border: 1px solid #eee; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                    <div style="flex: 2; font-size: 13px; font-weight: bold;">${item.name}</div>
                    <div style="flex: 1; text-align: center;">
                        <input type="number" value="${item.qty}" min="1" onchange="changeQty(${item.id}, this.value)" style="width: 50px; padding: 5px; text-align: center; border: 1px solid #ccc; border-radius: 4px;">
                    </div>
                    <div style="flex: 1; text-align: right; font-weight: bold; color: #ff6600;">
                        ${(item.price * item.qty).toFixed(2)} TL
                    </div>
                    <button type="button" onclick="removeFromCart(${item.id})" style="background: transparent; border: none; color: #d32f2f; cursor: pointer; margin-left: 10px;"><i class="fa-solid fa-trash"></i></button>
                </div>
            `;
        });
        btn.disabled = false;
        btn.style.cursor = 'pointer';
        input.value = JSON.stringify(itemsArr);
    }
    totalSpan.innerText = total.toFixed(2) + " TL";
}

function addToCart(id, name, price, stock) {
    if(stock < 1) {
        alert("Uyarı: Bu ürünün stoğu bitmiş görünüyor!");
    }
    if(cart[id]) {
        cart[id].qty++;
    } else {
        cart[id] = { id: id, name: name, price: price, qty: 1 };
    }
    updateCartUI();
}

function changeQty(id, newQty) {
    if(newQty < 1) newQty = 1;
    cart[id].qty = parseInt(newQty);
    updateCartUI();
}

function removeFromCart(id) {
    delete cart[id];
    updateCartUI();
}

// Ürün Arama Filtresi
document.getElementById('posSearch').addEventListener('keyup', function(e) {
    let text = e.target.value.toLowerCase();
    let rows = document.querySelectorAll('.product-row');
    rows.forEach(row => {
        let name = row.querySelector('.p-name').innerText.toLowerCase();
        let sku = row.children[0].innerText.toLowerCase();
        if(name.includes(text) || sku.includes(text)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});
</script>

<?php require_once 'footer_admin.php'; ?>