<?php
/**
 * Каталог туров. Первая страница результатов рисуется на сервере (работает даже без JavaScript),
 * дальше js/tours.js получает результаты через AJAX из api/tours.php — без перезагрузки страницы.
 */
require __DIR__ . '/includes/bootstrap.php';

$filters = normalizeTourFilters($_GET);
$page = intParam($_GET, 'page', 1);
$user = currentUser();
$result = searchTours($filters, $page, CATALOG_PER_PAGE, $user ? (int) $user['id'] : null);
$types = tourTypes();
$countries = countriesWithTours();

$selected = fn(string $name, string|int $value): string => (string) $filters[$name] === (string) $value ? ' selected' : '';
$total = $result['total'];

$pageTitle = 'Поиск туров — ' . APP_NAME;
$pageDescription = 'Каталог туров с поиском, фильтрами, сортировкой и постраничной навигацией.';
$activeNav = 'tours';
$pageScripts = ['js/favorites.js', 'js/tours.js'];
require __DIR__ . '/includes/header.php';
?>
  <main id="main">
    <div class="container">
      <section class="page-head">
        <nav aria-label="Хлебные крошки">
          <ol class="breadcrumbs">
            <li><a href="<?= e(url('index.php')) ?>">Главная</a></li>
            <li aria-current="page">Туры</li>
          </ol>
        </nav>
        <h1 class="page-title">Поиск туров</h1>
        <p class="page-subtitle">Туры по всему миру — с перелётом, трансфером и проживанием</p>
      </section>

      <form id="catalogForm" action="<?= e(url('tours.php')) ?>" method="get" role="search" aria-label="Поиск и фильтры туров" novalidate>
        <div class="search-bar">
          <label for="searchQuery" class="visually-hidden">Поиск по турам</label>
          <input type="search" id="searchQuery" name="q" class="input" placeholder="🔍  Страна, город или отель" autocomplete="off" maxlength="100" value="<?= e($filters['q']) ?>">
          <button type="submit" class="btn btn--primary btn--lg">Найти</button>
        </div>

        <div class="catalog">
          <aside class="filters" aria-label="Фильтры">
            <h2 class="filters__title">Фильтры</h2>
            <div class="field">
              <label class="field__label" for="filterType">Тип отдыха</label>
              <select id="filterType" name="type" class="input">
                <option value="">Все типы</option>
                <?php foreach ($types as $type): ?>
                  <option value="<?= e($type['code']) ?>"<?= $selected('type', $type['code']) ?>><?= e($type['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label class="field__label" for="filterCountry">Страна</label>
              <select id="filterCountry" name="country" class="input">
                <option value="">Все страны</option>
                <?php foreach ($countries as $country): ?>
                  <option value="<?= e($country['name']) ?>"<?= $selected('country', $country['name']) ?>><?= e($country['name']) ?> (<?= (int) $country['tours_count'] ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label class="field__label" for="filterPrice">Цена за человека</label>
              <select id="filterPrice" name="price" class="input">
                <option value="">Любая</option>
                <option value="low"<?= $selected('price', 'low') ?>>до 80 000 ₽</option>
                <option value="mid"<?= $selected('price', 'mid') ?>>80 000 – 150 000 ₽</option>
                <option value="high"<?= $selected('price', 'high') ?>>от 150 000 ₽</option>
              </select>
            </div>
            <fieldset class="field filter-stars">
              <legend class="field__label">Звёздность отеля</legend>
              <label class="radio"><input type="radio" name="stars" value=""<?= $filters['stars'] === 0 ? ' checked' : '' ?>> Любая</label>
              <label class="radio"><input type="radio" name="stars" value="4"<?= $filters['stars'] === 4 ? ' checked' : '' ?>> 4★ и выше</label>
              <label class="radio"><input type="radio" name="stars" value="5"<?= $filters['stars'] === 5 ? ' checked' : '' ?>> Только 5★</label>
            </fieldset>
            <a href="<?= e(url('tours.php')) ?>" class="btn btn--secondary" id="resetFilters">Сбросить фильтры</a>
          </aside>

          <section aria-label="Результаты поиска">
            <div class="results-bar">
              <p class="results-count" id="resultsCount" aria-live="polite">
                <?= $total ? 'Найдено ' . $total . ' ' . pluralize($total, ['тур', 'тура', 'туров']) : 'Ничего не найдено' ?>
              </p>
              <label for="sortSelect" class="visually-hidden">Сортировка</label>
              <select id="sortSelect" name="sort" class="input">
                <option value="popular"<?= $selected('sort', 'popular') ?>>Сначала популярные</option>
                <option value="price-asc"<?= $selected('sort', 'price-asc') ?>>Сначала дешевле</option>
                <option value="price-desc"<?= $selected('sort', 'price-desc') ?>>Сначала дороже</option>
                <option value="rating"<?= $selected('sort', 'rating') ?>>По рейтингу</option>
                <option value="new"<?= $selected('sort', 'new') ?>>Сначала новые</option>
              </select>
            </div>

            <div class="results" id="results" aria-busy="false">
              <div class="loader" id="catalogLoader" hidden><span class="spinner" aria-hidden="true"></span> Загружаем туры…</div>
              <div class="tours-grid" id="toursGrid">
                <?php foreach ($result['items'] as $tour): ?>
                  <?= renderTourCard($tour) ?>
                <?php endforeach; ?>
                <?php if (!$result['items']): ?>
                  <div class="empty-state">
                    <div class="empty-state__icon" aria-hidden="true">🧭</div>
                    <h2 class="empty-state__title">Туров не найдено</h2>
                    <p class="text-muted">Попробуйте изменить запрос или сбросить фильтры</p>
                  </div>
                <?php endif; ?>
              </div>
              <div id="pagination">
                <?= renderPagination($result['page'], $result['pages'], array_filter($filters)) ?>
              </div>
            </div>
          </section>
        </div>
      </form>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
