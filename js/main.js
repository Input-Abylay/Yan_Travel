/* =========================================================
   main.js — общие функции для всех страниц:
   AJAX-запросы, уведомления, меню, карточки туров, мелкие улучшения форм
   ========================================================= */

const BASE = document.body.dataset.base || '';
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';
const IS_LOGGED_IN = document.body.dataset.user !== '';

/* ---------- AJAX: единая функция для всех запросов к api/ ---------- */

/**
 * Отправляет запрос через Fetch API и возвращает разобранный JSON.
 * Ошибки сети, HTTP-коды 4xx/5xx и «битый» JSON превращаются в Error с понятным текстом.
 */
async function apiFetch(path, { method = 'GET', data = null, params = null, signal } = {}) {
  let url = `${BASE}/${path}`;
  if (params) url += `?${new URLSearchParams(params)}`;

  const options = { method, signal, headers: { Accept: 'application/json' }, credentials: 'same-origin' };
  if (data !== null) {
    options.headers['Content-Type'] = 'application/json';
    options.headers['X-CSRF-Token'] = CSRF_TOKEN;
    options.body = JSON.stringify(data);
  }

  let response;
  try {
    response = await fetch(url, options);
  } catch (error) {
    if (error.name === 'AbortError') throw error;
    throw new Error('Нет соединения с сервером. Проверьте интернет и попробуйте ещё раз.');
  }

  let json;
  try {
    json = await response.json();
  } catch {
    throw new Error(`Сервер вернул некорректный ответ (HTTP ${response.status})`);
  }

  if (!response.ok || json.status !== 'ok') {
    const error = new Error(json.message || `Ошибка сервера (HTTP ${response.status})`);
    error.status = response.status;
    error.details = json.errors || null;
    throw error;
  }
  return json;
}

/* ---------- Форматирование (как в includes/helpers.php) ---------- */
function formatPrice(value) {
  return Math.round(value).toLocaleString('ru-RU') + ' ₽';
}

function formatDate(isoDate) {
  if (!isoDate) return '—';
  const [year, month, day] = isoDate.slice(0, 10).split('-');
  return `${day}.${month}.${year}`;
}

function formatRating(rating) {
  return Number(rating).toFixed(1).replace('.', ',');
}

function pluralize(number, forms) {
  const n10 = number % 10;
  const n100 = number % 100;
  if (n10 === 1 && n100 !== 11) return forms[0];
  if (n10 >= 2 && n10 <= 4 && (n100 < 10 || n100 >= 20)) return forms[1];
  return forms[2];
}

function formatNights(nights) {
  return `${nights} ${pluralize(nights, ['ночь', 'ночи', 'ночей'])}`;
}

function addDays(isoDate, days) {
  const date = new Date(`${isoDate}T00:00:00`);
  date.setDate(date.getDate() + days);
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

// Защита от XSS при вставке данных с сервера в HTML
function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

/* ---------- Карточка тура (та же разметка, что в includes/tour_card.php) ---------- */
function createTourCard(tour) {
  const url = escapeHtml(tour.url);
  const favorite = IS_LOGGED_IN
    ? `<button type="button" class="fav-btn${tour.is_favorite ? ' fav-btn--active' : ''}" data-favorite="${tour.id}"
         aria-pressed="${tour.is_favorite}" aria-label="${tour.is_favorite ? 'Убрать из избранного' : 'В избранное'}">♥</button>`
    : '';
  return `
    <article class="tour-card">
      <a href="${url}" class="tour-card__image" tabindex="-1">
        <img src="${escapeHtml(tour.image)}" alt="${escapeHtml(tour.title)}" loading="lazy"
             onerror="this.onerror=null;this.src='${BASE}/images/placeholder.svg'">
        <span class="tour-card__badge">${escapeHtml(tour.type_name)}</span>
      </a>${favorite}
      <div class="tour-card__body">
        <p class="tour-card__location">${escapeHtml(tour.country)}, ${escapeHtml(tour.city)}</p>
        <h3 class="tour-card__title"><a href="${url}">${escapeHtml(tour.title)}</a></h3>
        <div class="tour-card__meta">
          <span class="stars" aria-label="${tour.stars} ${pluralize(tour.stars, ['звезда', 'звезды', 'звёзд'])}">${'★'.repeat(tour.stars)}</span>
          <span class="rating">${formatRating(tour.rating)}</span>
          <span class="reviews">${tour.reviews_count.toLocaleString('ru-RU')} ${pluralize(tour.reviews_count, ['отзыв', 'отзыва', 'отзывов'])}</span>
        </div>
        <p class="tour-card__info">${formatNights(tour.nights)} · ${escapeHtml(tour.meal)}</p>
        <div class="tour-card__footer">
          <p class="price"><small>от</small> ${formatPrice(tour.price)}<br><small>за человека</small></p>
          <a href="${url}" class="btn btn--primary btn--sm">Подробнее</a>
        </div>
      </div>
    </article>`;
}

/* ---------- Всплывающие уведомления (toast) ---------- */
function showToast(message, type = 'success') {
  let container = document.querySelector('.toasts');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toasts';
    container.setAttribute('role', 'status');
    container.setAttribute('aria-live', 'polite');
    document.body.appendChild(container);
  }
  const toast = document.createElement('div');
  toast.className = `toast toast--${type}`;
  toast.textContent = message;
  container.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('toast--hide');
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

/* ---------- Мобильное меню ---------- */
function initMobileMenu() {
  const burger = document.getElementById('burger');
  const nav = document.getElementById('nav');
  if (!burger || !nav) return;

  const setOpen = isOpen => {
    nav.classList.toggle('nav--open', isOpen);
    burger.classList.toggle('burger--open', isOpen);
    burger.setAttribute('aria-expanded', String(isOpen));
    burger.setAttribute('aria-label', isOpen ? 'Закрыть меню' : 'Открыть меню');
    document.body.classList.toggle('menu-open', isOpen);
  };

  burger.addEventListener('click', () => setOpen(!nav.classList.contains('nav--open')));
  nav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => setOpen(false)));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') setOpen(false);
  });
  window.addEventListener('resize', () => {
    if (window.innerWidth > 960) setOpen(false);
  });
}

