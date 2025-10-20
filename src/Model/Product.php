<?php

declare(strict_types=1);

namespace App\Model;

class Product
{
    public ?int $id = null;
    public string $name;
    public string $inn;
    public string $barcode;
    public string $description;
    public ?string $created_at = null;
    public ?string $updated_at = null;
    public array $categories = [];

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'inn' => $this->inn,
            'barcode' => $this->barcode,
            'description' => $this->description,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'categories' => $this->categories,
        ];
    }

    public static function fromArray(array $data): self
    {
        $product = new self();
        $product->id = isset($data['id']) ? (int)$data['id'] : null;
        $product->name = $data['name'] ?? '';
        $product->inn = $data['inn'] ?? '';
        $product->barcode = $data['barcode'] ?? '';
        $product->description = $data['description'] ?? '';
        $product->created_at = $data['created_at'] ?? null;
        $product->updated_at = $data['updated_at'] ?? null;
        $product->categories = $data['categories'] ?? [];

        return $product;
    }
}