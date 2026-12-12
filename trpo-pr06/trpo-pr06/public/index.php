<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../src/functions.php';
$paths = require __DIR__ . '/../config.php';

$_SESSION['display_name'] = $_SESSION['display_name'] ?? 'Гость';
$sourcePath = $paths['source_path'];
$storagePath = $paths['storage_path'];
$error = '';
$message = isset($_SESSION['flash']) && is_string($_SESSION['flash']) ? $_SESSION['flash'] : '';
unset($_SESSION['flash']);
$page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'notes';
if ($page !== 'notes') {
    http_response_code(404);
    render('404', ['page' => $page]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    if ($action === 'set_name') {
        $displayName = isset($_POST['display_name']) && is_string($_POST['display_name']) ? trim($_POST['display_name']) : '';
        $length = preg_match_all('/./us', $displayName, $characters);
        if ($length !== false && $length >= 2 && $length <= 40) {
            $_SESSION['display_name'] = $displayName;
            $_SESSION['flash'] = 'Имя сохранено в текущей сессии.';
        } else {
            $_SESSION['flash'] = 'Имя должно содержать от 2 до 40 символов.';
        }
    } elseif ($action === 'clear_name') {
        unset($_SESSION['display_name']);
        $_SESSION['display_name'] = 'Гость';
        $_SESSION['flash'] = 'Имя сброшено до значения по умолчанию.';
    } elseif ($action === 'add_note') {
        $title = isset($_POST['title']) && is_string($_POST['title']) ? trim($_POST['title']) : '';
        $length = preg_match_all('/./us', $title, $characters);
        try {
            if ($length === false || $length < 3 || $length > 120) {
                throw new InvalidArgumentException('Заголовок должен содержать от 3 до 120 символов.');
            }
            $notes = loadNotes($sourcePath, $storagePath);
            $ids = array_map(static fn (array $note): int => (int) ($note['id'] ?? 0), $notes);
            $notes[] = ['id' => ($ids === [] ? 0 : max($ids)) + 1, 'title' => $title, 'done' => false];
            saveNotes($storagePath, $notes);
            $_SESSION['flash'] = 'Заметка сохранена в JSON-хранилище.';
        } catch (Throwable $exception) {
            $_SESSION['flash'] = $exception->getMessage();
        }
    }
    header('Location: index.php');
    exit;
}

try {
    $notes = loadNotes($sourcePath, $storagePath);
    $users = loadJsonList(__DIR__ . '/../data/users.json');
    $scenarios = loadJsonList(__DIR__ . '/../data/session_scenarios.json');
} catch (Throwable $exception) {
    $notes = [];
    $users = [];
    $scenarios = [];
    $error = $exception->getMessage();
}
render('list', [
    'notes' => $notes,
    'users' => $users,
    'scenarios' => $scenarios,
    'displayName' => (string) ($_SESSION['display_name'] ?? 'Гость'),
    'message' => $message,
    'error' => $error,
]);



