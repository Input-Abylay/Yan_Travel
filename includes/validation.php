<?php
/* =========================================================
   validation.php — серверная проверка данных форм
   Те же правила, что и в js/validation.js, но здесь их нельзя обойти:
   каждая функция возвращает текст ошибки или null, если всё верно.
   ========================================================= */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

const NAME_PATTERN = "/^[A-Za-zА-Яа-яЁёӘәІіҢңҒғҮүҰұҚқӨөҺһ\\s'-]+$/u";
const PHONE_PATTERN = '/^\+?[\d\s()-]+$/';
const IMAGE_PATH_PATTERN = '~^(https?://\S+|images/\S+|uploads/\S+)$~i';

function validateName(string $value, string $fieldName): ?string
{
    $length = mb_strlen($value);
    if ($value === '') return "Поле «{$fieldName}» обязательно для заполнения";
    if ($length < 2) return "Поле «{$fieldName}» должно содержать минимум 2 символа";
    if ($length > 40) return "Поле «{$fieldName}» должно быть не длиннее 40 символов";
    if (!preg_match(NAME_PATTERN, $value)) return "Поле «{$fieldName}» может содержать только буквы, пробел и дефис";
    return null;
}

function validateEmail(string $value): ?string
{
    if ($value === '') return 'Введите email';
    if (mb_strlen($value) > 100 || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        return 'Введите корректный email, например name@mail.ru';
    }
    return null;
}

// Email не должен принадлежать другому пользователю
function validateEmailUnique(string $email, ?int $exceptUserId = null): ?string
{
    $ownerId = fetchValue('SELECT id FROM users WHERE email = ? COLLATE NOCASE', [$email]);
    if ($ownerId !== null && (int) $ownerId !== $exceptUserId) {
        return 'Пользователь с таким email уже зарегистрирован';
    }
    return null;
}

function validatePassword(string $value): ?string
{
    if ($value === '') return 'Введите пароль';
    if (mb_strlen($value) < 8) return 'Пароль слишком короткий — минимум 8 символов';
    if (mb_strlen($value) > 72) return 'Пароль слишком длинный — максимум 72 символа';
    if (!preg_match('/\p{L}/u', $value) || !preg_match('/\d/', $value)) {
        return 'Пароль должен содержать хотя бы одну букву и одну цифру';
    }
    return null;
}

function validatePhone(string $value, bool $required = false): ?string
{
    if ($value === '') {
        return $required ? 'Введите номер телефона' : null;
    }
    $digits = preg_replace('/\D/', '', $value);
    if (!preg_match(PHONE_PATTERN, $value) || strlen($digits) < 10 || strlen($digits) > 15) {
        return 'Неверный формат телефона, например +7 700 123 45 67';
    }
    return null;
}

function isValidDate(string $value): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function validateBirthDate(string $value): ?string
{
    if ($value === '') return null;
    if (!isValidDate($value)) return 'Некорректная дата рождения';
    if ($value > today()) return 'Дата рождения не может быть в будущем';
    if ($value < '1900-01-01') return 'Проверьте год рождения';
    $age = (new DateTime($value))->diff(new DateTime(today()))->y;
    if ($age < 14) return 'Регистрация доступна с 14 лет';
    return null;
}

function validateDepartureDate(string $value): ?string
{
    if ($value === '') return 'Выберите дату вылета';
    if (!isValidDate($value)) return 'Некорректная дата вылета';
    if ($value <= today()) return 'Дата вылета должна быть не раньше завтрашнего дня';
    if ($value > addDays(today(), BOOKING_MAX_DAYS_AHEAD)) return 'Бронирование доступно не более чем на год вперёд';
    return null;
}

function validateIntRange(string $value, int $min, int $max, string $message): ?string
{
    if (!preg_match('/^-?\d+$/', $value) || (int) $value < $min || (int) $value > $max) {
        return $message;
    }
    return null;
}

/* ---------- Загрузка изображений ---------- */

// Проверяет файл из $_FILES. Тип определяется по содержимому (finfo), а не по расширению
function validateUpload(?array $file): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > MAX_UPLOAD_SIZE) {
        return 'Размер фото не должен превышать 1 МБ';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'Не удалось загрузить файл, попробуйте ещё раз';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$mime])) {
        return 'Можно загрузить только изображение (JPG, PNG, WEBP)';
    }
    return null;
}

// Сохраняет проверенный файл под случайным именем и возвращает путь вида uploads/avatars/abc.jpg
function saveUpload(array $file, string $folder): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $dir = UPLOAD_DIR . '/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        throw new RuntimeException('Не удалось создать папку для загрузок');
    }
    $name = bin2hex(random_bytes(12)) . '.' . ALLOWED_IMAGE_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Не удалось сохранить файл');
    }
    return 'uploads/' . $folder . '/' . $name;
}

// Удаляет ранее загруженный файл (только из папки uploads)
function deleteUpload(?string $path): void
{
    if ($path && str_starts_with($path, 'uploads/')) {
        $full = APP_ROOT . '/' . $path;
        if (is_file($full) && str_starts_with(realpath($full) ?: '', realpath(UPLOAD_DIR) ?: '#')) {
            unlink($full);
        }
    }
}
