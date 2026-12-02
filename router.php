<?php
/**
 * Роутер для встроенного сервера PHP (локальный запуск):
 *     php -S localhost:8000 router.php
 * Делает то же, что .htaccess на Apache: закрывает служебные папки и файлы базы.
 * На Vercel этот же роутер подключается из api/vercel.php.
 */
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

if (preg_match('~^/(includes|database|tests)(/|$)|\.(sqlite|sql|md|log)$|^/router\.php$~i', $path)
    || (str_starts_with($path, '/uploads/') && preg_match('~\.(php|phtml|phar)$~i', $path))) {
    http_response_code(404);
    require __DIR__ . '/includes/bootstrap.php';
    abort(404);
}

// На Vercel загруженные фото лежат в /tmp, а не в папке проекта — отдаём их оттуда
if (str_starts_with($path, '/uploads/')) {
    require_once __DIR__ . '/includes/config.php';
    $file = realpath(UPLOAD_DIR . substr($path, strlen('/uploads')));
    $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (IS_VERCEL && $file && is_file($file) && str_starts_with($file, realpath(UPLOAD_DIR) . '/') && isset($types[$ext])) {
        header('Content-Type: ' . $types[$ext]);
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        return true;
    }
}

// Несуществующий адрес → страница 404 сайта
if ($path !== '/' && !file_exists(__DIR__ . $path)) {
    require __DIR__ . '/includes/bootstrap.php';
    abort(404);
}

return false; // остальное сервер отдаёт как обычно
