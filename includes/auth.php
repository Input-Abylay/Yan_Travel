<?php
/* =========================================================
   auth.php — сессии, вход, выход, роли, CSRF-защита
   ========================================================= */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session_cookie.php';

function startSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
        return;
    }
    session_name('travel_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,       // cookie недоступна из JavaScript
        'samesite' => 'Lax',      // cookie не уходит с чужих сайтов при POST
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    // На Vercel файлы сессий не общие для копий сайта — храним сессию в подписанной cookie
    if (IS_VERCEL && ($secret = cookieSessionSecret()) !== null) {
        useCookieSession($secret);
    }
    session_start();

    // Сессия истекает после 2 часов бездействия
    $now = time();
    if (isset($_SESSION['last_activity']) && $now - $_SESSION['last_activity'] > 7200) {
        session_unset();
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = $now;
}

/* ---------- Текущий пользователь ---------- */
function currentUser(bool $refresh = false): ?array
{
    static $user = false;
    if ($user !== false && !$refresh) {
        return $user;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $user = null;
    }
    // Данные всегда берём из базы: если пользователя удалили или сменили роль — это сразу учитывается
    $user = fetchOne('SELECT id, first_name, last_name, email, phone, birth_date, photo, role, created_at
                      FROM users WHERE id = ?', [$id]);
    if ($user === null) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function isAdmin(?array $user = null): bool
{
    $user ??= currentUser();
    return $user !== null && $user['role'] === 'admin';
}

function loginUser(array $user): void
{
    session_regenerate_id(true); // защита от фиксации сессии
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/* ---------- Проверка доступа ---------- */

// Закрытая страница: гостя отправляем на вход, после входа вернём обратно
function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? url('index.php');
        redirect('login.php', ['auth' => 'required']);
    }
    return $user;
}

function requireAdmin(): array
{
    $user = requireLogin();
    if (!isAdmin($user)) {
        abort(403, 'Этот раздел доступен только администратору.');
    }
    return $user;
}

// То же для API: вместо редиректа — JSON с кодом 401/403
function apiRequireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        jsonError('Требуется вход в аккаунт', 401);
    }
    return $user;
}

function apiRequireAdmin(): array
{
    $user = apiRequireLogin();
    if (!isAdmin($user)) {
        jsonError('Недостаточно прав: требуется роль администратора', 403);
    }
    return $user;
}

/* ---------- CSRF-токен: защищает формы от отправки с чужого сайта ---------- */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function isValidCsrf(?string $token): bool
{
    return is_string($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// Для обычных форм
function verifyCsrf(): void
{
    if (!isValidCsrf($_POST['csrf_token'] ?? null)) {
        abort(400, 'Срок действия формы истёк. Обновите страницу и попробуйте ещё раз.');
    }
}

// Для fetch-запросов: токен передаётся в заголовке X-CSRF-Token
function apiVerifyCsrf(array $data = []): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null);
    if (!isValidCsrf($token)) {
        jsonError('Неверный CSRF-токен. Обновите страницу.', 419);
    }
}

/* ---------- Защита от перебора паролей ---------- */
function loginLockedSeconds(): int
{
    $until = $_SESSION['login_locked_until'] ?? 0;
    return max(0, $until - time());
}

function registerFailedLogin(): void
{
    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    if ($_SESSION['login_attempts'] >= LOGIN_MAX_ATTEMPTS) {
        $_SESSION['login_locked_until'] = time() + LOGIN_LOCK_SECONDS;
        $_SESSION['login_attempts'] = 0;
    }
}
