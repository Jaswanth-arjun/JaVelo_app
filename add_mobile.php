<?php
require_once 'config.php';

try {
    $pdo->exec('ALTER TABLE users ADD COLUMN mobile VARCHAR(20) UNIQUE');
    echo 'Mobile column added successfully' . PHP_EOL;
} catch (Exception $e) {
    echo 'Error adding mobile column: ' . $e->getMessage() . PHP_EOL;
}
?>