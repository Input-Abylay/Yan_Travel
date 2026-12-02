<?php
require __DIR__ . '/includes/bootstrap.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$alert = null;
$email = strParam($_GET, 'email', 100);

if (($_GET['auth'] ?? '') === 'required') {
    $alert = ['error', 'Чтобы продолжить, войдите в аккаунт или зарегистрируйтесь.'];
} elseif (isset($_GET['logout'])) {
    $alert = ['success', 'Вы вышли из аккаунта. До встречи!'];
}

if (isPost()) {
    verifyCsrf();
    $email = mb_strtolower(strParam($_POST, 'email', 100));
    $password = (string) ($_POST['password'] ?? '');
    $locked = loginLockedSeconds();

    if ($locked > 0) {
        // Защита от перебора: после 5 неудачных попыток вход блокируется на минуту
        $alert = ['error', "Слишком много неудачных попыток. Попробуйте через {$locked} сек."];
    } elseif ($email === '' && $password === '') {
        $errors = ['email' => 'Введите email', 'password' => 'Введите пароль'];
        $alert = ['error', 'Заполните email и пароль'];
    } else {
        if ($error = validateEmail($email)) $errors['email'] = $error;
        if ($password === '') $errors['password'] = 'Введите пароль';

        if (!$errors) {
            $user = fetchOne('SELECT * FROM users WHERE email = ? COLLATE NOCASE', [$email]);
            // Одинаковое сообщение для «нет пользователя» и «неверный пароль» — не подсказываем, какие email существуют
            if (!$user || !password_verify($password, $user['password_hash'])) {
                registerFailedLogin();
                $alert = ['error', 'Неверный email или пароль. Проверьте данные или зарегистрируйтесь.'];
                $errors['password'] = 'Неверный email или пароль';
            } else {
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }
                loginUser($user);
                flash('Добро пожаловать, ' . $user['first_name'] . '!');

                // Возвращаем на страницу, которую пользователь пытался открыть (только адреса этого сайта)
                $target = $_SESSION['redirect_after_login'] ?? '';
                unset($_SESSION['redirect_after_login']);
                if (is_string($target) && str_starts_with($target, '/') && !str_starts_with($target, '//')) {
                    header('Location: ' . $target);
                    exit;
                }
                redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
            }
        }
    }
}

$fieldClass = fn(string $name): string => isset($errors[$name]) ? 'field field--error' : 'field';

$pageTitle = 'Вход — ' . APP_NAME;
$pageScripts = ['js/auth.js'];
require __DIR__ . '/includes/header.php';
?>
  <main id="main" class="auth">
    <div class="container">
      <section class="auth__card">
        <h1 class="auth__title">С возвращением!</h1>
        <p class="auth__subtitle">Войдите, чтобы бронировать туры и управлять поездками</p>

        <form class="form" id="loginForm" method="post" action="<?= e(url('login.php')) ?>" novalidate>
          <?= csrfField() ?>
          <div class="form-alert<?= $alert ? ' form-alert--' . e($alert[0]) : '' ?>" role="alert"<?= $alert ? '' : ' hidden' ?>><?= $alert ? e($alert[1]) : '' ?></div>

          <div class="<?= $fieldClass('email') ?>">
            <label class="field__label" for="email">Email</label>
            <input type="email" id="email" name="email" class="input" placeholder="name@mail.ru" autocomplete="email" maxlength="100" required value="<?= e($email) ?>">
            <?php if (isset($errors['email'])): ?><p class="field__error"><?= e($errors['email']) ?></p><?php endif; ?>
          </div>

          <div class="<?= $fieldClass('password') ?>">
            <label class="field__label" for="password">Пароль</label>
            <div class="input-wrap">
              <input type="password" id="password" name="password" class="input" placeholder="Введите пароль" autocomplete="current-password" maxlength="72" required>
              <button type="button" class="password-toggle" aria-label="Показать пароль">Показать</button>
            </div>
            <?php if (isset($errors['password'])): ?><p class="field__error"><?= e($errors['password']) ?></p><?php endif; ?>
          </div>

          <div class="auth__row">
            <a href="#forgotForm" class="link" id="forgotLink">Забыли пароль?</a>
          </div>

          <button type="submit" class="btn btn--primary btn--lg btn--block">Войти</button>
        </form>

        <!-- Восстановление пароля (учебная версия: письмо не отправляется) -->
        <form class="form forgot" id="forgotForm" novalidate hidden>
          <h2 class="forgot__title">Восстановление пароля</h2>
          <div class="form-alert" role="alert" hidden></div>
          <div class="field">
            <label class="field__label" for="forgotEmail">Email, указанный при регистрации</label>
            <input type="email" id="forgotEmail" name="email" class="input" placeholder="name@mail.ru">
          </div>
          <button type="submit" class="btn btn--dark btn--block">Отправить ссылку</button>
        </form>

        <p class="auth__footer">Нет аккаунта? <a href="<?= e(url('register.php')) ?>" class="link">Зарегистрироваться</a></p>

        <div class="demo-box">
          <p><b>Демо-аккаунты для проверки:</b></p>
          <p>
            Пользователь: <code>ivan@mail.ru</code> / <code>ivan12345</code> —
            <button type="button" class="btn-link" data-demo-email="ivan@mail.ru" data-demo-password="ivan12345">подставить</button>
          </p>
          <p>
            Администратор: <code>admin@travel.ru</code> / <code>admin123</code> —
            <button type="button" class="btn-link" data-demo-email="admin@travel.ru" data-demo-password="admin123">подставить</button>
          </p>
        </div>
      </section>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
