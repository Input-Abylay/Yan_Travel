<?php
/** Страница ошибки. Переменные: $errorCode, $errorMessage (задаются в abort()) */
$titles = [
    400 => ['Некорректный запрос', '⚠️'],
    403 => ['Доступ запрещён', '🔒'],
    404 => ['Страница не найдена', '🧭'],
    500 => ['Что-то пошло не так', '🛠️'],
];
[$errorTitle, $errorIcon] = $titles[$errorCode] ?? $titles[500];
$errorMessage = $errorMessage ?: 'Проверьте адрес страницы или вернитесь на главную.';

$pageTitle = $errorTitle . ' — ' . APP_NAME;
$activeNav = '';
$pageScripts = [];

// Если ошибка случилась до подключения модулей (например, база недоступна) — шапку не строим
try {
    require APP_ROOT . '/includes/header.php';
    $layoutLoaded = true;
} catch (Throwable $headerError) {
    $layoutLoaded = false;
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>' . e($pageTitle) . '</title>'
        . '<link rel="stylesheet" href="' . e(url('css/style.css')) . '"></head><body>';
}
?>
  <main id="main">
    <div class="container">
      <section class="panel success error-page">
        <div class="empty-state__icon" aria-hidden="true"><?= $errorIcon ?></div>
        <p class="error-page__code">Ошибка <?= (int) $errorCode ?></p>
        <h1 class="empty-state__title"><?= e($errorTitle) ?></h1>
        <p class="text-muted"><?= e($errorMessage) ?></p>
        <div class="actions">
          <a href="<?= e(url('index.php')) ?>" class="btn btn--primary">На главную</a>
          <a href="<?= e(url('tours.php')) ?>" class="btn btn--secondary">Каталог туров</a>
        </div>
      </section>
    </div>
  </main>
<?php
if ($layoutLoaded) {
    require APP_ROOT . '/includes/footer.php';
} else {
    echo '</body></html>';
}
