<?php
/* =========================================================
   db.php — подключение к базе данных (PDO + SQLite)
   При первом запуске база создаётся из schema.sql и seed.sql
   ========================================================= */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    return useDatabase();
}

// Подключение к файлу базы. Автотесты вызывают useDatabase($tmpFile), чтобы работать на копии
function useDatabase(?string $file = null): PDO
{
    static $pdo = null;
    static $current = DB_FILE;
    if ($file !== null && $file !== $current) {
        $pdo = null;
        $current = $file;
    }
    if ($pdo !== null) {
        return $pdo;
    }

    $isNew = !file_exists($current) || filesize($current) === 0;

    // PHP 8.4+: PDO::connect() возвращает Pdo\Sqlite; на старых версиях — обычный PDO
    $pdo = method_exists(PDO::class, 'connect') ? PDO::connect('sqlite:' . $current) : new PDO('sqlite:' . $current);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);       // ошибки SQL → исключения
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);              // настоящие подготовленные запросы
    $pdo->exec('PRAGMA foreign_keys = ON');                             // SQLite проверяет внешние ключи только с этой настройкой
    $pdo->exec('PRAGMA busy_timeout = 3000');

    // В SQLite LOWER() и LIKE без учёта регистра работают только с латиницей —
    // добавляем функцию ulower() для поиска по-русски («анталья» найдёт «Анталья»)
    $lower = fn($value) => $value === null ? null : mb_strtolower((string) $value);
    method_exists($pdo, 'createFunction')
        ? $pdo->createFunction('ulower', $lower, 1)
        : $pdo->sqliteCreateFunction('ulower', $lower, 1);

    if ($isNew) {
        installDatabase($pdo);
    }

    return $pdo;
}

// Создаёт таблицы и заполняет их тестовыми данными
function installDatabase(PDO $pdo): void
{
    $pdo->exec(file_get_contents(APP_ROOT . '/database/schema.sql'));
    $pdo->exec(file_get_contents(APP_ROOT . '/database/seed.sql'));
}

// Полный сброс к демо-данным (кнопка в админ-панели)
function resetDatabase(): void
{
    installDatabase(db());
}

/* ---------- Короткие помощники для запросов ---------- */

// Выполнить подготовленный запрос с параметрами
function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function fetchOne(string $sql, array $params = []): ?array
{
    $row = query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function fetchAll(string $sql, array $params = []): array
{
    return query($sql, $params)->fetchAll();
}

function fetchValue(string $sql, array $params = []): mixed
{
    $value = query($sql, $params)->fetchColumn();
    return $value === false ? null : $value;
}

// Выполняет функцию в транзакции: либо всё сохраняется, либо ничего (ROLLBACK при ошибке)
function transaction(callable $callback): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $callback($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}
