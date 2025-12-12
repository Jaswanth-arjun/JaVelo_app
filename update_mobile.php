<?php
require_once 'config.php';

$pdo->exec('UPDATE users SET mobile = "+919876543210" WHERE id = 1');
echo 'Mobile number added to user' . PHP_EOL;
?>