<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database\Database;
use App\Model\Product;

class ProductRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function findAll(array $filters = []): array
    {
        $sql = "SELECT p.* FROM products p";
        $params = [];
        $where = [];

        if (!empty($filters['category'])) {
            $sql .= " INNER JOIN product_categories pc ON p.id = pc.product_id";
            $where[] = "pc.category_id = :category_id";
            $params['category_id'] = $filters['category'];
        }

        if (!empty($filters['name'])) {
            $where[] = "p.name LIKE :name";
            $params['name'] = '%' . $filters['name'] . '%';
        }

        if (!empty($filters['inn'])) {
            $where[] = "p.inn = :inn";
            $params['inn'] = $filters['inn'];
        }

        if (!empty($filters['barcode'])) {
            $where[] = "p.barcode = :barcode";
            $params['barcode'] = $filters['barcode'];
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $sql .= " GROUP BY p.id ORDER BY p.id DESC";

        $rows = $this->db->query($sql, $params);
        
        $products = [];
        foreach ($rows as $row) {
            $product = Product::fromArray($row);
            $product->categories = $this->getProductCategories($product->id);
            $products[] = $product;
        }

        return $products;
    }

    public function findById(int $id): ?Product
    {
        $sql = "SELECT * FROM products WHERE id = :id";
        $rows = $this->db->query($sql, ['id' => $id]);

        if (empty($rows)) {
            return null;
        }

        $product = Product::fromArray($rows[0]);
        $product->categories = $this->getProductCategories($product->id);

        return $product;
    }

    public function findByInnAndBarcode(string $inn, string $barcode): ?Product
    {
        $sql = "SELECT * FROM products WHERE inn = :inn AND barcode = :barcode";
        $rows = $this->db->query($sql, ['inn' => $inn, 'barcode' => $barcode]);

        if (empty($rows)) {
            return null;
        }

        return Product::fromArray($rows[0]);
    }

    public function create(Product $product): int
    {
        $sql = "INSERT INTO products (name, inn, barcode, description) 
                VALUES (:name, :inn, :barcode, :description)";
        
        $this->db->execute($sql, [
            'name' => $product->name,
            'inn' => $product->inn,
            'barcode' => $product->barcode,
            'description' => $product->description,
        ]);

        $productId = (int)$this->db->lastInsertId();

        // Связываем категории
        if (!empty($product->categories)) {
            $this->syncCategories($productId, $product->categories);
        }

        return $productId;
    }

    public function update(Product $product): bool
    {
        $sql = "UPDATE products 
                SET name = :name, inn = :inn, barcode = :barcode, description = :description
                WHERE id = :id";
        
        $result = $this->db->execute($sql, [
            'id' => $product->id,
            'name' => $product->name,
            'inn' => $product->inn,
            'barcode' => $product->barcode,
            'description' => $product->description,
        ]);

        // Обновляем категории
        if (!empty($product->categories)) {
            $this->syncCategories($product->id, $product->categories);
        }

        return $result;
    }

    public function delete(int $id): bool
    {
        $sql = "DELETE FROM products WHERE id = :id";
        return $this->db->execute($sql, ['id' => $id]);
    }

    private function getProductCategories(int $productId): array
    {
        $sql = "SELECT c.id, c.name 
                FROM categories c 
                INNER JOIN product_categories pc ON c.id = pc.category_id 
                WHERE pc.product_id = :product_id";
        
        return $this->db->query($sql, ['product_id' => $productId]);
    }

    private function syncCategories(int $productId, array $categoryIds): void
    {
        // Удаляем старые связи
        $sql = "DELETE FROM product_categories WHERE product_id = :product_id";
        $this->db->execute($sql, ['product_id' => $productId]);

        // Добавляем новые связи
        foreach ($categoryIds as $categoryId) {
            $sql = "INSERT INTO product_categories (product_id, category_id) 
                    VALUES (:product_id, :category_id)";
            $this->db->execute($sql, [
                'product_id' => $productId,
                'category_id' => $categoryId,
            ]);
        }
    }
}