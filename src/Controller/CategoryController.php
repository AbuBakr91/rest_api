<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Category;
use App\Repository\CategoryRepository;
use Exception;

class CategoryController
{
    private CategoryRepository $categoryRepository;

    public function __construct(CategoryRepository $categoryRepository)
    {
        $this->categoryRepository = $categoryRepository;
    }

    public function index(array $params, array $body, array $query): array
    {
        try {
            $categories = $this->categoryRepository->findAll();
            $data = array_map(fn($cat) => $cat->toArray(), $categories);

            return [
                'status' => 200,
                'data' => [
                    'success' => true,
                    'data' => $data,
                    'count' => count($data),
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
            $category = $this->categoryRepository->findById($id);

            if ($category === null) {
                return [
                    'status' => 404,
                    'data' => [
                        'success' => false,
                        'error' => 'Категория не найдена'
                    ]
                ];
            }

            return [
                'status' => 200,
                'data' => [
                    'success' => true,
                    'data' => $category->toArray()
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
            if (empty($body['name'])) {
                return [
                    'status' => 400,
                    'data' => [
                        'success' => false,
                        'error' => 'Название категории обязательно'
                    ]
                ];
            }

            $existing = $this->categoryRepository->findByName($body['name']);
            if ($existing !== null) {
                return [
                    'status' => 400,
                    'data' => [
                        'success' => false,
                        'error' => 'Категория с таким названием уже существует'
                    ]
                ];
            }

            $category = Category::fromArray($body);
            $categoryId = $this->categoryRepository->create($category);
            $category = $this->categoryRepository->findById($categoryId);

            return [
                'status' => 201,
                'data' => [
                    'success' => true,
                    'data' => $category->toArray(),
                    'message' => 'Категория успешно создана'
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
            $category = $this->categoryRepository->findById($id);

            if ($category === null) {
                return [
                    'status' => 404,
                    'data' => [
                        'success' => false,
                        'error' => 'Категория не найдена'
                    ]
                ];
            }

            if (empty($body['name'])) {
                return [
                    'status' => 400,
                    'data' => [
                        'success' => false,
                        'error' => 'Название категории обязательно'
                    ]
                ];
            }

            $existing = $this->categoryRepository->findByName($body['name']);
            if ($existing !== null && $existing->id !== $id) {
                return [
                    'status' => 400,
                    'data' => [
                        'success' => false,
                        'error' => 'Категория с таким названием уже существует'
                    ]
                ];
            }

            $category->name = $body['name'];
            $this->categoryRepository->update($category);
            $category = $this->categoryRepository->findById($id);

            return [
                'status' => 200,
                'data' => [
                    'success' => true,
                    'data' => $category->toArray(),
                    'message' => 'Категория успешно обновлена'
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

    public function delete(array $params, array $body, array $query): array
    {
        try {
            $id = (int)$params['id'];
            $category = $this->categoryRepository->findById($id);

            if ($category === null) {
                return [
                    'status' => 404,
                    'data' => [
                        'success' => false,
                        'error' => 'Категория не найдена'
                    ]
                ];
            }

            $this->categoryRepository->delete($id);

            return [
                'status' => 200,
                'data' => [
                    'success' => true,
                    'message' => 'Категория успешно удалена'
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
}