/* ---------- Кнопка «Показать / Скрыть» для паролей ---------- */
function initPasswordToggles() {
  document.querySelectorAll('.password-toggle').forEach(button => {
    button.addEventListener('click', () => {
      const input = button.previousElementSibling;
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      button.textContent = isHidden ? 'Скрыть' : 'Показать';
      button.setAttribute('aria-label', isHidden ? 'Скрыть пароль' : 'Показать пароль');
    });
  });
}

/* ---------- Диалог подтверждения для опасных действий (удаление, отмена, сброс) ---------- */
function initConfirmForms() {
  document.addEventListener('submit', event => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !confirm(form.dataset.confirm)) {
      event.preventDefault();
    }
  });
}

/* ---------- Счётчики символов: <span data-counter-for="id поля"> ---------- */
function initCounters() {
  document.querySelectorAll('[data-counter-for]').forEach(counter => {
    const input = document.getElementById(counter.dataset.counterFor);
    if (!input) return;
    const max = Number(input.getAttribute('maxlength')) || Infinity;
    const update = () => {
      counter.textContent = input.value.length;
      counter.parentElement.classList.toggle('field__hint--warn', input.value.length > max * 0.9);
    };
    input.addEventListener('input', update);
    update();
  });
}

/* ---------- Предпросмотр фото перед загрузкой: <input type="file" data-preview="id"> ---------- */
function initPhotoPreviews() {
  document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
    const preview = document.getElementById(input.dataset.preview);
    const initial = preview.innerHTML;
    input.addEventListener('change', () => {
      clearError(input);
      preview.innerHTML = initial;
      if (!input.files[0] || !validatePhoto(input)) return;
      const reader = new FileReader();
      reader.onload = () => {
        const img = document.createElement('img');
        img.src = reader.result;
        img.alt = '';
        preview.replaceChildren(img);
      };
      reader.readAsDataURL(input.files[0]);
    });
  });
}

/* ---------- Выпадающие списки, которые сразу применяют фильтр ---------- */
function initAutosubmit() {
  document.querySelectorAll('[data-autosubmit]').forEach(select => {
    select.addEventListener('change', () => select.form.requestSubmit());
  });
}

/* ---------- Мгновенная фильтрация строк таблицы без перезагрузки ---------- */
function initLiveTableFilter() {
  document.querySelectorAll('[data-live-filter]').forEach(input => {
    const table = document.querySelector(input.dataset.liveFilter);
    if (!table) return;
    const rows = [...table.tBodies[0].rows].filter(row => !row.querySelector('.table-empty'));
    let emptyRow = null;

    input.addEventListener('input', () => {
      const query = input.value.trim().toLowerCase();
      let visible = 0;
      rows.forEach(row => {
        const match = row.textContent.toLowerCase().includes(query);
        row.hidden = !match;
        if (match) visible++;
      });
      if (visible === 0 && !emptyRow) {
        emptyRow = table.tBodies[0].insertRow();
        emptyRow.innerHTML = `<td colspan="${table.tHead.rows[0].cells.length}" class="table-empty">На этой странице совпадений нет — нажмите «Найти», чтобы искать по всей базе</td>`;
      } else if (visible > 0 && emptyRow) {
        emptyRow.remove();
        emptyRow = null;
      }
    });
  });
}

initMobileMenu();
initPasswordToggles();
initConfirmForms();
initCounters();
initPhotoPreviews();
initAutosubmit();
initLiveTableFilter();
