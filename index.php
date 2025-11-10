<?php
// index.php
require_once 'config.php';
session_start();

// Redirect jika belum login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Ambil data untuk dashboard
$stmt = $pdo->query("SELECT COUNT(*) as total_orders FROM orders WHERE DATE(created_at) = CURDATE()");
$today_orders = $stmt->fetch()['total_orders'];

$stmt = $pdo->query("SELECT SUM(total_amount) as revenue FROM orders WHERE DATE(created_at) = CURDATE()");
$today_revenue = $stmt->fetch()['revenue'] ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) as low_stock FROM ingredients WHERE current_stock <= min_stock");
$low_stock = $stmt->fetch()['low_stock'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nirvana Space - Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <a href="#" class="navbar-brand">Nirvana Space Dashboard</a>
        <div style="display: flex; align-items: center; gap: 1rem;">
            <span style="color: white;">Hai, <?php echo $_SESSION['user_name']; ?></span>
            <a href="logout.php" class="btn" style="background: var(--accent-color);">Logout</a>
        </div>
    </div>
</nav>

    <div class="container">
        <h1>Selamat Datang, <?php echo $_SESSION['user_name']; ?></h1>
        
        <div class="dashboard-grid">
            <div class="card">
                <h3>Pesanan Hari Ini</h3>
                <p style="font-size: 2rem; color: var(--primary-color);"><?php echo $today_orders; ?></p>
            </div>
            
            <div class="card">
                <h3>Pendapatan Hari Ini</h3>
                <p style="font-size: 2rem; color: var(--primary-color);">Rp <?php echo number_format($today_revenue, 0, ',', '.'); ?></p>
            </div>
            
            <div class="card">
                <h3>Stok Menipis</h3>
                <p style="font-size: 2rem; color: var(--accent-color);"><?php echo $low_stock; ?> items</p>
            </div>
        </div>

        <div class="card">
            <h3>Menu Populer</h3>
            <div class="menu-grid" id="menuGrid">
                <?php
                $stmt = $pdo->query("
                    SELECT m.name, m.price, m.image_url, COUNT(oi.item_id) as order_count 
                    FROM menu_items m 
                    LEFT JOIN order_items oi ON m.item_id = oi.item_id 
                    GROUP BY m.item_id 
                    ORDER BY order_count DESC 
                    LIMIT 6
                ");
                while ($menu = $stmt->fetch()):
                ?>
                <div class="menu-item" onclick="addToCart(<?php echo $menu['item_id']; ?>)">
                    <img src="images/<?php echo $menu['image_url']; ?>" alt="<?php echo $menu['name']; ?>">
                    <h4><?php echo $menu['name']; ?></h4>
                    <p class="price">Rp <?php echo number_format($menu['price'], 0, ',', '.'); ?></p>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="card">
            <h3>Pesanan Terbaru</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5");
                    while ($order = $stmt->fetch()):
                    ?>
                    <tr>
                        <td><?php echo $order['order_number']; ?></td>
                        <td>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                        <td class="status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></td>
                        <td><?php echo date('H:i', strtotime($order['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function addToCart(itemId) {
        // Implementasi JavaScript untuk menambah ke keranjang
        alert('Item ditambahkan ke keranjang: ' + itemId);
    }
    </script>
</body>
</html>