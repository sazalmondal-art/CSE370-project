<?php
declare(strict_types=1);

session_start([
  'cookie_httponly' => true,
  'cookie_samesite' => 'Lax',
]);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
