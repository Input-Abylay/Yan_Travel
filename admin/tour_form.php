<?php
require __DIR__ . '/../includes/bootstrap.php';

requireAdmin();

$id = intParam($_GET, 'id');
$tour = $id ? getTour($id, false) : null;
if ($id && !$tour) {
    abort(404, 'Тур для редактирования не найден.');
}

$errors = [];
$form = $tour
    ? ['title' => $tour['title'], 'country' => $tour['country'], 'city' => $tour['city'], 'type' => $tour['type'],
       'hotel' => $tour['hotel'], 'stars' => (string) $tour['stars'], 'meal' => $tour['meal'], 'nights' => (string) $tour['nights'],
       'price' => (string) $tour['price'], 'rating' => (string) $tour['rating'], 'image' => $tour['image'],
       'description' => $tour['description'], 'features' => implode("\n", $tour['features']), 'is_active' => (int) $tour['is_active']]
    : ['title' => '', 'country' => '', 'city' => '', 'type' => '', 'hotel' => '', 'stars' => '4', 'meal' => 'Завтрак',
       'nights' => '7', 'price' => '', 'rating' => '4.5', 'image' => '', 'description' => '', 'features' => '', 'is_active' => 1];

if (isPost()) {
    verifyCsrf();
    $upload = $_FILES['image_file'] ?? null;
    $hasUpload = $upload && $upload['error'] !== UPLOAD_ERR_NO_FILE;

    [$errors, $data] = validateTourData($_POST + ['_has_upload' => $hasUpload]);
    if ($error = validateUpload($upload)) {
        $errors['image'] = $error;
    }
    $form = array_merge($form, array_intersect_key($_POST, $form));
    $form['is_active'] = !empty($_POST['is_active']) ? 1 : 0;

    if (!$errors) {
        if ($hasUpload) {
            $data['image'] = saveUpload($upload, 'tours');
        }
        $savedId = saveTour($data, $tour ? (int) $tour['id'] : null);
        if ($tour && $hasUpload) {
            deleteUpload($tour['image']);
        }
        flash($tour ? "Тур «{$data['title']}» обновлён" : "Тур «{$data['title']}» добавлен");
        redirect('admin/tours.php');
    }
}

// Подсказки: страны и фото, которые уже есть
$countryHints = array_column(fetchAll('SELECT name FROM countries ORDER BY name'), 'name');
$imageHints = array_map(fn($file) => 'images/tours/' . basename($file), glob(APP_ROOT . '/images/tours/*.jpg') ?: []);

$fieldClass = fn(string $name): string => isset($errors[$name]) ? 'field field--error' : 'field';
$fieldError = fn(string $name): string => isset($errors[$name]) ? '<p class="field__error">' . e($errors[$name]) . '</p>' : '';

