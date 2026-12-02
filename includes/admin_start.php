<?php
/**
 * Начало страницы админ-панели: шапка сайта + боковое меню.
 * Переменные: $adminTab ('dashboard', 'tours', 'bookings', 'users', 'reviews', 'messages', 'reports', 'tests'), $pageTitle
 */
$activeNav = 'admin';
$adminTab = $adminTab ?? 'dashboard';

$adminMenu = [
    'dashboard' => ['📊 Дашборд', 'admin/index.php', null],
    'tours'     => ['🏝️ Туры', 'admin/tours.php', 'SELECT COUNT(*) FROM tours'],
    'bookings'  => ['🧾 Бронирования', 'admin/bookings.php', "SELECT COUNT(*) FROM bookings WHERE status = 'pending'"],
    'users'     => ['👥 Пользователи', 'admin/users.php', 'SELECT COUNT(*) FROM users'],
    'reviews'   => ['⭐ Отзывы', 'admin/reviews.php', 'SELECT COUNT(*) FROM reviews'],
    'messages'  => ['✉️ Сообщения', 'admin/messages.php', 'SELECT COUNT(*) FROM messages WHERE is_read = 0'],
    'reports'   => ['📈 SQL-отчёты', 'admin/reports.php', null],
    'tests'     => ['🧪 Тесты', 'admin/tests.php', null],
];

require APP_ROOT . '/includes/header.php';
?>
  <main id="main">
    <div class="container admin">
      <aside class="admin__sidebar">
        <p class="admin__brand">⚙️ Админ-панель</p>
        <nav class="admin__menu" aria-label="Разделы админ-панели">
          <?php foreach ($adminMenu as $key => [$label, $href, $countSql]): ?>
            <a href="<?= e(url($href)) ?>" class="admin__tab<?= $key === $adminTab ? ' admin__tab--active' : '' ?>"<?= $key === $adminTab ? ' aria-current="page"' : '' ?>>
              <?= e($label) ?>
              <?php if ($countSql): ?><span class="admin__count"><?= (int) fetchValue($countSql) ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
          <div class="admin__divider"></div>
          <form method="post" action="<?= e(url('admin/reset.php')) ?>" data-confirm="Сбросить все данные к демо-версии? Добавленные туры, пользователи и бронирования будут удалены.">
            <?= csrfField() ?>
            <button type="submit" class="admin__tab">↺ Сбросить демо-данные</button>
          </form>
          <a href="<?= e(url('index.php')) ?>" class="admin__tab">← На сайт</a>
        </nav>
      </aside>

      <div class="admin__content">
