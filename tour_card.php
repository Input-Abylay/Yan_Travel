<?php
/**
 * Карточка тура — на главной, в каталоге, в избранном и в «похожих турах».
 * Такую же карточку рисует js/main.js (createTourCard) для AJAX-каталога.
 */
function renderTourCard(array $tour): string
{
    $href = e(url('tour.php', ['id' => $tour['id']]));
    static $favoriteIds = null;
    $favorite = '';
    if ($user = currentUser()) {
        if (!array_key_exists('is_favorite', $tour)) {
            $favoriteIds ??= array_flip(array_column(fetchAll('SELECT tour_id FROM favorites WHERE user_id = ?', [$user['id']]), 'tour_id'));
            $tour['is_favorite'] = isset($favoriteIds[$tour['id']]);
        }
        $active = !empty($tour['is_favorite']);
        $favorite = '<button type="button" class="fav-btn' . ($active ? ' fav-btn--active' : '') . '" data-favorite="' . (int) $tour['id'] . '"'
            . ' aria-pressed="' . ($active ? 'true' : 'false') . '" aria-label="' . ($active ? 'Убрать из избранного' : 'В избранное') . '">♥</button>';
    }
    $reviews = (int) $tour['reviews_count'];

    return '
    <article class="tour-card">
      <a href="' . $href . '" class="tour-card__image" tabindex="-1">
        <img src="' . e(asset($tour['image'])) . '" alt="' . e($tour['title']) . '" loading="lazy" ' . imageFallback() . '>
        <span class="tour-card__badge">' . e($tour['type_name']) . '</span>
      </a>' . $favorite . '
      <div class="tour-card__body">
        <p class="tour-card__location">' . e($tour['country']) . ', ' . e($tour['city']) . '</p>
        <h3 class="tour-card__title"><a href="' . $href . '">' . e($tour['title']) . '</a></h3>
        <div class="tour-card__meta">
          ' . renderStars((int) $tour['stars']) . '
          <span class="rating">' . formatRating($tour['rating']) . '</span>
          <span class="reviews">' . number_format($reviews, 0, ',', ' ') . ' ' . pluralize($reviews, ['отзыв', 'отзыва', 'отзывов']) . '</span>
        </div>
        <p class="tour-card__info">' . formatNights((int) $tour['nights']) . ' · ' . e($tour['meal']) . '</p>
        <div class="tour-card__footer">
          <p class="price"><small>от</small> ' . formatPrice((int) $tour['price']) . '<br><small>за человека</small></p>
          <a href="' . $href . '" class="btn btn--primary btn--sm">Подробнее</a>
        </div>
      </div>
    </article>';
}
