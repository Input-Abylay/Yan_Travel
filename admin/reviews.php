<?php
require __DIR__ . '/../includes/bootstrap.php';

requireAdmin();

if (isPost()) {
    verifyCsrf();
    $reviewId = intParam($_POST, 'review_id');
    if (deleteReview($reviewId)) {
        flash('Отзыв удалён, рейтинг тура пересчитан');
    } else {
        flash('Отзыв не найден — возможно, его уже удалили', 'error');
    }
    redirect('admin/reviews.php', array_intersect_key($_GET, array_flip(['rating', 'page'])));
}

$rating = intParam($_GET, 'rating');
$rating = $rating >= 1 && $rating <= 5 ? $rating : 0;
$page = intParam($_GET, 'page', 1);
$where = $rating ? 'WHERE r.rating = :rating' : '';
$params = $rating ? [':rating' => $rating] : [];

$total = (int) fetchValue("SELECT COUNT(*) FROM reviews r $where", $params);
$pages = max(1, (int) ceil($total / ADMIN_PER_PAGE));
$page = min(max(1, $page), $pages);

// JOIN трёх таблиц: отзыв + автор + тур
$reviews = fetchAll(
    "SELECT r.*, u.first_name, u.last_name, u.email, t.title AS tour_title
     FROM reviews r
     JOIN users u ON u.id = r.user_id
     JOIN tours t ON t.id = r.tour_id
     $where
     ORDER BY r.created_at DESC
     LIMIT :limit OFFSET :offset",
    $params + [':limit' => ADMIN_PER_PAGE, ':offset' => ($page - 1) * ADMIN_PER_PAGE]
);

// Распределение оценок: GROUP BY rating
$distribution = array_column(fetchAll('SELECT rating, COUNT(*) AS cnt FROM reviews GROUP BY rating'), 'cnt', 'rating');

$pageTitle = 'Отзывы — Админ-панель';
$adminTab = 'reviews';
$pageScripts = ['js/admin.js'];
require __DIR__ . '/../includes/admin_start.php';
?>
        <section class="admin__panel">
          <div class="admin__head">
            <h1 class="admin__title">Отзывы <span class="text-muted">(<?= $total ?>)</span></h1>
            <div class="toolbar">
              <a class="chip<?= $rating === 0 ? ' chip--active' : '' ?>" href="<?= e(url('admin/reviews.php')) ?>">Все</a>
              <?php for ($i = 5; $i >= 1; $i--): ?>
                <a class="chip<?= $rating === $i ? ' chip--active' : '' ?>" href="<?= e(url('admin/reviews.php', ['rating' => $i])) ?>"><?= $i ?>★ <span class="text-muted"><?= (int) ($distribution[$i] ?? 0) ?></span></a>
              <?php endfor; ?>
            </div>
          </div>

          <div class="table-wrap">
            <table class="table">
              <thead>
                <tr>
                  <th scope="col">Дата</th>
                  <th scope="col">Автор</th>
                  <th scope="col">Тур</th>
                  <th scope="col">Оценка</th>
                  <th scope="col">Отзыв</th>
                  <th scope="col"><span class="visually-hidden">Действие</span></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($reviews as $review): ?>
                  <tr>
                    <td><?= formatDate($review['created_at']) ?></td>
                    <td><?= e($review['first_name'] . ' ' . $review['last_name']) ?><span class="table__sub"><?= e($review['email']) ?></span></td>
                    <td><a href="<?= e(url('tour.php', ['id' => $review['tour_id']])) ?>#reviews"><?= e($review['tour_title']) ?></a></td>
                    <td><span class="stars"><?= str_repeat('★', (int) $review['rating']) ?></span></td>
                    <td><?= e($review['comment']) ?></td>
                    <td>
                      <form method="post" data-confirm="Удалить отзыв? Рейтинг тура будет пересчитан.">
                        <?= csrfField() ?>
                        <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                        <button type="submit" class="btn btn--danger btn--sm">Удалить</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$reviews): ?>
                  <tr><td colspan="6" class="table-empty">Отзывов нет</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <?= renderPagination($page, $pages, array_filter(['rating' => $rating])) ?>
        </section>
<?php require __DIR__ . '/../includes/admin_end.php'; ?>
