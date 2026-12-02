<?php
/**
 * Точка входа на Vercel (рантайм vercel-php).
 * Vercel направляет сюда все запросы (см. vercel.json), а рантайм запускает
 * встроенный сервер PHP с этим файлом в роли роутера — как `php -S ... router.php` локально.
 */
return require __DIR__ . '/../router.php';
