<?php
// register.php
require_once 'config.php';

if ($_POST['register']) {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi
    if ($password !== $confirm_password) {
        $error = "Password dan konfirmasi password tidak sama!";
    } else {
        // Cek apakah email sudah terdaftar
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, full_name, phone) VALUES (?, ?, 'customer', ?, ?)");
            $stmt->execute([$email, $password_hash, $full_name, $phone]);
            $user_id = $pdo->lastInsertId();
            
            // Insert customer
            $stmt = $pdo->prepare("INSERT INTO customers (user_id, phone, loyalty_points) VALUES (?, ?, 0)");
            $stmt->execute([$user_id, $phone]);
            
            $success = "Registrasi berhasil! Silakan login.";
            header('Location: login_customer.php?success=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Nirvana Space</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .auth-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--secondary-color);
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        .auth-links {
            text-align: center;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="index_customer.php" class="navbar-brand">Nirvana Space</a>
            <div class="user-info">
                <a href="login_customer.php" class="logout-btn">Login</a>
            </div>
        </div>
    </nav>

    <div class="auth-container">
        <h2 style="text-align: center; margin-bottom: 2rem; color: var(--primary-color);">
            Daftar Akun Baru
        </h2>
        
        <?php if (isset($error)): ?>
            <div style="background: #ffebee; color: #c62828; padding: 0.75rem; border-radius: 5px; margin-bottom: 1rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Nama Lengkap:</label>
                <input type="text" name="full_name" value="<?php echo $_POST['full_name'] ?? ''; ?>" required>
            </div>
            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" value="<?php echo $_POST['email'] ?? ''; ?>" required>
            </div>
            <div class="form-group">
                <label>Nomor Telepon:</label>
                <input type="tel" name="phone" value="<?php echo $_POST['phone'] ?? ''; ?>" required>
            </div>
            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Konfirmasi Password:</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit" name="register" value="1" class="btn" style="width: 100%;">
                Daftar
            </button>
        </form>
        
        <div class="auth-links">
            Sudah punya akun? <a href="login_customer.php">Login di sini</a>
        </div>
    </div>
</body>
</html>