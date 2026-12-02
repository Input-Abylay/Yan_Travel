<?php
/* =========================================================
   reports.php — нетривиальные SQL-запросы для отчётов
   Каждый запрос подписан: какие требования он закрывает.
   Результаты выводятся в админ-панели (Дашборд, Отчёты),
   в личном кабинете и в JSON-API (api/stats.php).
   ========================================================= */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

// Статусы, которые считаются выручкой
const REVENUE_STATUSES = "('confirmed', 'completed')";

const REPORTS = [

    // 1. Агрегаты COUNT / SUM / AVG / MAX + скалярные подзапросы
    'summary' => [
        'title' => 'Общая статистика сервиса',
        'tags'  => ['COUNT', 'SUM', 'AVG', 'MAX', 'подзапросы'],
        'sql'   => "SELECT
    (SELECT COUNT(*) FROM users WHERE role = 'user')                  AS clients,
    (SELECT COUNT(*) FROM tours WHERE is_active = 1)                  AS tours,
    COUNT(*)                                                          AS bookings,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END)               AS pending,
    COALESCE(SUM(CASE WHEN status IN ('confirmed', 'completed') THEN total END), 0) AS revenue,
    ROUND(AVG(CASE WHEN status <> 'cancelled' THEN total END))        AS avg_check,
    MAX(total)                                                        AS max_check,
    (SELECT ROUND(AVG(rating), 2) FROM reviews)                       AS avg_review
FROM bookings",
    ],

    // 2. Запрос по датам + GROUP BY: выручка и брони по месяцам за последние 12 месяцев
    'revenue_by_month' => [
        'title' => 'Бронирования и выручка по месяцам (12 месяцев)',
        'tags'  => ['даты', 'GROUP BY', 'SUM', 'COUNT'],
        'sql'   => "SELECT strftime('%Y-%m', created_at)                    AS month,
       COUNT(*)                                                    AS bookings,
       SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END)       AS cancelled,
       COALESCE(SUM(CASE WHEN status IN ('confirmed', 'completed') THEN total END), 0) AS revenue
