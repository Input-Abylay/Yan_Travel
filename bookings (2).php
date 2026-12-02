<?php
/* =========================================================
   bookings.php — бизнес-логика бронирований
   расчёт стоимости, создание, отмена, смена статуса, история
   ========================================================= */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

function roomTypes(): array
{
    return fetchAll('SELECT id, code, name, coefficient FROM room_types ORDER BY coefficient');
}

function departureCities(): array
{
    return fetchAll('SELECT id, name FROM departure_cities ORDER BY id');
}

// Итоговая цена: взрослые + дети со скидкой 50%, умноженные на коэффициент номера
function calculateTotal(int $price, int $adults, int $children, float $coefficient): int
{
    return (int) round(($price * $adults + $price * CHILD_DISCOUNT * $children) * $coefficient);
}

// Общий запрос: бронь + клиент + тур + город вылета + тип номера (JOIN пяти таблиц)
const BOOKING_SELECT = '
    SELECT b.*, u.first_name, u.last_name, u.email,
           dc.name AS departure_city, rt.code AS room_code, rt.name AS room_name,
           t.image AS tour_image, t.is_active AS tour_active
    FROM bookings b
    JOIN users u             ON u.id = b.user_id
    JOIN departure_cities dc ON dc.id = b.departure_city_id
    JOIN room_types rt       ON rt.id = b.room_type_id
    LEFT JOIN tours t        ON t.id = b.tour_id';

/**
 * Проверяет форму бронирования на сервере. Цену считает сервер —
 * сумма из браузера не принимается, поэтому подделать её нельзя.
 */
function validateBookingData(array $input, array $tour, int $userId): array
{
    $data = [
        'date'     => strParam($input, 'date', 10),
        'time'     => strParam($input, 'time', 5),
        'city_id'  => intParam($input, 'departure_city'),
        'room'     => strParam($input, 'room', 20),
        'adults'   => strParam($input, 'adults', 3),
        'children' => strParam($input, 'children', 3),
        'phone'    => strParam($input, 'phone', 30),
        'comment'  => trim((string) ($input['comment'] ?? '')),
        'agree'    => !empty($input['agree']),
    ];
    $data['children'] = $data['children'] === '' ? '0' : $data['children'];
    $errors = [];

    if ($error = validateDepartureDate($data['date'])) $errors['date'] = $error;
    if ($data['time'] === '') $errors['time'] = 'Выберите время вылета';
    elseif (!in_array($data['time'], DEPARTURE_TIMES, true)) $errors['time'] = 'Выберите время из списка рейсов';

    $city = fetchOne('SELECT id, name FROM departure_cities WHERE id = ?', [$data['city_id']]);
    if (!$city) $errors['departure_city'] = 'Выберите город вылета';

    $room = fetchOne('SELECT id, code, name, coefficient FROM room_types WHERE code = ?', [$data['room']]);
    if (!$room) $errors['room'] = 'Выберите тип номера';

    if ($error = validateIntRange($data['adults'], 1, MAX_ADULTS, 'Взрослых — от 1 до ' . MAX_ADULTS)) $errors['adults'] = $error;
    if ($error = validateIntRange($data['children'], 0, MAX_CHILDREN, 'Детей — от 0 до ' . MAX_CHILDREN)) $errors['children'] = $error;
    if ($error = validatePhone($data['phone'], true)) $errors['phone'] = $error;
    if (mb_strlen($data['comment']) > MAX_COMMENT_LENGTH) $errors['comment'] = 'Комментарий не должен превышать ' . MAX_COMMENT_LENGTH . ' символов';
    if (!$data['agree']) $errors['agree'] = 'Подтвердите согласие с условиями бронирования';

    // Бизнес-правило: нельзя дважды забронировать один тур на ту же дату
    if (!isset($errors['date'])) {
        $duplicate = fetchValue(
            "SELECT id FROM bookings WHERE user_id = ? AND tour_id = ? AND departure_date = ? AND status <> 'cancelled'",
            [$userId, $tour['id'], $data['date']]
        );
        if ($duplicate) {
            $errors['date'] = "У вас уже есть бронирование #{$duplicate} этого тура на эту дату";
        }
    }

    if (!$errors) {
        $data['adults'] = (int) $data['adults'];
        $data['children'] = (int) $data['children'];
        $data['room_id'] = (int) $room['id'];
        $data['total'] = calculateTotal((int) $tour['price'], $data['adults'], $data['children'], (float) $room['coefficient']);
    }
    return [$errors, $data];
}

/**
 * Создание брони — транзакция: запись брони + первая запись в истории статусов.
 * Если вторая вставка не удастся, первая тоже откатится.
 */
function createBooking(array $user, array $tour, array $data): int
{
    return transaction(function (PDO $pdo) use ($user, $tour, $data): int {
        query('INSERT INTO bookings (user_id, tour_id, tour_title, departure_city_id, room_type_id, departure_date,
                                     departure_time, nights, adults, children, price_per_person, total, phone, comment, status)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'pending\')', [
            $user['id'], $tour['id'], $tour['title'], $data['city_id'], $data['room_id'], $data['date'],
            $data['time'], $tour['nights'], $data['adults'], $data['children'], $tour['price'], $data['total'],
            $data['phone'], $data['comment'] !== '' ? $data['comment'] : null,
        ]);
        $bookingId = (int) $pdo->lastInsertId();
        addStatusLog($bookingId, null, 'pending', (int) $user['id'], 'Бронирование создано');
        return $bookingId;
    });
}

