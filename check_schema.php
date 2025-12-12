<?php
require_once 'config.php';

try {
    $stmt = $pdo->query('DESCRIBE users');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo 'Current users table columns:' . PHP_EOL;
    foreach ($columns as $column) {
        echo '  ' . $column['Field'] . ' - ' . $column['Type'] . PHP_EOL;
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>