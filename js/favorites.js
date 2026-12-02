/* =========================================================
   favorites.js — кнопка ♥ «В избранное» на карточках и странице тура
   POST api/favorites.php → JSON → меняется только кнопка (страница не перезагружается)
   ========================================================= */

function setFavoriteState(button, isFavorite) {
  button.classList.toggle('fav-btn--active', isFavorite && button.classList.contains('fav-btn'));
  button.classList.toggle('fav-toggle--active', isFavorite && button.classList.contains('fav-toggle'));
  button.setAttribute('aria-pressed', String(isFavorite));
  if (button.classList.contains('fav-toggle')) {
    button.textContent = isFavorite ? '♥ В избранном' : '♡ В избранное';
  } else {
    button.setAttribute('aria-label', isFavorite ? 'Убрать из избранного' : 'В избранное');
  }
}

// В личном кабинете карточка исчезает из списка «Избранное» сразу после снятия ♥
function removeFromFavoritesList(button) {
  const grid = button.closest('[data-remove-on-unfavorite]');
  if (!grid) return;
  const card = button.closest('.tour-card');
  card.classList.add('tour-card--removing');
  setTimeout(() => {
    card.remove();
    const count = grid.querySelectorAll('.tour-card').length;
    document.getElementById('favoritesCount').textContent = `(${count})`;
    document.getElementById('favoritesEmpty').hidden = count > 0;
  }, 250);
}

document.addEventListener('click', async event => {
  const button = event.target.closest('[data-favorite]');
  if (!button || button.disabled) return;
  event.preventDefault();

  const wasFavorite = button.getAttribute('aria-pressed') === 'true';
  button.disabled = true;
  setFavoriteState(button, !wasFavorite); // сразу показываем результат, при ошибке вернём обратно

  try {
    const result = await apiFetch('api/favorites.php', { method: 'POST', data: { tour_id: Number(button.dataset.favorite) } });
    setFavoriteState(button, result.is_favorite);
    showToast(result.message);
    if (!result.is_favorite) removeFromFavoritesList(button);
  } catch (error) {
    setFavoriteState(button, wasFavorite);
    showToast(error.status === 401 ? 'Войдите, чтобы добавлять туры в избранное' : error.message, 'error');
  } finally {
    button.disabled = false;
  }
});
