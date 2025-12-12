<?php
require_once 'config.php';

$mobile = '+919876543210';
$resetToken = bin2hex(random_bytes(32));
$stmt = $pdo->prepare('UPDATE users SET reset_token = ?, reset_expiry = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE mobile = ?');
$stmt->execute([$resetToken, $mobile]);
echo 'Generated token: ' . $resetToken . PHP_EOL;
?>