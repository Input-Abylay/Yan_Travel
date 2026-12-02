<?php
/* =========================================================
   helpers.php — общие функции: адреса, вывод, форматирование
   ========================================================= */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/* ---------- Адреса ---------- */

// Путь от корня веб-сервера до папки проекта, например '' или '/pw'
function basePath(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $appRoot = realpath(APP_ROOT) ?: APP_ROOT;
    $base = ($docRoot !== '' && str_starts_with($appRoot, $docRoot))
        ? str_replace('\\', '/', substr($appRoot, strlen($docRoot)))
        : '';
    return $base = rtrim($base, '/');
}

// url('tour.php', ['id' => 5]) → /pw/tour.php?id=5
function url(string $path = '', array $params = []): string
{
    $url = basePath() . '/' . ltrim($path, '/');
    $params = array_filter($params, fn($value) => $value !== null && $value !== '');
    return $params ? $url . '?' . http_build_query($params) : $url;
}

// Картинка тура или аватар: внешняя ссылка, загруженный файл или заглушка
function asset(?string $path): string
{
    if ($path === null || $path === '') {
        return url('images/placeholder.svg');
    }
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    return url($path);
}

function redirect(string $path, array $params = []): never
{
    header('Location: ' . url($path, $params));
    exit;
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ---------- Безопасный вывод (защита от XSS) ---------- */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------- Чтение параметров ---------- */
// Числа из JSON приходят как int, из форм — как строки; массивы и объекты отбрасываются
function intParam(array $source, string $name, int $default = 0): int
{
    $value = $source[$name] ?? null;
    $value = is_int($value) ? (string) $value : $value;
    return (is_string($value) && preg_match('/^\d{1,9}$/', $value)) ? (int) $value : $default;
}

function strParam(array $source, string $name, int $maxLength = 200): string
{
    $value = $source[$name] ?? '';
    return is_scalar($value) && !is_bool($value) ? mb_substr(trim((string) $value), 0, $maxLength) : '';
}

/* ---------- Flash-сообщения (показываются один раз после редиректа) ---------- */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function takeFlashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/* ---------- Форматирование ---------- */
function formatPrice(int|float $value): string
{
    return number_format((float) $value, 0, ',', ' ') . "\u{00A0}₽";
}

// '2026-11-20' или '2026-11-20 10:00:00' → '20.11.2026'
function formatDate(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $time = strtotime($date);
    return $time ? date('d.m.Y', $time) : '—';
}

function formatDateTime(?string $date, ?string $time = null): string
{
    return $time ? formatDate($date) . ', ' . $time : formatDate($date);
}

function formatRating(float|int|string|null $rating): string
{
    return str_replace('.', ',', number_format((float) $rating, 1));
}

// pluralize(5, ['тур', 'тура', 'туров']) → 'туров'
function pluralize(int $number, array $forms): string
{
    $n10 = $number % 10;
    $n100 = $number % 100;
    if ($n10 === 1 && $n100 !== 11) {
        return $forms[0];
    }
    if ($n10 >= 2 && $n10 <= 4 && ($n100 < 10 || $n100 >= 20)) {
        return $forms[1];
    }
    return $forms[2];
}

function formatNights(int $nights): string
{
    return $nights . ' ' . pluralize($nights, ['ночь', 'ночи', 'ночей']);
}

function formatTravelers(int $adults, int $children): string
{
    $text = $adults . ' ' . pluralize($adults, ['взрослый', 'взрослых', 'взрослых']);
    if ($children > 0) {
        $text .= ', ' . $children . ' ' . pluralize($children, ['ребёнок', 'ребёнка', 'детей']);
    }
    return $text;
}

function addDays(string $date, int $days): string
{
    return date('Y-m-d', strtotime($date . ' ' . ($days >= 0 ? '+' : '') . $days . ' days'));
}

function today(): string
{
    return date('Y-m-d');
}

/* ---------- Готовые HTML-блоки ---------- */
function renderStars(int $count): string
{
    $label = $count . ' ' . pluralize($count, ['звезда', 'звезды', 'звёзд']);
    return '<span class="stars" aria-label="' . e($label) . '">' . str_repeat('★', $count) . '</span>';
}

function statusBadge(string $status): string
{
    return '<span class="badge badge--' . e($status) . '">' . e(BOOKING_STATUSES[$status] ?? $status) . '</span>';
}

function initials(array $user): string
{
    return mb_strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1));
}

function renderAvatar(array $user): string
{
    if (!empty($user['photo'])) {
        return '<img src="' . e(asset($user['photo'])) . '" alt="">';
    }
    return e(initials($user));
}

function imageFallback(): string
{
    return 'onerror="this.onerror=null;this.src=\'' . e(url('images/placeholder.svg')) . '\'"';
}

// Постраничная навигация: ссылки сохраняют текущие параметры фильтров
function renderPagination(int $page, int $pages, array $params = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $path = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    $link = function (int $number) use ($params, $path): string {
        return e($path . '?' . http_build_query(['page' => $number] + $params));
    };

    $html = '<nav class="pagination" aria-label="Страницы">';
    $html .= $page > 1
        ? '<a class="pagination__link" href="' . $link($page - 1) . '" aria-label="Предыдущая страница">←</a>'
        : '<span class="pagination__link pagination__link--disabled" aria-hidden="true">←</span>';
    for ($i = 1; $i <= $pages; $i++) {
        $html .= $i === $page
            ? '<span class="pagination__link pagination__link--active" aria-current="page">' . $i . '</span>'
            : '<a class="pagination__link" href="' . $link($i) . '">' . $i . '</a>';
    }
    $html .= $page < $pages
        ? '<a class="pagination__link" href="' . $link($page + 1) . '" aria-label="Следующая страница">→</a>'
        : '<span class="pagination__link pagination__link--disabled" aria-hidden="true">→</span>';
    return $html . '</nav>';
}

/* ---------- Ошибки ---------- */

// Показывает страницу ошибки (404, 403, 400, 500) и завершает работу
function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $errorCode = $code;
    $errorMessage = $message;
    require APP_ROOT . '/includes/error_page.php';
    exit;
}

/* ---------- JSON-ответы для API ---------- */
function jsonResponse(array $payload, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonError(string $message, int $code = 400, array $extra = []): never
{
    jsonResponse(['status' => 'error', 'message' => $message] + $extra, $code);
}

// Тело JSON-запроса (fetch с Content-Type: application/json) или обычная форма
function requestData(): array
{
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($type, 'application/json')) {
        $data = json_decode(file_get_contents('php://input') ?: '', true);
        if (!is_array($data)) {
            jsonError('Некорректный JSON в теле запроса', 400);
        }
        return $data;
    }
    return $_POST;
}
