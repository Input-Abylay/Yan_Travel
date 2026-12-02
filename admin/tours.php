<?php
require __DIR__ . '/../includes/bootstrap.php';

requireAdmin();

/* ---------- Действия: удаление, скрытие/показ ---------- */
if (isPost()) {
    verifyCsrf();
    $tourId = intParam($_POST, 'tour_id');
    $tour = fetchOne('SELECT id, title, is_active FROM tours WHERE id = ?', [$tourId]);
    if (!$tour) {
        flash('Тур не найден — возможно, его уже удалили', 'error');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        deleteTour($tourId);
        flash("Тур «{$tour['title']}» удалён. Бронирования по нему остались в истории.");
    } elseif (($_POST['action'] ?? '') === 'toggle') {
        query('UPDATE tours SET is_active = 1 - is_active WHERE id = ?', [$tourId]);
        flash($tour['is_active'] ? "Тур «{$tour['title']}» скрыт из каталога" : "Тур «{$tour['title']}» снова в каталоге");
    }
    redirect('admin/tours.php', array_intersect_key($_GET, array_flip(['q', 'type', 'page'])));
}

/* ---------- Список с поиском, фильтром и пагинацией ---------- */
$q = strParam($_GET, 'q', 100);
$type = strParam($_GET, 'type', 20);
$page = intParam($_GET, 'page', 1);

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = "(ulower(t.title) LIKE :q OR ulower(c.name) LIKE :q OR ulower(t.city) LIKE :q)";
    $params[':q'] = '%' . mb_strtolower($q) . '%';
}
if ($type !== '') {
    $where[] = 'tt.code = :type';
    $params[':type'] = $type;
}
$whereSql = implode(' AND ', $where);

$total = (int) fetchValue("SELECT COUNT(*) FROM tours t JOIN countries c ON c.id = t.country_id JOIN tour_types tt ON tt.id = t.type_id WHERE $whereSql", $params);
$pages = max(1, (int) ceil($total / ADMIN_PER_PAGE));
$page = min(max(1, $page), $pages);

// LEFT JOIN с бронированиями: у каждого тура видно количество броней (даже если их 0)
$tours = fetchAll(
    "SELECT t.*, c.name AS country, tt.name AS type_name,
            COUNT(b.id) AS bookings_count,
            COALESCE(SUM(CASE WHEN b.status IN ('confirmed', 'completed') THEN b.total END), 0) AS revenue
     FROM tours t
     JOIN countries c   ON c.id = t.country_id
     JOIN tour_types tt ON tt.id = t.type_id
     LEFT JOIN bookings b ON b.tour_id = t.id
     WHERE $whereSql
     GROUP BY t.id
     ORDER BY t.id DESC
     LIMIT :limit OFFSET :offset",
    $params + [':limit' => ADMIN_PER_PAGE, ':offset' => ($page - 1) * ADMIN_PER_PAGE]
);

$pageTitle = 'Туры — Админ-панель';
$adminTab = 'tours';
$pageScripts = ['js/admin.js'];
require __DIR__ . '/../includes/admin_start.php';
?>
        <section class="admin__panel">
          <div class="admin__head">
            <h1 class="admin__title">Туры <span class="text-muted">(<?= $total ?>)</span></h1>
            <a href="<?= e(url('admin/tour_form.php')) ?>" class="btn btn--primary">+ Добавить тур</a>
          </div>

          <form class="toolbar toolbar--filters" method="get" role="search">
            <label for="tourSearch" class="visually-hidden">Поиск</label>
            <input type="search" class="input" id="tourSearch" name="q" value="<?= e($q) ?>" placeholder="Название, страна или город" data-live-filter="#toursTable">
            <label for="tourType" class="visually-hidden">Тип отдыха</label>
            <select class="input" id="tourType" name="type" data-autosubmit>
              <option value="">Все типы</option>
              <?php foreach (tourTypes() as $item): ?>
                <option value="<?= e($item['code']) ?>"<?= $type === $item['code'] ? ' selected' : '' ?>><?= e($item['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn--secondary">Найти</button>
          </form>

          <div class="table-wrap">
            <table class="table" id="toursTable">
              <thead>
                <tr>
                  <th scope="col">ID</th>
                  <th scope="col">Тур</th>
                  <th scope="col">Тип</th>
                  <th scope="col">Ночей</th>
                  <th scope="col">Цена / чел.</th>
                  <th scope="col">Рейтинг</th>
                  <th scope="col">Брони</th>
                  <th scope="col">Действия</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($tours as $tour): ?>
                  <tr<?= $tour['is_active'] ? '' : ' class="row--muted"' ?>>
                    <td><?= (int) $tour['id'] ?></td>
                    <td>
                      <div class="table__tour">
                        <img src="<?= e(asset($tour['image'])) ?>" alt="" <?= imageFallback() ?>>
                        <div>
                          <a href="<?= e(url('tour.php', ['id' => $tour['id']])) ?>"><?= e($tour['title']) ?></a>
                          <span class="table__sub"><?= e($tour['country']) ?>, <?= e($tour['city']) ?><?= $tour['is_active'] ? '' : ' · <b>скрыт</b>' ?></span>
                        </div>
                      </div>
                    </td>
                    <td><?= e($tour['type_name']) ?></td>
                    <td><?= (int) $tour['nights'] ?></td>
                    <td><?= formatPrice((int) $tour['price']) ?></td>
                    <td><span class="rating"><?= formatRating($tour['rating']) ?></span></td>
                    <td><?= (int) $tour['bookings_count'] ?><span class="table__sub"><?= formatPrice((int) $tour['revenue']) ?></span></td>
                    <td>
                      <div class="table__actions">
                        <a href="<?= e(url('admin/tour_form.php', ['id' => $tour['id']])) ?>" class="btn btn--secondary btn--sm">Изменить</a>
                        <form method="post">
                          <?= csrfField() ?>
                          <input type="hidden" name="tour_id" value="<?= (int) $tour['id'] ?>">
                          <input type="hidden" name="action" value="toggle">
                          <button type="submit" class="btn btn--outline btn--sm"><?= $tour['is_active'] ? 'Скрыть' : 'Показать' ?></button>
                        </form>
                        <form method="post" data-confirm="Удалить тур «<?= e($tour['title']) ?>»? Бронирования по нему останутся в истории.">
                          <?= csrfField() ?>
                          <input type="hidden" name="tour_id" value="<?= (int) $tour['id'] ?>">
                          <input type="hidden" name="action" value="delete">
                          <button type="submit" class="btn btn--danger btn--sm">Удалить</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$tours): ?>
                  <tr><td colspan="8" class="table-empty">Туры не найдены</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <?= renderPagination($page, $pages, array_filter(['q' => $q, 'type' => $type])) ?>
        </section>
<?php require __DIR__ . '/../includes/admin_end.php'; ?>
