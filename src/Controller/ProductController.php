<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ProductService;
use Exception;

class ProductController
{
    private ProductService $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    public function index(array $params, array $body, array $query): array
    {
        try {
            $filters = [
                'name' => $query['name'] ?? null,
                'inn' => $query['inn'] ?? null,
                'barcode' => $query['barcode'] ?? null,
                'category' => $query['category'] ?? null,
            ];

            $products = $this->productService->getAllProducts($filters);

            return [
                'status' => 200,
                'data' => [
                    'success' => true,
                    'data' => $products,
                    'count' => count($products),
                ]
            ];
        } catch (Exception $e) {
            return [
                'status' => 500,
                'data' => [
                    'success' => false,
                    'error' => $e->getMessage()
                ]
            ];
        }
    }

    public function show(array $params, array $body, array $query): array
    {
        try {
            $id = (int)$params['id'];
            $product = $this->productService->getProductById($id);

            if ($product === null) {
                return [
                    'status' => 404,
                    'data' => [
                        'success' => false,
                        'error' => 'Товар не найден'
                    ]
                ];
            }

            return [
                'status' => 200,
                'data' => [
                    'success' => true,
                    'data' => $product
                ]
            ];
        } catch (Exception $e) {
            return [
                'status' => 500,
                'data' => [
                    'success' => false,
                    'error' => $e->getMessage()
                ]
            ];
        }
    }

    public function store(array $params, array $body, array $query): array
    {
        try {
            $product = $this->productService->createProduct($body);

            return [
                'status' => 201,
                'data' => [
                    'success' => true,
                    'data' => $product,
                    'message' => 'Товар успешно создан'
                ]
            ];
        } catch (Exception $e) {
            return [
                'status' => 400,
                'data' => [
                    'success' => false,
                    'error' => $e->getMessage()
                ]
            ];
        }
    }

    public function update(array $params, array $body, array $query): array
    {
        try {
            $id = (int)$params['id'];
            $product = $this->productService->updateProduct($id, $body);

            return [
                'status' => 200,
                'data' => [
                    'success' => true,
                    'data' => $product,
                    'message' => 'Товар успешно обновлен'
                ]
            ];
        } catch (Exception $e) {
            $status = str_contains($e->getMessage(), 'не найден') ? 404 : 400;
            
            return [
                'status' => $status,
                'data' => [
                    'success' => false,
                    'error' => $e->getMessage()
                ]
            ];
        }
    }

    public function delete(array $params, array $body, array $query): array
    {
        try {
            $id = (int)$params['id'];
            $this->productService->deleteProduct($id);

            return [
                'status' => 200,
                'data' => [
                    'success' => true,
                    'message' => 'Товар успешно удален'
                ]
            ];
        } catch (Exception $e) {
            $status = str_contains($e->getMessage(), 'не найден') ? 404 : 400;
            
            return [
                'status' => $status,
                'data' => [
                    'success' => false,
                    'error' => $e->getMessage()
                ]
            ];
        }
    }
}