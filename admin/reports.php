<?php
/**
 * SQL-отчёты: каждый нетривиальный запрос из includes/reports.php
 * выводится вместе с текстом SQL и результатом из базы.
 */
require __DIR__ . '/../includes/bootstrap.php';

requireAdmin();

// Человекочитаемые заголовки колонок
const COLUMN_LABELS = [
    'clients' => 'Клиенты', 'tours' => 'Туры', 'bookings' => 'Брони', 'pending' => 'Ожидают', 'revenue' => 'Выручка',
    'avg_check' => 'Средний чек', 'max_check' => 'Макс. чек', 'avg_review' => 'Ср. оценка', 'month' => 'Месяц',
    'cancelled' => 'Отменено', 'country' => 'Страна', 'travelers' => 'Туристы', 'type' => 'Тип отдыха',
    'avg_price' => 'Ср. цена', 'id' => 'ID', 'client' => 'Клиент', 'email' => 'Email', 'trips' => 'Поездки',
    'spent' => 'Потратил', 'last_trip' => 'Последний вылет', 'title' => 'Тур', 'price' => 'Цена', 'type_avg' => 'Средняя по типу',
    'registered' => 'Регистрация', 'days_since_registration' => 'Дней с регистрации', 'departure_date' => 'Вылет',
    'departure_time' => 'Время', 'tour_title' => 'Тур', 'status' => 'Статус', 'city' => 'Город вылета',
    'days_left' => 'Осталось дней', 'site_reviews' => 'Отзывы на сайте', 'avg_site_rating' => 'Оценка на сайте',
    'last_booking' => 'Последняя бронь', 'room' => 'Номер', 'avg_days_ahead' => 'Ср. дней до вылета',
    'min_days' => 'Мин.', 'max_days' => 'Макс.', 'avg_group' => 'Ср. группа', 'amount' => 'Сумма', 'percent' => '%',
];
const MONEY_COLUMNS = ['revenue', 'avg_check', 'max_check', 'avg_price', 'spent', 'price', 'type_avg', 'amount'];

function formatCell(string $column, mixed $value): string
{
    if ($value === null) return '—';
    if (in_array($column, MONEY_COLUMNS, true)) return formatPrice((float) $value);
    if ($column === 'status') return statusBadge((string) $value);
    if ($column === 'month') return e(monthLabel((string) $value));
    if (in_array($column, ['last_trip', 'registered', 'departure_date', 'last_booking'], true)) return formatDate((string) $value);
    return e($value);
}

$selected = strParam($_GET, 'report', 40);

$pageTitle = 'SQL-отчёты — Админ-панель';
$adminTab = 'reports';
$pageScripts = ['js/admin.js'];
require __DIR__ . '/../includes/admin_start.php';
?>
        <section class="admin__panel">
          <div class="admin__head">
            <div>
              <h1 class="admin__title">SQL-отчёты</h1>
              <p class="text-muted"><?= count(REPORTS) ?> нетривиальных запросов: JOIN, LEFT JOIN, подзапросы, агрегаты, GROUP BY / HAVING, даты.</p>
            </div>
          </div>

          <nav class="report-nav" aria-label="Список отчётов">
            <?php foreach (REPORTS as $key => $report): ?>
              <a class="chip" href="#report-<?= e($key) ?>"><?= e($report['title']) ?></a>
            <?php endforeach; ?>
          </nav>

          <?php $number = 0; foreach (REPORTS as $key => $report): $number++; $rows = runReport($key); ?>
            <article class="panel report" id="report-<?= e($key) ?>">
              <header class="report__head">
                <h2 class="panel__title"><?= $number ?>. <?= e($report['title']) ?></h2>
                <ul class="report__tags">
                  <?php foreach ($report['tags'] as $tag): ?><li class="badge"><?= e($tag) ?></li><?php endforeach; ?>
                </ul>
              </header>

              <details class="report__sql"<?= $selected === $key ? ' open' : '' ?>>
                <summary>Показать SQL</summary>
                <pre><code><?= e($report['sql']) ?></code></pre>
              </details>

              <div class="table-wrap">
                <table class="table table--compact">
                  <?php if ($rows): ?>
                    <thead>
                      <tr>
                        <?php foreach (array_keys($rows[0]) as $column): ?>
                          <th scope="col"><?= e(COLUMN_LABELS[$column] ?? $column) ?></th>
                        <?php endforeach; ?>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($rows as $row): ?>
                        <tr>
                          <?php foreach ($row as $column => $value): ?>
                            <td><?= formatCell($column, $value) ?></td>
                          <?php endforeach; ?>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  <?php else: ?>
                    <tbody><tr><td class="table-empty">Запрос выполнен, но строк нет</td></tr></tbody>
                  <?php endif; ?>
                </table>
              </div>
              <p class="report__count text-muted">Строк: <?= count($rows) ?></p>
            </article>
          <?php endforeach; ?>
        </section>
<?php require __DIR__ . '/../includes/admin_end.php'; ?>
