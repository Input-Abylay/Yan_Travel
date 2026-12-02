<?php
require __DIR__ . '/../includes/bootstrap.php';

$admin = requireAdmin();

/* ---------- Действия: смена роли и удаление ---------- */
if (isPost()) {
    verifyCsrf();
    $userId = intParam($_POST, 'user_id');
    $target = fetchOne('SELECT id, first_name, last_name, role, photo FROM users WHERE id = ?', [$userId]);
    $action = $_POST['action'] ?? '';

    if (!$target) {
        flash('Пользователь не найден', 'error');
    } elseif ((int) $target['id'] === (int) $admin['id']) {
        // Защита от случайной потери доступа: свою роль и свой аккаунт менять нельзя
        flash('Нельзя изменить или удалить собственный аккаунт администратора', 'error');
    } elseif ($action === 'role') {
        $newRole = $target['role'] === 'admin' ? 'user' : 'admin';
        query('UPDATE users SET role = ? WHERE id = ?', [$newRole, $userId]);
        flash("{$target['first_name']} {$target['last_name']}: роль изменена на «" . ($newRole === 'admin' ? 'Администратор' : 'Пользователь') . '»');
    } elseif ($action === 'delete') {
        query('DELETE FROM users WHERE id = ?', [$userId]); // брони, отзывы, избранное удаляются каскадно (ON DELETE CASCADE)
        deleteUpload($target['photo']);
        flash("Пользователь {$target['first_name']} {$target['last_name']} удалён вместе с бронированиями");
    }
    redirect('admin/users.php', array_intersect_key($_GET, array_flip(['q', 'role', 'page'])));
}

$q = strParam($_GET, 'q', 100);
$role = in_array($_GET['role'] ?? '', ['user', 'admin'], true) ? $_GET['role'] : '';
$page = intParam($_GET, 'page', 1);

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = "(ulower(u.first_name || ' ' || u.last_name) LIKE :q OR ulower(u.email) LIKE :q OR u.phone LIKE :q)";
    $params[':q'] = '%' . mb_strtolower($q) . '%';
}
if ($role !== '') {
    $where[] = 'u.role = :role';
    $params[':role'] = $role;
}
$whereSql = implode(' AND ', $where);
$total = (int) fetchValue("SELECT COUNT(*) FROM users u WHERE $whereSql", $params);
$pages = max(1, (int) ceil($total / ADMIN_PER_PAGE));
$page = min(max(1, $page), $pages);

// LEFT JOIN + GROUP BY: у каждого пользователя — количество броней, потраченная сумма и последняя бронь
$users = fetchAll(
    "SELECT u.*, COUNT(b.id) AS bookings_count,
            COALESCE(SUM(CASE WHEN b.status <> 'cancelled' THEN b.total END), 0) AS spent,
            MAX(b.created_at) AS last_booking
     FROM users u
     LEFT JOIN bookings b ON b.user_id = u.id
     WHERE $whereSql
     GROUP BY u.id
     ORDER BY u.created_at DESC
     LIMIT :limit OFFSET :offset",
    $params + [':limit' => ADMIN_PER_PAGE, ':offset' => ($page - 1) * ADMIN_PER_PAGE]
);

$pageTitle = 'Пользователи — Админ-панель';
$adminTab = 'users';
$pageScripts = ['js/admin.js'];
require __DIR__ . '/../includes/admin_start.php';
?>
        <section class="admin__panel">
          <div class="admin__head">
            <h1 class="admin__title">Пользователи <span class="text-muted">(<?= $total ?>)</span></h1>
          </div>

          <form class="toolbar toolbar--filters" method="get" role="search">
            <label for="userQ" class="visually-hidden">Поиск</label>
            <input type="search" class="input" id="userQ" name="q" value="<?= e($q) ?>" placeholder="Имя, email или телефон" data-live-filter="#usersTable">
            <label for="userRole" class="visually-hidden">Роль</label>
            <select class="input" id="userRole" name="role" data-autosubmit>
              <option value="">Все роли</option>
              <option value="user"<?= $role === 'user' ? ' selected' : '' ?>>Пользователи</option>
              <option value="admin"<?= $role === 'admin' ? ' selected' : '' ?>>Администраторы</option>
            </select>
            <button type="submit" class="btn btn--secondary">Найти</button>
          </form>

          <div class="table-wrap">
            <table class="table" id="usersTable">
              <thead>
                <tr>
                  <th scope="col">ID</th>
                  <th scope="col">Имя</th>
                  <th scope="col">Email</th>
                  <th scope="col">Телефон</th>
                  <th scope="col">Роль</th>
                  <th scope="col">Регистрация</th>
                  <th scope="col">Брони</th>
                  <th scope="col"><span class="visually-hidden">Действия</span></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($users as $u): $isSelf = (int) $u['id'] === (int) $admin['id']; ?>
                  <tr>
                    <td><?= (int) $u['id'] ?></td>
                    <td><div class="table__tour"><span class="avatar avatar--sm"><?= renderAvatar($u) ?></span><?= e($u['first_name'] . ' ' . $u['last_name']) ?></div></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= $u['phone'] ? e($u['phone']) : '—' ?></td>
                    <td><?= $u['role'] === 'admin' ? '<span class="badge badge--admin">Админ</span>' : '<span class="badge">Пользователь</span>' ?></td>
                    <td><?= formatDate($u['created_at']) ?></td>
                    <td><?= (int) $u['bookings_count'] ?><span class="table__sub"><?= formatPrice((int) $u['spent']) ?></span></td>
                    <td>
                      <?php if ($isSelf): ?>
                        <span class="text-muted">Это вы</span>
                      <?php else: ?>
                        <div class="table__actions">
                          <form method="post" data-confirm="Изменить роль пользователя <?= e($u['first_name'] . ' ' . $u['last_name']) ?>?">
                            <?= csrfField() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="action" value="role">
                            <button type="submit" class="btn btn--outline btn--sm"><?= $u['role'] === 'admin' ? 'Сделать пользователем' : 'Сделать админом' ?></button>
                          </form>
                          <form method="post" data-confirm="Удалить пользователя <?= e($u['first_name'] . ' ' . $u['last_name']) ?>? Его бронирования и отзывы тоже будут удалены.">
                            <?= csrfField() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn--danger btn--sm">Удалить</button>
                          </form>
                        </div>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$users): ?>
                  <tr><td colspan="8" class="table-empty">Пользователи не найдены</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <?= renderPagination($page, $pages, array_filter(['q' => $q, 'role' => $role])) ?>
        </section>
<?php require __DIR__ . '/../includes/admin_end.php'; ?>
