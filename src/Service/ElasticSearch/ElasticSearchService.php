<?php

declare(strict_types=1);

namespace App\Service\ElasticSearch;

use Elasticsearch\Client;
use App\Model\Product;
use Exception;

class ElasticSearchService
{
    private const INDEX_NAME = 'products';
    
    private ?Client $client;
    private bool $isAvailable = false;

    public function __construct(?Client $client)
    {
        $this->client = $client;
        
        if ($client !== null) {
            $this->checkAvailability();
        }
    }

    private function checkAvailability(): void
    {
        try {
            if ($this->client !== null) {
                $this->client->ping();
                $this->isAvailable = true;
                
                // Создаем индекс, если его нет
                $this->createIndexIfNotExists();
            }
        } catch (Exception $e) {
            $this->isAvailable = false;
            error_log('ElasticSearch is not available: ' . $e->getMessage());
        }
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    public function createIndexIfNotExists(): void
    {
        if (!$this->isAvailable || $this->client === null) {
            return;
        }

        try {
            if (!$this->client->indices()->exists(['index' => self::INDEX_NAME])) {
                $this->client->indices()->create([
                    'index' => self::INDEX_NAME,
                    'body' => [
                        'mappings' => [
                            'properties' => [
                                'name' => ['type' => 'text', 'analyzer' => 'standard'],
                                'inn' => ['type' => 'keyword'],
                                'barcode' => ['type' => 'keyword'],
                                'description' => ['type' => 'text', 'analyzer' => 'standard'],
                                'categories' => [
                                    'type' => 'nested',
                                    'properties' => [
                                        'id' => ['type' => 'integer'],
                                        'name' => ['type' => 'text'],
                                    ]
                                ],
                                'created_at' => ['type' => 'date'],
                                'updated_at' => ['type' => 'date'],
                            ]
                        ]
                    ]
                ]);
            }
        } catch (Exception $e) {
            error_log('Failed to create ElasticSearch index: ' . $e->getMessage());
        }
    }

    public function indexProduct(Product $product): void
    {
        if (!$this->isAvailable || $this->client === null) {
            return;
        }

        try {
            $this->client->index([
                'index' => self::INDEX_NAME,
                'id' => $product->id,
                'body' => $product->toArray()
            ]);
        } catch (Exception $e) {
            error_log('Failed to index product: ' . $e->getMessage());
        }
    }

    public function updateProduct(Product $product): void
    {
        $this->indexProduct($product);
    }

    public function deleteProduct(int $productId): void
    {
        if (!$this->isAvailable || $this->client === null) {
            return;
        }

        try {
            $this->client->delete([
                'index' => self::INDEX_NAME,
                'id' => $productId
            ]);
        } catch (Exception $e) {
            error_log('Failed to delete product from index: ' . $e->getMessage());
        }
    }

    public function search(array $filters = []): ?array
    {
        if (!$this->isAvailable || $this->client === null) {
            return null;
        }

        try {
            $query = ['match_all' => new \stdClass()];
            $filter = [];

            if (!empty($filters['name'])) {
                $query = [
                    'match' => [
                        'name' => $filters['name']
                    ]
                ];
            }

            if (!empty($filters['inn'])) {
                $filter[] = ['term' => ['inn' => $filters['inn']]];
            }

            if (!empty($filters['barcode'])) {
                $filter[] = ['term' => ['barcode' => $filters['barcode']]];
            }

            if (!empty($filters['category'])) {
                $filter[] = [
                    'nested' => [
                        'path' => 'categories',
                        'query' => [
                            'term' => ['categories.id' => (int)$filters['category']]
                        ]
                    ]
                ];
            }

            $body = [
                'query' => [
                    'bool' => [
                        'must' => [$query]
                    ]
                ]
            ];

            if (!empty($filter)) {
                $body['query']['bool']['filter'] = $filter;
            }

            $response = $this->client->search([
                'index' => self::INDEX_NAME,
                'body' => $body
            ]);

            $results = [];
            foreach ($response['hits']['hits'] as $hit) {
                $results[] = $hit['_source'];
            }

            return $results;
        } catch (Exception $e) {
            error_log('ElasticSearch search failed: ' . $e->getMessage());
            return null;
        }
    }

    public function reindexAll(array $products): void
    {
        if (!$this->isAvailable || $this->client === null) {
            return;
        }

        try {
            // Удаляем старый индекс
            if ($this->client->indices()->exists(['index' => self::INDEX_NAME])) {
                $this->client->indices()->delete(['index' => self::INDEX_NAME]);
            }

            // Создаем новый индекс
            $this->createIndexIfNotExists();

            // Индексируем все товары
            foreach ($products as $product) {
                $this->indexProduct($product);
            }
        } catch (Exception $e) {
            error_log('Failed to reindex products: ' . $e->getMessage());
        }
    }
}

