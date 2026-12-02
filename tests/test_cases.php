<?php
/* =========================================================
   Автотесты приложения.
   Запускаются на ВРЕМЕННОЙ копии базы (schema.sql + seed.sql),
   поэтому реальные данные сайта не меняются.

   Запуск:  php tests/run.php        (в терминале)
            Админ-панель → «Тесты»   (в браузере)
   ========================================================= */

declare(strict_types=1);

// Проверка, которая бросает исключение с понятным текстом
function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

// Ожидаем, что код упадёт с ошибкой базы данных (сработает ограничение)
function expectDbError(callable $callback, string $mustContain): string
{
    try {
        $callback();
    } catch (PDOException $error) {
        check(str_contains($error->getMessage(), $mustContain), 'Другая ошибка: ' . $error->getMessage());
        return 'база отклонила запрос: ' . $error->getMessage();
    }
    throw new RuntimeException('Ожидалась ошибка базы данных, но запрос выполнился');
}

function testUser(int $id): array
{
    return fetchOne('SELECT * FROM users WHERE id = ?', [$id]);
}

function validBookingInput(array $override = []): array
{
    return $override + [
        'date' => addDays(today(), 30), 'time' => '09:15', 'departure_city' => '1', 'room' => 'standard',
        'adults' => '2', 'children' => '1', 'phone' => '+7 701 234 56 78', 'comment' => '', 'agree' => '1',
    ];
}

/**
 * Список тестов: [категория, тип данных, название, функция].
 * Функция возвращает строку-пояснение (что получилось) или бросает исключение.
 */
