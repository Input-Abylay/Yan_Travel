<?php
/* =========================================================
   bootstrap.php — подключается первой строкой каждой страницы
   настройки, сессия, обработка ошибок, все модули
   ========================================================= */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/tours.php';
require_once __DIR__ . '/bookings.php';
require_once __DIR__ . '/reviews.php';
require_once __DIR__ . '/reports.php';
require_once __DIR__ . '/tour_card.php';

// Подробные ошибки PHP показываются только при локальной разработке
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);

// Предупреждения PHP превращаем в исключения, чтобы они не терялись
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Любая необработанная ошибка: запись в лог + понятное сообщение пользователю
set_exception_handler(function (Throwable $error): void {
    error_log('[travel] ' . get_class($error) . ': ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());

    $isDbError = $error instanceof PDOException;
    $message = $isDbError
        ? 'Ошибка базы данных. Попробуйте повторить действие позже.'
        : 'Внутренняя ошибка сервера. Мы уже разбираемся.';
    if (APP_DEBUG) {
        $message .= ' [' . $error->getMessage() . ']';
    }

    if (defined('IS_API')) {
        jsonError($message, 500);
    }
    abort(500, $message);
});

// Заголовки безопасности
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

startSession();
