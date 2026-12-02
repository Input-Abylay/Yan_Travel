<?php
/**
 * POST api/favorites.php   { "tour_id": 5 }   (заголовок X-CSRF-Token)
 * Добавляет тур в избранное или убирает его. Только для вошедших пользователей.
 * Ответ: { status: "ok", is_favorite: true|false, count: 3, message: "..." }
 */
require __DIR__ . '/_init.php';

allowMethods('POST');
$user = apiRequireLogin();
$data = requestData();
apiVerifyCsrf($data);

$tourId = filter_var($data['tour_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$tourId) {
    jsonError('Не указан тур', 422);
}
$tour = fetchOne('SELECT id, title FROM tours WHERE id = ? AND is_active = 1', [$tourId]);
if (!$tour) {
    jsonError('Тур не найден', 404);
}

$isFavorite = toggleFavorite((int) $user['id'], $tourId);
$count = (int) fetchValue('SELECT COUNT(*) FROM favorites WHERE user_id = ?', [$user['id']]);

jsonResponse([
    'status'      => 'ok',
    'is_favorite' => $isFavorite,
    'count'       => $count,
    'message'     => $isFavorite ? "«{$tour['title']}» добавлен в избранное" : "«{$tour['title']}» убран из избранного",
]);
