<?php
// index_customer.php
require_once 'config.php';
session_start();

if (!isset($_SESSION['customer_id'])) {
    header('Location: login_customer.php');
    exit;
}

// Ambil data customer
$stmt = $pdo->prepare("SELECT c.*, u.full_name, u.email FROM customers c 
                      JOIN users u ON c.user_id = u.user_id 
                      WHERE c.customer_id = ?");
$stmt->execute([$_SESSION['customer_id']]);
$customer = $stmt->fetch();

// Ambil kategori menu
$categories = $pdo->query("SELECT * FROM menu_categories ORDER BY display_order")->fetchAll();

// Ambil menu items
$menu_items = $pdo->query("SELECT m.*, mc.name as category_name 
                          FROM menu_items m 
                          JOIN menu_categories mc ON m.category_id = mc.category_id 
                          WHERE m.is_available = TRUE 
                          ORDER BY mc.display_order, m.name")->fetchAll();

// Ambil riwayat pesanan
$orders = $pdo->prepare("SELECT o.*, COUNT(oi.order_item_id) as item_count 
                        FROM orders o 
                        LEFT JOIN order_items oi ON o.order_id = oi.order_id 
                        WHERE o.customer_id = ? 
                        GROUP BY o.order_id 
                        ORDER BY o.created_at DESC 
                        LIMIT 5");
$orders->execute([$_SESSION['customer_id']]);
$recent_orders = $orders->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nirvana Space - Customer</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .customer-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .customer-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .loyalty-badge {
            background: var(--accent-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
        }
        .category-filter {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        .category-btn {
            background: var(--light-color);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .category-btn.active {
            background: var(--primary-color);
            color: white;
        }
        .cart-sidebar {
            position: fixed;
            right: -400px;
            top: 0;
            width: 400px;
            height: 100vh;
            background: white;
            box-shadow: -2px 0 10px rgba(0,0,0,0.1);
            padding: 2rem;
            transition: right 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }
        .cart-sidebar.open {
            right: 0;
        }
        .cart-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
        }
        .cart-overlay.open {
            display: block;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="index_customer.php" class="navbar-brand">Nirvana Space</a>
            <div class="user-info">
                <span>Hai, <?php echo $customer['full_name']; ?></span>
                <button class="btn" onclick="toggleCart()" id="cartBtn">
                    Keranjang (<span id="cartCount">0</span>)
                </button>
                <a href="logout_customer.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </nav>

    <div class="customer-header">
        <div class="container">
            <div class="customer-info">
                <div>
                    <h1>Selamat Datang, <?php echo $customer['full_name']; ?>!</h1>
                    <p>Nikmati pengalaman kopi terbaik di Nirvana Space</p>
                </div>
                <div class="loyalty-badge">
                    <?php echo $customer['loyalty_points']; ?> Poin Loyalty
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Category Filter -->
        <div class="category-filter">
            <button class="category-btn active" onclick="filterCategory(0)">Semua Menu</button>
            <?php foreach($categories as $category): ?>
            <button class="category-btn" onclick="filterCategory(<?php echo $category['category_id']; ?>)">
                <?php echo $category['name']; ?>
            </button>
            <?php endforeach; ?>
        </div>

        <!-- Menu Grid -->
        <div class="menu-grid">
            <?php foreach($menu_items as $item): ?>
            <div class="menu-item" data-category="<?php echo $item['category_id']; ?>">
                <img src="images/<?php echo $item['image_url']; ?>" alt="<?php echo $item['name']; ?>" 
                     onerror="this.src='https://via.placeholder.com/300x200/20B2AA/ffffff?text=<?php echo urlencode($item['name']); ?>'">
                <h4><?php echo $item['name']; ?></h4>
                <p><?php echo $item['description']; ?></p>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                    <span class="price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></span>
                    <button class="btn" onclick="addToCart(<?php echo $item['item_id']; ?>, '<?php echo $item['name']; ?>', <?php echo $item['price']; ?>)">
                        + Tambah
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Recent Orders -->
        <div class="card" style="margin-top: 3rem;">
            <h3>Pesanan Terakhir Anda</h3>
            <?php if (count($recent_orders) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recent_orders as $order): ?>
                    <tr>
                        <td><?php echo $order['order_number']; ?></td>
                        <td>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                        <td class="status-<?php echo $order['status']; ?>">
                            <?php 
                            $status_text = [
                                'pending' => 'Menunggu',
                                'processing' => 'Diproses', 
                                'ready' => 'Siap',
                                'completed' => 'Selesai'
                            ];
                            echo $status_text[$order['status']]; 
                            ?>
                        </td>
                        <td><?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p style="text-align: center; padding: 2rem; color: #666;">
                Belum ada pesanan. Yuk pesan minuman favorit Anda!
            </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cart Sidebar -->
    <div class="cart-overlay" id="cartOverlay" onclick="toggleCart()"></div>
    <div class="cart-sidebar" id="cartSidebar">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h3>Keranjang Pesanan</h3>
            <button class="btn" onclick="toggleCart()" style="background: var(--accent-color);">✕</button>
        </div>
        
        <div id="cartItems">
            <!-- Cart items will be populated here -->
        </div>
        
        <div style="margin-top: 2rem; border-top: 2px solid #eee; padding-top: 1rem;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                <strong>Subtotal:</strong>
                <strong>Rp <span id="cartSubtotal">0</span></strong>
            </div>
            <button class="btn" style="width: 100%;" onclick="checkout()">
                Checkout Sekarang
            </button>
        </div>
    </div>

    <script>
    let cart = [];
    
    function toggleCart() {
        const sidebar = document.getElementById('cartSidebar');
        const overlay = document.getElementById('cartOverlay');
        sidebar.classList.toggle('open');
        overlay.classList.toggle('open');
    }
    
    function addToCart(itemId, name, price) {
        const existingItem = cart.find(item => item.item_id === itemId);
        if (existingItem) {
            existingItem.quantity++;
        } else {
            cart.push({
                item_id: itemId,
                name: name,
                price: price,
                quantity: 1
            });
        }
        updateCartDisplay();
        showNotification(`${name} ditambahkan ke keranjang!`);
    }
    
    function updateCartDisplay() {
        const cartCount = document.getElementById('cartCount');
        const cartItems = document.getElementById('cartItems');
        const cartSubtotal = document.getElementById('cartSubtotal');
        
        let subtotal = 0;
        
        // Update cart count
        cartCount.textContent = cart.reduce((total, item) => total + item.quantity, 0);
        
        // Update cart items
        cartItems.innerHTML = '';
        cart.forEach((item, index) => {
            subtotal += item.price * item.quantity;
            cartItems.innerHTML += `
                <div class="cart-item">
                    <div>
                        <strong>${item.name}</strong><br>
                        <small>Rp ${item.price.toLocaleString('id-ID')} x ${item.quantity}</small>
                    </div>
                    <div>
                        <strong>Rp ${(item.price * item.quantity).toLocaleString('id-ID')}</strong>
                        <button onclick="removeFromCart(${index})" style="background: var(--accent-color); color: white; border: none; padding: 0.25rem 0.5rem; border-radius: 3px; margin-left: 0.5rem;">×</button>
                    </div>
                </div>
            `;
        });
        
        // Update subtotal
        cartSubtotal.textContent = subtotal.toLocaleString('id-ID');
        
        if (cart.length === 0) {
            cartItems.innerHTML = '<p style="text-align: center; color: #666;">Keranjang kosong</p>';
        }
    }
    
    function removeFromCart(index) {
        cart.splice(index, 1);
        updateCartDisplay();
    }
    
    function filterCategory(categoryId) {
        const items = document.querySelectorAll('.menu-item');
        const buttons = document.querySelectorAll('.category-btn');
        
        // Update active button
        buttons.forEach(btn => btn.classList.remove('active'));
        event.target.classList.add('active');
        
        // Filter items
        items.forEach(item => {
            if (categoryId === 0 || item.dataset.category == categoryId) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }
    
    function checkout() {
        if (cart.length === 0) {
            alert('Keranjang masih kosong!');
            return;
        }
        
        // Simpan cart ke sessionStorage untuk halaman checkout
        sessionStorage.setItem('nirvanaCart', JSON.stringify(cart));
        window.location.href = 'checkout.php';
    }
    
    function showNotification(message) {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--primary-color);
            color: white;
            padding: 1rem 2rem;
            border-radius: 5px;
            z-index: 1001;
            animation: slideIn 0.3s ease;
        `;
        notification.textContent = message;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
    
    // Initialize cart
    updateCartDisplay();
    </script>
</body>
</html>