$pageTitle = ($tour ? 'Редактирование тура' : 'Новый тур') . ' — Админ-панель';
$adminTab = 'tours';
$pageScripts = ['js/admin.js'];
require __DIR__ . '/../includes/admin_start.php';
?>
        <section class="admin__panel">
          <div class="admin__head">
            <div>
              <nav aria-label="Хлебные крошки">
                <ol class="breadcrumbs">
                  <li><a href="<?= e(url('admin/tours.php')) ?>">Туры</a></li>
                  <li aria-current="page"><?= $tour ? 'Тур #' . (int) $tour['id'] : 'Новый тур' ?></li>
                </ol>
              </nav>
              <h1 class="admin__title"><?= $tour ? 'Редактирование: ' . e($tour['title']) : 'Новый тур' ?></h1>
            </div>
          </div>

          <form class="panel form" id="tourForm" method="post" enctype="multipart/form-data" novalidate>
            <?= csrfField() ?>
            <?php if ($errors): ?>
              <div class="form-alert form-alert--error" role="alert">Исправьте ошибки в отмеченных полях</div>
            <?php else: ?>
              <div class="form-alert" role="alert" hidden></div>
            <?php endif; ?>

            <div class="<?= $fieldClass('title') ?>">
              <label class="field__label" for="tourTitle">Название тура <span class="req">*</span></label>
              <input type="text" id="tourTitle" name="title" class="input" maxlength="120" required minlength="5" placeholder="Например: Отдых на Бали" value="<?= e($form['title']) ?>">
              <?= $fieldError('title') ?>
            </div>

            <div class="form-row">
              <div class="<?= $fieldClass('country') ?>">
                <label class="field__label" for="tourCountry">Страна <span class="req">*</span></label>
                <input type="text" id="tourCountry" name="country" class="input" list="countryHints" maxlength="60" required value="<?= e($form['country']) ?>">
                <datalist id="countryHints">
                  <?php foreach ($countryHints as $hint): ?><option value="<?= e($hint) ?>"><?php endforeach; ?>
                </datalist>
                <p class="field__hint">Новая страна добавится в справочник автоматически</p>
                <?= $fieldError('country') ?>
              </div>
              <div class="<?= $fieldClass('city') ?>">
                <label class="field__label" for="tourCity">Город <span class="req">*</span></label>
                <input type="text" id="tourCity" name="city" class="input" maxlength="60" required value="<?= e($form['city']) ?>">
                <?= $fieldError('city') ?>
              </div>
            </div>

            <div class="form-row">
              <div class="<?= $fieldClass('type') ?>">
                <label class="field__label" for="tourType">Тип отдыха <span class="req">*</span></label>
                <select id="tourType" name="type" class="input" required>
                  <option value="">Выберите тип</option>
                  <?php foreach (tourTypes() as $item): ?>
                    <option value="<?= e($item['code']) ?>"<?= $form['type'] === $item['code'] ? ' selected' : '' ?>><?= e($item['name']) ?></option>
                  <?php endforeach; ?>
                </select>
                <?= $fieldError('type') ?>
              </div>
              <div class="<?= $fieldClass('hotel') ?>">
                <label class="field__label" for="tourHotel">Отель <span class="req">*</span></label>
                <input type="text" id="tourHotel" name="hotel" class="input" maxlength="120" required value="<?= e($form['hotel']) ?>">
                <?= $fieldError('hotel') ?>
              </div>
            </div>

            <div class="form-row">
              <div class="<?= $fieldClass('stars') ?>">
                <label class="field__label" for="tourStars">Звёздность</label>
                <select id="tourStars" name="stars" class="input">
                  <?php foreach ([5, 4, 3, 2, 1] as $stars): ?>
                    <option value="<?= $stars ?>"<?= (string) $form['stars'] === (string) $stars ? ' selected' : '' ?>><?= $stars ?> <?= pluralize($stars, ['звезда', 'звезды', 'звёзд']) ?></option>
                  <?php endforeach; ?>
                </select>
                <?= $fieldError('stars') ?>
              </div>
              <div class="<?= $fieldClass('meal') ?>">
                <label class="field__label" for="tourMeal">Питание</label>
                <select id="tourMeal" name="meal" class="input">
                  <?php foreach (MEAL_TYPES as $meal): ?>
                    <option<?= $form['meal'] === $meal ? ' selected' : '' ?>><?= e($meal) ?></option>
                  <?php endforeach; ?>
                </select>
                <?= $fieldError('meal') ?>
              </div>
            </div>

            <div class="form-row">
              <div class="<?= $fieldClass('nights') ?>">
                <label class="field__label" for="tourNights">Ночей <span class="req">*</span></label>
                <input type="number" id="tourNights" name="nights" class="input" min="1" max="30" required value="<?= e($form['nights']) ?>">
                <?= $fieldError('nights') ?>
              </div>
              <div class="<?= $fieldClass('price') ?>">
                <label class="field__label" for="tourPrice">Цена за человека, ₽ <span class="req">*</span></label>
                <input type="number" id="tourPrice" name="price" class="input" min="1000" max="10000000" step="1000" required value="<?= e($form['price']) ?>">
                <?= $fieldError('price') ?>
              </div>
            </div>

            <div class="form-row">
              <div class="<?= $fieldClass('rating') ?>">
                <label class="field__label" for="tourRating">Рейтинг туроператора (1–5) <span class="req">*</span></label>
                <input type="number" id="tourRating" name="rating" class="input" min="1" max="5" step="0.1" required value="<?= e($form['rating']) ?>">
                <?php if ($tour): ?><p class="field__hint">Отзывы пользователей пересчитывают рейтинг автоматически</p><?php endif; ?>
                <?= $fieldError('rating') ?>
              </div>
              <div class="<?= $fieldClass('image') ?>">
                <label class="field__label" for="tourImage">Фото: путь или ссылка <span class="req">*</span></label>
                <input type="text" id="tourImage" name="image" class="input" list="imageHints" maxlength="300" placeholder="images/tours/… или https://…" value="<?= e($form['image']) ?>">
                <datalist id="imageHints">
                  <?php foreach ($imageHints as $hint): ?><option value="<?= e($hint) ?>"><?php endforeach; ?>
                </datalist>
                <label class="field__label field__label--sub" for="tourImageFile">…или загрузите файл (JPG, PNG, WEBP до 1 МБ)</label>
                <input type="file" id="tourImageFile" name="image_file" class="input" accept="image/jpeg,image/png,image/webp">
                <?= $fieldError('image') ?>
              </div>
            </div>

            <img src="<?= e(asset($form['image'] ?: null)) ?>" alt="Предпросмотр фото тура" class="image-preview" id="imagePreview" data-placeholder="<?= e(url('images/placeholder.svg')) ?>" data-base="<?= e(basePath()) ?>">

            <div class="<?= $fieldClass('description') ?>">
              <label class="field__label" for="tourDescription">Описание <span class="req">*</span></label>
              <textarea id="tourDescription" name="description" class="input" rows="5" maxlength="3000" required><?= e($form['description']) ?></textarea>
              <p class="field__hint"><span data-counter-for="tourDescription">0</span> / 3000 символов, минимум 20</p>
              <?= $fieldError('description') ?>
            </div>

            <div class="<?= $fieldClass('features') ?>">
              <label class="field__label" for="tourFeatures">Особенности <span class="req">*</span></label>
              <textarea id="tourFeatures" name="features" class="input" rows="6" required placeholder="Каждая особенность — с новой строки"><?= e($form['features']) ?></textarea>
              <?= $fieldError('features') ?>
            </div>

            <label class="checkbox">
              <input type="checkbox" name="is_active" value="1"<?= $form['is_active'] ? ' checked' : '' ?>>
              <span>Показывать тур в каталоге</span>
            </label>

            <div class="actions actions--end">
              <a href="<?= e(url('admin/tours.php')) ?>" class="btn btn--secondary">Отмена</a>
              <button type="submit" class="btn btn--primary">Сохранить тур</button>
            </div>
          </form>
        </section>
<?php require __DIR__ . '/../includes/admin_end.php'; ?>
