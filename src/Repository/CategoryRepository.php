<?php

declare(strict_types=1);

namespace App\Repository;

use App\Database\Database;
use App\Model\Category;

class CategoryRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function findAll(): array
    {
        $sql = "SELECT * FROM categories ORDER BY name ASC";
        $rows = $this->db->query($sql);

        $categories = [];
        foreach ($rows as $row) {
            $categories[] = Category::fromArray($row);
        }

        return $categories;
    }

    public function findById(int $id): ?Category
    {
        $sql = "SELECT * FROM categories WHERE id = :id";
        $rows = $this->db->query($sql, ['id' => $id]);

        if (empty($rows)) {
            return null;
        }

        return Category::fromArray($rows[0]);
    }

    public function findByName(string $name): ?Category
    {
        $sql = "SELECT * FROM categories WHERE name = :name";
        $rows = $this->db->query($sql, ['name' => $name]);

        if (empty($rows)) {
            return null;
        }

        return Category::fromArray($rows[0]);
    }

    public function create(Category $category): int
    {
        $sql = "INSERT INTO categories (name) VALUES (:name)";
        
        $this->db->execute($sql, [
            'name' => $category->name,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function update(Category $category): bool
    {
        $sql = "UPDATE categories SET name = :name WHERE id = :id";
        
        return $this->db->execute($sql, [
            'id' => $category->id,
            'name' => $category->name,
        ]);
    }

    public function delete(int $id): bool
    {
        $sql = "DELETE FROM categories WHERE id = :id";
        return $this->db->execute($sql, ['id' => $id]);
    }
}