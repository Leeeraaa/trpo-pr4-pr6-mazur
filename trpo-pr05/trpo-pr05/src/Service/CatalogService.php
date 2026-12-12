<?php
declare(strict_types=1);

require_once __DIR__ . '/../Model/Product.php';
require_once __DIR__ . '/../Model/Category.php';

final class CatalogService
{
    /** @return Category[] */
    public function loadCategories(string $path): array
    {
        $rows = $this->readJson($path);
        $categories = [];
        foreach ($rows as $row) {
            $categories[] = new Category((int) ($row['id'] ?? 0), (string) ($row['name'] ?? ''));
        }
        return $categories;
    }

    /** @return Product[] */
    public function loadProducts(string $path): array
    {
        $rows = $this->readJson($path);
        $products = [];
        foreach ($rows as $row) {
            $products[] = new Product(
                (int) ($row['id'] ?? 0),
                (string) ($row['name'] ?? ''),
                (float) ($row['price'] ?? -1),
                (int) ($row['category_id'] ?? 0),
                (bool) ($row['active'] ?? true)
            );
        }
        return $products;
    }

    /** @param Product[] $products @return Product[] */
    public function filterByCategory(array $products, ?int $categoryId): array
    {
        if ($categoryId === null) return $products;
        return array_values(array_filter($products, static fn (Product $product): bool => $product->belongsToCategory($categoryId)));
    }

    /** @param Product[] $products @return Product[] */
    public function activeProducts(array $products): array
    {
        return array_values(array_filter($products, static fn (Product $product): bool => $product->isActive()));
    }

    /** @param Product[] $products */
    public function averagePrice(array $products): float
    {
        if ($products === []) return 0.0;
        return array_sum(array_map(static fn (Product $product): float => $product->price(), $products)) / count($products);
    }

    /** @param Product[] $products */
    public function findById(array $products, int $id): ?Product
    {
        foreach ($products as $product) if ($product->id() === $id) return $product;
        return null;
    }

    private function readJson(string $path): array
    {
        if (!is_readable($path)) throw new RuntimeException('Файл данных не найден или недоступен.');
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) throw new RuntimeException('Ожидался JSON-массив.');
        return $data;
    }
}
