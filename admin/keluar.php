<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('masuk.php');
}

if (!csrf_verify($_POST['_csrf'] ?? null)) {
    http_response_code(403);
    exit('Permintaan keluar tidak valid (token CSRF tidak sesuai).');
}

logout_user();
redirect_to('masuk.php');
