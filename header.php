<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Veritabanı bağlantısı (db.php'nin doğru yolda olduğundan emin olun)
require_once __DIR__ . '/db.php';

// --- DİNAMİK KATEGORİ ÇEKME ---
$stmtCats = $pdo->query("SELECT Id, Name, ParentCategoryId FROM Categories WHERE IsActive = 1 ORDER BY Name ASC");
$allCats = $stmtCats->fetchAll(PDO::FETCH_ASSOC);

$anaKats = [];
$altKats = [];

foreach ($allCats as $cat) {
    if (empty($cat['ParentCategoryId'])) {
        $anaKats[] = $cat;
    } else {
        $altKats[$cat['ParentCategoryId']][] = $cat;
    }
}

// İkon Haritası
$ikon_haritasi = [
    'El Aletleri'        => 'fa-wrench',
    'Elektrikli Aletler' => 'fa-screwdriver-wrench',
    'Bahçe & Tarım'      => 'fa-leaf',
    'Hırdavat'           => 'fa-toolbox',
    'Boya & Yapı'        => 'fa-paint-roller',
    'İş Güvenliği'       => 'fa-hard-hat'
];
?>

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
                        <span class="sub"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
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

<nav class="category-nav">
    <div class="container">
        <ul>
            <li style="background: #1e2a3a; margin-right: 10px; border-radius: 4px;">
                <a href="kategoriler_tum.php" style="color: #fff !important; font-weight: 700;">
                    <i class="fa-solid fa-bars"></i> TÜM KATEGORİLER
                </a>
            </li>

            <?php foreach ($anaKats as $ana): ?>
                <?php $ikon = $ikon_haritasi[$ana['Name']] ?? 'fa-tags'; ?>
                <li class="dropdown">
                    <a href="kategori.php?kat=<?= $ana['Id'] ?>">
                        <i class="fa-solid <?= $ikon ?>"></i> <?= htmlspecialchars($ana['Name']) ?>
                    </a>
                    
                    <?php if (isset($altKats[$ana['Id']])): ?>
                        <div class="dropdown-content">
                            <?php foreach ($altKats[$ana['Id']] as $alt): ?>
                                <a href="kategori.php?kat=<?= $alt['Id'] ?>">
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
        if(gap < 0) {
            display.innerText = "Süre Doldu!";
        } else {
            display.innerText = `${d} Gün, ${h} Saat, ${m} Dakika, ${s} Saniye`;
        }
    }
}
setInterval(updateCountdown, 1000);
updateCountdown();
</script>