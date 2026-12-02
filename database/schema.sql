-- =========================================================
--  Яндекс Путешествия — схема базы данных (SQLite 3)
--  12 связанных таблиц: первичные и внешние ключи,
--  UNIQUE, NOT NULL, CHECK, каскадное удаление и индексы.
--  Внешние ключи включаются в PHP: PRAGMA foreign_keys = ON
-- =========================================================

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS booking_status_log;
DROP TABLE IF EXISTS favorites;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS tour_features;
DROP TABLE IF EXISTS tours;
DROP TABLE IF EXISTS room_types;
DROP TABLE IF EXISTS departure_cities;
DROP TABLE IF EXISTS tour_types;
DROP TABLE IF EXISTS countries;
DROP TABLE IF EXISTS users;

-- 1. Пользователи (роль: user / admin)
CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    first_name    TEXT    NOT NULL CHECK (length(first_name) BETWEEN 2 AND 40),
    last_name     TEXT    NOT NULL CHECK (length(last_name) BETWEEN 2 AND 40),
    email         TEXT    NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT    NOT NULL,
    phone         TEXT,
    birth_date    TEXT,
    photo         TEXT,
    role          TEXT    NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin')),
    created_at    TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- 2. Страны (справочник)
CREATE TABLE countries (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT    NOT NULL UNIQUE
);

-- 3. Типы отдыха (справочник)
CREATE TABLE tour_types (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT    NOT NULL UNIQUE,
    name TEXT    NOT NULL
);

-- 4. Города вылета (справочник)
CREATE TABLE departure_cities (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT    NOT NULL UNIQUE
);

-- 5. Типы номеров: коэффициент к цене тура
CREATE TABLE room_types (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    code        TEXT    NOT NULL UNIQUE,
    name        TEXT    NOT NULL,
    coefficient REAL    NOT NULL CHECK (coefficient >= 1 AND coefficient <= 3)
);

-- 6. Туры
CREATE TABLE tours (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    title         TEXT    NOT NULL CHECK (length(title) >= 5),
    country_id    INTEGER NOT NULL REFERENCES countries(id) ON DELETE RESTRICT,
    type_id       INTEGER NOT NULL REFERENCES tour_types(id) ON DELETE RESTRICT,
    city          TEXT    NOT NULL,
    hotel         TEXT    NOT NULL,
    stars         INTEGER NOT NULL CHECK (stars BETWEEN 1 AND 5),
    rating        REAL    NOT NULL DEFAULT 0 CHECK (rating BETWEEN 0 AND 5),
    reviews_count INTEGER NOT NULL DEFAULT 0 CHECK (reviews_count >= 0),
    nights        INTEGER NOT NULL CHECK (nights BETWEEN 1 AND 30),
    price         INTEGER NOT NULL CHECK (price BETWEEN 1000 AND 10000000),
    meal          TEXT    NOT NULL CHECK (meal IN ('Без питания', 'Завтрак', 'Полупансион', 'Всё включено')),
    image         TEXT    NOT NULL,
    description   TEXT    NOT NULL,
    is_active     INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    created_at    TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- 7. Особенности тура (один тур — много особенностей)
CREATE TABLE tour_features (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    tour_id  INTEGER NOT NULL REFERENCES tours(id) ON DELETE CASCADE,
    feature  TEXT    NOT NULL,
    position INTEGER NOT NULL DEFAULT 0
);

-- 8. Бронирования
--    tour_id может стать NULL, если тур удалён: бронь остаётся в истории (tour_title)
CREATE TABLE bookings (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id           INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tour_id           INTEGER          REFERENCES tours(id) ON DELETE SET NULL,
    tour_title        TEXT    NOT NULL,
    departure_city_id INTEGER NOT NULL REFERENCES departure_cities(id),
    room_type_id      INTEGER NOT NULL REFERENCES room_types(id),
    departure_date    TEXT    NOT NULL,
    departure_time    TEXT    NOT NULL,
    nights            INTEGER NOT NULL CHECK (nights BETWEEN 1 AND 30),
    adults            INTEGER NOT NULL CHECK (adults BETWEEN 1 AND 6),
    children          INTEGER NOT NULL DEFAULT 0 CHECK (children BETWEEN 0 AND 4),
    price_per_person  INTEGER NOT NULL CHECK (price_per_person > 0),
    total             INTEGER NOT NULL CHECK (total > 0),
    phone             TEXT    NOT NULL,
    comment           TEXT    CHECK (comment IS NULL OR length(comment) <= 500),
    status            TEXT    NOT NULL DEFAULT 'pending'
                              CHECK (status IN ('pending', 'confirmed', 'completed', 'cancelled')),
    created_at        TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- 9. История смены статусов бронирования (пишется в одной транзакции со сменой статуса)
CREATE TABLE booking_status_log (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    booking_id  INTEGER NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    old_status  TEXT,
    new_status  TEXT    NOT NULL,
    changed_by  INTEGER REFERENCES users(id) ON DELETE SET NULL,
    note        TEXT,
    changed_at  TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- 10. Отзывы: один отзыв от пользователя на тур, оценка 1–5
CREATE TABLE reviews (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    tour_id    INTEGER NOT NULL REFERENCES tours(id) ON DELETE CASCADE,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    rating     INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment    TEXT    NOT NULL CHECK (length(comment) BETWEEN 10 AND 1000),
    created_at TEXT    NOT NULL DEFAULT (datetime('now', 'localtime')),
    UNIQUE (tour_id, user_id)
);

-- 11. Избранное (связь многие-ко-многим users <-> tours)
CREATE TABLE favorites (
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tour_id    INTEGER NOT NULL REFERENCES tours(id) ON DELETE CASCADE,
    created_at TEXT    NOT NULL DEFAULT (datetime('now', 'localtime')),
    PRIMARY KEY (user_id, tour_id)
);

-- 12. Сообщения из формы обратной связи (гость или пользователь)
CREATE TABLE messages (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
    name       TEXT    NOT NULL,
    email      TEXT    NOT NULL,
    topic      TEXT    NOT NULL,
    message    TEXT    NOT NULL CHECK (length(message) BETWEEN 10 AND 1000),
    is_read    INTEGER NOT NULL DEFAULT 0 CHECK (is_read IN (0, 1)),
    created_at TEXT    NOT NULL DEFAULT (datetime('now', 'localtime'))
);

-- Индексы для частых выборок (фильтры каталога, личный кабинет, отчёты по датам)
CREATE INDEX idx_tours_country    ON tours(country_id);
CREATE INDEX idx_tours_type       ON tours(type_id);
CREATE INDEX idx_tours_price      ON tours(price);
CREATE INDEX idx_features_tour    ON tour_features(tour_id);
CREATE INDEX idx_bookings_user    ON bookings(user_id);
CREATE INDEX idx_bookings_tour    ON bookings(tour_id);
CREATE INDEX idx_bookings_status  ON bookings(status);
CREATE INDEX idx_bookings_created ON bookings(created_at);
CREATE INDEX idx_bookings_date    ON bookings(departure_date);
CREATE INDEX idx_reviews_tour     ON reviews(tour_id);
CREATE INDEX idx_log_booking      ON booking_status_log(booking_id);
