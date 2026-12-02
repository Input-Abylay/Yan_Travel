<?php
require __DIR__ . '/includes/bootstrap.php';

$user = requireLogin();
$errors = [];
$editOpen = false;
$form = $user;

if (isPost()) {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    /* ---------- Обновление профиля ---------- */
    if ($action === 'update') {
        $editOpen = true;
        foreach (['first_name', 'last_name', 'email', 'phone', 'birth_date'] as $key) {
            $form[$key] = strParam($_POST, $key, 100);
        }
        $form['email'] = mb_strtolower($form['email']);
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if ($error = validateName($form['first_name'], 'Имя')) $errors['first_name'] = $error;
        if ($error = validateName($form['last_name'], 'Фамилия')) $errors['last_name'] = $error;
        if ($error = validateEmail($form['email']) ?? validateEmailUnique($form['email'], (int) $user['id'])) $errors['email'] = $error;
        if ($error = validatePhone($form['phone'])) $errors['phone'] = $error;
        if ($error = validateBirthDate($form['birth_date'])) $errors['birth_date'] = $error;
        if ($error = validateUpload($_FILES['photo'] ?? null)) $errors['photo'] = $error;

        // Смена email или пароля требует текущего пароля
        $emailChanged = strcasecmp($form['email'], $user['email']) !== 0;
        if ($newPassword !== '' || $confirm !== '') {
            if ($error = validatePassword($newPassword)) $errors['new_password'] = $error;
            if ($confirm !== $newPassword) $errors['confirm_password'] = 'Пароли не совпадают';
        }
        if (($emailChanged || $newPassword !== '') && !isset($errors['new_password'])) {
            $hash = fetchValue('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
            if ($currentPassword === '') $errors['current_password'] = 'Введите текущий пароль, чтобы сменить email или пароль';
            elseif (!password_verify($currentPassword, $hash)) $errors['current_password'] = 'Текущий пароль указан неверно';
        }

        if (!$errors) {
            $photo = $user['photo'];
            if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $photo = saveUpload($_FILES['photo'], 'avatars');
                deleteUpload($user['photo']);
            } elseif (!empty($_POST['remove_photo'])) {
                deleteUpload($user['photo']);
                $photo = null;
            }
            // Обновляем только свою запись: id берётся из сессии, а не из формы
            query('UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, birth_date = ?, photo = ? WHERE id = ?', [
                $form['first_name'], $form['last_name'], $form['email'], $form['phone'] ?: null,
                $form['birth_date'] ?: null, $photo, $user['id'],
            ]);
            if ($newPassword !== '') {
                query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($newPassword, PASSWORD_DEFAULT), $user['id']]);
                session_regenerate_id(true);
            }
            flash('Профиль успешно обновлён');
            redirect('profile.php');
        }
    }

    /* ---------- Удаление аккаунта ---------- */
    if ($action === 'delete_account') {
        $hash = fetchValue('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
        if ($user['role'] === 'admin') {
            flash('Администратор не может удалить свой аккаунт из профиля', 'error');
        } elseif (!password_verify((string) ($_POST['password'] ?? ''), $hash)) {
            flash('Аккаунт не удалён: неверный пароль', 'error');
        } else {
            query('DELETE FROM users WHERE id = ?', [$user['id']]); // брони, отзывы, избранное удаляются каскадно
            deleteUpload($user['photo']);
            logoutUser();
            startSession();
            flash('Аккаунт удалён. Будем рады видеть вас снова!');
            redirect('index.php');
        }
        redirect('profile.php');
    }
}

$bookings = userBookings((int) $user['id']);
$stats = userStats((int) $user['id']);
$favorites = userFavorites((int) $user['id']);

$fieldClass = fn(string $name): string => isset($errors[$name]) ? 'field field--error' : 'field';
$fieldError = fn(string $name): string => isset($errors[$name]) ? '<p class="field__error">' . e($errors[$name]) . '</p>' : '';

