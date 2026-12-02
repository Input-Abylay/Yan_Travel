<?php
require __DIR__ . '/../includes/bootstrap.php';

$admin = requireAdmin();
$summary = reportRow('summary');
$upcoming = runReport('upcoming_departures');
$recent = fetchAll(BOOKING_SELECT . ' ORDER BY b.created_at DESC, b.id DESC LIMIT 6');
$newUsersMonth = (int) fetchValue("SELECT COUNT(*) FROM users WHERE date(created_at) >= date(?, 'start of month')", [today()]);

$pageTitle = 'Дашборд — Админ-панель';
$adminTab = 'dashboard';
$pageScripts = ['js/admin-dashboard.js'];
require __DIR__ . '/../includes/admin_start.php';
?>
        <section class="admin__panel">
          <div class="admin__head">
            <div>
              <h1 class="admin__title">Дашборд</h1>
              <p class="text-muted">Здравствуйте, <?= e($admin['first_name']) ?>! Сегодня <?= formatDate(today()) ?></p>
            </div>
            <a href="<?= e(url('admin/bookings.php', ['status' => 'pending'])) ?>" class="btn btn--outline">Ожидают подтверждения →</a>
          </div>

          <!-- Агрегаты COUNT / SUM / AVG / MAX (отчёт «summary») -->
          <div class="stat-cards">
            <div class="stat-card">
              <p class="stat-card__label">Клиенты</p>
              <p class="stat-card__value"><?= (int) $summary['clients'] ?></p>
              <p class="stat-card__hint">новых в этом месяце: <?= $newUsersMonth ?></p>
            </div>
            <div class="stat-card">
              <p class="stat-card__label">Активные туры</p>
              <p class="stat-card__value"><?= (int) $summary['tours'] ?></p>
              <p class="stat-card__hint">средняя оценка отзывов: <?= $summary['avg_review'] ? formatRating($summary['avg_review']) : '—' ?></p>
            </div>
            <div class="stat-card">
              <p class="stat-card__label">Бронирования</p>
              <p class="stat-card__value"><?= (int) $summary['bookings'] ?></p>
              <p class="stat-card__hint">ожидают подтверждения: <?= (int) $summary['pending'] ?></p>
            </div>
            <div class="stat-card stat-card--accent">
              <p class="stat-card__label">Выручка</p>
              <p class="stat-card__value"><?= formatPrice((int) $summary['revenue']) ?></p>
              <p class="stat-card__hint">средний чек <?= formatPrice((int) $summary['avg_check']) ?> · макс. <?= formatPrice((int) $summary['max_check']) ?></p>
            </div>
          </div>

          <!-- График загружается асинхронно из api/stats.php (JSON) -->
          <section class="panel chart-panel" id="chartPanel" aria-labelledby="chartTitle">
            <div class="admin__head">
              <h2 class="panel__title" id="chartTitle">Выручка по месяцам</h2>
              <div class="toolbar">
                <div class="segmented" role="group" aria-label="Показатель графика">
                  <button type="button" class="segmented__btn segmented__btn--active" data-metric="revenue" aria-pressed="true">Выручка</button>
                  <button type="button" class="segmented__btn" data-metric="bookings" aria-pressed="false">Брони</button>
                </div>
                <button type="button" class="btn btn--secondary btn--sm" id="reloadStats">↻ Обновить</button>
              </div>
            </div>
            <div class="loader" id="chartLoader"><span class="spinner" aria-hidden="true"></span> Загружаем статистику…</div>
            <div class="chart" id="chart" role="img" aria-label="Столбчатая диаграмма по месяцам" hidden></div>
            <p class="form-alert form-alert--error" id="chartError" role="alert" hidden></p>
            <div class="status-bars" id="statusBars" aria-label="Распределение по статусам"></div>
          </section>

          <h2 class="panel__title">Ближайшие вылеты (30 дней)</h2>
          <div class="table-wrap">
            <table class="table">
              <thead>
                <tr>
                  <th scope="col">№</th>
                  <th scope="col">Вылет</th>
                  <th scope="col">Осталось</th>
                  <th scope="col">Клиент</th>
                  <th scope="col">Тур</th>
                  <th scope="col">Туристы</th>
                  <th scope="col">Статус</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($upcoming as $row): ?>
                  <tr>
                    <td>#<?= (int) $row['id'] ?></td>
                    <td><?= formatDateTime($row['departure_date'], $row['departure_time']) ?><span class="table__sub">из г. <?= e($row['city']) ?></span></td>
                    <td><?= (int) $row['days_left'] ?> <?= pluralize((int) $row['days_left'], ['день', 'дня', 'дней']) ?></td>
                    <td><?= e($row['client']) ?><span class="table__sub"><?= e($row['email']) ?></span></td>
                    <td><?= e($row['tour_title']) ?></td>
                    <td><?= (int) $row['travelers'] ?></td>
                    <td><?= statusBadge($row['status']) ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$upcoming): ?>
                  <tr><td colspan="7" class="table-empty">В ближайшие 30 дней вылетов нет</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <h2 class="panel__title">Последние бронирования</h2>
          <div class="table-wrap">
            <table class="table">
              <thead>
                <tr>
                  <th scope="col">№</th>
                  <th scope="col">Создано</th>
                  <th scope="col">Клиент</th>
                  <th scope="col">Тур</th>
                  <th scope="col">Дата вылета</th>
                  <th scope="col">Сумма</th>
                  <th scope="col">Статус</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recent as $booking): ?>
                  <tr>
                    <td>#<?= (int) $booking['id'] ?></td>
                    <td><?= formatDate($booking['created_at']) ?></td>
                    <td><?= e($booking['first_name'] . ' ' . $booking['last_name']) ?></td>
                    <td><?= e($booking['tour_title']) ?></td>
                    <td><?= formatDate($booking['departure_date']) ?></td>
                    <td><?= formatPrice((int) $booking['total']) ?></td>
                    <td><?= statusBadge($booking['status']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>
<?php require __DIR__ . '/../includes/admin_end.php'; ?>
