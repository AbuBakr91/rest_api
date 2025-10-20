#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use App\DI\Container;
use App\Service\ElasticSearch\ElasticSearchService;
use App\Repository\ProductRepository;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

$container = new Container();

$command = $argv[1] ?? null;

switch ($command) {
    case 'reindex':
        reindexCommand($container);
        break;
        
    case 'help':
    default:
        showHelp();
        break;
}

function reindexCommand(Container $container): void
{
    echo "Начинаем переиндексацию...\n";
    
    try {
        /** @var ElasticSearchService $elasticSearch */
        $elasticSearch = $container->get(ElasticSearchService::class);
        
        if (!$elasticSearch->isAvailable()) {
            echo "Ошибка: ElasticSearch недоступен\n";
            exit(1);
        }
        
        /** @var ProductRepository $productRepository */
        $productRepository = $container->get(ProductRepository::class);
        
        $products = $productRepository->findAll();
        
        echo "Найдено товаров: " . count($products) . "\n";
        
        $elasticSearch->reindexAll($products);
        
        echo "Переиндексация завершена успешно!\n";
        
    } catch (Exception $e) {
        echo "Ошибка при переиндексации: " . $e->getMessage() . "\n";
        exit(1);
    }
}

function showHelp(): void
{
    echo "Доступные команды:\n";
    echo "  reindex  - Переиндексация всех товаров в ElasticSearch\n";
    echo "  help     - Показать эту справку\n";
    echo "\n";
    echo "Использование:\n";
    echo "  php cli.php <команда>\n";
}