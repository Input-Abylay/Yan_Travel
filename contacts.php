<?php
require __DIR__ . '/includes/bootstrap.php';

const CONTACT_TOPICS = ['Вопрос по бронированию', 'Изменение или отмена тура', 'Оплата', 'Сотрудничество', 'Другое'];

$user = currentUser();
$errors = [];
$old = [
    'name'    => $user ? $user['first_name'] . ' ' . $user['last_name'] : '',
    'email'   => $user['email'] ?? '',
    'topic'   => '',
    'message' => '',
];

if (isPost()) {
    verifyCsrf();
    $old = [
        'name'    => strParam($_POST, 'name', 80),
        'email'   => strParam($_POST, 'email', 100),
        'topic'   => strParam($_POST, 'topic', 60),
        'message' => trim((string) ($_POST['message'] ?? '')),
    ];

    if ($error = validateName($old['name'], 'Ваше имя')) $errors['name'] = $error;
    if ($error = validateEmail($old['email'])) $errors['email'] = $error;
    if (!in_array($old['topic'], CONTACT_TOPICS, true)) $errors['topic'] = 'Выберите тему обращения';
    $length = mb_strlen($old['message']);
    if ($length === 0) $errors['message'] = 'Напишите сообщение';
    elseif ($length < 10) $errors['message'] = 'Сообщение слишком короткое — минимум 10 символов';
    elseif ($length > 1000) $errors['message'] = 'Сообщение не должно превышать 1000 символов';

    if (!$errors) {
        query('INSERT INTO messages (user_id, name, email, topic, message) VALUES (?, ?, ?, ?, ?)',
            [$user['id'] ?? null, $old['name'], $old['email'], $old['topic'], $old['message']]);
        flash('Спасибо! Сообщение отправлено, мы ответим в течение дня.');
        redirect('contacts.php');
    }
}

$fieldClass = fn(string $name): string => isset($errors[$name]) ? 'field field--error' : 'field';
$fieldError = fn(string $name): string => isset($errors[$name]) ? '<p class="field__error">' . e($errors[$name]) . '</p>' : '';

$pageTitle = 'Контакты — ' . APP_NAME;
$activeNav = 'contacts';
$pageScripts = ['js/contacts.js'];
require __DIR__ . '/includes/header.php';
?>
  <main id="main">
    <div class="container">
      <section class="page-head">
        <nav aria-label="Хлебные крошки">
          <ol class="breadcrumbs">
            <li><a href="<?= e(url('index.php')) ?>">Главная</a></li>
            <li aria-current="page">Контакты</li>
          </ol>
        </nav>
        <h1 class="page-title">Контакты</h1>
        <p class="page-subtitle">Мы на связи круглосуточно — выберите удобный способ</p>
      </section>

      <div class="contacts">
        <section aria-label="Способы связи">
          <ul class="contact-list">
            <li class="contact-item">
              <div class="contact-item__icon" aria-hidden="true">📞</div>
              <h2 class="contact-item__title">Телефон</h2>
              <a href="tel:+78001002030">8 800 100-20-30</a>
            </li>
            <li class="contact-item">
              <div class="contact-item__icon" aria-hidden="true">✉️</div>
              <h2 class="contact-item__title">Email</h2>
              <a href="mailto:support@travel.example">support@travel.example</a>
            </li>
            <li class="contact-item">
              <div class="contact-item__icon" aria-hidden="true">📍</div>
              <h2 class="contact-item__title">Офис</h2>
              <p>г. Алматы, ул. Путешественников, 7</p>
            </li>
            <li class="contact-item">
              <div class="contact-item__icon" aria-hidden="true">🕑</div>
              <h2 class="contact-item__title">Время работы</h2>
              <p>Круглосуточно, без выходных</p>
            </li>
          </ul>

          <div class="faq">
            <h2 class="faq__title">Частые вопросы</h2>
            <details>
              <summary>Как отменить бронирование?</summary>
              <p>Откройте личный кабинет, найдите бронирование в списке и нажмите «Отменить». Отмена доступна до даты вылета.</p>
            </details>
            <details>
              <summary>Когда подтвердят моё бронирование?</summary>
              <p>Менеджер проверяет наличие мест и подтверждает бронирование в течение 24 часов. Статус меняется в личном кабинете.</p>
            </details>
            <details>
              <summary>Сколько стоит тур для ребёнка?</summary>
              <p>Для детей до 12 лет действует скидка 50% от стоимости тура для взрослого.</p>
            </details>
            <details>
              <summary>Как оставить отзыв?</summary>
              <p>После завершения поездки в личном кабинете появится кнопка «Оставить отзыв» — оценка сразу учитывается в рейтинге тура.</p>
            </details>
          </div>
        </section>

        <section class="panel">
          <h2 class="panel__title">Напишите нам</h2>
          <form class="form" id="contactForm" method="post" novalidate>
            <?= csrfField() ?>
            <?php if ($errors): ?>
              <div class="form-alert form-alert--error" role="alert">Проверьте правильность заполнения отмеченных полей</div>
            <?php else: ?>
              <div class="form-alert" role="alert" hidden></div>
            <?php endif; ?>

            <div class="<?= $fieldClass('name') ?>">
              <label class="field__label" for="contactName">Ваше имя <span class="req">*</span></label>
              <input type="text" id="contactName" name="name" class="input" autocomplete="name" maxlength="80" required value="<?= e($old['name']) ?>">
              <?= $fieldError('name') ?>
            </div>
            <div class="<?= $fieldClass('email') ?>">
              <label class="field__label" for="contactEmail">Email <span class="req">*</span></label>
              <input type="email" id="contactEmail" name="email" class="input" placeholder="name@mail.ru" autocomplete="email" maxlength="100" required value="<?= e($old['email']) ?>">
              <?= $fieldError('email') ?>
            </div>
            <div class="<?= $fieldClass('topic') ?>">
              <label class="field__label" for="contactTopic">Тема <span class="req">*</span></label>
              <select id="contactTopic" name="topic" class="input" required>
                <option value="">Выберите тему</option>
                <?php foreach (CONTACT_TOPICS as $topic): ?>
                  <option<?= $old['topic'] === $topic ? ' selected' : '' ?>><?= e($topic) ?></option>
                <?php endforeach; ?>
              </select>
              <?= $fieldError('topic') ?>
            </div>
            <div class="<?= $fieldClass('message') ?>">
              <label class="field__label" for="contactMessage">Сообщение <span class="req">*</span></label>
              <textarea id="contactMessage" name="message" class="input" maxlength="1000" required placeholder="Опишите ваш вопрос"><?= e($old['message']) ?></textarea>
              <p class="field__hint"><span data-counter-for="contactMessage">0</span> / 1000 символов</p>
              <?= $fieldError('message') ?>
            </div>

            <button type="submit" class="btn btn--primary btn--lg btn--block">Отправить сообщение</button>
          </form>
        </section>
      </div>
    </div>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
