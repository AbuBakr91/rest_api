<?php

declare(strict_types=1);

namespace App\DI;

use App\Controller\CategoryController;
use App\Controller\ProductController;
use App\Database\Database;
use App\Integration\DaData\DaDataAdapter;
use App\Integration\DaData\DaDataClient;
use App\Integration\DaData\InnValidatorInterface;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Service\Cache\CacheInterface;
use App\Service\Cache\FileCache;
use App\Service\ElasticSearch\ElasticSearchService;
use App\Service\ProductService;
use Elasticsearch\ClientBuilder;
use Exception;

class Container
{
    private array $services = [];
    private array $singletons = [];

    public function get(string $id)
    {
        if (isset($this->singletons[$id])) {
            return $this->singletons[$id];
        }

        if (isset($this->services[$id])) {
            return $this->services[$id]($this);
        }

        if (method_exists($this, $id)) {
            $this->singletons[$id] = $this->$id();
            return $this->singletons[$id];
        }

        throw new Exception("Service not found: {$id}");
    }

    public function set(string $id, callable $factory): void
    {
        $this->services[$id] = $factory;
    }

    private function Database(): Database
    {
        $config = require __DIR__ . '/../../config/database.php';
        return new Database($config);
    }

    private function CacheInterface(): CacheInterface
    {
        return new FileCache(__DIR__ . '/../../storage/cache');
    }

    private function ElasticSearchService(): ElasticSearchService
    {
        try {
            $client = ClientBuilder::create()
                ->setHosts([
                    $_ENV['ELASTICSEARCH_HOST'] . ':' . $_ENV['ELASTICSEARCH_PORT']
                ])
                ->build();
            
            return new ElasticSearchService($client);
        } catch (Exception $e) {
            // возвращаем заглушку, если ElasticSearch недоступен
            return new ElasticSearchService(null);
        }
    }

    private function InnValidatorInterface(): InnValidatorInterface
    {
        $cache = $this->get(CacheInterface::class);
        $client = new DaDataClient(
            $_ENV['DADATA_API_KEY'] ?? '',
            $_ENV['DADATA_SECRET_KEY'] ?? ''
        );
        
        return new DaDataAdapter($client, $cache);
    }

    private function ProductRepository(): ProductRepository
    {
        return new ProductRepository(
            $this->get(Database::class)
        );
    }

    private function CategoryRepository(): CategoryRepository
    {
        return new CategoryRepository(
            $this->get(Database::class)
        );
    }

    private function ProductService(): ProductService
    {
        return new ProductService(
            $this->get(ProductRepository::class),
            $this->get(CategoryRepository::class),
            $this->get(InnValidatorInterface::class),
            $this->get(ElasticSearchService::class)
        );
    }

    private function ProductController(): ProductController
    {
        return new ProductController(
            $this->get(ProductService::class)
        );
    }

    private function CategoryController(): CategoryController
    {
        return new CategoryController(
            $this->get(CategoryRepository::class)
        );
    }
}