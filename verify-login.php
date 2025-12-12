<?php
session_start();
require_once 'config.php';

// Get token from URL
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: index.html?error=invalid_link');
    exit;
}

// Find user with valid token
$stmt = $pdo->prepare("SELECT id, email FROM users WHERE reset_token = ? AND reset_expiry > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: index.html?error=expired_link');
    exit;
}

// Store token in session for the reset page
$_SESSION['reset_token'] = $token;
$_SESSION['reset_user_id'] = $user['id'];

// Redirect to password reset page
header('Location: reset-password.html');
exit;
?>