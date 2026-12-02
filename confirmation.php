<?php
require __DIR__ . '/includes/bootstrap.php';

$user = requireLogin();
// Пользователь видит только свои бронирования (проверка на сервере, а не в браузере)
$booking = getBookingForUser(intParam($_GET, 'id'), $user);
if ($booking === null) {
    abort(404, 'Бронирование не найдено. Проверьте ссылку или откройте список своих бронирований.');
}
$history = bookingHistory((int) $booking['id']);
$returnDate = addDays($booking['departure_date'], (int) $booking['nights']);

$pageTitle = 'Бронирование #' . $booking['id'] . ' — ' . APP_NAME;
$activeNav = 'profile';
require __DIR__ . '/includes/header.php';
?>
  <main id="main">
    <div class="container">
      <section class="panel success">
        <div class="success__icon" aria-hidden="true">✓</div>
        <h1 class="success__title">Бронирование #<?= (int) $booking['id'] ?></h1>
        <p class="text-muted">
          Подтверждение отправлено на <?= e($booking['email']) ?>.
          Менеджер свяжется с вами в течение 24 часов.
        </p>

        <dl class="success__details">
          <div><dt>Номер бронирования</dt><dd>#<?= (int) $booking['id'] ?></dd></div>
          <div><dt>Тур</dt><dd><?= e($booking['tour_title']) ?></dd></div>
          <div><dt>Даты поездки</dt><dd><?= formatDate($booking['departure_date']) ?> — <?= formatDate($returnDate) ?></dd></div>
          <div><dt>Вылет</dt><dd><?= e($booking['departure_city']) ?>, <?= e($booking['departure_time']) ?></dd></div>
          <div><dt>Туристы</dt><dd><?= formatTravelers((int) $booking['adults'], (int) $booking['children']) ?></dd></div>
          <div><dt>Номер</dt><dd><?= e($booking['room_name']) ?></dd></div>
          <div><dt>Цена за взрослого</dt><dd><?= formatPrice((int) $booking['price_per_person']) ?></dd></div>
          <div><dt>Сумма</dt><dd><?= formatPrice((int) $booking['total']) ?></dd></div>
          <div><dt>Статус</dt><dd><?= statusBadge($booking['status']) ?></dd></div>
        </dl>

        <h2 class="panel__title history-title">История бронирования</h2>
        <ol class="timeline">
          <?php foreach ($history as $item): ?>
            <li class="timeline__item">
              <time datetime="<?= e($item['changed_at']) ?>"><?= e(date('d.m.Y H:i', strtotime($item['changed_at']))) ?></time>
              <?= statusBadge($item['new_status']) ?>
              <span class="text-muted"><?= e($item['note'] ?? '') ?></span>
            </li>
          <?php endforeach; ?>
        </ol>

        <div class="actions">
          <a href="<?= e(url('profile.php')) ?>#bookings" class="btn btn--primary btn--lg">Мои бронирования</a>
          <a href="<?= e(url('tours.php')) ?>" class="btn btn--secondary btn--lg">Найти ещё тур</a>
        </div>
      </section>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
