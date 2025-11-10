<?php
// logout_customer.php
session_start();

// Hapus semua data session customer
unset($_SESSION['customer_id']);
unset($_SESSION['customer_name']);
unset($_SESSION['customer_email']);

// Redirect ke halaman login customer
header('Location: login_customer.php');
exit;
?>