<?php
require __DIR__ . '/includes/bootstrap.php';

$tourId = intParam($_GET, 'id');
if ($tourId === 0) {
    abort(400, 'Не указан номер тура. Выберите тур из каталога.');
}
$tour = getTour($tourId);
if ($tour === null) {
    abort(404, 'Тур не найден: возможно, он был удалён или ссылка указана неверно.');
}

$user = currentUser();
$reviews = tourReviews($tourId);
$similar = similarTours($tour);
$isFavorite = $user && fetchValue('SELECT 1 FROM favorites WHERE user_id = ? AND tour_id = ?', [$user['id'], $tourId]);
$reviewDenied = $user ? reviewDeniedReason((int) $user['id'], $tourId) : 'Войдите, чтобы оставить отзыв';
$reviewsCount = (int) $tour['reviews_count'];

$pageTitle = $tour['title'] . ' — ' . APP_NAME;
$pageDescription = mb_substr($tour['description'], 0, 150);
$activeNav = 'tours';
$pageScripts = ['js/favorites.js', 'js/reviews.js'];
require __DIR__ . '/includes/header.php';
?>
  <main id="main">
    <div class="container">
      <section class="page-head">
        <nav aria-label="Хлебные крошки">
          <ol class="breadcrumbs">
            <li><a href="<?= e(url('index.php')) ?>">Главная</a></li>
            <li><a href="<?= e(url('tours.php')) ?>">Туры</a></li>
            <li aria-current="page"><?= e($tour['title']) ?></li>
          </ol>
        </nav>
      </section>

      <div class="details">
        <article>
          <figure class="details__image">
            <img src="<?= e(asset($tour['image'])) ?>" alt="<?= e($tour['title']) ?>" <?= imageFallback() ?>>
          </figure>

          <header class="details__header">
            <p class="details__location">📍 <?= e($tour['country']) ?>, <?= e($tour['city']) ?></p>
            <h1 class="details__title"><?= e($tour['title']) ?></h1>
            <div class="details__meta">
              <?= renderStars((int) $tour['stars']) ?>
              <span class="rating" id="tourRating"><?= formatRating($tour['rating']) ?></span>
              <span class="reviews" id="tourReviewsCount"><?= number_format($reviewsCount, 0, ',', ' ') ?> <?= pluralize($reviewsCount, ['отзыв', 'отзыва', 'отзывов']) ?></span>
              <a class="badge" href="<?= e(url('tours.php', ['type' => $tour['type']])) ?>"><?= e($tour['type_name']) ?></a>
            </div>
          </header>

          <section class="details__section">
            <h2>Описание</h2>
            <p class="details__description"><?= nl2br(e($tour['description'])) ?></p>
          </section>

          <section class="details__section">
            <h2>Об отеле</h2>
            <dl class="specs">
              <div class="spec"><dt>Отель</dt><dd><?= e($tour['hotel']) ?></dd></div>
              <div class="spec"><dt>Категория</dt><dd><?= (int) $tour['stars'] ?> <?= pluralize((int) $tour['stars'], ['звезда', 'звезды', 'звёзд']) ?></dd></div>
              <div class="spec"><dt>Питание</dt><dd><?= e($tour['meal']) ?></dd></div>
              <div class="spec"><dt>Длительность</dt><dd><?= formatNights((int) $tour['nights']) ?></dd></div>
              <div class="spec"><dt>Страна</dt><dd><?= e($tour['country']) ?></dd></div>
              <div class="spec"><dt>Город</dt><dd><?= e($tour['city']) ?></dd></div>
            </dl>
          </section>

          <section class="details__section">
            <h2>Особенности тура</h2>
            <ul class="check-list">
              <?php foreach ($tour['features'] as $feature): ?>
                <li><?= e($feature) ?></li>
              <?php endforeach; ?>
            </ul>
          </section>

          <section class="details__section">
            <h2>В стоимость входит</h2>
            <ul class="check-list">
              <li>Перелёт туда и обратно</li>
              <li>Проживание в отеле</li>
              <li>Трансфер аэропорт — отель</li>
              <li>Медицинская страховка</li>
            </ul>
          </section>

          <!-- Отзывы: новый отзыв добавляется через AJAX (js/reviews.js → api/reviews.php) -->
          <section class="details__section" id="reviews">
            <h2>Отзывы путешественников <span class="text-muted" id="siteReviewsCount">(<?= count($reviews) ?> на сайте)</span></h2>

            <?php if ($reviewDenied === null): ?>
              <form class="panel form review-form" id="reviewForm" data-tour="<?= (int) $tour['id'] ?>" novalidate>
                <h3 class="review-form__title">Оставьте отзыв о поездке</h3>
                <div class="form-alert" role="alert" hidden></div>
                <fieldset class="field rating-input">
                  <legend class="field__label">Ваша оценка <span class="req">*</span></legend>
                  <div class="rating-input__stars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                      <input type="radio" id="rate<?= $i ?>" name="rating" value="<?= $i ?>">
                      <label for="rate<?= $i ?>" title="<?= $i ?> из 5">★</label>
                    <?php endfor; ?>
                  </div>
                </fieldset>
                <div class="field">
                  <label class="field__label" for="reviewComment">Отзыв <span class="req">*</span></label>
                  <textarea id="reviewComment" name="comment" class="input" maxlength="1000" placeholder="Что понравилось, а что нет?"></textarea>
                  <p class="field__hint"><span data-counter-for="reviewComment">0</span> / 1000 символов</p>
                </div>
                <button type="submit" class="btn btn--primary">Опубликовать отзыв</button>
              </form>
            <?php else: ?>
              <p class="note"><?= e($reviewDenied) ?><?= $user ? '' : ' — <a class="link" href="' . e(url('login.php')) . '">войти</a>' ?></p>
            <?php endif; ?>

            <ul class="reviews-list" id="reviewsList">
              <?php foreach ($reviews as $review): ?>
                <li class="review">
                  <div class="review__head">
                    <span class="avatar avatar--sm"><?= renderAvatar($review) ?></span>
                    <b><?= e($review['first_name']) ?> <?= e(mb_substr($review['last_name'], 0, 1)) ?>.</b>
                    <span class="stars" aria-label="Оценка <?= (int) $review['rating'] ?> из 5"><?= str_repeat('★', (int) $review['rating']) ?><span class="stars--off"><?= str_repeat('★', 5 - (int) $review['rating']) ?></span></span>
                    <time class="text-muted" datetime="<?= e($review['created_at']) ?>"><?= formatDate($review['created_at']) ?></time>
                  </div>
                  <p class="review__text"><?= nl2br(e($review['comment'])) ?></p>
                </li>
              <?php endforeach; ?>
              <?php if (!$reviews): ?>
                <li class="text-muted" id="noReviews">На сайте пока нет отзывов об этом туре.</li>
              <?php endif; ?>
            </ul>
          </section>
        </article>

        <aside class="aside-card">
          <p class="text-muted">Цена за человека</p>
          <p class="aside-card__price">от <?= formatPrice((int) $tour['price']) ?></p>
          <ul class="info-list">
            <li><span>Длительность</span><span><?= formatNights((int) $tour['nights']) ?></span></li>
            <li><span>Питание</span><span><?= e($tour['meal']) ?></span></li>
            <li><span>Отель</span><span><?= str_repeat('★', (int) $tour['stars']) ?></span></li>
            <li><span>Рейтинг</span><span><?= formatRating($tour['rating']) ?> из 5</span></li>
          </ul>
          <a href="<?= e(url('booking.php', ['id' => $tour['id']])) ?>" class="btn btn--primary btn--lg btn--block">Забронировать</a>
          <?php if ($user): ?>
            <button type="button" class="btn btn--secondary btn--block fav-toggle<?= $isFavorite ? ' fav-toggle--active' : '' ?>" data-favorite="<?= (int) $tour['id'] ?>" aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>">
              <?= $isFavorite ? '♥ В избранном' : '♡ В избранное' ?>
            </button>
          <?php endif; ?>
          <a href="<?= e(url('tours.php')) ?>" class="btn btn--secondary btn--block">← Вернуться к поиску</a>
          <p class="aside-card__note">✓ Бесплатная отмена, пока бронирование ожидает подтверждения</p>
        </aside>
      </div>

      <?php if ($similar): ?>
        <section class="section">
          <div class="section__head">
            <h2 class="section__title">Похожие туры</h2>
            <a href="<?= e(url('tours.php')) ?>" class="btn btn--outline">Все туры →</a>
          </div>
          <div class="tours-grid tours-grid--3">
            <?php foreach ($similar as $item): ?>
              <?= renderTourCard($item) ?>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
