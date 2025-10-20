<?php

declare(strict_types=1);

namespace App\Service;

use App\Integration\DaData\InnValidatorInterface;
use App\Model\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Service\ElasticSearch\ElasticSearchService;
use Exception;

class ProductService
{
    private ProductRepository $productRepository;
    private CategoryRepository $categoryRepository;
    private InnValidatorInterface $innValidator;
    private ElasticSearchService $elasticSearch;

    public function __construct(
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        InnValidatorInterface $innValidator,
        ElasticSearchService $elasticSearch
    ) {
        $this->productRepository = $productRepository;
        $this->categoryRepository = $categoryRepository;
        $this->innValidator = $innValidator;
        $this->elasticSearch = $elasticSearch;
    }

    public function getAllProducts(array $filters = []): array
    {
        // Пробуем получить из ElasticSearch
        if ($this->elasticSearch->isAvailable()) {
            $results = $this->elasticSearch->search($filters);
            
            if ($results !== null) {
                return $results;
            }
        }

        // Fallback: получаем из базы данных
        $products = $this->productRepository->findAll($filters);
        
        return array_map(fn($product) => $product->toArray(), $products);
    }

    public function getProductById(int $id): ?array
    {
        $product = $this->productRepository->findById($id);
        
        if ($product === null) {
            return null;
        }

        return $product->toArray();
    }

    public function createProduct(array $data): array
    {
        // Валидация данных
        $this->validateProductData($data);

        // Проверка ИНН через DaData
        if (!$this->innValidator->validate($data['inn'])) {
            throw new Exception('ИНН не найден в государственном реестре');
        }

        // Проверка уникальности ИНН + Штрих-код
        $existing = $this->productRepository->findByInnAndBarcode($data['inn'], $data['barcode']);
        if ($existing !== null) {
            throw new Exception('Товар с таким ИНН и штрих-кодом уже существует');
        }

        // Проверка существования категорий
        if (!empty($data['categories'])) {
            $this->validateCategories($data['categories']);
        }

        // Создание товара
        $product = Product::fromArray($data);
        $productId = $this->productRepository->create($product);
        $product->id = $productId;

        // Индексация в ElasticSearch
        if ($this->elasticSearch->isAvailable()) {
            $product = $this->productRepository->findById($productId);
            $this->elasticSearch->indexProduct($product);
        }

        return $this->getProductById($productId);
    }

    public function updateProduct(int $id, array $data): array
    {
        // Проверка существования товара
        $product = $this->productRepository->findById($id);
        if ($product === null) {
            throw new Exception('Товар не найден');
        }

        // Валидация данных
        $this->validateProductData($data);

        // Проверка ИНН через DaData
        if (isset($data['inn']) && !$this->innValidator->validate($data['inn'])) {
            throw new Exception('ИНН не найден в государственном реестре');
        }

        // Проверка уникальности ИНН + Штрих-код
        $inn = $data['inn'] ?? $product->inn;
        $barcode = $data['barcode'] ?? $product->barcode;
        
        if ($inn !== $product->inn || $barcode !== $product->barcode) {
            $existing = $this->productRepository->findByInnAndBarcode($inn, $barcode);
            if ($existing !== null && $existing->id !== $id) {
                throw new Exception('Товар с таким ИНН и штрих-кодом уже существует');
            }
        }

        // Проверка существования категорий
        if (!empty($data['categories'])) {
            $this->validateCategories($data['categories']);
        }

        // Обновление товара
        $product->name = $data['name'] ?? $product->name;
        $product->inn = $data['inn'] ?? $product->inn;
        $product->barcode = $data['barcode'] ?? $product->barcode;
        $product->description = $data['description'] ?? $product->description;
        $product->categories = $data['categories'] ?? $product->categories;

        $this->productRepository->update($product);

        // Обновление в ElasticSearch
        if ($this->elasticSearch->isAvailable()) {
            $product = $this->productRepository->findById($id);
            $this->elasticSearch->updateProduct($product);
        }

        return $this->getProductById($id);
    }

    public function deleteProduct(int $id): bool
    {
        // Проверка существования товара
        $product = $this->productRepository->findById($id);
        if ($product === null) {
            throw new Exception('Товар не найден');
        }

        // Удаление из базы данных
        $result = $this->productRepository->delete($id);

        // Удаление из ElasticSearch
        if ($this->elasticSearch->isAvailable()) {
            $this->elasticSearch->deleteProduct($id);
        }

        return $result;
    }

    private function validateProductData(array $data): void
    {
        if (empty($data['name'])) {
            throw new Exception('Название товара обязательно');
        }

        if (empty($data['inn'])) {
            throw new Exception('ИНН обязателен');
        }

        if (empty($data['barcode'])) {
            throw new Exception('Штрих-код обязателен');
        }

        // Проверка формата ИНН
        if (!preg_match('/^\d{10}$|^\d{12}$/', $data['inn'])) {
            throw new Exception('ИНН должен содержать 10 или 12 цифр');
        }

        // Проверка формата штрих-кода EAN-13
        if (!preg_match('/^\d{13}$/', $data['barcode'])) {
            throw new Exception('Штрих-код должен содержать 13 цифр (EAN-13)');
        }
    }

    private function validateCategories(array $categoryIds): void
    {
        foreach ($categoryIds as $categoryId) {
            $category = $this->categoryRepository->findById((int)$categoryId);
            if ($category === null) {
                throw new Exception("Категория с ID {$categoryId} не найдена");
            }
        }
    }
}

