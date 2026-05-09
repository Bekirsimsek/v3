<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Veritabanı bağlantısı
require_once __DIR__ . '/db.php';

// --- DİNAMİK KATEGORİ ÇEKME ---
$stmtCats = $pdo->query("SELECT Id, Name, ParentCategoryId FROM Categories WHERE IsActive = 1 ORDER BY Name ASC");
$allCats = $stmtCats->fetchAll(PDO::FETCH_ASSOC);

$anaKats = [];
$altKats = [];

// Ana ve Alt Kategorileri Ayrıştır
foreach ($allCats as $cat) {
    if (empty($cat['ParentCategoryId'])) {
        $anaKats[] = $cat;
    } else {
        $altKats[$cat['ParentCategoryId']][] = $cat;
    }
}

// Navbarda yan yana görünecek ana kategori sayısı
$limit = 4; 
$gorunenKats = array_slice($anaKats, 0, $limit);

// İkon Haritası
$ikon_haritasi = [
    'El Aletleri'        => 'fa-wrench',
    'Elektrikli Aletler' => 'fa-screwdriver-wrench',
    'Bahçe & Tarım'      => 'fa-leaf',
    'Bahçe ve Tarım'     => 'fa-leaf',
    'Hırdavat'           => 'fa-toolbox',
    'Hırdavat ve Tesisat'=> 'fa-toolbox',
    'Boya & Yapı'        => 'fa-paint-roller',
    'Boya ve Yapı'       => 'fa-paint-roller',
    'İş Güvenliği'       => 'fa-hard-hat'
];
?>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<header class="main-header">
    <div class="container header-wrapper">
        <div class="logo">
            <a href="index.php"><i class="fa-solid fa-toolbox" style="color: #ff6600;"></i> <span>NalburDükkan</span></a>
        </div>
        
        <form action="arama.php" method="GET" class="search-bar">
            <input type="text" name="q" placeholder="Ürün, kategori veya marka ara..." required>
            <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        
        <div class="user-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (isset($_SESSION['user_role']) && in_array(strtolower($_SESSION['user_role']), ['admin', 'staff'])): ?>
                <a href="admin/dashboard.php" class="action-item">
                    <i class="fa-solid fa-gear" style="color: #ff6600;"></i>
                    <div class="action-text">
                        <span class="title" style="color: #ff6600;">Yönetim Paneli</span>
                        <span class="sub" style="color: #ff6600;">Yetkili Erişimi</span>
                    </div>
                </a>
                <?php endif; ?>
                
                <a href="hesabim.php" class="action-item">
                    <i class="fa-regular fa-circle-user"></i>
                    <div class="action-text">
                        <span class="title">Hesabım</span>
                        <span class="sub"><?= htmlspecialchars($_SESSION['user_name'] ?? '') ?></span>
                    </div>
                </a>
                
                <a href="logout.php" class="action-item">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <div class="action-text">
                        <span class="title">Çıkış</span>
                        <span class="sub">Güvenli çık</span>
                    </div>
                </a>
            <?php else: ?>
                <a href="login.php" class="action-item">
                    <i class="fa-regular fa-circle-user"></i>
                    <div class="action-text">
                        <span class="title">Giriş Yap</span>
                        <span class="sub">veya Üye Ol</span>
                    </div>
                </a>
            <?php endif; ?>
            <?php if (isset($_SESSION['user_id'])): ?>
<a href="favorilerim.php" class="action-item">
    <div class="cart-icon-wrapper">
        <i class="fa-solid fa-heart" style="color: #ff6600;"></i>
        <?php 
        // Favori sayısını çek
        $favCount = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE UserId = ?");
        $favCount->execute([$_SESSION['user_id']]);
        $count = $favCount->fetchColumn();
        if($count > 0):
        ?>
        <span class="cart-badge" style="background: #e74c3c;"><?= $count ?></span>
        <?php endif; ?>
    </div>
    <div class="action-text"><span class="title">Favorilerim</span></div>
</a>
<?php endif; ?>
            <a href="sepet.php" class="action-item cart-action">
                <div class="cart-icon-wrapper">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span class="cart-badge"><?php echo isset($_SESSION['sepet']) ? array_sum($_SESSION['sepet']) : 0; ?></span>
                </div>
                <div class="action-text"><span class="title">Sepetim</span></div>
            </a>
        </div>
    </div>
