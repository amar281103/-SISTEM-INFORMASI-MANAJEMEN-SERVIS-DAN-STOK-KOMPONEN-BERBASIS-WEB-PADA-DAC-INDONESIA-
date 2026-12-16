<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
header('Location: ' . appUrl(penggunaSaatIni() === null ? 'auth/login.php' : 'dashboard/index.php'));
exit;
