<?php
// Выход только POST-запросом с CSRF-токеном: чужая ссылка или картинка не сможет разлогинить пользователя
require __DIR__ . '/includes/bootstrap.php';

if (!isPost()) {
    abort(400, 'Для выхода используйте кнопку «Выйти».');
}
verifyCsrf();
logoutUser();
redirect('login.php', ['logout' => 1]);
