<?php
require_once 'config.php';

$stmt = $pdo->query('SELECT id, email, mobile FROM users');
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo 'Users in database:' . PHP_EOL;
foreach ($users as $user) {
    echo 'ID: ' . $user['id'] . ', Email: ' . $user['email'] . ', Mobile: ' . ($user['mobile'] ?: 'NULL') . PHP_EOL;
}
?>