<?php
require __DIR__ . '/includes/bootstrap.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$old = ['first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'birth_date' => ''];

if (isPost()) {
    verifyCsrf();
    foreach ($old as $key => $_) {
        $old[$key] = strParam($_POST, $key, 100);
    }
    $old['email'] = mb_strtolower($old['email']);
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    $requiredEmpty = $old['first_name'] === '' && $old['last_name'] === '' && $old['email'] === '' && $password === '';

    if ($error = validateName($old['first_name'], 'Имя')) $errors['first_name'] = $error;
    if ($error = validateName($old['last_name'], 'Фамилия')) $errors['last_name'] = $error;
    if ($error = validateEmail($old['email']) ?? validateEmailUnique($old['email'])) $errors['email'] = $error;
    if ($error = validatePassword($password)) $errors['password'] = $error;
    if ($confirm === '') $errors['confirm_password'] = 'Повторите пароль';
    elseif ($confirm !== $password) $errors['confirm_password'] = 'Пароли не совпадают';
    if ($error = validatePhone($old['phone'])) $errors['phone'] = $error;
    if ($error = validateBirthDate($old['birth_date'])) $errors['birth_date'] = $error;
    if ($error = validateUpload($_FILES['photo'] ?? null)) $errors['photo'] = $error;
    if (empty($_POST['agree'])) $errors['agree'] = 'Необходимо принять условия использования';

    if (!$errors) {
        $photo = isset($_FILES['photo']) ? saveUpload($_FILES['photo'], 'avatars') : null;
        try {
            query('INSERT INTO users (first_name, last_name, email, password_hash, phone, birth_date, photo, role)
                   VALUES (?, ?, ?, ?, ?, ?, ?, \'user\')', [
                $old['first_name'], $old['last_name'], $old['email'],
                password_hash($password, PASSWORD_DEFAULT),           // пароль хранится только в виде хэша
                $old['phone'] ?: null, $old['birth_date'] ?: null, $photo,
            ]);
            flash('Регистрация прошла успешно! Теперь войдите в свой аккаунт.');
            redirect('login.php', ['email' => $old['email']]);
        } catch (PDOException $error) {
            // Например, два одновременных запроса с одним email: сработает UNIQUE-ограничение базы
            deleteUpload($photo);
            if (str_contains($error->getMessage(), 'UNIQUE')) {
                $errors['email'] = 'Пользователь с таким email уже зарегистрирован';
            } else {
                throw $error;
            }
        }
    }
}

$fieldClass = fn(string $name): string => isset($errors[$name]) ? 'field field--error' : 'field';
$fieldError = fn(string $name): string => isset($errors[$name]) ? '<p class="field__error">' . e($errors[$name]) . '</p>' : '';

$pageTitle = 'Регистрация — ' . APP_NAME;
$pageScripts = ['js/auth.js'];
require __DIR__ . '/includes/header.php';
?>
  <main id="main" class="auth">
    <div class="container">
      <section class="auth__card auth__card--wide">
        <h1 class="auth__title">Создать аккаунт</h1>
        <p class="auth__subtitle">Зарегистрируйтесь, чтобы бронировать туры и хранить историю поездок</p>

        <form class="form" id="registerForm" method="post" action="<?= e(url('register.php')) ?>" enctype="multipart/form-data" novalidate>
          <?= csrfField() ?>
          <?php if ($errors): ?>
            <div class="form-alert form-alert--error" role="alert">
              <?= isset($requiredEmpty) && $requiredEmpty ? 'Форма пустая — заполните обязательные поля, отмеченные звёздочкой *' : 'Проверьте правильность заполнения отмеченных полей' ?>
            </div>
          <?php else: ?>
            <div class="form-alert" role="alert" hidden></div>
          <?php endif; ?>

          <div class="form-row">
            <div class="<?= $fieldClass('first_name') ?>">
              <label class="field__label" for="firstName">Имя <span class="req">*</span></label>
              <input type="text" id="firstName" name="first_name" class="input" placeholder="Иван" autocomplete="given-name" maxlength="40" required value="<?= e($old['first_name']) ?>">
              <?= $fieldError('first_name') ?>
            </div>
            <div class="<?= $fieldClass('last_name') ?>">
              <label class="field__label" for="lastName">Фамилия <span class="req">*</span></label>
              <input type="text" id="lastName" name="last_name" class="input" placeholder="Петров" autocomplete="family-name" maxlength="40" required value="<?= e($old['last_name']) ?>">
              <?= $fieldError('last_name') ?>
            </div>
          </div>

          <div class="<?= $fieldClass('email') ?>">
            <label class="field__label" for="email">Email <span class="req">*</span></label>
            <input type="email" id="email" name="email" class="input" placeholder="name@mail.ru" autocomplete="email" maxlength="100" required value="<?= e($old['email']) ?>" data-check-email>
            <p class="field__hint" id="emailStatus" aria-live="polite"></p>
            <?= $fieldError('email') ?>
          </div>

          <div class="form-row">
            <div class="<?= $fieldClass('password') ?>">
              <label class="field__label" for="password">Пароль <span class="req">*</span></label>
              <div class="input-wrap">
                <input type="password" id="password" name="password" class="input" autocomplete="new-password" maxlength="72" required>
                <button type="button" class="password-toggle" aria-label="Показать пароль">Показать</button>
              </div>
              <div class="strength" aria-hidden="true"><span class="strength__bar" id="strengthBar"></span></div>
              <p class="field__hint" id="strengthText">Минимум 8 символов, буквы и цифры</p>
              <?= $fieldError('password') ?>
            </div>
            <div class="<?= $fieldClass('confirm_password') ?>">
              <label class="field__label" for="confirmPassword">Повторите пароль <span class="req">*</span></label>
              <div class="input-wrap">
                <input type="password" id="confirmPassword" name="confirm_password" class="input" autocomplete="new-password" maxlength="72" required>
                <button type="button" class="password-toggle" aria-label="Показать пароль">Показать</button>
              </div>
              <?= $fieldError('confirm_password') ?>
            </div>
          </div>

          <div class="form-row">
            <div class="<?= $fieldClass('phone') ?>">
              <label class="field__label" for="phone">Телефон</label>
              <input type="tel" id="phone" name="phone" class="input" placeholder="+7 700 123 45 67" autocomplete="tel" maxlength="30" value="<?= e($old['phone']) ?>">
              <?= $fieldError('phone') ?>
            </div>
            <div class="<?= $fieldClass('birth_date') ?>">
              <label class="field__label" for="birthDate">Дата рождения</label>
              <input type="date" id="birthDate" name="birth_date" class="input" max="<?= e(today()) ?>" value="<?= e($old['birth_date']) ?>">
              <?= $fieldError('birth_date') ?>
            </div>
          </div>

          <div class="photo-upload">
            <div class="avatar" id="photoPreview" aria-hidden="true">📷</div>
            <div class="<?= $fieldClass('photo') ?>">
              <label class="field__label" for="photo">Фото профиля</label>
              <input type="file" id="photo" name="photo" class="input" accept="image/jpeg,image/png,image/webp" data-preview="photoPreview">
              <p class="field__hint">JPG, PNG или WEBP, не больше 1 МБ</p>
              <?= $fieldError('photo') ?>
            </div>
          </div>

          <div class="<?= $fieldClass('agree') ?>">
            <label class="checkbox">
              <input type="checkbox" name="agree" value="1"<?= !empty($_POST['agree']) ? ' checked' : '' ?>>
              <span>
                Я принимаю <a href="<?= e(url('about.php')) ?>#terms" class="link" target="_blank">условия использования</a>
                и <a href="<?= e(url('about.php')) ?>#privacy" class="link" target="_blank">политику конфиденциальности</a>
              </span>
            </label>
            <?= $fieldError('agree') ?>
          </div>

          <button type="submit" class="btn btn--primary btn--lg btn--block">Зарегистрироваться</button>
        </form>

        <p class="auth__footer">Уже есть аккаунт? <a href="<?= e(url('login.php')) ?>" class="link">Войти</a></p>
      </section>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
