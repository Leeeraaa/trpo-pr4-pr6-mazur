<?php
declare(strict_types=1);

final class Product
{
    public function __construct(
        private int $id,
        private string $name,
        private float $price,
        private int $categoryId,
        private bool $active = true
    ) {
        if ($id < 1 || $categoryId < 1) {
            throw new InvalidArgumentException('Идентификаторы должны быть положительными.');
        }
        if (trim($name) === '' || strlen(trim($name)) > 120) {
            throw new InvalidArgumentException('Название товара не должно быть пустым или слишком длинным.');
        }
        if (!is_finite($price) || $price < 0) {
            throw new InvalidArgumentException('Цена должна быть неотрицательным числом.');
        }
        $this->name = trim($name);
    }

    public function id(): int { return $this->id; }
    public function name(): string { return $this->name; }
    public function price(): float { return $this->price; }
    public function categoryId(): int { return $this->categoryId; }
    public function isActive(): bool { return $this->active; }
    public function belongsToCategory(int $categoryId): bool { return $this->categoryId === $categoryId; }
    public function formattedPrice(): string { return number_format($this->price, 2, ',', ' ') . ' ₽'; }
}