FROM bookings
WHERE date(created_at) >= date(:today, 'start of month', '-11 months')
GROUP BY month
ORDER BY month",
    ],

    // 3. JOIN трёх таблиц + агрегаты + GROUP BY + HAVING
    'revenue_by_country' => [
        'title' => 'Популярные страны (от 2 бронирований)',
        'tags'  => ['JOIN ×3', 'COUNT', 'SUM', 'AVG', 'GROUP BY', 'HAVING'],
        'sql'   => "SELECT c.name                                   AS country,
       COUNT(b.id)                              AS bookings,
       SUM(b.adults + b.children)               AS travelers,
       SUM(b.total)                             AS revenue,
       ROUND(AVG(b.total))                      AS avg_check
FROM bookings b
JOIN tours t     ON t.id = b.tour_id
JOIN countries c ON c.id = t.country_id
WHERE b.status IN ('confirmed', 'completed')
GROUP BY c.id
HAVING COUNT(b.id) >= 2
ORDER BY revenue DESC",
    ],

    // 4. LEFT JOIN: типы отдыха даже без броней + агрегаты по нескольким таблицам
    'type_stats' => [
        'title' => 'Статистика по типам отдыха',
        'tags'  => ['LEFT JOIN ×2', 'COUNT DISTINCT', 'AVG', 'SUM', 'GROUP BY'],
        'sql'   => "SELECT tt.name                                          AS type,
       COUNT(DISTINCT t.id)                             AS tours,
       ROUND(AVG(t.price))                              AS avg_price,
       COUNT(b.id)                                      AS bookings,
       COALESCE(SUM(CASE WHEN b.status IN ('confirmed', 'completed') THEN b.total END), 0) AS revenue
FROM tour_types tt
LEFT JOIN tours t    ON t.type_id = tt.id
LEFT JOIN bookings b ON b.tour_id = t.id
GROUP BY tt.id
ORDER BY revenue DESC",
    ],

    // 5. JOIN + GROUP BY + HAVING + сортировка: лучшие клиенты
    'top_clients' => [
        'title' => 'Лучшие клиенты (потратили больше 150 000 ₽)',
        'tags'  => ['JOIN', 'SUM', 'COUNT', 'MAX', 'HAVING'],
        'sql'   => "SELECT u.id, u.first_name || ' ' || u.last_name  AS client,
       u.email,
       COUNT(b.id)                                AS trips,
       SUM(b.total)                               AS spent,
       MAX(b.departure_date)                      AS last_trip
FROM users u
JOIN bookings b ON b.user_id = u.id
WHERE b.status IN ('confirmed', 'completed')
GROUP BY u.id
HAVING SUM(b.total) > 150000
ORDER BY spent DESC
LIMIT 10",
    ],

    // 6. Коррелированный подзапрос: туры дороже среднего по своему типу
    'above_type_average' => [
        'title' => 'Туры дороже средней цены своего типа отдыха',
        'tags'  => ['коррелированный подзапрос', 'AVG', 'JOIN'],
        'sql'   => "SELECT t.id, t.title, tt.name AS type, t.price,
       (SELECT ROUND(AVG(t2.price)) FROM tours t2 WHERE t2.type_id = t.type_id) AS type_avg
FROM tours t
JOIN tour_types tt ON tt.id = t.type_id
WHERE t.price > (SELECT AVG(t2.price) FROM tours t2 WHERE t2.type_id = t.type_id)
ORDER BY tt.name, t.price DESC",
    ],

    // 7. LEFT JOIN + IS NULL: пользователи без единого бронирования
    'users_without_bookings' => [
        'title' => 'Клиенты без бронирований (для рассылки)',
        'tags'  => ['LEFT JOIN', 'IS NULL', 'даты'],
        'sql'   => "SELECT u.id, u.first_name || ' ' || u.last_name AS client, u.email,
       date(u.created_at) AS registered,
       CAST(julianday(:today) - julianday(date(u.created_at)) AS INTEGER) AS days_since_registration
FROM users u
LEFT JOIN bookings b ON b.user_id = u.id
WHERE u.role = 'user' AND b.id IS NULL
ORDER BY u.created_at DESC",
    ],

    // 8. Даты + фильтр по нескольким условиям + JOIN: ближайшие вылеты на 30 дней
    'upcoming_departures' => [
        'title' => 'Ближайшие вылеты (30 дней)',
        'tags'  => ['даты', 'BETWEEN', 'JOIN ×3', 'несколько условий'],
        'sql'   => "SELECT b.id, b.departure_date, b.departure_time, b.tour_title, b.status,
       u.first_name || ' ' || u.last_name AS client, u.email, dc.name AS city,
       b.adults + b.children AS travelers,
       CAST(julianday(b.departure_date) - julianday(:today) AS INTEGER) AS days_left
FROM bookings b
JOIN users u             ON u.id = b.user_id
JOIN departure_cities dc ON dc.id = b.departure_city_id
WHERE b.departure_date BETWEEN date(:today) AND date(:today, '+30 days')
  AND b.status IN ('pending', 'confirmed')
ORDER BY b.departure_date, b.departure_time",
    ],

    // 9. Популярность туров: LEFT JOIN двух таблиц + подзапрос в FROM
    'tour_popularity' => [
        'title' => 'Популярность туров: брони и отзывы на сайте',
        'tags'  => ['LEFT JOIN', 'подзапрос в FROM', 'COUNT', 'AVG', 'MAX'],
        'sql'   => "SELECT t.id, t.title, c.name AS country,
       COUNT(b.id)                          AS bookings,
       COALESCE(r.site_reviews, 0)          AS site_reviews,
       r.avg_site_rating,
       MAX(b.created_at)                    AS last_booking
FROM tours t
JOIN countries c     ON c.id = t.country_id
LEFT JOIN bookings b ON b.tour_id = t.id AND b.status <> 'cancelled'
LEFT JOIN (
    SELECT tour_id, COUNT(*) AS site_reviews, ROUND(AVG(rating), 1) AS avg_site_rating
    FROM reviews GROUP BY tour_id
) r ON r.tour_id = t.id
GROUP BY t.id
ORDER BY bookings DESC, site_reviews DESC
LIMIT 10",
    ],

    // 10. Статистика по датам: за сколько дней бронируют и средняя длина поездки
    'booking_lead_time' => [
        'title' => 'За сколько дней до вылета бронируют (по типам номеров)',
        'tags'  => ['даты', 'julianday', 'AVG', 'MIN', 'MAX', 'JOIN'],
        'sql'   => "SELECT rt.name AS room,
       COUNT(b.id) AS bookings,
       ROUND(AVG(julianday(b.departure_date) - julianday(date(b.created_at)))) AS avg_days_ahead,
       MIN(CAST(julianday(b.departure_date) - julianday(date(b.created_at)) AS INTEGER)) AS min_days,
       MAX(CAST(julianday(b.departure_date) - julianday(date(b.created_at)) AS INTEGER)) AS max_days,
       ROUND(AVG(b.adults + b.children), 1) AS avg_group
FROM bookings b
JOIN room_types rt ON rt.id = b.room_type_id
GROUP BY rt.id
ORDER BY rt.coefficient",
    ],

    // 11. Распределение по статусам с долей в процентах (подзапрос для общего количества)
    'status_distribution' => [
        'title' => 'Распределение бронирований по статусам',
        'tags'  => ['GROUP BY', 'COUNT', 'SUM', 'подзапрос'],
        'sql'   => "SELECT status,
       COUNT(*) AS bookings,
       SUM(total) AS amount,
       ROUND(100.0 * COUNT(*) / (SELECT COUNT(*) FROM bookings), 1) AS percent
FROM bookings
GROUP BY status
ORDER BY bookings DESC",
    ],
];