</header>

<style>
/* Tasarım ve Dropdown CSS */
.cat-nav-wrapper { background: #ffffff; border-bottom: 1px solid #eaeaea; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
.cat-nav-list { list-style: none; margin: 0; padding: 0; display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 5px; }
.cat-nav-item { position: relative; }
.cat-nav-link { display: block; padding: 15px 20px; text-decoration: none; color: #444; font-weight: 600; font-size: 15px; transition: 0.3s; }
.cat-nav-link i { margin-right: 6px; color: #888; }
.cat-nav-link:hover { color: #ff6600; }
.cat-nav-link:hover i { color: #ff6600; }

.cat-btn-dark { background: #1e2a3a; color: #ffffff !important; border-radius: 5px; padding: 10px 20px !important; margin: 5px 10px 5px 0; }
.cat-btn-dark i { color: #ffffff; }
.cat-btn-dark:hover { background: #ff6600; }

.cat-dropdown-menu { display: none; position: absolute; top: 100%; left: 0; background: #ffffff; min-width: 250px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-radius: 0 0 8px 8px; border: 1px solid #eee; border-top: 3px solid #ff6600; z-index: 9999; }
.cat-dropdown-menu a { display: block; padding: 12px 20px; color: #555; text-decoration: none; border-bottom: 1px solid #f5f5f5; transition: 0.2s; font-weight: 500; font-size: 14px; }
.cat-dropdown-menu a:hover { background: #fff8f5; color: #ff6600; padding-left: 25px; }
.cat-nav-item:hover .cat-dropdown-menu { display: block; }
</style>

<nav class="cat-nav-wrapper">
    <div class="container">
        <ul class="cat-nav-list">
            
            <li class="cat-nav-item">
                <a href="kategoriler_tum.php" class="cat-nav-link cat-btn-dark">
                    <i class="fa-solid fa-bars"></i> TÜM KATEGORİLER
                </a>
                <div class="cat-dropdown-menu">
                    <?php foreach ($anaKats as $ana_item): ?>
                        <a href="urunler.php?kat=<?= $ana_item['Id'] ?>">
                            <i class="fa-solid fa-angle-right" style="font-size:11px; margin-right:8px; color:#ff6600;"></i> 
                            <?= htmlspecialchars($ana_item['Name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </li>

            <?php foreach ($gorunenKats as $ana): ?>
                <?php $ikon = $ikon_haritasi[$ana['Name']] ?? 'fa-tags'; ?>
                <li class="cat-nav-item">
                    <a href="urunler.php?kat=<?= $ana['Id'] ?>" class="cat-nav-link">
                        <i class="fa-solid <?= $ikon ?>"></i> <?= htmlspecialchars($ana['Name']) ?>
                    </a>
                    <?php if (isset($altKats[$ana['Id']])): ?>
                        <div class="cat-dropdown-menu">
                            <?php foreach ($altKats[$ana['Id']] as $alt): ?>
                                <a href="urunler.php?kat=<?= $alt['Id'] ?>">
                                    <?= htmlspecialchars($alt['Name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
            
        </ul>
    </div>
</nav>

<div class="promotion-bar">
    <div class="ticker-wrapper">
        <span class="ticker-text">
            🎁 Babalar Günü'ne Özel Fırsatları Kaçırmayın! <span id="countdown"></span> kaldı! 🛠️
        </span>
    </div>
</div>

<script>
// Sayaç Scripti (Aynı Kalıyor)
function updateCountdown() {
    const targetDate = new Date("June 21, 2026 00:00:00").getTime();
    const now = new Date().getTime();
    const gap = targetDate - now;

    const second = 1000;
    const minute = second * 60;
    const hour = minute * 60;
    const day = hour * 24;

    const d = Math.floor(gap / day);
    const h = Math.floor((gap % day) / hour);
    const m = Math.floor((gap % hour) / minute);
    const s = Math.floor((gap % minute) / second);

    const display = document.getElementById("countdown");
    if(display) {
        if(gap < 0) { display.innerText = "Süre Doldu!"; } 
        else { display.innerText = `${d} Gün, ${h} Saat, ${m} Dakika, ${s} Saniye`; }
    }
}
setInterval(updateCountdown, 1000);
updateCountdown();
</script>