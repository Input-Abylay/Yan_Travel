<?php
/* =========================================================
   tours.php — работа с турами: поиск, фильтры, CRUD
   ========================================================= */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validation.php';

const PRICE_RANGES = [
    'low'  => [0, 80000],
    'mid'  => [80001, 150000],
    'high' => [150001, 100000000],
];

const SORT_OPTIONS = [
    'popular'    => 't.reviews_count DESC, t.rating DESC',
    'price-asc'  => 't.price ASC, t.rating DESC',
    'price-desc' => 't.price DESC, t.rating DESC',
    'rating'     => 't.rating DESC, t.reviews_count DESC',
    'new'        => 't.created_at DESC, t.id DESC',
];

// Общая часть запроса: тур + страна + тип отдыха (JOIN трёх таблиц)
const TOUR_SELECT = '
    SELECT t.*, c.name AS country, tt.code AS type, tt.name AS type_name
    FROM tours t
    JOIN countries c   ON c.id = t.country_id
    JOIN tour_types tt ON tt.id = t.type_id';

/* ---------- Каталог: поиск, фильтры, сортировка, пагинация ---------- */

// Приводит фильтры из запроса к допустимым значениям (всё лишнее отбрасывается)
function normalizeTourFilters(array $input): array
{
    $sort = strParam($input, 'sort', 20);
    $price = strParam($input, 'price', 10);
    $stars = intParam($input, 'stars');
    return [
        'q'       => strParam($input, 'q', 100),
        'type'    => strParam($input, 'type', 20),
        'country' => strParam($input, 'country', 60),
        'price'   => isset(PRICE_RANGES[$price]) ? $price : '',
        'stars'   => $stars >= 1 && $stars <= 5 ? $stars : 0,
        'sort'    => isset(SORT_OPTIONS[$sort]) ? $sort : 'popular',
    ];
}

/**
 * Фильтрация и сортировка по нескольким условиям одновременно.
 * Все значения передаются через параметры запроса — SQL-инъекция невозможна.
 */
function searchTours(array $filters, int $page = 1, int $perPage = CATALOG_PER_PAGE, ?int $userId = null): array
{
    $where = ['t.is_active = 1'];
    $params = [];

    if ($filters['q'] !== '') {
        $where[] = "(ulower(t.title) LIKE :q ESCAPE '\\' OR ulower(t.city) LIKE :q ESCAPE '\\'
                     OR ulower(t.hotel) LIKE :q ESCAPE '\\' OR ulower(c.name) LIKE :q ESCAPE '\\')";
        // Символы % и _ из запроса экранируются, чтобы они искались как обычные символы
        $params[':q'] = '%' . addcslashes(mb_strtolower($filters['q']), '%_\\') . '%';
    }
    if ($filters['type'] !== '') {
        $where[] = 'tt.code = :type';
        $params[':type'] = $filters['type'];
    }
    if ($filters['country'] !== '') {
        $where[] = 'c.name = :country';
        $params[':country'] = $filters['country'];
    }
    if ($filters['price'] !== '') {
        [$min, $max] = PRICE_RANGES[$filters['price']];
        $where[] = 't.price BETWEEN :min_price AND :max_price';
        $params[':min_price'] = $min;
        $params[':max_price'] = $max;
    }
    if ($filters['stars'] > 0) {
        $where[] = 't.stars >= :stars';
        $params[':stars'] = $filters['stars'];
    }

    $whereSql = implode(' AND ', $where);
    $from = 'FROM tours t JOIN countries c ON c.id = t.country_id JOIN tour_types tt ON tt.id = t.type_id';

    $total = (int) fetchValue("SELECT COUNT(*) $from WHERE $whereSql", $params);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);

    $params[':uid'] = $userId ?? 0;
    $params[':limit'] = $perPage;
    $params[':offset'] = ($page - 1) * $perPage;

    // LEFT JOIN с избранным: отмечаем туры, которые пользователь сохранил
    $items = fetchAll(
        "SELECT t.*, c.name AS country, tt.code AS type, tt.name AS type_name,
                CASE WHEN f.tour_id IS NULL THEN 0 ELSE 1 END AS is_favorite
         $from
         LEFT JOIN favorites f ON f.tour_id = t.id AND f.user_id = :uid
         WHERE $whereSql
         ORDER BY " . SORT_OPTIONS[$filters['sort']] . "
         LIMIT :limit OFFSET :offset",
        $params
    );

    return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
}