$pageTitle = 'Личный кабинет — ' . APP_NAME;
$activeNav = 'profile';
$pageScripts = ['js/favorites.js', 'js/profile.js'];
require __DIR__ . '/includes/header.php';
?>
  <main id="main">
    <div class="container">
      <section class="page-head">
        <nav aria-label="Хлебные крошки">
          <ol class="breadcrumbs">
            <li><a href="<?= e(url('index.php')) ?>">Главная</a></li>
            <li aria-current="page">Личный кабинет</li>
          </ol>
        </nav>
        <h1 class="page-title">Личный кабинет</h1>
      </section>

      <div class="profile">
        <aside class="panel profile-card">
          <div class="avatar avatar--lg"><?= renderAvatar($user) ?></div>
          <h2 class="profile-card__name"><?= e($user['first_name']) ?> <?= e($user['last_name']) ?></h2>
          <p class="profile-card__email"><?= e($user['email']) ?></p>
          <?= $user['role'] === 'admin' ? '<span class="badge badge--admin">Администратор</span>' : '<span class="badge">Путешественник</span>' ?>
          <ul class="info-list">
            <li><span>Телефон</span><span><?= $user['phone'] ? e($user['phone']) : 'не указан' ?></span></li>
            <li><span>Дата рождения</span><span><?= $user['birth_date'] ? formatDate($user['birth_date']) : 'не указана' ?></span></li>
            <li><span>С нами с</span><span><?= formatDate($user['created_at']) ?></span></li>
          </ul>
          <div class="profile-card__actions">
            <button type="button" class="btn btn--primary" id="editProfileBtn" aria-controls="editPanel" aria-expanded="<?= $editOpen ? 'true' : 'false' ?>">✎ Редактировать профиль</button>
            <a href="<?= e(url('tours.php')) ?>" class="btn btn--secondary">Найти тур</a>
            <form action="<?= e(url('logout.php')) ?>" method="post">
              <?= csrfField() ?>
              <button type="submit" class="btn btn--outline btn--block">Выйти из аккаунта</button>
            </form>
          </div>
        </aside>

        <div class="profile__main">
          <!-- Статистика: агрегаты COUNT / SUM / MIN по броням пользователя -->
          <section class="stats" aria-label="Статистика поездок">
            <div class="stat"><p class="stat__value"><?= (int) $stats['total'] ?></p><p class="stat__label">Всего бронирований</p></div>
            <div class="stat"><p class="stat__value" id="activeCount"><?= (int) $stats['active'] ?></p><p class="stat__label">Активные поездки</p></div>
            <div class="stat"><p class="stat__value"><?= formatPrice((int) $stats['spent']) ?></p><p class="stat__label">Стоимость поездок</p></div>
            <div class="stat"><p class="stat__value"><?= $stats['next_trip'] ? formatDate($stats['next_trip']) : '—' ?></p><p class="stat__label">Ближайший вылет</p></div>
          </section>

          <!-- Редактирование профиля -->
          <section class="panel" id="editPanel"<?= $editOpen ? '' : ' hidden' ?>>
            <h2 class="panel__title">Редактирование профиля</h2>
            <form class="form" id="profileForm" method="post" enctype="multipart/form-data" novalidate>
              <?= csrfField() ?>
              <input type="hidden" name="action" value="update">
              <?php if ($errors): ?>
                <div class="form-alert form-alert--error" role="alert">Проверьте правильность заполнения отмеченных полей</div>
              <?php else: ?>
                <div class="form-alert" role="alert" hidden></div>
              <?php endif; ?>

              <div class="form-row">
                <div class="<?= $fieldClass('first_name') ?>">
                  <label class="field__label" for="editFirstName">Имя <span class="req">*</span></label>
                  <input type="text" id="editFirstName" name="first_name" class="input" autocomplete="given-name" maxlength="40" required value="<?= e($form['first_name']) ?>">
                  <?= $fieldError('first_name') ?>
                </div>
                <div class="<?= $fieldClass('last_name') ?>">
                  <label class="field__label" for="editLastName">Фамилия <span class="req">*</span></label>
                  <input type="text" id="editLastName" name="last_name" class="input" autocomplete="family-name" maxlength="40" required value="<?= e($form['last_name']) ?>">
                  <?= $fieldError('last_name') ?>
                </div>
              </div>

              <div class="<?= $fieldClass('email') ?>">
                <label class="field__label" for="editEmail">Email <span class="req">*</span></label>
                <input type="email" id="editEmail" name="email" class="input" autocomplete="email" maxlength="100" required value="<?= e($form['email']) ?>">
                <?= $fieldError('email') ?>
              </div>

              <div class="form-row">
                <div class="<?= $fieldClass('phone') ?>">
                  <label class="field__label" for="editPhone">Телефон</label>
                  <input type="tel" id="editPhone" name="phone" class="input" placeholder="+7 700 123 45 67" autocomplete="tel" maxlength="30" value="<?= e($form['phone']) ?>">
                  <?= $fieldError('phone') ?>
                </div>
                <div class="<?= $fieldClass('birth_date') ?>">
                  <label class="field__label" for="editBirthDate">Дата рождения</label>
                  <input type="date" id="editBirthDate" name="birth_date" class="input" max="<?= e(today()) ?>" value="<?= e($form['birth_date']) ?>">
                  <?= $fieldError('birth_date') ?>
                </div>
              </div>

              <div class="photo-upload">
                <div class="avatar" id="editPhotoPreview" aria-hidden="true"><?= renderAvatar($user) ?></div>
                <div class="<?= $fieldClass('photo') ?>">
                  <label class="field__label" for="editPhoto">Новое фото профиля</label>
                  <input type="file" id="editPhoto" name="photo" class="input" accept="image/jpeg,image/png,image/webp" data-preview="editPhotoPreview">
                  <p class="field__hint">JPG, PNG или WEBP, не больше 1 МБ</p>
                  <?= $fieldError('photo') ?>
                  <?php if ($user['photo']): ?>
                    <label class="checkbox"><input type="checkbox" name="remove_photo" value="1"> <span>Удалить текущее фото</span></label>
                  <?php endif; ?>
                </div>
              </div>

              <div class="form-row">
                <div class="<?= $fieldClass('new_password') ?>">
                  <label class="field__label" for="newPassword">Новый пароль</label>
                  <input type="password" id="newPassword" name="new_password" class="input" autocomplete="new-password" maxlength="72">
                  <p class="field__hint">Оставьте пустым, если не хотите менять</p>
                  <?= $fieldError('new_password') ?>
                </div>
                <div class="<?= $fieldClass('confirm_password') ?>">
                  <label class="field__label" for="editConfirmPassword">Повторите новый пароль</label>
                  <input type="password" id="editConfirmPassword" name="confirm_password" class="input" autocomplete="new-password" maxlength="72">
                  <?= $fieldError('confirm_password') ?>
                </div>
              </div>

              <div class="<?= $fieldClass('current_password') ?>">
                <label class="field__label" for="currentPassword">Текущий пароль</label>
                <input type="password" id="currentPassword" name="current_password" class="input" autocomplete="current-password" maxlength="72">
                <p class="field__hint">Нужен только для смены email или пароля</p>
                <?= $fieldError('current_password') ?>
              </div>

              <div class="actions actions--start">
                <button type="submit" class="btn btn--primary">Сохранить изменения</button>
                <button type="button" class="btn btn--secondary" id="cancelEditBtn">Отмена</button>
              </div>
            </form>
          </section>

          <!-- История бронирований: отмена — через AJAX без перезагрузки -->
          <section id="bookings">
            <h2 class="panel__title">Мои бронирования</h2>
            <div class="table-wrap">
              <table class="table table--cards">
                <thead>
                  <tr>
                    <th scope="col">№</th>
                    <th scope="col">Тур</th>
                    <th scope="col">Дата вылета</th>
                    <th scope="col">Туристы</th>
                    <th scope="col">Сумма</th>
                    <th scope="col">Статус</th>
                    <th scope="col"><span class="visually-hidden">Действие</span></th>
                  </tr>
                </thead>
                <tbody id="bookingsBody">
                  <?php foreach ($bookings as $booking): ?>
                    <tr data-booking-row="<?= (int) $booking['id'] ?>">
                      <td data-label="№"><a class="link" href="<?= e(url('confirmation.php', ['id' => $booking['id']])) ?>">#<?= (int) $booking['id'] ?></a></td>
                      <td data-label="Тур">
                        <div class="table__tour">
                          <img src="<?= e(asset($booking['tour_image'])) ?>" alt="" <?= imageFallback() ?>>
                          <?php if ($booking['tour_id'] && $booking['tour_active']): ?>
                            <a href="<?= e(url('tour.php', ['id' => $booking['tour_id']])) ?>"><?= e($booking['tour_title']) ?></a>
                          <?php else: ?>
                            <?= e($booking['tour_title']) ?>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td data-label="Дата вылета"><?= formatDateTime($booking['departure_date'], $booking['departure_time']) ?></td>
                      <td data-label="Туристы"><?= formatTravelers((int) $booking['adults'], (int) $booking['children']) ?></td>
                      <td data-label="Сумма"><b><?= formatPrice((int) $booking['total']) ?></b></td>
                      <td data-label="Статус" data-status-cell><?= statusBadge($booking['status']) ?></td>
                      <td data-label="Действие" data-action-cell>
                        <?php if (canCancel($booking)): ?>
                          <button type="button" class="btn btn--danger btn--sm" data-cancel="<?= (int) $booking['id'] ?>">Отменить</button>
                        <?php elseif ($booking['can_review']): ?>
                          <a class="btn btn--secondary btn--sm" href="<?= e(url('tour.php', ['id' => $booking['tour_id']])) ?>#reviews">Оставить отзыв</a>
                        <?php else: ?>
                          —
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (!$bookings): ?>
                    <tr><td colspan="7" class="table-empty">У вас пока нет бронирований. <a href="<?= e(url('tours.php')) ?>" class="link">Найти тур</a></td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </section>

          <!-- Избранное -->
          <section id="favorites">
            <h2 class="panel__title">Избранные туры <span class="text-muted" id="favoritesCount">(<?= count($favorites) ?>)</span></h2>
            <div class="tours-grid tours-grid--3" id="favoritesGrid" data-remove-on-unfavorite>
              <?php foreach ($favorites as $tour): ?>
                <?= renderTourCard($tour) ?>
              <?php endforeach; ?>
            </div>
            <p class="text-muted" id="favoritesEmpty"<?= $favorites ? ' hidden' : '' ?>>
              Пока пусто. Нажмите ♥ на карточке тура, чтобы сохранить его здесь.
            </p>
          </section>

          <?php if ($user['role'] !== 'admin'): ?>
            <details class="panel danger-zone">
              <summary>Удалить аккаунт</summary>
              <form method="post" class="form" data-confirm="Удалить аккаунт навсегда? Все бронирования и отзывы будут удалены.">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete_account">
                <p class="text-muted">Действие необратимо: будут удалены бронирования, отзывы и избранное.</p>
                <div class="field">
                  <label class="field__label" for="deletePassword">Пароль для подтверждения</label>
                  <input type="password" id="deletePassword" name="password" class="input" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn--danger">Удалить аккаунт</button>
              </form>
            </details>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
