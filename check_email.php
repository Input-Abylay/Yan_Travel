<?php
/**
 * GET api/check_email.php?email=name@mail.ru
 * Проверка, свободен ли email, прямо во время регистрации (js/auth.js).
 * Ответ: { status: "ok", available: true|false, message: "..." }
 */
require __DIR__ . '/_init.php';

allowMethods('GET');

$email = mb_strtolower(strParam($_GET, 'email', 100));
if ($error = validateEmail($email)) {
    jsonError($error, 422);
}

$taken = fetchValue('SELECT 1 FROM users WHERE email = ? COLLATE NOCASE', [$email]) !== null;
jsonResponse([
    'status'    => 'ok',
    'available' => !$taken,
    'message'   => $taken ? 'Этот email уже зарегистрирован — войдите в аккаунт' : 'Email свободен',
]);
