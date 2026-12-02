<?php
require __DIR__ . '/includes/bootstrap.php';

$user = requireLogin();
$tourId = intParam($_GET, 'id');
$tour = $tourId ? getTour($tourId) : null;
if ($tour === null) {
    abort(404, 'Тур для бронирования не найден. Выберите тур из каталога.');
}

$rooms = roomTypes();
$cities = departureCities();
$errors = [];
$old = ['date' => '', 'time' => '', 'departure_city' => '', 'room' => 'standard', 'adults' => '2', 'children' => '0',
        'phone' => $user['phone'] ?? '', 'comment' => '', 'agree' => false];

if (isPost()) {
    verifyCsrf();
    [$errors, $data] = validateBookingData($_POST, $tour, (int) $user['id']);
    $old = array_merge($old, array_intersect_key($_POST, $old));
    $old['agree'] = !empty($_POST['agree']);

    if (!$errors) {
        $bookingId = createBooking($user, $tour, $data);
        flash("Бронирование #{$bookingId} оформлено!");
        redirect('confirmation.php', ['id' => $bookingId]);
    }
}

$fieldError = function (string $name) use ($errors): string {
    return isset($errors[$name]) ? '<p class="field__error">' . e($errors[$name]) . '</p>' : '';
};
$fieldClass = fn(string $name): string => isset($errors[$name]) ? 'field field--error' : 'field';
$invalid = fn(string $name): string => isset($errors[$name]) ? ' aria-invalid="true"' : '';

