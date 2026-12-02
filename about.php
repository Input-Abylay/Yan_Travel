<?php
require __DIR__ . '/includes/bootstrap.php';

// Цифры считаются по реальным данным: COUNT, COUNT DISTINCT и AVG в одном запросе
$numbers = fetchOne(
    "SELECT COUNT(*) AS tours, COUNT(DISTINCT country_id) AS countries, ROUND(AVG(rating), 1) AS rating,
            (SELECT COUNT(*) FROM bookings WHERE status = 'completed') AS trips
     FROM tours WHERE is_active = 1"
);
$tours = (int) $numbers['tours'];
$countries = (int) $numbers['countries'];
$trips = (int) $numbers['trips'];

$pageTitle = 'О сервисе — ' . APP_NAME;
$activeNav = 'about';
require __DIR__ . '/includes/header.php';
?>
  <main id="main">
    <div class="container">
      <section class="page-head">
        <nav aria-label="Хлебные крошки">
          <ol class="breadcrumbs">
            <li><a href="<?= e(url('index.php')) ?>">Главная</a></li>
            <li aria-current="page">О сервисе</li>
          </ol>
        </nav>
      </section>

      <section class="about-hero">
        <div class="about-hero__text">
          <h1 class="page-title">Путешествуйте легко вместе с Яндекс Путешествиями</h1>
          <p>
            Мы собрали туры от проверенных туроператоров в одном месте: пляжный отдых,
            экскурсионные программы, горные курорты и экзотические острова.
          </p>
          <p>
            Наша цель — чтобы планирование отпуска занимало минуты, а не дни. Сравнивайте варианты,
            читайте отзывы и бронируйте онлайн без звонков и очередей.
          </p>
          <a href="<?= e(url('tours.php')) ?>" class="btn btn--primary btn--lg">Выбрать тур</a>
        </div>
        <figure class="about-hero__image">
          <img src="<?= e(url('images/about.jpg')) ?>" alt="Карта, фотоаппарат и рюкзак путешественника">
        </figure>
      </section>
    </div>

    <section class="section section--gray section--spaced">
      <div class="container">
        <div class="section__head">
          <h2 class="section__title">Сервис в цифрах</h2>
        </div>
        <ul class="numbers">
          <li class="number"><p class="number__value"><?= $tours ?></p><p class="number__label"><?= pluralize($tours, ['направление', 'направления', 'направлений']) ?></p></li>
          <li class="number"><p class="number__value"><?= $countries ?></p><p class="number__label"><?= pluralize($countries, ['страна мира', 'страны мира', 'стран мира']) ?></p></li>
          <li class="number"><p class="number__value"><?= formatRating($numbers['rating']) ?></p><p class="number__label">средний рейтинг туров</p></li>
          <li class="number"><p class="number__value"><?= $trips ?></p><p class="number__label"><?= pluralize($trips, ['завершённая поездка', 'завершённые поездки', 'завершённых поездок']) ?></p></li>
        </ul>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="section__head">
          <h2 class="section__title">Наши принципы</h2>
        </div>
        <ul class="features">
          <li class="feature">
            <div class="feature__icon" aria-hidden="true">🔍</div>
            <h3 class="feature__title">Честные цены</h3>
            <p class="feature__text">Показываем итоговую стоимость сразу — без скрытых сборов.</p>
          </li>
          <li class="feature">
            <div class="feature__icon" aria-hidden="true">⭐</div>
            <h3 class="feature__title">Реальные отзывы</h3>
            <p class="feature__text">Отзыв можно оставить только после завершённой поездки.</p>
          </li>
          <li class="feature">
            <div class="feature__icon" aria-hidden="true">📱</div>
            <h3 class="feature__title">Всё онлайн</h3>
            <p class="feature__text">Бронирования, статусы и история поездок — в личном кабинете.</p>
          </li>
          <li class="feature">
            <div class="feature__icon" aria-hidden="true">🤝</div>
            <h3 class="feature__title">Забота о клиентах</h3>
            <p class="feature__text">Менеджер подтверждает каждое бронирование лично.</p>
          </li>
        </ul>
      </div>
    </section>

    <div class="container">
      <article class="text-block" id="terms">
        <h2>Условия использования</h2>
        <p>Используя сервис, вы соглашаетесь со следующими условиями:</p>
        <ul>
          <li>Бронирование становится действительным после подтверждения менеджером.</li>
          <li>Пока бронирование ожидает подтверждения или подтверждено, его можно бесплатно отменить в личном кабинете до даты вылета.</li>
          <li>Стоимость для детей до 12 лет составляет 50% от цены для взрослого. Номер «Улучшенный» — +20%, «Люкс» — +50%.</li>
          <li>Нельзя оформить две брони одного тура на одну и ту же дату.</li>
          <li>Пользователь отвечает за достоверность указанных контактных данных.</li>
        </ul>
      </article>

      <article class="text-block" id="privacy">
        <h2>Политика конфиденциальности</h2>
        <p>
          Мы бережно относимся к вашим данным. Имя, email, телефон и дата рождения используются
          только для оформления бронирований и связи с вами и не передаются третьим лицам.
        </p>
        <p>
          Пароли хранятся только в виде хэша (bcrypt) — даже администратор не может их увидеть.
          Вы можете изменить свои данные или удалить аккаунт в личном кабинете.
        </p>
      </article>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
