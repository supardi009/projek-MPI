<?php
// pos.php
require_once 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Proses tambah pesanan
if ($_POST['action'] == 'add_order') {
    $order_number = 'NS' . date('YmdHis');
    $total_amount = 0;
    
    // Hitung total
    foreach ($_POST['items'] as $item) {
        $stmt = $pdo->prepare("SELECT price FROM menu_items WHERE item_id = ?");
        $stmt->execute([$item['item_id']]);
        $price = $stmt->fetch()['price'];
        $total_amount += $price * $item['quantity'];
    }
    
    // Simpan order
    $stmt = $pdo->prepare("INSERT INTO orders (order_number, user_id, total_amount, order_type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$order_number, $_SESSION['user_id'], $total_amount, $_POST['order_type']]);
    $order_id = $pdo->lastInsertId();
    
    // Simpan order items
    foreach ($_POST['items'] as $item) {
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, item_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        $stmt->execute([$order_id, $item['item_id'], $item['quantity'], $item['price']]);
    }
    
    echo json_encode(['success' => true, 'order_number' => $order_number]);
    exit;
}

// Ambil kategori menu
$categories = $pdo->query("SELECT * FROM menu_categories ORDER BY display_order")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS - Nirvana Space</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <a href="index.php" class="navbar-brand">Nirvana Space POS</a>
        <div style="display: flex; align-items: center; gap: 1rem;">
            <span style="color: white;">Hai, <?php echo $_SESSION['user_name']; ?></span>
            <a href="logout.php" class="btn" style="background: var(--accent-color);">Logout</a>
        </div>
    </div>
</nav>

    <div class="container">
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
            <!-- Menu Section -->
            <div class="card">
                <h3>Menu</h3>
                <div style="margin-bottom: 1rem;">
                    <?php foreach($categories as $category): ?>
                    <button class="btn" onclick="filterCategory(<?php echo $category['category_id']; ?>)">
                        <?php echo $category['name']; ?>
                    </button>
                    <?php endforeach; ?>
                </div>
                
                <div class="menu-grid" id="menuItems">
                    <?php
                    $stmt = $pdo->query("SELECT * FROM menu_items WHERE is_available = TRUE");
                    while ($item = $stmt->fetch()):
                    ?>
                    <div class="menu-item" data-category="<?php echo $item['category_id']; ?>" 
                         onclick="addToPOS(<?php echo $item['item_id']; ?>, '<?php echo $item['name']; ?>', <?php echo $item['price']; ?>)">
                        <img src="images/<?php echo $item['image_url']; ?>" alt="<?php echo $item['name']; ?>">
                        <h4><?php echo $item['name']; ?></h4>
                        <p class="price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Order Cart -->
            <div class="order-cart">
                <h3>Pesanan Saat Ini</h3>
                <div id="cartItems">
                    <!-- Items will be added here by JavaScript -->
                </div>
                <div style="margin-top: 1rem;">
                    <p><strong>Total: Rp <span id="totalAmount">0</span></strong></p>
                    <select id="orderType" style="width: 100%; padding: 0.5rem; margin: 0.5rem 0;">
                        <option value="dine_in">Dine In</option>
                        <option value="takeaway">Takeaway</option>
                    </select>
                    <button class="btn" style="width: 100%;" onclick="processOrder()">Proses Pesanan</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    let cart = [];
    
    function addToPOS(itemId, name, price) {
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
    }
    
    function updateCartDisplay() {
        const cartItems = document.getElementById('cartItems');
        const totalAmount = document.getElementById('totalAmount');
        let total = 0;
        
        cartItems.innerHTML = '';
        cart.forEach(item => {
            total += item.price * item.quantity;
            cartItems.innerHTML += `
                <div class="cart-item">
                    <span>${item.name} (${item.quantity}x)</span>
                    <span>Rp ${(item.price * item.quantity).toLocaleString('id-ID')}</span>
                </div>
            `;
        });
        
        totalAmount.textContent = total.toLocaleString('id-ID');
    }
    
    function processOrder() {
        if (cart.length === 0) {
            alert('Keranjang kosong!');
            return;
        }
        
        const orderData = {
            action: 'add_order',
            items: cart,
            order_type: document.getElementById('orderType').value
        };
        
        fetch('pos.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(orderData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(`Pesanan berhasil: ${data.order_number}`);
                cart = [];
                updateCartDisplay();
            }
        });
    }
    
    function filterCategory(categoryId) {
        const items = document.querySelectorAll('.menu-item');
        items.forEach(item => {
            if (categoryId === 0 || item.dataset.category == categoryId) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }
    </script>
</body>
</html>