$pageTitle = 'Бронирование: ' . $tour['title'] . ' — ' . APP_NAME;
$activeNav = 'tours';
$pageScripts = ['js/booking.js'];
require __DIR__ . '/includes/header.php';
?>
  <main id="main">
    <div class="container">
      <section class="page-head">
        <nav aria-label="Хлебные крошки">
          <ol class="breadcrumbs">
            <li><a href="<?= e(url('index.php')) ?>">Главная</a></li>
            <li><a href="<?= e(url('tours.php')) ?>">Туры</a></li>
            <li><a href="<?= e(url('tour.php', ['id' => $tour['id']])) ?>"><?= e($tour['title']) ?></a></li>
            <li aria-current="page">Бронирование</li>
          </ol>
        </nav>
        <h1 class="page-title">Бронирование тура</h1>
        <p class="page-subtitle">Заполните данные поездки — это займёт не больше минуты</p>
      </section>

      <div class="booking">
        <form class="panel form" id="bookingForm" method="post" novalidate
              data-price="<?= (int) $tour['price'] ?>" data-nights="<?= (int) $tour['nights'] ?>"
              data-child-discount="<?= CHILD_DISCOUNT ?>" data-max-adults="<?= MAX_ADULTS ?>" data-max-children="<?= MAX_CHILDREN ?>"
              data-min-date="<?= e(addDays(today(), 1)) ?>" data-max-date="<?= e(addDays(today(), BOOKING_MAX_DAYS_AHEAD)) ?>">
          <?= csrfField() ?>

          <?php if ($errors): ?>
            <div class="form-alert form-alert--error" role="alert">Сервер не принял форму: исправьте ошибки в отмеченных полях</div>
          <?php else: ?>
            <div class="form-alert" role="alert" hidden></div>
          <?php endif; ?>

          <fieldset class="fieldset">
            <legend class="fieldset__legend">Параметры поездки</legend>
            <div class="fieldset__body">
              <div class="form-row">
                <div class="<?= $fieldClass('date') ?>">
                  <label class="field__label" for="date">Дата вылета <span class="req">*</span></label>
                  <input type="date" id="date" name="date" class="input" required value="<?= e($old['date']) ?>"
                         min="<?= e(addDays(today(), 1)) ?>" max="<?= e(addDays(today(), BOOKING_MAX_DAYS_AHEAD)) ?>"<?= $invalid('date') ?>>
                  <?= $fieldError('date') ?>
                </div>
                <div class="<?= $fieldClass('time') ?>">
                  <label class="field__label" for="time">Время вылета <span class="req">*</span></label>
                  <select id="time" name="time" class="input" required<?= $invalid('time') ?>>
                    <option value="">Выберите время</option>
                    <?php foreach (DEPARTURE_TIMES as $time): ?>
                      <option value="<?= e($time) ?>"<?= $old['time'] === $time ? ' selected' : '' ?>><?= e($time) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?= $fieldError('time') ?>
                </div>
              </div>
              <div class="form-row">
                <div class="<?= $fieldClass('departure_city') ?>">
                  <label class="field__label" for="departureCity">Город вылета <span class="req">*</span></label>
                  <select id="departureCity" name="departure_city" class="input" required<?= $invalid('departure_city') ?>>
                    <option value="">Выберите город</option>
                    <?php foreach ($cities as $city): ?>
                      <option value="<?= (int) $city['id'] ?>"<?= (string) $old['departure_city'] === (string) $city['id'] ? ' selected' : '' ?>><?= e($city['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?= $fieldError('departure_city') ?>
                </div>
                <div class="<?= $fieldClass('room') ?>">
                  <label class="field__label" for="room">Тип номера</label>
                  <select id="room" name="room" class="input"<?= $invalid('room') ?>>
                    <?php foreach ($rooms as $room): ?>
                      <option value="<?= e($room['code']) ?>" data-coefficient="<?= e($room['coefficient']) ?>"<?= $old['room'] === $room['code'] ? ' selected' : '' ?>><?= e($room['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?= $fieldError('room') ?>
                </div>
              </div>
            </div>
          </fieldset>

          <fieldset class="fieldset">
            <legend class="fieldset__legend">Туристы</legend>
            <div class="fieldset__body">
              <div class="form-row">
                <div class="<?= $fieldClass('adults') ?>">
                  <label class="field__label" for="adults">Взрослые <span class="req">*</span></label>
                  <input type="number" id="adults" name="adults" class="input" value="<?= e($old['adults']) ?>" min="1" max="<?= MAX_ADULTS ?>" step="1" required<?= $invalid('adults') ?>>
                  <p class="field__hint">От 1 до <?= MAX_ADULTS ?> человек</p>
                  <?= $fieldError('adults') ?>
                </div>
                <div class="<?= $fieldClass('children') ?>">
                  <label class="field__label" for="children">Дети до 12 лет</label>
                  <input type="number" id="children" name="children" class="input" value="<?= e($old['children']) ?>" min="0" max="<?= MAX_CHILDREN ?>" step="1"<?= $invalid('children') ?>>
                  <p class="field__hint">Скидка 50%, не больше <?= MAX_CHILDREN ?> детей</p>
                  <?= $fieldError('children') ?>
                </div>
              </div>
            </div>
          </fieldset>

          <fieldset class="fieldset">
            <legend class="fieldset__legend">Контактные данные</legend>
            <div class="fieldset__body">
              <div class="<?= $fieldClass('phone') ?>">
                <label class="field__label" for="phone">Телефон для связи <span class="req">*</span></label>
                <input type="tel" id="phone" name="phone" class="input" placeholder="+7 700 123 45 67" autocomplete="tel" maxlength="30" required value="<?= e($old['phone']) ?>"<?= $invalid('phone') ?>>
                <?= $fieldError('phone') ?>
              </div>
              <div class="<?= $fieldClass('comment') ?>">
                <label class="field__label" for="comment">Дополнительная информация</label>
                <textarea id="comment" name="comment" class="input" maxlength="<?= MAX_COMMENT_LENGTH ?>" placeholder="Пожелания к номеру, трансферу или питанию"<?= $invalid('comment') ?>><?= e($old['comment']) ?></textarea>
                <p class="field__hint"><span data-counter-for="comment">0</span> / <?= MAX_COMMENT_LENGTH ?> символов</p>
                <?= $fieldError('comment') ?>
              </div>
              <div class="<?= $fieldClass('agree') ?>">
                <label class="checkbox">
                  <input type="checkbox" name="agree" value="1"<?= $old['agree'] ? ' checked' : '' ?><?= $invalid('agree') ?>>
                  <span>Я согласен с <a href="<?= e(url('about.php')) ?>#terms" class="link" target="_blank">условиями бронирования</a> и обработкой персональных данных</span>
                </label>
                <?= $fieldError('agree') ?>
              </div>
            </div>
          </fieldset>

          <button type="submit" class="btn btn--primary btn--lg btn--block">Подтвердить бронирование</button>
        </form>

        <!-- Итог заказа пересчитывается на лету (js/booking.js); окончательную сумму считает сервер -->
        <aside class="panel summary" aria-live="polite">
          <img class="summary__image" src="<?= e(asset($tour['image'])) ?>" alt="<?= e($tour['title']) ?>" <?= imageFallback() ?>>
          <div class="summary__body">
            <p class="text-muted"><?= e($tour['country']) ?>, <?= e($tour['city']) ?></p>
            <h2 class="summary__title"><?= e($tour['title']) ?></h2>
            <ul class="info-list">
              <li><span>Отель</span><span><?= e($tour['hotel']) ?></span></li>
              <li><span>Питание</span><span><?= e($tour['meal']) ?></span></li>
              <li><span>Даты</span><span id="sumDates"><?= formatNights((int) $tour['nights']) ?></span></li>
              <li><span>Вылет</span><span id="sumFlight">не выбран</span></li>
              <li><span>Взрослые</span><span id="sumAdults">—</span></li>
              <li><span>Дети (−50%)</span><span id="sumChildren">—</span></li>
              <li><span>Номер</span><span id="sumRoom">—</span></li>
            </ul>
            <p class="summary__total"><span>Итого</span><span id="sumTotal">—</span></p>
          </div>
        </aside>
      </div>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
