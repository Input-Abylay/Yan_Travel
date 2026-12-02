<?php
require __DIR__ . '/../includes/bootstrap.php';

requireAdmin();

/* ---------- Удаление брони ---------- */
if (isPost()) {
    verifyCsrf();
    $bookingId = intParam($_POST, 'booking_id');
    if (($_POST['action'] ?? '') === 'delete' && query('DELETE FROM bookings WHERE id = ?', [$bookingId])->rowCount()) {
        flash("Бронирование #{$bookingId} удалено вместе с историей статусов");
    } else {
        flash('Бронирование не найдено', 'error');
    }
    redirect('admin/bookings.php', array_intersect_key($_GET, array_flip(['status', 'q', 'from', 'to', 'sort', 'page'])));
}

/* ---------- Фильтры: статус + текст + период вылета + сортировка ---------- */
$status = strParam($_GET, 'status', 20);
$status = isset(BOOKING_STATUSES[$status]) ? $status : '';
$q = strParam($_GET, 'q', 100);
$from = strParam($_GET, 'from', 10);
$to = strParam($_GET, 'to', 10);
$from = isValidDate($from) ? $from : '';
$to = isValidDate($to) ? $to : '';
$sorts = [
    'new'        => 'b.created_at DESC, b.id DESC',
    'departure'  => 'b.departure_date ASC, b.departure_time ASC',
    'total-desc' => 'b.total DESC',
];
$sort = strParam($_GET, 'sort', 20);
$sort = isset($sorts[$sort]) ? $sort : 'new';
$page = intParam($_GET, 'page', 1);

$where = ['1 = 1'];
$params = [];
if ($status !== '') {
    $where[] = 'b.status = :status';
    $params[':status'] = $status;
}
if ($q !== '') {
    $where[] = "(ulower(u.first_name || ' ' || u.last_name) LIKE :q OR ulower(u.email) LIKE :q OR ulower(b.tour_title) LIKE :q OR CAST(b.id AS TEXT) = :id)";
    $params[':q'] = '%' . mb_strtolower($q) . '%';
    $params[':id'] = ltrim($q, '#');
}
if ($from !== '') {
    $where[] = 'b.departure_date >= :from';
    $params[':from'] = $from;
}
if ($to !== '') {
    $where[] = 'b.departure_date <= :to';
    $params[':to'] = $to;
}
$whereSql = implode(' AND ', $where);

// Итоги по выбранным фильтрам: COUNT и SUM
$totals = fetchOne("SELECT COUNT(*) AS cnt, COALESCE(SUM(b.total), 0) AS amount FROM bookings b JOIN users u ON u.id = b.user_id WHERE $whereSql", $params);
$total = (int) $totals['cnt'];
$pages = max(1, (int) ceil($total / ADMIN_PER_PAGE));
$page = min(max(1, $page), $pages);

$bookings = fetchAll(
    BOOKING_SELECT . " WHERE $whereSql ORDER BY {$sorts[$sort]} LIMIT :limit OFFSET :offset",
    $params + [':limit' => ADMIN_PER_PAGE, ':offset' => ($page - 1) * ADMIN_PER_PAGE]
);
$filterParams = array_filter(['status' => $status, 'q' => $q, 'from' => $from, 'to' => $to, 'sort' => $sort === 'new' ? '' : $sort]);

