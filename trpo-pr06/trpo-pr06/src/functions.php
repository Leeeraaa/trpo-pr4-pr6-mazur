<?php
declare(strict_types=1);

function loadNotes(string $source, string $storage): array
{
    $path = is_file($storage) ? $storage : $source;
    if (!is_readable($path)) throw new RuntimeException('Файл заметок недоступен.');
    $rows = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($rows)) throw new RuntimeException('В файле заметок ожидался JSON-массив.');
    return $rows;
}

function saveNotes(string $path, array $notes): void
{
    $directory = dirname($path);
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Не удалось создать каталог хранилища.');
    }
    $json = json_encode($notes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    if (file_put_contents($path, $json . PHP_EOL, LOCK_EX) === false) {
        throw new RuntimeException('Не удалось сохранить заметки. Проверьте права на storage/.');
    }
}

function loadJsonList(string $path): array
{
    if (!is_readable($path)) throw new RuntimeException('Файл данных недоступен: ' . basename($path));
    $rows = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($rows)) throw new RuntimeException('Ожидался список в JSON.');
    return $rows;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../templates/' . $template . '.php';
}
