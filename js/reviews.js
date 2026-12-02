/* =========================================================
   reviews.js — отзыв о туре без перезагрузки страницы
   POST api/reviews.php → новый отзыв появляется вверху списка,
   рейтинг и количество отзывов тура обновляются из ответа сервера.
   ========================================================= */

const reviewForm = document.getElementById('reviewForm');

function renderReview(review) {
  const avatar = review.photo
    ? `<img src="${escapeHtml(review.photo)}" alt="">`
    : escapeHtml(review.initials);
  return `
    <li class="review review--new">
      <div class="review__head">
        <span class="avatar avatar--sm">${avatar}</span>
        <b>${escapeHtml(review.author)}</b>
        <span class="stars" aria-label="Оценка ${review.rating} из 5">${'★'.repeat(review.rating)}<span class="stars--off">${'★'.repeat(5 - review.rating)}</span></span>
        <time class="text-muted" datetime="${escapeHtml(review.created_at)}">${escapeHtml(review.date)}</time>
      </div>
      <p class="review__text">${escapeHtml(review.comment).replace(/\n/g, '<br>')}</p>
    </li>`;
}

function validateReviewForm() {
  let isValid = true;
  const rating = reviewForm.querySelector('input[name="rating"]:checked');
  const ratingField = reviewForm.querySelector('.rating-input');
  ratingField.classList.toggle('field--error', !rating);
  ratingField.querySelector('.field__error')?.remove();
  if (!rating) {
    ratingField.insertAdjacentHTML('beforeend', '<p class="field__error">Поставьте оценку от 1 до 5</p>');
    isValid = false;
  }
  if (!validateLength(reviewForm.elements.comment, 10, 1000, 'Напишите отзыв')) isValid = false;
  return isValid;
}

if (reviewForm) {
  enableLiveValidation(reviewForm);
  reviewForm.addEventListener('change', () => {
    const field = reviewForm.querySelector('.rating-input');
    field.classList.remove('field--error');
    field.querySelector('.field__error')?.remove();
  });

  reviewForm.addEventListener('submit', async event => {
    event.preventDefault();
    clearFormErrors(reviewForm);
    if (!validateReviewForm()) {
      showFormAlert(reviewForm, 'Исправьте ошибки в форме');
      return;
    }

    const submit = reviewForm.querySelector('[type="submit"]');
    submit.disabled = true;
    submit.textContent = 'Публикуем…';

    try {
      const result = await apiFetch('api/reviews.php', {
        method: 'POST',
        data: {
          tour_id: Number(reviewForm.dataset.tour),
          rating: Number(reviewForm.querySelector('input[name="rating"]:checked').value),
          comment: reviewForm.elements.comment.value.trim()
        }
      });

      document.getElementById('noReviews')?.remove();
      document.getElementById('reviewsList').insertAdjacentHTML('afterbegin', renderReview(result.review));
      document.getElementById('tourRating').textContent = formatRating(result.tour_rating);
      document.getElementById('tourReviewsCount').textContent =
        `${result.reviews_count.toLocaleString('ru-RU')} ${pluralize(result.reviews_count, ['отзыв', 'отзыва', 'отзывов'])}`;
      const siteCount = document.querySelectorAll('#reviewsList .review').length;
      document.getElementById('siteReviewsCount').textContent = `(${siteCount} на сайте)`;

      reviewForm.replaceWith(Object.assign(document.createElement('p'), { className: 'note note--success', textContent: result.message }));
      showToast(result.message);
    } catch (error) {
      if (error.details) {
        Object.entries(error.details).forEach(([name, message]) => {
          const input = reviewForm.elements[name];
          if (input && input.nodeType) showError(input, message);
        });
      }
      showFormAlert(reviewForm, error.message);
      submit.disabled = false;
      submit.textContent = 'Опубликовать отзыв';
    }
  });
}
