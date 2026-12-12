<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/functions.php';

$version = '1.0.0';
$today = date('d.m.Y');
$employees = [];
$formCases = [];
$dataError = '';
$caseError = '';
$errors = [];
$success = '';
$values = ['name' => '', 'email' => '', 'department' => '', 'experience' => ''];

try {
    $employees = loadEmployees(__DIR__ . '/../data/employees.csv');
} catch (Throwable $exception) {
    $dataError = $exception->getMessage();
}
try {
    $formCases = loadJsonArray(__DIR__ . '/../data/form_cases.json');
} catch (Throwable $exception) {
    $caseError = $exception->getMessage();
}

$departments = array_values(array_unique(array_filter(array_map(
    static fn (array $employee): string => $employee['department'] ?? '',
    $employees
))));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $result = validateEmployeeInput($_POST, $departments);
    $values = $result['values'];
    $errors = $result['errors'];
    if ($errors === []) {
        $success = 'Данные прошли проверку. В этой учебной версии заявка не записывается в файл или базу данных.';
    }
} else {
    $caseId = isset($_GET['case']) && is_string($_GET['case']) ? $_GET['case'] : '';
    foreach ($formCases as $formCase) {
        if (($formCase['case'] ?? '') === $caseId) {
            $values = [
                'name' => is_string($formCase['name'] ?? null) ? $formCase['name'] : '',
                'email' => 'test@example.test',
                'department' => $departments[0] ?? '',
                'experience' => (string) ($formCase['experience'] ?? ''),
            ];
            break;
        }
    }
}

$requestedDepartment = isset($_GET['department']) && is_string($_GET['department']) ? $_GET['department'] : 'all';
$selectedDepartment = in_array($requestedDepartment, $departments, true) ? $requestedDepartment : 'all';
$visibleEmployees = array_values(array_filter($employees, static function (array $employee) use ($selectedDepartment): bool {
    return $selectedDepartment === 'all' || ($employee['department'] ?? '') === $selectedDepartment;
}));

