<?php
// Сброс базы к демо-данным (только администратор, только POST с CSRF-токеном)
require __DIR__ . '/../includes/bootstrap.php';

requireAdmin();
if (!isPost()) {
    abort(400, 'Сброс выполняется только кнопкой в админ-панели.');
}
verifyCsrf();

resetDatabase();
// После сброса id администратора остаётся тем же (1), поэтому сессия сохраняется
flash('База данных сброшена к демо-данным');
redirect('admin/index.php');