$pageTitle = 'Бронирования — Админ-панель';
$adminTab = 'bookings';
$pageScripts = ['js/admin.js'];
require __DIR__ . '/../includes/admin_start.php';
?>
        <section class="admin__panel">
          <div class="admin__head">
            <h1 class="admin__title">Бронирования</h1>
            <p class="text-muted">Найдено: <b><?= $total ?></b> на сумму <b><?= formatPrice((int) $totals['amount']) ?></b></p>
          </div>

          <form class="toolbar toolbar--filters" method="get" role="search" aria-label="Фильтры бронирований">
            <label for="bookingQ" class="visually-hidden">Поиск</label>
            <input type="search" class="input" id="bookingQ" name="q" value="<?= e($q) ?>" placeholder="Клиент, email, тур или №">
            <label for="bookingStatus" class="visually-hidden">Статус</label>
            <select class="input" id="bookingStatus" name="status" data-autosubmit>
              <option value="">Все статусы</option>
              <?php foreach (BOOKING_STATUSES as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <label class="toolbar__label">Вылет с <input type="date" class="input" name="from" value="<?= e($from) ?>"></label>
            <label class="toolbar__label">по <input type="date" class="input" name="to" value="<?= e($to) ?>"></label>
            <label for="bookingSort" class="visually-hidden">Сортировка</label>
            <select class="input" id="bookingSort" name="sort" data-autosubmit>
              <option value="new"<?= $sort === 'new' ? ' selected' : '' ?>>Сначала новые</option>
              <option value="departure"<?= $sort === 'departure' ? ' selected' : '' ?>>По дате вылета</option>
              <option value="total-desc"<?= $sort === 'total-desc' ? ' selected' : '' ?>>По сумме</option>
            </select>
            <button type="submit" class="btn btn--secondary">Применить</button>
            <?php if ($filterParams): ?><a class="btn-link" href="<?= e(url('admin/bookings.php')) ?>">Сбросить</a><?php endif; ?>
          </form>

          <div class="table-wrap">
            <table class="table">
              <thead>
                <tr>
                  <th scope="col">№</th>
                  <th scope="col">Клиент</th>
                  <th scope="col">Тур</th>
                  <th scope="col">Дата вылета</th>
                  <th scope="col">Туристы</th>
                  <th scope="col">Сумма</th>
                  <th scope="col">Статус</th>
                  <th scope="col"><span class="visually-hidden">Действия</span></th>
                </tr>
              </thead>
              <tbody id="adminBookings">
                <?php foreach ($bookings as $b): $allowed = STATUS_TRANSITIONS[$b['status']]; ?>
                  <tr>
                    <td>#<?= (int) $b['id'] ?><span class="table__sub"><?= formatDate($b['created_at']) ?></span></td>
                    <td>
                      <?= e($b['first_name'] . ' ' . $b['last_name']) ?>
                      <span class="table__sub"><?= e($b['email']) ?></span>
                      <span class="table__sub"><?= e($b['phone']) ?></span>
                    </td>
                    <td>
                      <?= e($b['tour_title']) ?><span class="table__sub">из г. <?= e($b['departure_city']) ?> · <?= e($b['room_name']) ?></span>
                      <?php if ($b['comment']): ?><span class="table__sub table__comment">💬 <?= e($b['comment']) ?></span><?php endif; ?>
                    </td>
                    <td><?= formatDateTime($b['departure_date'], $b['departure_time']) ?></td>
                    <td><?= formatTravelers((int) $b['adults'], (int) $b['children']) ?></td>
                    <td><b><?= formatPrice((int) $b['total']) ?></b></td>
                    <td>
                      <!-- Смена статуса — AJAX-запрос к api/bookings.php, страница не перезагружается -->
                      <select class="input input--sm" data-status-select="<?= (int) $b['id'] ?>" data-current="<?= e($b['status']) ?>" aria-label="Статус бронирования #<?= (int) $b['id'] ?>"<?= $allowed ? '' : ' disabled' ?>>
                        <?php foreach (BOOKING_STATUSES as $value => $label): ?>
                          <option value="<?= e($value) ?>"<?= $value === $b['status'] ? ' selected' : '' ?><?= $value !== $b['status'] && !in_array($value, $allowed, true) ? ' disabled' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </td>
                    <td>
                      <div class="table__actions">
                        <button type="button" class="btn btn--secondary btn--sm" data-history="<?= (int) $b['id'] ?>">История</button>
                        <form method="post" data-confirm="Удалить бронирование #<?= (int) $b['id'] ?>? Это действие необратимо.">
                          <?= csrfField() ?>
                          <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                          <input type="hidden" name="action" value="delete">
                          <button type="submit" class="btn btn--danger btn--sm">Удалить</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$bookings): ?>
                  <tr><td colspan="8" class="table-empty">Бронирований не найдено</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <?= renderPagination($page, $pages, $filterParams) ?>
        </section>

        <!-- Модальное окно: история статусов (загружается через fetch) -->
        <div class="modal" id="historyModal" aria-hidden="true">
          <div class="modal__dialog" role="dialog" aria-modal="true" aria-labelledby="historyTitle">
            <div class="modal__head">
              <h2 class="modal__title" id="historyTitle">История бронирования</h2>
              <button type="button" class="modal__close" data-close-modal aria-label="Закрыть">×</button>
            </div>
            <div id="historyBody"></div>
          </div>
        </div>
<?php require __DIR__ . '/../includes/admin_end.php'; ?>
