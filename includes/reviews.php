<?php
/* =========================================================
   reviews.php — отзывы и избранное
   ========================================================= */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function tourReviews(int $tourId): array
{
    return fetchAll(
        'SELECT r.id, r.rating, r.comment, r.created_at, r.user_id, u.first_name, u.last_name, u.photo
         FROM reviews r JOIN users u ON u.id = r.user_id
         WHERE r.tour_id = ? ORDER BY r.created_at DESC',
        [$tourId]
    );
}

/**
 * Отзыв можно оставить, только если у пользователя есть ЗАВЕРШЁННАЯ поездка по этому туру
 * и он ещё не писал отзыв (бизнес-правило — защищает рейтинг от накрутки).
 */
function reviewDeniedReason(int $userId, int $tourId): ?string
{
    $hasTrip = fetchValue(
        "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND tour_id = ? AND status = 'completed'",
        [$userId, $tourId]
    );
    if (!$hasTrip) {
        return 'Отзыв можно оставить только после завершённой поездки по этому туру';
    }
    if (fetchValue('SELECT id FROM reviews WHERE user_id = ? AND tour_id = ?', [$userId, $tourId])) {
        return 'Вы уже оставили отзыв об этом туре';
    }
    return null;
}

function validateReview(array $input): array
{
    $rating = strParam($input, 'rating', 2);
    $comment = trim((string) ($input['comment'] ?? ''));
    $errors = [];
    if (!preg_match('/^[1-5]$/', $rating)) $errors['rating'] = 'Поставьте оценку от 1 до 5';
    if (mb_strlen($comment) < 10) $errors['comment'] = 'Отзыв слишком короткий — минимум 10 символов';
    elseif (mb_strlen($comment) > 1000) $errors['comment'] = 'Отзыв не должен превышать 1000 символов';
    return [$errors, ['rating' => (int) $rating, 'comment' => $comment]];
}

/**
 * Добавление отзыва — транзакция: вставка отзыва + пересчёт рейтинга тура.
 * Рейтинг тура — среднее взвешенное: (rating * count + новая оценка) / (count + 1).
 */
function addReview(int $userId, int $tourId, int $rating, string $comment): array
{
    return transaction(function (PDO $pdo) use ($userId, $tourId, $rating, $comment): array {
        query('INSERT INTO reviews (tour_id, user_id, rating, comment) VALUES (?, ?, ?, ?)', [$tourId, $userId, $rating, $comment]);
        $reviewId = (int) $pdo->lastInsertId();
        query('UPDATE tours
               SET rating = ROUND((rating * reviews_count + ?) / (reviews_count + 1), 1),
                   reviews_count = reviews_count + 1
               WHERE id = ?', [$rating, $tourId]);
        $tour = fetchOne('SELECT rating, reviews_count FROM tours WHERE id = ?', [$tourId]);
        return ['id' => $reviewId, 'rating' => (float) $tour['rating'], 'reviews_count' => (int) $tour['reviews_count']];
    });
}

// Удаление отзыва администратором — тоже с пересчётом рейтинга
function deleteReview(int $reviewId): bool
{
    return transaction(function () use ($reviewId): bool {
        $review = fetchOne('SELECT tour_id, rating FROM reviews WHERE id = ?', [$reviewId]);
        if (!$review) {
            return false;
        }
        query('DELETE FROM reviews WHERE id = ?', [$reviewId]);
        query('UPDATE tours
               SET rating = CASE WHEN reviews_count > 1
                                 THEN ROUND((rating * reviews_count - ?) / (reviews_count - 1), 1)
                                 ELSE rating END,
                   reviews_count = MAX(reviews_count - 1, 0)
               WHERE id = ?', [$review['rating'], $review['tour_id']]);
        return true;
    });
}

/* ---------- Избранное ---------- */

// Добавляет тур в избранное или убирает его; возвращает новое состояние
function toggleFavorite(int $userId, int $tourId): bool
{
    $removed = query('DELETE FROM favorites WHERE user_id = ? AND tour_id = ?', [$userId, $tourId])->rowCount();
    if ($removed) {
        return false;
    }
    query('INSERT INTO favorites (user_id, tour_id) VALUES (?, ?)', [$userId, $tourId]);
    return true;
}

function userFavorites(int $userId): array
{
    return fetchAll(
        'SELECT t.*, c.name AS country, tt.code AS type, tt.name AS type_name, 1 AS is_favorite
         FROM favorites f
         JOIN tours t       ON t.id = f.tour_id AND t.is_active = 1
         JOIN countries c   ON c.id = t.country_id
         JOIN tour_types tt ON tt.id = t.type_id
         WHERE f.user_id = ? ORDER BY f.created_at DESC',
        [$userId]
    );
}