function testCases(): array
{
    return [
        /* ---------- Бизнес-логика: расчёт стоимости ---------- */
        ['Бизнес-логика', 'валидные', 'Цена: 2 взрослых + 1 ребёнок, стандарт (100 000 ₽)', function () {
            $total = calculateTotal(100000, 2, 1, 1.0);
            check($total === 250000, "Ожидали 250 000, получили {$total}");
            return 'итого 250 000 ₽ (ребёнок −50%)';
        }],
        ['Бизнес-логика', 'валидные', 'Цена: 1 взрослый, номер «Люкс» (+50%)', function () {
            $total = calculateTotal(72000, 1, 0, 1.5);
            check($total === 108000, "Ожидали 108 000, получили {$total}");
            return 'итого 108 000 ₽';
        }],

        /* ---------- Валидация ---------- */
        ['Валидация', 'граничные', 'Пароль: 7 символов — ошибка, 8 символов — принят', function () {
            check(validatePassword('abcdef1') !== null, '7 символов не должны проходить');
            check(validatePassword('abcdefg1') === null, '8 символов с буквой и цифрой должны проходить');
            check(validatePassword('abcdefgh') !== null, 'пароль без цифры не должен проходить');
            return 'минимальная длина 8, нужны буква и цифра';
        }],
        ['Валидация', 'невалидные', 'Email «student@» и пустой email отклоняются', function () {
            check(validateEmail('student@') !== null, 'student@ принят');
            check(validateEmail('') === 'Введите email', 'пустой email принят');
            check(validateEmail('name@mail.ru') === null, 'корректный email отклонён');
            return validateEmail('student@');
        }],
        ['Валидация', 'граничные', 'Телефон: 9 цифр — ошибка, 10 цифр — принят', function () {
            check(validatePhone('123456789') !== null, '9 цифр приняты');
            check(validatePhone('7001234567') === null, '10 цифр отклонены');
            check(validatePhone('+7 (700) abc') !== null, 'буквы в телефоне приняты');
            return 'диапазон 10–15 цифр';
        }],
        ['Валидация', 'граничные', 'Дата рождения: младше 14 лет и дата в будущем отклоняются', function () {
            check(validateBirthDate(addDays(today(), 1)) !== null, 'дата в будущем принята');
            check(validateBirthDate(date('Y-m-d', strtotime('-13 years'))) !== null, '13 лет принято');
            check(validateBirthDate(date('Y-m-d', strtotime('-14 years -1 day'))) === null, '14 лет отклонено');
            check(validateBirthDate('2001-02-30') !== null, 'несуществующая дата принята');
            return 'возраст от 14 лет, реальная дата';
        }],
        ['Валидация', 'отсутствующие', 'Пустая форма бронирования: ошибки во всех обязательных полях', function () {
            $tour = getTour(1);
            [$errors] = validateBookingData([], $tour, 2);
            foreach (['date', 'time', 'departure_city', 'adults', 'phone', 'agree'] as $field) {
                check(isset($errors[$field]), "Нет ошибки для поля {$field}");
            }
            return count($errors) . ' ошибок: ' . implode(', ', array_keys($errors));
        }],
        ['Валидация', 'граничные', 'Туристы: 6 взрослых и 4 ребёнка — можно, 7 и 5 — нельзя, 0 взрослых — нельзя', function () {
            $tour = getTour(1);
            [$ok] = validateBookingData(validBookingInput(['adults' => '6', 'children' => '4']), $tour, 2);
            check(!isset($ok['adults']) && !isset($ok['children']), 'граничные значения отклонены');
            [$bad] = validateBookingData(validBookingInput(['adults' => '7', 'children' => '5']), $tour, 2);
            check(isset($bad['adults'], $bad['children']), '7 взрослых / 5 детей приняты');
            [$zero] = validateBookingData(validBookingInput(['adults' => '0']), $tour, 2);
            check(isset($zero['adults']), '0 взрослых приняты');
            return 'MAX_ADULTS = 6, MAX_CHILDREN = 4';
        }],
        ['Валидация', 'граничные', 'Дата вылета: сегодня и +366 дней — ошибка, завтра — можно', function () {
            $tour = getTour(1);
            [$today] = validateBookingData(validBookingInput(['date' => today()]), $tour, 2);
            [$tomorrow] = validateBookingData(validBookingInput(['date' => addDays(today(), 1)]), $tour, 2);
            [$far] = validateBookingData(validBookingInput(['date' => addDays(today(), 366)]), $tour, 2);
            check(isset($today['date']) && !isset($tomorrow['date']) && isset($far['date']), 'граница дат нарушена');
            return 'окно бронирования: завтра … +365 дней';
        }],
        ['Валидация', 'невалидные', 'Подмена данных: несуществующее время, город и тип номера', function () {
            [$errors] = validateBookingData(validBookingInput(['time' => '03:00', 'departure_city' => '999', 'room' => 'penthouse']), getTour(1), 2);
            check(isset($errors['time'], $errors['departure_city'], $errors['room']), 'поддельные значения приняты');
            return 'значения вне справочников отклонены сервером';
        }],

        /* ---------- Операции с БД и транзакции ---------- */
        ['База данных', 'валидные', 'Создание брони: запись + история статусов в одной транзакции, сумму считает сервер', function () {
            $tour = getTour(1);
            $before = (int) fetchValue('SELECT COUNT(*) FROM booking_status_log');
            [$errors, $data] = validateBookingData(validBookingInput(['date' => addDays(today(), 40), 'room' => 'suite']), $tour, 2);
            check(!$errors, 'валидная бронь отклонена: ' . implode('; ', $errors));
            $id = createBooking(testUser(2), $tour, $data);
            $booking = getBooking($id);
            check((int) $booking['total'] === calculateTotal(72000, 2, 1, 1.5), 'неверная сумма');
            check((int) fetchValue('SELECT COUNT(*) FROM booking_status_log') === $before + 1, 'нет записи в истории');
            return "бронь #{$id}, сумма " . formatPrice((int) $booking['total']) . ', статус pending';
        }],
        ['Бизнес-логика', 'невалидные', 'Повторная бронь того же тура на ту же дату запрещена', function () {
            $tour = getTour(2);
            $input = validBookingInput(['date' => addDays(today(), 50)]);
            [, $data] = validateBookingData($input, $tour, 3);
            createBooking(testUser(3), $tour, $data);
            [$errors] = validateBookingData($input, $tour, 3);
            check(isset($errors['date']), 'дубликат принят');
            return $errors['date'];
        }],
        ['База данных', 'валидные', 'Откат транзакции: при ошибке ничего не сохраняется', function () {
            $before = (int) fetchValue('SELECT COUNT(*) FROM messages');
            try {
                transaction(function () {
                    query("INSERT INTO messages (name, email, topic, message) VALUES ('Тест', 't@t.ru', 'Другое', 'Сообщение для теста')");
                    throw new RuntimeException('сбой посреди транзакции');
                });
            } catch (RuntimeException) {
            }
            check((int) fetchValue('SELECT COUNT(*) FROM messages') === $before, 'данные сохранились после ROLLBACK');
            return 'ROLLBACK отменил INSERT';
        }],
        ['База данных', 'невалидные', 'Внешний ключ: бронь несуществующего пользователя отклоняется', function () {
            return expectDbError(fn() => query(
                "INSERT INTO bookings (user_id, tour_id, tour_title, departure_city_id, room_type_id, departure_date, departure_time,
                                       nights, adults, children, price_per_person, total, phone)
                 VALUES (9999, 1, 'X', 1, 1, '2027-01-01', '09:15', 7, 1, 0, 1000, 1000, '+77001234567')"
            ), 'FOREIGN KEY');
        }],
        ['База данных', 'граничные', 'CHECK: цена тура 10 ₽ и рейтинг 7 отклоняются базой', function () {
            expectDbError(fn() => query('UPDATE tours SET price = 10 WHERE id = 1'), 'CHECK');
            return expectDbError(fn() => query('UPDATE tours SET rating = 7 WHERE id = 1'), 'CHECK');
        }],
        ['База данных', 'невалидные', 'UNIQUE: второй пользователь с тем же email (в другом регистре)', function () {
            return expectDbError(fn() => query(
                "INSERT INTO users (first_name, last_name, email, password_hash) VALUES ('Иван', 'Дубль', 'IVAN@mail.ru', 'x')"
            ), 'UNIQUE');
        }],
        ['База данных', 'валидные', 'Удаление тура: бронирования остаются в истории (tour_id = NULL)', function () {
            $count = (int) fetchValue('SELECT COUNT(*) FROM bookings WHERE tour_id = 12');
            check($count > 0, 'у тура нет броней для проверки');
            deleteTour(12);
            check((int) fetchValue("SELECT COUNT(*) FROM bookings WHERE tour_id IS NULL AND tour_title LIKE 'Алматы%'") >= $count, 'брони потеряны');
            check((int) fetchValue('SELECT COUNT(*) FROM tour_features WHERE tour_id = 12') === 0, 'особенности не удалены каскадно');
            return "{$count} бронирований сохранены, особенности удалены каскадно";
        }],
        ['База данных', 'валидные', 'Удаление пользователя каскадно удаляет его брони и избранное', function () {
            $bookings = (int) fetchValue('SELECT COUNT(*) FROM bookings WHERE user_id = 5');
            query('DELETE FROM users WHERE id = 5');
            check((int) fetchValue('SELECT COUNT(*) FROM bookings WHERE user_id = 5') === 0, 'брони остались');
            check((int) fetchValue('SELECT COUNT(*) FROM favorites WHERE user_id = 5') === 0, 'избранное осталось');
            return "удалено броней: {$bookings} (ON DELETE CASCADE)";
        }],

        /* ---------- Права доступа ---------- */
        ['Права доступа', 'невалидные', 'Пользователь не может отменить чужую бронь', function () {
            $foreign = (int) fetchValue("SELECT id FROM bookings WHERE user_id = 3 AND status = 'pending' LIMIT 1");
            $error = cancelBookingByUser($foreign, testUser(2));
            check($error === 'Бронирование не найдено', 'чужая бронь отменена!');
            check(fetchValue('SELECT status FROM bookings WHERE id = ?', [$foreign]) === 'pending', 'статус изменился');
            return "бронь #{$foreign} не изменилась: «{$error}»";
        }],
        ['Права доступа', 'невалидные', 'Чужая бронь не видна на странице подтверждения, админу — видна', function () {
            $foreign = (int) fetchValue('SELECT id FROM bookings WHERE user_id = 3 LIMIT 1');
            check(getBookingForUser($foreign, testUser(2)) === null, 'пользователь видит чужую бронь');
            check(getBookingForUser($foreign, testUser(1)) !== null, 'админ не видит бронь');
            return 'проверка владельца выполняется на сервере';
        }],
        ['Бизнес-логика', 'невалидные', 'Завершённую или прошедшую поездку отменить нельзя', function () {
            $done = fetchOne("SELECT id, user_id FROM bookings WHERE status = 'completed' LIMIT 1");
            $error = cancelBookingByUser((int) $done['id'], testUser((int) $done['user_id']));
            check($error !== null, 'завершённая поездка отменена');
            return $error;
        }],
        ['Бизнес-логика', 'невалидные', 'Статусы: «Завершено → Ожидает» запрещено, «Ожидает → Подтверждено» пишет журнал', function () {
            $completed = (int) fetchValue("SELECT id FROM bookings WHERE status = 'completed' LIMIT 1");
            check(changeBookingStatus($completed, 'pending', testUser(1)) !== null, 'запрещённый переход выполнен');
            $pending = (int) fetchValue("SELECT id FROM bookings WHERE status = 'pending' LIMIT 1");
            $logBefore = count(bookingHistory($pending));
            check(changeBookingStatus($pending, 'confirmed', testUser(1)) === null, 'разрешённый переход не выполнен');
            check(count(bookingHistory($pending)) === $logBefore + 1, 'нет записи в журнале');
            return 'переходы проверяются по STATUS_TRANSITIONS';
        }],
        ['Бизнес-логика', 'невалидные', 'Нельзя завершить поездку, которая ещё не началась', function () {
            $future = (int) fetchValue("SELECT id FROM bookings WHERE status = 'confirmed' AND departure_date > ? LIMIT 1", [today()]);
            $error = changeBookingStatus($future, 'completed', testUser(1));
            check($error !== null, 'будущая поездка завершена');
            return $error;
        }],
        ['Бизнес-логика', 'валидные', 'Отзыв: без поездки — запрещён; после поездки — рейтинг тура пересчитан', function () {
            check(reviewDeniedReason(11, 1) !== null, 'отзыв без поездки разрешён');
            $row = fetchOne("SELECT b.user_id, b.tour_id FROM bookings b WHERE b.status = 'completed' AND b.tour_id IS NOT NULL
                             AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.user_id = b.user_id AND r.tour_id = b.tour_id) LIMIT 1");
            check($row !== null, 'нет подходящей поездки');
            $tour = fetchOne('SELECT rating, reviews_count FROM tours WHERE id = ?', [$row['tour_id']]);
            $result = addReview((int) $row['user_id'], (int) $row['tour_id'], 1, 'Тестовый отзыв для проверки рейтинга');
            $expected = round(($tour['rating'] * $tour['reviews_count'] + 1) / ($tour['reviews_count'] + 1), 1);
            check(abs($result['rating'] - $expected) < 0.05 && $result['reviews_count'] === $tour['reviews_count'] + 1, 'рейтинг не пересчитан');
            check(reviewDeniedReason((int) $row['user_id'], (int) $row['tour_id']) !== null, 'второй отзыв разрешён');
            return "рейтинг {$tour['rating']} → {$result['rating']}, отзывов {$result['reviews_count']}";
        }],

        /* ---------- Поиск, фильтры, пагинация ---------- */
        ['Поиск', 'валидные', 'Фильтры вместе: пляж + до 80 000 ₽ + от 4★, сортировка по цене', function () {
            $result = searchTours(normalizeTourFilters(['type' => 'beach', 'price' => 'low', 'stars' => '4', 'sort' => 'price-asc']));
            check($result['total'] > 0, 'ничего не найдено');
            $prices = array_column($result['items'], 'price');
            foreach ($result['items'] as $tour) {
                check($tour['type'] === 'beach' && $tour['price'] <= 80000 && $tour['stars'] >= 4, "тур #{$tour['id']} не подходит под фильтр");
            }
            $sorted = $prices;
            sort($sorted);
            check($prices === $sorted, 'нарушена сортировка');
            return "найдено {$result['total']}: " . implode(', ', array_column($result['items'], 'title'));
        }],
        ['Поиск', 'граничные', 'Пагинация: страница 999 превращается в последнюю, неизвестная сортировка — в «популярные»', function () {
            $filters = normalizeTourFilters(['sort' => 'DROP TABLE']);
            check($filters['sort'] === 'popular', 'сортировка не нормализована');
            $result = searchTours($filters, 999, 9);
            check($result['page'] === $result['pages'] && count($result['items']) > 0, 'страница не ограничена');
            return "страниц: {$result['pages']}, показана {$result['page']}";
        }],

        /* ---------- Безопасность ---------- */
        ['Безопасность', 'невалидные', 'SQL-инъекция в поиске не срабатывает', function () {
            $result = searchTours(normalizeTourFilters(['q' => "' OR 1=1 --", 'country' => "Турция' OR '1'='1"]));
            check($result['total'] === 0, 'инъекция вернула данные');
            check((int) fetchValue('SELECT COUNT(*) FROM tours') > 0, 'таблица повреждена');
            return 'строка ищется как обычный текст (prepared statements)';
        }],
        ['Безопасность', 'невалидные', 'XSS: HTML из пользовательских данных экранируется', function () {
            $escaped = e('<script>alert("xss")</script>');
            check(!str_contains($escaped, '<script>'), 'тег не экранирован');
            return $escaped;
        }],
        ['Безопасность', 'валидные', 'Пароли хранятся как bcrypt-хэш', function () {
            $hash = fetchValue('SELECT password_hash FROM users WHERE email = ?', ['ivan@mail.ru']);
            check(str_starts_with($hash, '$2y$') && $hash !== 'ivan12345', 'пароль не захэширован');
            check(password_verify('ivan12345', $hash) && !password_verify('wrong', $hash), 'проверка хэша не работает');
            return substr($hash, 0, 20) . '…';
        }],

        /* ---------- Отчёты ---------- */
        ['Отчёты', 'валидные', 'Все SQL-отчёты выполняются, график — ровно 12 месяцев', function () {
            foreach (array_keys(REPORTS) as $key) {
                runReport($key);
            }
            check(count(revenueByMonthFilled()) === 12, 'не 12 месяцев');
            $summary = reportRow('summary');
            check((int) $summary['bookings'] === (int) fetchValue('SELECT COUNT(*) FROM bookings'), 'COUNT не совпадает');
            return count(REPORTS) . ' отчётов без ошибок';
        }],
    ];
}

/**
 * Запускает все тесты на временной базе и возвращает результаты.
 * После завершения подключение возвращается к основной базе.
 */
function runAllTests(): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'travel_test_');
    file_put_contents($tmp, '');
    useDatabase($tmp); // пустой файл → схема и демо-данные создаются заново

    $results = [];
    foreach (testCases() as $index => [$category, $kind, $name, $callback]) {
        $started = microtime(true);
        try {
            $details = (string) $callback();
            $passed = true;
        } catch (Throwable $error) {
            $details = $error->getMessage();
            $passed = false;
        }
        $results[] = [
            'number'   => $index + 1,
            'category' => $category,
            'kind'     => $kind,
            'name'     => $name,
            'passed'   => $passed,
            'details'  => $details,
            'ms'       => round((microtime(true) - $started) * 1000, 1),
        ];
    }

    useDatabase(DB_FILE);
    @unlink($tmp);
    return $results;
}
