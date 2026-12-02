<?php
/* =========================================================
   Общий файл для всех JSON-эндпоинтов в папке /api
   Ошибки возвращаются в едином формате:
   { "status": "error", "message": "..." } + HTTP-код (400, 401, 403, 404, 405, 419, 422, 500)
   ========================================================= */

define('IS_API', true);
require __DIR__ . '/../includes/bootstrap.php';

// Разрешённые HTTP-методы для эндпоинта
function allowMethods(string ...$methods): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        jsonError("Метод {$method} не поддерживается", 405);
    }
}

// Тур в формате для карточки на странице (JS рисует карточку сам)
function tourToJson(array $tour): array
{
    return [
        'id'            => (int) $tour['id'],
        'title'         => $tour['title'],
        'country'       => $tour['country'],
        'city'          => $tour['city'],
        'type'          => $tour['type'],
        'type_name'     => $tour['type_name'],
        'hotel'         => $tour['hotel'],
        'stars'         => (int) $tour['stars'],
        'rating'        => (float) $tour['rating'],
        'reviews_count' => (int) $tour['reviews_count'],
        'nights'        => (int) $tour['nights'],
        'meal'          => $tour['meal'],
        'price'         => (int) $tour['price'],
        'image'         => asset($tour['image']),
        'url'           => url('tour.php', ['id' => $tour['id']]),
        'is_favorite'   => !empty($tour['is_favorite']),
    ];
}
