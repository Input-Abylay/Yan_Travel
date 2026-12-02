<?php
/* =========================================================
   config.php — настройки приложения
   ========================================================= */

declare(strict_types=1);

date_default_timezone_set('Asia/Almaty');

const APP_NAME = 'Яндекс Путешествия';
const APP_ROOT = __DIR__ . '/..';

// Vercel: файлы проекта только для чтения, писать можно лишь в /tmp
define('IS_VERCEL', getenv('VERCEL') !== false || str_starts_with(__DIR__, '/var/task/'));
define('WRITABLE_ROOT', IS_VERCEL ? sys_get_temp_dir() . '/yan_travel' : APP_ROOT);

// Файл базы данных SQLite создаётся автоматически из database/schema.sql и database/seed.sql
define('DB_FILE', getenv('TRAVEL_DB_FILE') ?: WRITABLE_ROOT . '/database/travel.sqlite');
if (!is_dir(dirname(DB_FILE))) {
    mkdir(dirname(DB_FILE), 0775, true);
}

// Режим отладки: подробные ошибки только на локальном компьютере
// (на Vercel запросы приходят во встроенный сервер с 127.0.0.1, поэтому там отладка выключена)
define('APP_DEBUG', !IS_VERCEL && in_array($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', ['127.0.0.1', '::1'], true));

// Бизнес-правила бронирования
const CHILD_DISCOUNT = 0.5;      // дети до 12 лет — 50% стоимости
const MAX_ADULTS = 6;
const MAX_CHILDREN = 4;
const MAX_COMMENT_LENGTH = 500;
const BOOKING_MAX_DAYS_AHEAD = 365;
const DEPARTURE_TIMES = ['06:30', '09:15', '12:40', '16:05', '19:30', '23:10'];
const MEAL_TYPES = ['Без питания', 'Завтрак', 'Полупансион', 'Всё включено'];

const BOOKING_STATUSES = [
    'pending'   => 'Ожидает подтверждения',
    'confirmed' => 'Подтверждено',
    'completed' => 'Завершено',
    'cancelled' => 'Отменено',
];

// Какие переходы статусов разрешены администратору
const STATUS_TRANSITIONS = [
    'pending'   => ['confirmed', 'cancelled'],
    'confirmed' => ['completed', 'cancelled', 'pending'],
    'completed' => [],
    'cancelled' => ['pending'],
];

// Загрузка файлов
define('UPLOAD_DIR', WRITABLE_ROOT . '/uploads');
const MAX_UPLOAD_SIZE = 1024 * 1024; // 1 МБ
const ALLOWED_IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

// Защита входа от перебора паролей
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 60;

// Пагинация
const CATALOG_PER_PAGE = 9;
const ADMIN_PER_PAGE = 10;
