<?php
require __DIR__ . '/includes/bootstrap.php';

$user = currentUser();
$popular = popularTours(6);
$types = tourTypesWithCounts();
$countries = countriesWithTours();
$userStats = $user ? userStats((int) $user['id']) : null;

$typeImages = [
    'beach' => 'images/tours/santorini.jpg',
    'excursion' => 'images/tours/rome.jpg',
    'mountain' => 'images/tours/almaty.jpg',
    'exotic' => 'images/tours/maldives.jpg',
];

$pageTitle = 'Яндекс Путешествия — туры и бронирование онлайн';
$activeNav = 'home';
$pageScripts = ['js/favorites.js'];
require __DIR__ . '/includes/header.php';
?>
  <main id="main">
    <!-- Первый экран с поиском -->
    <section class="hero">
      <div class="container">
        <div class="hero__inner">
          <div class="hero__user">
            <?php if ($user): ?>
              <span class="avatar avatar--sm"><?= renderAvatar($user) ?></span>
              <span>Здравствуйте, <b><?= e($user['first_name']) ?></b>! У вас <?= (int) $userStats['total'] ?>
                <?= pluralize((int) $userStats['total'], ['бронирование', 'бронирования', 'бронирований']) ?></span>
              <a href="<?= e(url('profile.php')) ?>" class="link">Профиль</a>
            <?php else: ?>
              <span class="avatar avatar--sm" aria-hidden="true">👋</span>
              <span>Войдите, чтобы бронировать туры</span>
              <a href="<?= e(url('login.php')) ?>" class="link">Войти</a>
            <?php endif; ?>
          </div>

          <h1 class="hero__title">Туры по всему миру — найдите свой идеальный отдых</h1>
          <p class="hero__text">
            Сравнивайте отели, выбирайте даты и бронируйте тур онлайн за пару минут.
            Перелёт, трансфер и проживание уже включены в стоимость.
          </p>

          <form class="search-panel" action="<?= e(url('tours.php')) ?>" method="get" role="search" aria-label="Поиск туров">
            <div class="search-panel__field">
              <label for="heroQuery">Куда</label>
              <input type="text" id="heroQuery" name="q" placeholder="Страна, город или отель" list="countriesList" autocomplete="off" maxlength="100">
              <datalist id="countriesList">
                <?php foreach ($countries as $country): ?>
                  <option value="<?= e($country['name']) ?>">
                <?php endforeach; ?>
              </datalist>
            </div>
            <div class="search-panel__field">
              <label for="heroType">Тип отдыха</label>
              <select id="heroType" name="type">
                <option value="">Любой</option>
                <?php foreach ($types as $type): ?>
                  <option value="<?= e($type['code']) ?>"><?= e($type['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="search-panel__field">
              <label for="heroPrice">Бюджет на человека</label>
              <select id="heroPrice" name="price">
                <option value="">Любой</option>
                <option value="low">до 80 000 ₽</option>
                <option value="mid">80 000 – 150 000 ₽</option>
                <option value="high">от 150 000 ₽</option>
              </select>
            </div>
            <button type="submit" class="btn btn--primary">Найти туры</button>
          </form>
        </div>
      </div>
    </section>

    <!-- Преимущества -->
    <section class="section">
      <div class="container">
        <div class="section__head">
          <div>
            <h2 class="section__title">Почему выбирают нас</h2>
            <p class="section__subtitle">Всё для спокойного путешествия — в одном сервисе</p>
          </div>
        </div>
        <ul class="features">
          <li class="feature">
            <div class="feature__icon" aria-hidden="true">✈️</div>
            <h3 class="feature__title">Всё включено</h3>
            <p class="feature__text">Перелёт, трансфер, отель и страховка — в одной цене без скрытых доплат.</p>
          </li>
          <li class="feature">
            <div class="feature__icon" aria-hidden="true">🛡️</div>
            <h3 class="feature__title">Надёжные партнёры</h3>
            <p class="feature__text">Работаем только с проверенными туроператорами и отелями.</p>
          </li>
          <li class="feature">
            <div class="feature__icon" aria-hidden="true">💳</div>
            <h3 class="feature__title">Удобная оплата</h3>
            <p class="feature__text">Бронируйте онлайн и оплачивайте после подтверждения менеджером.</p>
          </li>
          <li class="feature">
            <div class="feature__icon" aria-hidden="true">💬</div>
            <h3 class="feature__title">Поддержка 24/7</h3>
            <p class="feature__text">Поможем в любой ситуации — до поездки, во время и после неё.</p>
          </li>
        </ul>
      </div>
    </section>

    <!-- Популярные туры — из базы данных -->
    <section class="section section--gray">
      <div class="container">
        <div class="section__head">
          <div>
            <h2 class="section__title">Популярные направления</h2>
            <p class="section__subtitle">Туры с самым высоким рейтингом путешественников</p>
          </div>
          <a href="<?= e(url('tours.php')) ?>" class="btn btn--outline">Все туры →</a>
        </div>
        <div class="tours-grid tours-grid--3">
          <?php foreach ($popular as $tour): ?>
            <?= renderTourCard($tour) ?>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Типы отдыха: количество туров считает SQL (LEFT JOIN + COUNT + GROUP BY) -->
    <section class="section">
      <div class="container">
        <div class="section__head">
          <div>
            <h2 class="section__title">Выберите тип отдыха</h2>
            <p class="section__subtitle">Море, города, горы или тропики — решать вам</p>
          </div>
        </div>
        <div class="categories">
          <?php foreach ($types as $type): $count = (int) $type['tours_count']; ?>
            <a href="<?= e(url('tours.php', ['type' => $type['code']])) ?>" class="category">
              <img src="<?= e(url($typeImages[$type['code']] ?? 'images/placeholder.svg')) ?>" alt="">
              <div class="category__content">
                <h3 class="category__title"><?= e($type['name']) ?></h3>
                <p class="category__count"><?= $count ?> <?= pluralize($count, ['тур', 'тура', 'туров']) ?></p>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Как это работает -->
    <section class="section section--gray">
      <div class="container">
        <div class="section__head">
          <div>
            <h2 class="section__title">Как забронировать тур</h2>
            <p class="section__subtitle">Четыре простых шага до отпуска</p>
          </div>
        </div>
        <ol class="steps">
          <li class="step">
            <span class="step__num">1</span>
            <h3 class="step__title">Найдите тур</h3>
            <p class="step__text">Используйте поиск и фильтры по стране, типу отдыха и бюджету.</p>
          </li>
          <li class="step">
            <span class="step__num">2</span>
            <h3 class="step__title">Изучите детали</h3>
            <p class="step__text">Сравните отели, питание, рейтинг и отзывы путешественников.</p>
          </li>
          <li class="step">
            <span class="step__num">3</span>
            <h3 class="step__title">Забронируйте</h3>
            <p class="step__text">Укажите дату вылета, количество туристов и контакты.</p>
          </li>
          <li class="step">
            <span class="step__num">4</span>
            <h3 class="step__title">Отдыхайте</h3>
            <p class="step__text">Получите подтверждение и отправляйтесь в путешествие!</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- Призыв к действию -->
    <section class="section">
      <div class="container">
        <div class="cta">
          <div>
            <h2 class="cta__title">Готовы к новым впечатлениям?</h2>
            <p class="cta__text">Выберите тур мечты и забронируйте его уже сегодня.</p>
          </div>
          <?php if ($user): ?>
            <a href="<?= e(url('tours.php')) ?>" class="btn btn--dark btn--lg">Выбрать тур</a>
          <?php else: ?>
            <a href="<?= e(url('register.php')) ?>" class="btn btn--dark btn--lg">Создать аккаунт</a>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
