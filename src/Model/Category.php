<?php

declare(strict_types=1);

namespace App\Model;

class Category
{
    public ?int $id = null;
    public string $name;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    public static function fromArray(array $data): self
    {
        $category = new self();
        $category->id = isset($data['id']) ? (int)$data['id'] : null;
        $category->name = $data['name'] ?? '';
        $category->created_at = $data['created_at'] ?? null;
        $category->updated_at = $data['updated_at'] ?? null;

        return $category;
    }
}