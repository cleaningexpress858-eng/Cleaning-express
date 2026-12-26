<?php
// Saytın oxuduğu açıq siyahı: yüklənmiş məktublar və gizlədilmiş standart məktubların id-ləri.
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');
echo json_encode(letters(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
