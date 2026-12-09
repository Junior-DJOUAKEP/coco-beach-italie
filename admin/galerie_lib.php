<?php
/** Helpers partagés par l'admin galerie. */

function cib_rrmdir(string $dir): void {
    if (!is_dir($dir) || is_link($dir)) return;
    $items = scandir($dir);
    if ($items === false) return;
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path) && !is_link($path)) cib_rrmdir($path);
        else @unlink($path);
    }
    @rmdir($dir);
}

/** Dossier d'un acte, uniquement s'il est bien sous uploads/galerie. */
function cib_safe_acte_dir(string $galeriePath, string $slug): ?string {
    if (!preg_match('/^[a-zA-Z0-9_-]{1,80}$/', $slug)) return null;
    $base = realpath($galeriePath);
    if ($base === false || !is_dir($galeriePath . $slug)) return null;
    $real = realpath($galeriePath . $slug);
    if ($real === false) return null;
    $prefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (!str_starts_with($real, $prefix)) return null;
    return $real;
}

function cib_used_numeros(array $actes): array {
    $used = [];
    foreach ($actes as $slug => $acte) {
        if (preg_match('/^acte_(\d+)$/', (string)$slug, $m)) {
            $used[(int)$m[1]] = $acte['info']['titre'] ?? $slug;
        }
    }
    ksort($used);
    return $used;
}

function cib_next_numero(array $used): int {
    $n = 1;
    while (isset($used[$n])) $n++;
    return $n;
}
