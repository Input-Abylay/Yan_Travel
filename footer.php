<?php
/** Подвал сайта. Переменная страницы: $pageScripts = ['js/tours.js'] */
$pageScripts = $pageScripts ?? [];
?>
  <footer class="footer">
    <div class="container footer__inner">
      <div>
        <a href="<?= e(url('index.php')) ?>" class="logo">
          <img src="<?= e(url('images/logo.svg')) ?>" alt="" class="logo__icon" width="36" height="36">
          <span class="logo__text"><b>Яндекс</b> Путешествия</span>
        </a>
        <p class="footer__text">Туры по всему миру с перелётом, трансфером и проживанием. Бронируйте онлайн за пару минут.</p>
      </div>

      <nav aria-label="Информация о сервисе">
        <h2 class="footer__title">Компания</h2>
        <ul class="footer__links">
          <li><a href="<?= e(url('about.php')) ?>">О сервисе</a></li>
          <li><a href="<?= e(url('contacts.php')) ?>">Контакты</a></li>
          <li><a href="<?= e(url('about.php')) ?>#privacy">Конфиденциальность</a></li>
          <li><a href="<?= e(url('about.php')) ?>#terms">Условия использования</a></li>
        </ul>
      </nav>

      <nav aria-label="Типы отдыха">
        <h2 class="footer__title">Путешественникам</h2>
        <ul class="footer__links">
          <li><a href="<?= e(url('tours.php')) ?>">Все туры</a></li>
          <li><a href="<?= e(url('tours.php', ['type' => 'beach'])) ?>">Пляжный отдых</a></li>
          <li><a href="<?= e(url('tours.php', ['type' => 'excursion'])) ?>">Экскурсии</a></li>
          <li><a href="<?= e(url('tours.php', ['type' => 'mountain'])) ?>">Горы</a></li>
        </ul>
      </nav>

      <div>
        <h2 class="footer__title">Мы в соцсетях</h2>
        <ul class="footer__links">
          <li><a href="https://telegram.org" target="_blank" rel="noopener noreferrer">Telegram</a></li>
          <li><a href="https://vk.com" target="_blank" rel="noopener noreferrer">ВКонтакте</a></li>
          <li><a href="https://www.instagram.com" target="_blank" rel="noopener noreferrer">Instagram</a></li>
          <li><a href="https://www.facebook.com" target="_blank" rel="noopener noreferrer">Facebook</a></li>
        </ul>
      </div>
    </div>

    <div class="container footer__bottom">
      <p>© <?= date('Y') ?> Яндекс Путешествия · Учебный проект по веб-программированию</p>
      <p>Поддержка: <a href="tel:+78001002030">8 800 100-20-30</a></p>
    </div>
  </footer>

  <script src="<?= e(url('js/validation.js')) ?>"></script>
  <script src="<?= e(url('js/main.js')) ?>"></script>
  <?php foreach ($pageScripts as $script): ?>
    <script src="<?= e(url($script)) ?>"></script>
  <?php endforeach; ?>
</body>
</html>
