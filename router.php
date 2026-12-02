<?php
/**
 * Роутер для встроенного сервера PHP (локальный запуск):
 *     php -S localhost:8000 router.php
 * Делает то же, что .htaccess на Apache: закрывает служебные папки и файлы базы.
 */
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

if (preg_match('~^/(includes|database|tests)(/|$)|\.(sqlite|sql|md|log)$|^/router\.php$~i', $path)
    || (str_starts_with($path, '/uploads/') && preg_match('~\.(php|phtml|phar)$~i', $path))) {
    http_response_code(404);
    require __DIR__ . '/includes/bootstrap.php';
    abort(404);
}

// Несуществующий адрес → страница 404 сайта
if ($path !== '/' && !file_exists(__DIR__ . $path)) {
    require __DIR__ . '/includes/bootstrap.php';
    abort(404);
}

return false; // остальное сервер отдаёт как обычно
