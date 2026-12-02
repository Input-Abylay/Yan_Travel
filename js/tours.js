/* =========================================================
   tours.js — каталог без перезагрузки страницы
   Фильтры → fetch('api/tours.php') → JSON → новые карточки и пагинация.
   Показываются: индикатор загрузки, пустой результат и ошибки.
   ========================================================= */

const catalogForm = document.getElementById('catalogForm');
const toursGrid = document.getElementById('toursGrid');
const resultsCount = document.getElementById('resultsCount');
const resultsBox = document.getElementById('results');
const loader = document.getElementById('catalogLoader');
const paginationBox = document.getElementById('pagination');
const FILTER_NAMES = ['q', 'type', 'country', 'price', 'stars', 'sort'];

let currentPage = Number(new URLSearchParams(location.search).get('page')) || 1;
let controller = null;   // для отмены предыдущего запроса, если пользователь быстро меняет фильтры
let searchTimer = null;

function readFilters() {
  const data = new FormData(catalogForm);
  const filters = {};
  FILTER_NAMES.forEach(name => {
    const value = String(data.get(name) ?? '').trim();
    if (value && !(name === 'sort' && value === 'popular')) filters[name] = value;
  });
  return filters;
}

// Фильтры сохраняются в адресе — ссылкой на результаты можно поделиться
function writeUrl(filters, page) {
  const params = new URLSearchParams(filters);
  if (page > 1) params.set('page', page);
  const query = params.toString();
  history.replaceState(null, '', query ? `?${query}` : location.pathname);
}

function setLoading(isLoading) {
  loader.hidden = !isLoading;
  resultsBox.setAttribute('aria-busy', String(isLoading));
  toursGrid.classList.toggle('is-loading', isLoading);
}

function renderEmpty() {
  resultsCount.textContent = 'Ничего не найдено';
  toursGrid.innerHTML = `
    <div class="empty-state">
      <div class="empty-state__icon" aria-hidden="true">🧭</div>
      <h2 class="empty-state__title">Туров не найдено</h2>
      <p class="text-muted">Попробуйте изменить запрос или сбросить фильтры</p>
      <button type="button" class="btn btn--primary" data-reset>Сбросить фильтры</button>
    </div>`;
  paginationBox.innerHTML = '';
}

function renderError(message) {
  resultsCount.textContent = 'Ошибка загрузки';
  toursGrid.innerHTML = `
    <div class="empty-state">
      <div class="empty-state__icon" aria-hidden="true">⚠️</div>
      <h2 class="empty-state__title">Не удалось загрузить туры</h2>
      <p class="text-muted">${escapeHtml(message)}</p>
      <button type="button" class="btn btn--primary" data-retry>Повторить</button>
    </div>`;
  paginationBox.innerHTML = '';
}

function renderPagination(page, pages) {
  if (pages <= 1) {
    paginationBox.innerHTML = '';
    return;
  }
  let html = '<nav class="pagination" aria-label="Страницы">';
  html += `<button type="button" class="pagination__link" data-page="${page - 1}" ${page === 1 ? 'disabled' : ''} aria-label="Предыдущая страница">←</button>`;
  for (let i = 1; i <= pages; i++) {
    html += i === page
      ? `<span class="pagination__link pagination__link--active" aria-current="page">${i}</span>`
      : `<button type="button" class="pagination__link" data-page="${i}">${i}</button>`;
  }
  html += `<button type="button" class="pagination__link" data-page="${page + 1}" ${page === pages ? 'disabled' : ''} aria-label="Следующая страница">→</button>`;
  paginationBox.innerHTML = html + '</nav>';
}

async function loadTours(page = 1) {
  const filters = readFilters();
  currentPage = page;
  writeUrl(filters, page);

  controller?.abort();
  controller = new AbortController();
  setLoading(true);

  try {
    const { data } = await apiFetch('api/tours.php', { params: { ...filters, page }, signal: controller.signal });
    if (data.total === 0) {
      renderEmpty();
    } else {
      resultsCount.textContent = `Найдено ${data.total} ${pluralize(data.total, ['тур', 'тура', 'туров'])}` +
        (data.pages > 1 ? ` · страница ${data.page} из ${data.pages}` : '');
      toursGrid.innerHTML = data.items.map(createTourCard).join('');
      renderPagination(data.page, data.pages);
    }
  } catch (error) {
    if (error.name === 'AbortError') return; // запрос устарел — пришёл новый
    renderError(error.message);
    showToast(error.message, 'error');
  } finally {
    setLoading(false);
  }
}

/* ---------- События ---------- */

// Выпадающие списки и звёзды — сразу; текстовый поиск — через 350 мс после последнего нажатия
catalogForm.addEventListener('change', event => {
  if (event.target.name !== 'q') loadTours(1);
});
catalogForm.elements.q.addEventListener('input', () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadTours(1), 350);
});
catalogForm.addEventListener('submit', event => {
  event.preventDefault();
  clearTimeout(searchTimer);
  loadTours(1);
});

function resetFilters() {
  catalogForm.reset();
  catalogForm.querySelectorAll('select').forEach(select => { select.selectedIndex = 0; });
  catalogForm.elements.q.value = '';
  catalogForm.querySelector('input[name="stars"][value=""]').checked = true;
  loadTours(1);
}

document.getElementById('resetFilters').addEventListener('click', event => {
  event.preventDefault();
  resetFilters();
});

// Кнопки внутри результатов (созданы динамически) — через делегирование событий
resultsBox.addEventListener('click', event => {
  if (event.target.closest('[data-reset]')) resetFilters();
  if (event.target.closest('[data-retry]')) loadTours(currentPage);
  const pageButton = event.target.closest('[data-page]');
  if (pageButton) {
    loadTours(Number(pageButton.dataset.page));
    catalogForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  // Ссылки серверной пагинации (первая загрузка) тоже перехватываем
  const pageLink = event.target.closest('a.pagination__link');
  if (pageLink) {
    event.preventDefault();
    loadTours(Number(new URL(pageLink.href).searchParams.get('page')) || 1);
  }
});
