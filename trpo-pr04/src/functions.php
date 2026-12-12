<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function loadEmployees(string $path): array
{
    if (!is_readable($path)) {
        throw new RuntimeException('Не удалось прочитать employees.csv.');
    }

    $handle = fopen($path, 'rb');
    if ($handle === false) {
        throw new RuntimeException('Не удалось открыть employees.csv.');
    }

    try {
        $header = fgetcsv($handle, 1000, ';', '"', '\\');
        if ($header === false) {
            return [];
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(static fn ($value): string => trim((string) $value), $header);

        $employees = [];
        while (($row = fgetcsv($handle, 1000, ';', '"', '\\')) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }
            $employee = array_combine($header, $row);
            if (is_array($employee)) {
                $employees[] = array_map(static fn ($value): string => trim((string) $value), $employee);
            }
        }
        return $employees;
    } finally {
        fclose($handle);
    }
}

function loadJsonArray(string $path): array
{
    if (!is_readable($path)) {
        throw new RuntimeException('Не удалось прочитать JSON-файл.');
    }
    $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($decoded)) {
        throw new RuntimeException('JSON должен содержать список записей.');
    }
    return $decoded;
}

function validateEmployeeInput(array $input, array $departments): array
{
    $name = isset($input['name']) && is_string($input['name']) ? trim($input['name']) : '';
    $email = isset($input['email']) && is_string($input['email']) ? trim($input['email']) : '';
    $department = isset($input['department']) && is_string($input['department']) ? trim($input['department']) : '';
    $experienceRaw = isset($input['experience']) && is_string($input['experience']) ? trim($input['experience']) : '';
    $errors = [];

    $nameCharacters = [];
    $nameLength = preg_match_all('/./us', $name, $nameCharacters);
    if ($name === '') {
        $errors['name'] = 'Введите имя.';
    } elseif ($nameLength === false || $nameLength < 2 || $nameLength > 80) {
        $errors['name'] = 'Имя должно содержать от 2 до 80 символов.';
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Введите корректный адрес электронной почты.';
    }
    if (!in_array($department, $departments, true)) {
        $errors['department'] = 'Выберите отдел из списка.';
    }
    $experience = filter_var($experienceRaw, FILTER_VALIDATE_INT);
    if ($experience === false || $experience < 0 || $experience > 50) {
        $errors['experience'] = 'Стаж должен быть целым числом от 0 до 50.';
    }

    return [
        'values' => ['name' => $name, 'email' => $email, 'department' => $department, 'experience' => $experienceRaw],
        'errors' => $errors,
    ];
}

