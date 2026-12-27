<?php
declare(strict_types=1);

/**
 * Merender berkas partial dari app/partials/ dengan data terisolasi.
 */
function render_partial(string $name, array $data = []): void
{
    $cleanName = ltrim(str_replace('..', '', $name), '/');
    $path = dirname(__DIR__) . '/partials/' . $cleanName . '.php';
    if (!is_file($path)) {
        throw new RuntimeException('Partial tidak ditemukan: ' . $cleanName);
    }

    extract($data, EXTR_SKIP);
    require $path;
}