function getTour(int $id, bool $onlyActive = true): ?array
{
    $sql = TOUR_SELECT . ' WHERE t.id = ?' . ($onlyActive ? ' AND t.is_active = 1' : '');
    $tour = fetchOne($sql, [$id]);
    if ($tour) {
        $tour['features'] = fetchAll('SELECT feature FROM tour_features WHERE tour_id = ? ORDER BY position, id', [$id]);
        $tour['features'] = array_column($tour['features'], 'feature');
    }
    return $tour;
}

// Самые популярные туры для главной
function popularTours(int $limit = 6): array
{
    return fetchAll(TOUR_SELECT . ' WHERE t.is_active = 1 ORDER BY t.rating DESC, t.reviews_count DESC LIMIT ?', [$limit]);
}

// Похожие туры: сначала того же типа, затем остальные
function similarTours(array $tour, int $limit = 3): array
{
    return fetchAll(
        TOUR_SELECT . ' WHERE t.is_active = 1 AND t.id <> :id
         ORDER BY CASE WHEN t.type_id = :type THEN 0 ELSE 1 END, ABS(t.price - :price) LIMIT :limit',
        [':id' => $tour['id'], ':type' => $tour['type_id'], ':price' => $tour['price'], ':limit' => $limit]
    );
}

// Типы отдыха с количеством туров (LEFT JOIN: тип без туров тоже попадёт в список с нулём)
function tourTypesWithCounts(): array
{
    return fetchAll(
        'SELECT tt.id, tt.code, tt.name, COUNT(t.id) AS tours_count
         FROM tour_types tt
         LEFT JOIN tours t ON t.type_id = tt.id AND t.is_active = 1
         GROUP BY tt.id ORDER BY tt.id'
    );
}

// Страны, в которых есть активные туры
function countriesWithTours(): array
{
    return fetchAll(
        'SELECT c.name, COUNT(t.id) AS tours_count
         FROM countries c JOIN tours t ON t.country_id = c.id AND t.is_active = 1
         GROUP BY c.id ORDER BY c.name'
    );
}

function tourTypes(): array
{
    return fetchAll('SELECT id, code, name FROM tour_types ORDER BY id');
}

/* ---------- Администрирование туров (CRUD) ---------- */

function parseFeatures(string $text): array
{
    $lines = array_map('trim', preg_split('/\R/u', $text) ?: []);
    return array_values(array_filter($lines, fn($line) => $line !== ''));
}

