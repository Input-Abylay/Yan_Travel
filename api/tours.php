<?php
/**
 * GET api/tours.php?q=&type=&country=&price=&stars=&sort=&page=
 * Поиск туров с фильтрами, сортировкой и пагинацией. Используется каталогом (js/tours.js).
 *
 * Ответ: { status: "ok", data: { items: [...], total, page, pages, per_page }, filters: {...} }
 */
require __DIR__ . '/_init.php';

allowMethods('GET');

$filters = normalizeTourFilters($_GET);
$page = intParam($_GET, 'page', 1);
$user = currentUser();

// Тестовый режим для демонстрации обработки ошибок на защите: ?simulate=error | slow
if (($_GET['simulate'] ?? '') === 'error') {
    jsonError('Тестовая ошибка сервера (simulate=error)', 500);
}
if (($_GET['simulate'] ?? '') === 'slow') {
    sleep(2);
}

$result = searchTours($filters, $page, CATALOG_PER_PAGE, $user ? (int) $user['id'] : null);
$result['items'] = array_map('tourToJson', $result['items']);

jsonResponse(['status' => 'ok', 'data' => $result, 'filters' => $filters]);
