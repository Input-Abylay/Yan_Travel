<?php
/**
 * Автотесты в браузере. Выполняются на временной копии базы — реальные данные не меняются.
 * Тот же набор запускается в терминале: php tests/run.php
 */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../tests/test_cases.php';

requireAdmin();

$results = null;
if (isPost()) {
    verifyCsrf();
    $results = runAllTests();
}
$passed = $results ? count(array_filter($results, fn($r) => $r['passed'])) : 0;

$pageTitle = 'Тесты — Админ-панель';
$adminTab = 'tests';
require __DIR__ . '/../includes/admin_start.php';
?>
        <section class="admin__panel">
          <div class="admin__head">
            <div>
              <h1 class="admin__title">Автотесты</h1>
              <p class="text-muted"><?= count(testCases()) ?> тестов: валидные и невалидные данные, отсутствующие поля, граничные значения, права доступа, транзакции и ограничения БД.</p>
            </div>
            <form method="post">
              <?= csrfField() ?>
              <button type="submit" class="btn btn--primary">▶ Запустить тесты</button>
            </form>
          </div>

          <?php if ($results !== null): ?>
            <p class="form-alert form-alert--<?= $passed === count($results) ? 'success' : 'error' ?>" role="status">
              Пройдено <?= $passed ?> из <?= count($results) ?><?= $passed === count($results) ? ' — все тесты успешны' : '' ?>
            </p>
            <div class="table-wrap">
              <table class="table table--compact">
                <thead>
                  <tr>
                    <th scope="col">#</th>
                    <th scope="col">Результат</th>
                    <th scope="col">Раздел</th>
                    <th scope="col">Данные</th>
                    <th scope="col">Тест</th>
                    <th scope="col">Что получилось</th>
                    <th scope="col">мс</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($results as $result): ?>
                    <tr>
                      <td><?= (int) $result['number'] ?></td>
                      <td><?= $result['passed'] ? '<span class="badge badge--confirmed">PASS</span>' : '<span class="badge badge--cancelled">FAIL</span>' ?></td>
                      <td><?= e($result['category']) ?></td>
                      <td><?= e($result['kind']) ?></td>
                      <td><?= e($result['name']) ?></td>
                      <td class="text-muted"><?= e($result['details']) ?></td>
                      <td><?= e($result['ms']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="empty-state">
              <div class="empty-state__icon" aria-hidden="true">🧪</div>
              <h2 class="empty-state__title">Нажмите «Запустить тесты»</h2>
              <p class="text-muted">Ручные тест-кейсы (проверки через браузер) описаны в файле TESTING.md</p>
            </div>
          <?php endif; ?>
        </section>
<?php require __DIR__ . '/../includes/admin_end.php'; ?>
