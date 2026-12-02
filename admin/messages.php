<?php
require __DIR__ . '/../includes/bootstrap.php';

requireAdmin();

if (isPost()) {
    verifyCsrf();
    $messageId = intParam($_POST, 'message_id');
    $action = $_POST['action'] ?? '';
    if ($action === 'read') {
        query('UPDATE messages SET is_read = 1 - is_read WHERE id = ?', [$messageId]);
        flash('Статус сообщения изменён');
    } elseif ($action === 'delete' && query('DELETE FROM messages WHERE id = ?', [$messageId])->rowCount()) {
        flash('Сообщение удалено');
    }
    redirect('admin/messages.php', array_intersect_key($_GET, array_flip(['filter', 'page'])));
}

$filter = ($_GET['filter'] ?? '') === 'unread' ? 'unread' : '';
$page = intParam($_GET, 'page', 1);
$where = $filter === 'unread' ? 'WHERE m.is_read = 0' : '';
$total = (int) fetchValue("SELECT COUNT(*) FROM messages m $where");
$pages = max(1, (int) ceil($total / ADMIN_PER_PAGE));
$page = min(max(1, $page), $pages);

// LEFT JOIN: сообщение могло прийти от гостя (user_id = NULL)
$messages = fetchAll(
    "SELECT m.*, u.role AS author_role FROM messages m
     LEFT JOIN users u ON u.id = m.user_id
     $where ORDER BY m.is_read, m.created_at DESC LIMIT :limit OFFSET :offset",
    [':limit' => ADMIN_PER_PAGE, ':offset' => ($page - 1) * ADMIN_PER_PAGE]
);

$pageTitle = 'Сообщения — Админ-панель';
$adminTab = 'messages';
$pageScripts = ['js/admin.js'];
require __DIR__ . '/../includes/admin_start.php';
?>
        <section class="admin__panel">
          <div class="admin__head">
            <h1 class="admin__title">Сообщения <span class="text-muted">(<?= $total ?>)</span></h1>
            <div class="toolbar">
              <a class="chip<?= $filter === '' ? ' chip--active' : '' ?>" href="<?= e(url('admin/messages.php')) ?>">Все</a>
              <a class="chip<?= $filter === 'unread' ? ' chip--active' : '' ?>" href="<?= e(url('admin/messages.php', ['filter' => 'unread'])) ?>">Непрочитанные</a>
            </div>
          </div>
          <div class="table-wrap">
            <table class="table">
              <thead>
                <tr>
                  <th scope="col">Дата</th>
                  <th scope="col">Отправитель</th>
                  <th scope="col">Тема</th>
                  <th scope="col">Сообщение</th>
                  <th scope="col"><span class="visually-hidden">Действия</span></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($messages as $message): ?>
                  <tr<?= $message['is_read'] ? '' : ' class="row--unread"' ?>>
                    <td><?= formatDate($message['created_at']) ?></td>
                    <td>
                      <?= e($message['name']) ?><span class="table__sub"><?= e($message['email']) ?></span>
                      <span class="table__sub"><?= $message['user_id'] ? 'Пользователь сайта' : 'Гость' ?></span>
                    </td>
                    <td><?= e($message['topic']) ?></td>
                    <td><?= nl2br(e($message['message'])) ?></td>
                    <td>
                      <div class="table__actions">
                        <form method="post">
                          <?= csrfField() ?>
                          <input type="hidden" name="message_id" value="<?= (int) $message['id'] ?>">
                          <input type="hidden" name="action" value="read">
                          <button type="submit" class="btn btn--secondary btn--sm"><?= $message['is_read'] ? 'Непрочитано' : 'Прочитано' ?></button>
                        </form>
                        <form method="post" data-confirm="Удалить сообщение?">
                          <?= csrfField() ?>
                          <input type="hidden" name="message_id" value="<?= (int) $message['id'] ?>">
                          <input type="hidden" name="action" value="delete">
                          <button type="submit" class="btn btn--danger btn--sm">Удалить</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$messages): ?>
                  <tr><td colspan="5" class="table-empty">Сообщений нет. Они появятся после отправки формы на странице «Контакты».</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <?= renderPagination($page, $pages, array_filter(['filter' => $filter])) ?>
        </section>
<?php require __DIR__ . '/../includes/admin_end.php'; ?>