function addStatusLog(int $bookingId, ?string $old, string $new, ?int $changedBy, ?string $note): void
{
    query('INSERT INTO booking_status_log (booking_id, old_status, new_status, changed_by, note) VALUES (?, ?, ?, ?, ?)',
        [$bookingId, $old, $new, $changedBy, $note]);
}

function getBooking(int $id): ?array
{
    return fetchOne(BOOKING_SELECT . ' WHERE b.id = ?', [$id]);
}

// Пользователь видит только свои брони; администратор — любые
function getBookingForUser(int $id, array $user): ?array
{
    $booking = getBooking($id);
    if ($booking === null) {
        return null;
    }
    if ((int) $booking['user_id'] !== (int) $user['id'] && $user['role'] !== 'admin') {
        return null; // чужая бронь выглядит как несуществующая — не раскрываем, что она есть
    }
    return $booking;
}

// Брони пользователя + признак «можно оставить отзыв» (коррелированный подзапрос NOT EXISTS)
function userBookings(int $userId): array
{
    return fetchAll(
        "SELECT b.*, dc.name AS departure_city, rt.code AS room_code, rt.name AS room_name,
                t.image AS tour_image, t.is_active AS tour_active,
                CASE WHEN b.status = 'completed' AND b.tour_id IS NOT NULL AND NOT EXISTS (
                     SELECT 1 FROM reviews r WHERE r.user_id = b.user_id AND r.tour_id = b.tour_id
                ) THEN 1 ELSE 0 END AS can_review
         FROM bookings b
         JOIN departure_cities dc ON dc.id = b.departure_city_id
         JOIN room_types rt       ON rt.id = b.room_type_id
         LEFT JOIN tours t        ON t.id = b.tour_id
         WHERE b.user_id = ?
         ORDER BY b.created_at DESC, b.id DESC",
        [$userId]
    );
}

// Отменить можно только будущую поездку, которая ожидает подтверждения или подтверждена
function canCancel(array $booking): bool
{
    return in_array($booking['status'], ['pending', 'confirmed'], true) && $booking['departure_date'] > today();
}

/**
 * Отмена брони пользователем. Проверяется владелец, статус и дата.
 * Возвращает null при успехе или текст ошибки.
 */
function cancelBookingByUser(int $bookingId, array $user): ?string
{
    return transaction(function () use ($bookingId, $user): ?string {
        $booking = fetchOne('SELECT * FROM bookings WHERE id = ?', [$bookingId]);
        if (!$booking || (int) $booking['user_id'] !== (int) $user['id']) {
            return 'Бронирование не найдено';
        }
        if (!canCancel($booking)) {
            return 'Это бронирование уже нельзя отменить';
        }
        query("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$bookingId]);
        addStatusLog($bookingId, $booking['status'], 'cancelled', (int) $user['id'], 'Отменено клиентом');
        return null;
    });
}

/**
 * Смена статуса администратором — транзакция «UPDATE + запись в журнал».
 * Разрешены только переходы из STATUS_TRANSITIONS.
 */
function changeBookingStatus(int $bookingId, string $newStatus, array $admin, string $note = ''): ?string
{
    if (!isset(BOOKING_STATUSES[$newStatus])) {
        return 'Неизвестный статус';
    }
    return transaction(function () use ($bookingId, $newStatus, $admin, $note): ?string {
        $booking = fetchOne('SELECT id, status, departure_date, nights FROM bookings WHERE id = ?', [$bookingId]);
        if (!$booking) {
            return 'Бронирование не найдено';
        }
        $old = $booking['status'];
        if ($old === $newStatus) {
            return 'Бронирование уже в этом статусе';
        }
        if (!in_array($newStatus, STATUS_TRANSITIONS[$old], true)) {
            return sprintf('Нельзя перевести бронь из статуса «%s» в «%s»', BOOKING_STATUSES[$old], BOOKING_STATUSES[$newStatus]);
        }
        if ($newStatus === 'completed' && $booking['departure_date'] > today()) {
            return 'Нельзя завершить поездку, которая ещё не началась';
        }
        query('UPDATE bookings SET status = ? WHERE id = ?', [$newStatus, $bookingId]);
        addStatusLog($bookingId, $old, $newStatus, (int) $admin['id'], $note !== '' ? mb_substr($note, 0, 200) : 'Изменено администратором');
        return null;
    });
}

function bookingHistory(int $bookingId): array
{
    return fetchAll(
        'SELECT l.*, u.first_name, u.last_name, u.role
         FROM booking_status_log l
         LEFT JOIN users u ON u.id = l.changed_by
         WHERE l.booking_id = ? ORDER BY l.changed_at, l.id',
        [$bookingId]
    );
}
