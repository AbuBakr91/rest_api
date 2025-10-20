<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

$config = require __DIR__ . '/../config/database.php';

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );

    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        $config['options']
    );

    echo "Подключение к базе данных успешно.\n";

    $migrationFiles = glob(__DIR__ . '/*.sql');
    sort($migrationFiles);

    foreach ($migrationFiles as $file) {
        echo "Выполнение миграции: " . basename($file) . "\n";
        
        $sql = file_get_contents($file);
        $pdo->exec($sql);
        
        echo "Миграция выполнена успешно.\n";
    }

    echo "\nВсе миграции выполнены успешно!\n";

} catch (PDOException $e) {
    echo "Ошибка: " . $e->getMessage() . "\n";
    exit(1);
}