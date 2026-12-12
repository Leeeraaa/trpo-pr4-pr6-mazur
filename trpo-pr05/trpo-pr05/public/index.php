<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Service/CatalogService.php';

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$service = new CatalogService();
$errors = [];
$products = [];
$categories = [];
try {
    $categories = $service->loadCategories(__DIR__ . '/../data/categories.json');
    $products = $service->loadProducts(__DIR__ . '/../data/products.json');
} catch (Throwable $exception) {
    $errors[] = $exception->getMessage();
}
$activeProducts = $service->activeProducts($products);
$requested = isset($_GET['category']) && is_string($_GET['category']) ? filter_var($_GET['category'], FILTER_VALIDATE_INT) : null;
$categoryId = $requested === false ? null : $requested;
$validIds = array_map(static fn (Category $category): int => $category->id(), $categories);
if ($categoryId !== null && !in_array($categoryId, $validIds, true)) $categoryId = null;
$visible = $service->filterByCategory($activeProducts, $categoryId);
$categoryNames = [];
foreach ($categories as $category) $categoryNames[$category->id()] = $category->name();
?>
<!doctype html>
<html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Каталог товаров — PHP ООП</title><link rel="stylesheet" href="styles.css"></head>
<body><header class="top"><div class="container top-inner"><a class="brand" href="index.php">Модельный каталог</a><span>Практическая работа № 5 · PHP ООП</span></div></header>
<main class="container page"><section class="intro"><p class="eyebrow">Предметная модель</p><h1>Каталог товаров</h1><p>Двенадцать записей из JSON преобразуются в объекты и показываются с учётом категории и активности.</p></section>
<?php foreach ($errors as $error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endforeach; ?>
<section class="summary" aria-label="Сводка каталога"><div><span>Всего записей</span><strong><?= count($products) ?></strong></div><div><span>Активных</span><strong><?= count($activeProducts) ?></strong></div><div><span>Средняя цена активных</span><strong><?= e(number_format($service->averagePrice($activeProducts), 2, ',', ' ')) ?> ₽</strong></div></section>
<section class="catalog"><aside class="filters"><h2>Категория</h2><form method="get" action="index.php"><label for="category">Показать товары</label><select id="category" name="category"><option value="">Все категории</option><?php foreach ($categories as $category): ?><option value="<?= $category->id() ?>"<?= $categoryId === $category->id() ? ' selected' : '' ?>><?= e($category->name()) ?></option><?php endforeach; ?></select><button type="submit">Применить</button><a class="reset" href="index.php">Сбросить</a></form><p class="hint">Неактивные товары не показываются в списке.</p></aside>
<div class="results"><h2>Товары <span><?= count($visible) ?></span></h2><?php if ($visible === []): ?><p class="empty">В этой категории нет активных товаров.</p><?php else: ?><div class="grid"><?php foreach ($visible as $product): ?><article class="card"><p class="category"><?= e($categoryNames[$product->categoryId()] ?? 'Без категории') ?></p><h3><?= e($product->name()) ?></h3><div class="card-bottom"><strong><?= e($product->formattedPrice()) ?></strong><span>№ <?= $product->id() ?></span></div></article><?php endforeach; ?></div><?php endif; ?></div></section>
<section class="note"><h2>Как разделены обязанности</h2><p><code>Product</code> хранит данные и поведение одного товара; <code>Category</code> описывает категорию; <code>CatalogService</code> читает JSON, строит объекты и выполняет фильтрацию и расчёты; этот файл собирает данные и выводит HTML.</p></section></main><footer class="footer"><div class="container">PHP выполняет обработку на сервере; шаблон получает уже подготовленные объекты.</div></footer></body></html>
