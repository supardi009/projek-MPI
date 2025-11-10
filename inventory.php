<?php
// inventory.php
require_once 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Update stok
if ($_POST['update_stock']) {
    $ingredient_id = $_POST['ingredient_id'];
    $new_stock = $_POST['new_stock'];
    
    $stmt = $pdo->prepare("UPDATE ingredients SET current_stock = ? WHERE ingredient_id = ?");
    $stmt->execute([$new_stock, $ingredient_id]);
    
    header('Location: inventory.php');
    exit;
}

$ingredients = $pdo->query("SELECT * FROM ingredients ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - Nirvana Space</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <a href="index.php" class="navbar-brand">Nirvana Space Inventory</a>
        <div style="display: flex; align-items: center; gap: 1rem;">
            <span style="color: white;">Hai, <?php echo $_SESSION['user_name']; ?></span>
            <a href="logout.php" class="btn" style="background: var(--accent-color);">Logout</a>
        </div>
    </div>
</nav>

    <div class="container">
        <div class="card">
            <h3>Manajemen Stok Bahan Baku</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Bahan Baku</th>
                        <th>Stok Saat Ini</th>
                        <th>Stok Minimum</th>
                        <th>Unit</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($ingredients as $ingredient): 
                        $is_low = $ingredient['current_stock'] <= $ingredient['min_stock'];
                    ?>
                    <tr>
                        <td><?php echo $ingredient['name']; ?></td>
                        <td><?php echo $ingredient['current_stock']; ?></td>
                        <td><?php echo $ingredient['min_stock']; ?></td>
                        <td><?php echo $ingredient['unit']; ?></td>
                        <td>
                            <?php if ($is_low): ?>
                                <span style="color: var(--accent-color); font-weight: bold;">STOK MENIPIS</span>
                            <?php else: ?>
                                <span style="color: #27AE60;">Aman</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="ingredient_id" value="<?php echo $ingredient['ingredient_id']; ?>">
                                <input type="number" name="new_stock" value="<?php echo $ingredient['current_stock']; ?>" 
                                       step="0.1" style="width: 80px; padding: 0.25rem;">
                                <button type="submit" name="update_stock" value="1" class="btn" style="padding: 0.25rem 0.5rem;">
                                    Update
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>