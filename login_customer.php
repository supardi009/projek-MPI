<?php
// login_customer.php
require_once 'config.php';
session_start();

if (isset($_SESSION['customer_id'])) {
    header('Location: index_customer.php');
    exit;
}

if ($_POST['login']) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT u.*, c.customer_id FROM users u 
                          JOIN customers c ON u.user_id = c.user_id 
                          WHERE u.email = ? AND u.role = 'customer'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['customer_id'] = $user['customer_id'];
        $_SESSION['customer_name'] = $user['full_name'];
        $_SESSION['customer_email'] = $user['email'];
        
        header('Location: index_customer.php');
        exit;
    } else {
        $error = "Email atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Customer - Nirvana Space</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .auth-container {
            max-width: 400px;
            margin: 100px auto;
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
                <a href="register.php" class="logout-btn">Daftar</a>
            </div>
        </div>
    </nav>

    <div class="auth-container">
        <h2 style="text-align: center; margin-bottom: 2rem; color: var(--primary-color);">
            Login Customer
        </h2>
        
        <?php if (isset($_GET['success'])): ?>
            <div style="background: #e8f5e8; color: #2e7d32; padding: 0.75rem; border-radius: 5px; margin-bottom: 1rem;">
                Registrasi berhasil! Silakan login.
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div style="background: #ffebee; color: #c62828; padding: 0.75rem; border-radius: 5px; margin-bottom: 1rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" name="login" value="1" class="btn" style="width: 100%;">
                Login
            </button>
        </form>
        
        <div class="auth-links">
            Belum punya akun? <a href="register.php">Daftar di sini</a>
        </div>
        
        <div style="margin-top: 1rem; text-align: center; font-size: 0.9rem;">
            <strong>Demo Customer:</strong><br>
            customer1@email.com / password
        </div>
    </div>
</body>
</html>