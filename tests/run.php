<?php
/**
 * Запуск автотестов в терминале:  php tests/run.php
 * Код выхода 0 — все тесты прошли, 1 — есть ошибки.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/test_cases.php';

$results = runAllTests();
$failed = 0;

foreach ($results as $result) {
    $mark = $result['passed'] ? "\033[32m✔ PASS\033[0m" : "\033[31m✘ FAIL\033[0m";
    printf("%s  #%02d [%s / %s] %s\n         → %s\n", $mark, $result['number'], $result['category'], $result['kind'], $result['name'], $result['details']);
    $failed += $result['passed'] ? 0 : 1;
}

$total = count($results);
printf("\nИтого: %d тестов, пройдено %d, ошибок %d\n", $total, $total - $failed, $failed);
exit($failed ? 1 : 0);