function fieldClass(string $field, array $errors): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Учебная форма заявки и список сотрудников на PHP.">
  <title>Заявка сотрудника — PHP</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <header class="topbar"><div class="container topbar-inner"><a class="brand" href="index.php"><span class="brand-mark">P</span><span>Практика PHP</span></a><span class="top-meta">Версия <?= e($version) ?> <span aria-hidden="true">·</span> <?= e($today) ?></span></div></header>
  <main class="container page-content">
    <section class="page-heading"><p class="eyebrow">Практическая работа № 4</p><h1>Заявка сотрудника</h1><p>Обработка формы на стороне PHP и список записей из CSV.</p></section>

    <?php if ($dataError !== ''): ?><div class="alert alert-error" role="alert"><?= e($dataError) ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="alert alert-success" role="status"><?= e($success) ?> <strong><?= e($values['name']) ?></strong></div><?php endif; ?>
    <?php if ($errors !== []): ?><div class="alert alert-error" role="alert"><strong>Проверьте форму:</strong><ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <div class="content-grid">
      <section class="panel form-panel" id="registration" aria-labelledby="form-title">
        <div class="panel-heading"><p class="eyebrow">Новая запись</p><h2 id="form-title">Заполните заявку</h2><p>Все поля обязательны. Значения проверяются на сервере после отправки.</p></div>
        <form action="index.php" method="post" novalidate>
          <div class="field"><label for="name">Имя</label><input class="control<?= e(fieldClass('name', $errors)) ?>" id="name" name="name" type="text" minlength="2" maxlength="80" required value="<?= e($values['name']) ?>" aria-describedby="name-error"><span class="field-error" id="name-error"><?= e($errors['name'] ?? '') ?></span></div>
          <div class="field"><label for="email">Электронная почта</label><input class="control<?= e(fieldClass('email', $errors)) ?>" id="email" name="email" type="email" required maxlength="254" value="<?= e($values['email']) ?>" aria-describedby="email-error"><span class="field-error" id="email-error"><?= e($errors['email'] ?? '') ?></span></div>
          <div class="field"><label for="department">Отдел</label><select class="control<?= e(fieldClass('department', $errors)) ?>" id="department" name="department" required aria-describedby="department-error"><option value="">Выберите отдел</option><?php foreach ($departments as $department): ?><option value="<?= e($department) ?>"<?= $values['department'] === $department ? ' selected' : '' ?>><?= e($department) ?></option><?php endforeach; ?></select><span class="field-error" id="department-error"><?= e($errors['department'] ?? '') ?></span></div>
          <div class="field"><label for="experience">Стаж работы, лет</label><input class="control<?= e(fieldClass('experience', $errors)) ?>" id="experience" name="experience" type="number" min="0" max="50" step="1" required value="<?= e($values['experience']) ?>" aria-describedby="experience-error"><span class="field-error" id="experience-error"><?= e($errors['experience'] ?? '') ?></span></div>
          <button class="button" type="submit">Проверить заявку</button>
          <p class="form-note">Это демонстрация обработки и проверки. Введённые заявки не сохраняются.</p>
        </form>
      </section>

      <section class="panel data-panel" aria-labelledby="employees-title">
        <div class="panel-heading"><p class="eyebrow">Источник: employees.csv</p><h2 id="employees-title">Сотрудники</h2><p><?= count($visibleEmployees) ?> из <?= count($employees) ?> записей</p></div>
        <form class="filter-form" action="index.php" method="get"><label for="department-filter">Фильтр по отделу</label><div class="filter-row"><select class="control" id="department-filter" name="department"><option value="all">Все отделы</option><?php foreach ($departments as $department): ?><option value="<?= e($department) ?>"<?= $selectedDepartment === $department ? ' selected' : '' ?>><?= e($department) ?></option><?php endforeach; ?></select><button class="button button-secondary" type="submit">Показать</button></div></form>
        <div class="table-wrap"><table><caption>Список сотрудников из исходного CSV</caption><thead><tr><th scope="col">Имя</th><th scope="col">Отдел</th><th scope="col">Стаж</th><th scope="col">Email</th></tr></thead><tbody><?php foreach ($visibleEmployees as $employee): ?><tr><th scope="row"><?= e($employee['name'] ?? '') ?></th><td><?= e($employee['department'] ?? '') ?></td><td><?= e($employee['experience'] ?? '') ?> лет</td><td><a href="mailto:<?= e($employee['email'] ?? '') ?>"><?= e($employee['email'] ?? '') ?></a></td></tr><?php endforeach; ?><?php if ($visibleEmployees === []): ?><tr><td colspan="4">В выбранном отделе пока нет записей.</td></tr><?php endif; ?></tbody></table></div>
      </section>
    </div>

    <section class="panel cases-panel" aria-labelledby="cases-title"><div class="panel-heading"><p class="eyebrow">form_cases.json</p><h2 id="cases-title">Сценарии проверки</h2><p>Выберите пример, затем нажмите «Проверить заявку».</p></div>
      <?php if ($caseError !== ''): ?><p class="field-error"><?= e($caseError) ?></p><?php endif; ?>
      <div class="case-list"><?php foreach ($formCases as $formCase): ?><?php $caseName = is_string($formCase['case'] ?? null) ? $formCase['case'] : ''; ?><a class="case-item" href="index.php?case=<?= rawurlencode($caseName) ?>#registration"><span><strong><?= e($caseName) ?></strong><small>Имя: <?= e((string) ($formCase['name'] ?? '')) ?> · стаж: <?= e((string) ($formCase['experience'] ?? '')) ?></small></span><span class="case-result <?= ($formCase['valid'] ?? false) ? 'case-valid' : 'case-invalid' ?>"><?= ($formCase['valid'] ?? false) ? 'ожидается успех' : 'ожидается ошибка' ?></span></a><?php endforeach; ?></div>
    </section>
    <p class="data-note">Демо-почта test@example.test используется только при подстановке сценариев из JSON.</p>
  </main>
  <footer class="footer"><div class="container">PHP выполняется на сервере; браузер получает готовый HTML.</div></footer>
</body>
</html>

