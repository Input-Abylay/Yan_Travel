<?php
/* =========================================================
   config.php — настройки приложения
   ========================================================= */

declare(strict_types=1);

date_default_timezone_set('Asia/Almaty');

const APP_NAME = 'Яндекс Путешествия';
const APP_ROOT = __DIR__ . '/..';

// Файл базы данных SQLite создаётся автоматически из database/schema.sql и database/seed.sql
define('DB_FILE', getenv('TRAVEL_DB_FILE') ?: APP_ROOT . '/database/travel.sqlite');

// Режим отладки: подробные ошибки только на локальном компьютере
define('APP_DEBUG', in_array($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', ['127.0.0.1', '::1'], true));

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
const UPLOAD_DIR = APP_ROOT . '/uploads';
const MAX_UPLOAD_SIZE = 1024 * 1024; // 1 МБ
const ALLOWED_IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

// Защита входа от перебора паролей
const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 60;

// Пагинация
const CATALOG_PER_PAGE = 9;
const ADMIN_PER_PAGE = 10;