// Проверяет данные формы тура; возвращает [ошибки, очищенные данные]
function validateTourData(array $input): array
{
    $data = [
        'title'       => strParam($input, 'title', 120),
        'country'     => strParam($input, 'country', 60),
        'city'        => strParam($input, 'city', 60),
        'type'        => strParam($input, 'type', 20),
        'hotel'       => strParam($input, 'hotel', 120),
        'stars'       => strParam($input, 'stars', 2),
        'meal'        => strParam($input, 'meal', 30),
        'nights'      => strParam($input, 'nights', 5),
        'price'       => strParam($input, 'price', 12),
        'rating'      => str_replace(',', '.', strParam($input, 'rating', 5)),
        'image'       => strParam($input, 'image', 300),
        'description' => strParam($input, 'description', 3000),
        'features'    => parseFeatures((string) ($input['features'] ?? '')),
        'is_active'   => !empty($input['is_active']) ? 1 : 0,
    ];
    $errors = [];

    if ($data['title'] === '') $errors['title'] = 'Введите название тура';
    elseif (mb_strlen($data['title']) < 5) $errors['title'] = 'Название должно содержать минимум 5 символов';
    if ($data['country'] === '') $errors['country'] = 'Укажите страну';
    if ($data['city'] === '') $errors['city'] = 'Укажите город';
    if ($data['hotel'] === '') $errors['hotel'] = 'Укажите название отеля';

    $typeId = fetchValue('SELECT id FROM tour_types WHERE code = ?', [$data['type']]);
    if ($typeId === null) $errors['type'] = 'Выберите тип отдыха';
    $data['type_id'] = (int) $typeId;

    if ($error = validateIntRange($data['stars'], 1, 5, 'Звёздность — от 1 до 5')) $errors['stars'] = $error;
    if (!in_array($data['meal'], MEAL_TYPES, true)) $errors['meal'] = 'Выберите тип питания из списка';
    if ($error = validateIntRange($data['nights'], 1, 30, 'Количество ночей — целое число от 1 до 30')) $errors['nights'] = $error;
    if ($error = validateIntRange($data['price'], 1000, 10000000, 'Цена — целое число от 1 000 до 10 000 000 ₽')) $errors['price'] = $error;

    if (!is_numeric($data['rating']) || (float) $data['rating'] < 1 || (float) $data['rating'] > 5) {
        $errors['rating'] = 'Рейтинг — число от 1 до 5, например 4.7';
    }
    if ($data['image'] === '' && empty($input['_has_upload'])) $errors['image'] = 'Укажите путь к фото или загрузите файл';
    elseif ($data['image'] !== '' && !preg_match(IMAGE_PATH_PATTERN, $data['image'])) {
        $errors['image'] = 'Путь должен начинаться с https://, images/ или uploads/';
    }
    if (mb_strlen($data['description']) < 20) $errors['description'] = 'Описание должно содержать минимум 20 символов';
    if (count($data['features']) === 0) $errors['features'] = 'Добавьте хотя бы одну особенность тура';
    elseif (count($data['features']) > 15) $errors['features'] = 'Не больше 15 особенностей';

    return [$errors, $data];
}

/**
 * Создание или изменение тура в одной транзакции:
 * страна (добавляется при необходимости) + тур + список особенностей.
 */
function saveTour(array $data, ?int $id = null): int
{
    return transaction(function (PDO $pdo) use ($data, $id): int {
        query('INSERT OR IGNORE INTO countries (name) VALUES (?)', [$data['country']]);
        $countryId = (int) fetchValue('SELECT id FROM countries WHERE name = ?', [$data['country']]);

        $params = [
            ':title' => $data['title'], ':country_id' => $countryId, ':type_id' => $data['type_id'],
            ':city' => $data['city'], ':hotel' => $data['hotel'], ':stars' => (int) $data['stars'],
            ':rating' => round((float) $data['rating'], 1), ':nights' => (int) $data['nights'],
            ':price' => (int) $data['price'], ':meal' => $data['meal'], ':image' => $data['image'],
            ':description' => $data['description'], ':is_active' => $data['is_active'],
        ];

        if ($id) {
            $params[':id'] = $id;
            query('UPDATE tours SET title = :title, country_id = :country_id, type_id = :type_id, city = :city,
                          hotel = :hotel, stars = :stars, rating = :rating, nights = :nights, price = :price,
                          meal = :meal, image = :image, description = :description, is_active = :is_active
                   WHERE id = :id', $params);
            query('DELETE FROM tour_features WHERE tour_id = ?', [$id]);
        } else {
            query('INSERT INTO tours (title, country_id, type_id, city, hotel, stars, rating, reviews_count, nights,
                                      price, meal, image, description, is_active)
                   VALUES (:title, :country_id, :type_id, :city, :hotel, :stars, :rating, 0, :nights,
                           :price, :meal, :image, :description, :is_active)', $params);
            $id = (int) $pdo->lastInsertId();
        }

        $insert = $pdo->prepare('INSERT INTO tour_features (tour_id, feature, position) VALUES (?, ?, ?)');
        foreach ($data['features'] as $index => $feature) {
            $insert->execute([$id, mb_substr($feature, 0, 120), $index + 1]);
        }
        return $id;
    });
}

// Удаление тура: особенности, отзывы и избранное удаляются каскадно,
// а у бронирований tour_id становится NULL — история заказов сохраняется
function deleteTour(int $id): bool
{
    return query('DELETE FROM tours WHERE id = ?', [$id])->rowCount() > 0;
}
