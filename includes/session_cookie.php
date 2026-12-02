<?php
/* =========================================================
   session_cookie.php — сессии в подписанной cookie (только для Vercel)
   На Vercel сайт работает в нескольких независимых копиях, у каждой свой /tmp,
   поэтому файл сессии из одной копии не виден в другой (ломались вход и CSRF).
   Здесь данные сессии хранятся в самой cookie и подписаны HMAC-SHA256:
   браузер может их прочитать, но не подделать.
   ========================================================= */

declare(strict_types=1);

const SESSION_DATA_COOKIE = 'travel_data';

final class CookieSessionHandler implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    public function __construct(private string $secret)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $cookie = $_COOKIE[SESSION_DATA_COOKIE] ?? '';
        if (!is_string($cookie) || substr_count($cookie, '.') !== 1) {
            return '';
        }
        [$payload, $signature] = explode('.', $cookie);
        if (!hash_equals($this->sign($payload), $signature)) {
            return ''; // подпись не сошлась — начинаем пустую сессию
        }
        return base64_decode(strtr($payload, '-_', '+/'), true) ?: '';
    }

    public function write(string $id, string $data): bool
    {
        $payload = rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
        $this->sendCookie($payload . '.' . $this->sign($payload), 0);
        return true;
    }

    public function destroy(string $id): bool
    {
        $this->sendCookie('', time() - 3600);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return 0;
    }

    public function create_sid(): string
    {
        return bin2hex(random_bytes(20));
    }

    public function validateId(string $id): bool
    {
        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return true; // данные не менялись — cookie у браузера уже актуальная
    }

    private function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, $this->secret);
    }

    private function sendCookie(string $value, int $expires): void
    {
        if (headers_sent()) {
            return;
        }
        $params = session_get_cookie_params();
        setcookie(SESSION_DATA_COOKIE, $value, [
            'expires'  => $expires,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => $params['secure'],
        ]);
    }
}

// Ключ подписи должен быть одинаковым во всех копиях сайта и неизвестным посетителям.
// Лучше всего задать APP_SECRET в настройках Vercel; запасной вариант — ID проекта и деплоя Vercel.
function cookieSessionSecret(): ?string
{
    $secret = getenv('APP_SECRET');
    if ($secret !== false && strlen($secret) >= 32) {
        return $secret;
    }
    $project = getenv('VERCEL_PROJECT_ID');
    $deployment = getenv('VERCEL_DEPLOYMENT_ID');
    if ($project && $deployment) {
        return hash('sha256', 'yan-travel|' . $project . '|' . $deployment);
    }
    return null; // ключа нет — остаются обычные файловые сессии
}

function useCookieSession(string $secret): void
{
    session_set_save_handler(new CookieSessionHandler($secret), true);
    // Сессия сохраняется в конце запроса, а cookie можно отправить только до вывода страницы,
    // поэтому вывод буферизуется и сессия закрывается до отправки буфера
    ob_start();
    register_shutdown_function(static function (): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    });
}
