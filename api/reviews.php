<?php
/**
 * GET  api/reviews.php?tour_id=5                       — отзывы тура
 * POST api/reviews.php { tour_id, rating, comment }    — новый отзыв (только после завершённой поездки)
 */
require __DIR__ . '/_init.php';

allowMethods('GET', 'POST');

function reviewToJson(array $review): array
{
    return [
        'id'         => (int) $review['id'],
        'rating'     => (int) $review['rating'],
        'comment'    => $review['comment'],
        'author'     => $review['first_name'] . ' ' . mb_substr($review['last_name'], 0, 1) . '.',
        'initials'   => initials($review),
        'photo'      => $review['photo'] ? asset($review['photo']) : null,
        'created_at' => $review['created_at'],
        'date'       => formatDate($review['created_at']),
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $tourId = intParam($_GET, 'tour_id');
    if (!fetchValue('SELECT 1 FROM tours WHERE id = ?', [$tourId])) {
        jsonError('Тур не найден', 404);
    }
    jsonResponse(['status' => 'ok', 'items' => array_map('reviewToJson', tourReviews($tourId))]);
}

$user = apiRequireLogin();
$data = requestData();
apiVerifyCsrf($data);

$tourId = filter_var($data['tour_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$tourId || !fetchValue('SELECT 1 FROM tours WHERE id = ? AND is_active = 1', [$tourId])) {
    jsonError('Тур не найден', 404);
}

// Права проверяются на сервере: без завершённой поездки отзыв не примется, даже если отправить запрос вручную
if ($reason = reviewDeniedReason((int) $user['id'], $tourId)) {
    jsonError($reason, 403);
}

[$errors, $clean] = validateReview($data);
if ($errors) {
    jsonError('Проверьте форму отзыва', 422, ['errors' => $errors]);
}

$result = addReview((int) $user['id'], $tourId, $clean['rating'], $clean['comment']);
$review = fetchOne('SELECT r.*, u.first_name, u.last_name, u.photo FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.id = ?', [$result['id']]);

jsonResponse([
    'status'        => 'ok',
    'message'       => 'Спасибо! Отзыв опубликован',
    'review'        => reviewToJson($review),
    'tour_rating'   => $result['rating'],
    'reviews_count' => $result['reviews_count'],
], 201);
