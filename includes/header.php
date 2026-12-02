<?php
/**
 * Шапка сайта — одинаковая на всех страницах.
 * Переменные страницы: $pageTitle, $pageDescription, $activeNav ('home', 'tours', 'about', 'contacts', 'profile', 'admin')
 */
$pageTitle = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? 'Поиск и бронирование туров по всему миру: пляжный отдых, экскурсии, горы и экзотика.';
$activeNav = $activeNav ?? '';
$user = currentUser();

$navItems = [
    'home'     => ['Главная', 'index.php'],
    'tours'    => ['Туры', 'tours.php'],
    'about'    => ['О сервисе', 'about.php'],
    'contacts' => ['Контакты', 'contacts.php'],
];
if ($user) {
    $navItems['profile'] = ['Профиль', 'profile.php'];
}
if (isAdmin($user)) {
    $navItems['admin'] = ['Админ-панель', 'admin/index.php'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" href="<?= e(url('images/logo.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body data-base="<?= e(basePath()) ?>" data-user="<?= $user ? (int) $user['id'] : '' ?>">
  <a href="#main" class="skip-link">Перейти к содержимому</a>
  <header class="header">
    <div class="container header__inner">
      <a href="<?= e(url('index.php')) ?>" class="logo" aria-label="<?= e(APP_NAME) ?> — на главную">
        <img src="<?= e(url('images/logo.svg')) ?>" alt="" class="logo__icon" width="36" height="36">
        <span class="logo__text"><b>Яндекс</b> Путешествия</span>
      </a>

      <button type="button" class="burger" id="burger" aria-label="Открыть меню" aria-expanded="false" aria-controls="nav">
        <span></span><span></span><span></span>
      </button>

      <nav class="nav" id="nav" aria-label="Основное меню">
        <ul class="nav__list">
          <?php foreach ($navItems as $key => [$label, $href]): ?>
            <li>
              <a href="<?= e(url($href)) ?>" class="nav__link<?= $key === $activeNav ? ' nav__link--active' : '' ?>"<?= $key === $activeNav ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="nav__actions">
          <?php if ($user): ?>
            <a href="<?= e(url('profile.php')) ?>" class="user-chip">
              <span class="avatar avatar--sm"><?= renderAvatar($user) ?></span>
              <span class="user-chip__name"><?= e($user['first_name']) ?></span>
            </a>
            <form action="<?= e(url('logout.php')) ?>" method="post" class="inline-form">
              <?= csrfField() ?>
              <button type="submit" class="btn btn--secondary">Выйти</button>
            </form>
          <?php else: ?>
            <a href="<?= e(url('login.php')) ?>" class="btn btn--secondary">Войти</a>
            <a href="<?= e(url('register.php')) ?>" class="btn btn--primary">Регистрация</a>
          <?php endif; ?>
        </div>
      </nav>
    </div>
  </header>

  <?php $flashes = takeFlashes(); if ($flashes): ?>
    <div class="container flash-list" role="status" aria-live="polite">
      <?php foreach ($flashes as $flash): ?>
        <p class="form-alert form-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