// Выполняет отчёт по ключу. Параметр :today подставляется только там, где он есть в запросе
function runReport(string $key, array $params = []): array
{
    $sql = REPORTS[$key]['sql'];
    if (str_contains($sql, ':today')) {
        $params[':today'] ??= today();
    }
    return fetchAll($sql, $params);
}

function reportRow(string $key): array
{
    return runReport($key)[0] ?? [];
}

// Статистика пользователя для личного кабинета (агрегаты по его броням)
function userStats(int $userId): array
{
    return fetchOne(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status IN ('pending', 'confirmed') AND departure_date >= :today THEN 1 ELSE 0 END) AS active,
                COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total END), 0) AS spent,
                COUNT(DISTINCT CASE WHEN status = 'completed' THEN tour_id END) AS trips_done,
                MIN(CASE WHEN status IN ('pending', 'confirmed') AND departure_date >= :today THEN departure_date END) AS next_trip
         FROM bookings WHERE user_id = :uid",
        [':uid' => $userId, ':today' => today()]
    ) ?? [];
}

// Названия месяцев для графика: '2026-11' → 'ноя 2026'
function monthLabel(string $month): string
{
    $names = ['янв', 'фев', 'мар', 'апр', 'май', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
    [$year, $number] = explode('-', $month);
    return $names[(int) $number - 1] . ' ' . $year;
}

// Заполняет пропущенные месяцы нулями, чтобы на графике было ровно 12 столбцов
function revenueByMonthFilled(): array
{
    $rows = [];
    foreach (runReport('revenue_by_month') as $row) {
        $rows[$row['month']] = $row;
    }
    $result = [];
    $start = new DateTime(date('Y-m-01', strtotime(today())));
    $start->modify('-11 months');
    for ($i = 0; $i < 12; $i++) {
        $month = $start->format('Y-m');
        $row = $rows[$month] ?? ['bookings' => 0, 'cancelled' => 0, 'revenue' => 0];
        $result[] = [
            'month'     => $month,
            'label'     => monthLabel($month),
            'bookings'  => (int) $row['bookings'],
            'cancelled' => (int) $row['cancelled'],
            'revenue'   => (int) $row['revenue'],
        ];
        $start->modify('+1 month');
    }
    return $result;
}
