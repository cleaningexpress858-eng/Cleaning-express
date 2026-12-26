<?php
declare(strict_types=1);

const DATA_DIR = __DIR__ . '/data';
const UPLOAD_DIR = __DIR__ . '/uploads';
const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;
const MIN_PASSWORD_LENGTH = 10;
const MAX_LOGIN_FAILURES = 5;
const LOGIN_LOCK_SECONDS = 900;

// Məlumat faylları .php uzantılıdır və bu sətirlə başlayır: brauzerdə açılsa belə, məzmunu görünmür.
const GUARD = "<?php exit; ?>\n";

// Saytın öz fayllarında olan məktublar. Paneldən silinmir, yalnız gizlədilir.
const DEFAULT_LETTERS = [
    'accessbank' => ['AccessBank QSC', 'Emil İsmayılov', 'Departament Rəhbəri'],
    'azerfloat' => ['"AZERFLOAT" QSC', 'Həsənov Emil', 'Direktor'],
    'festlab' => ['FestLab MMC', 'Abdulla Nuriyev', 'Direktor'],
    'sb-development' => ['SB Development MMC', 'İlya Kapitulskiy', 'Baş direktor'],
    'vland-systems' => ['VLand Systems MMC', 'Fərhad Kərimov', 'Direktor'],
];

function decode_store(string $raw, array $default): array
{
    if ($raw === '') {
        return $default;
    }
    $data = json_decode(substr($raw, strlen(GUARD)), true);
    if (!is_array($data)) {
        throw new RuntimeException('Məlumat faylı zədələnib.');
    }
    return $data + $default;
}

function read_store(string $name, array $default): array
{
    $path = DATA_DIR . "/$name.php";
    if (!is_file($path)) {
        return $default;
    }
    $file = fopen($path, 'r');
    flock($file, LOCK_SH);
    $raw = (string) stream_get_contents($file);
    fclose($file);
    return decode_store($raw, $default);
}

// Faylı kilidləyib oxuyur, $change ilə dəyişir və geri yazır.
function update_store(string $name, array $default, callable $change): void
{
    $file = @fopen(DATA_DIR . "/$name.php", 'c+');
    if (!$file || !flock($file, LOCK_EX)) {
        throw new RuntimeException('panel/data qovluğuna yazmaq olmur. Hostinqdə icazələri yoxlayın.');
    }
    try {
        $data = $change(decode_store((string) stream_get_contents($file), $default));
        $raw = GUARD . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        rewind($file);
        if (fwrite($file, $raw) !== strlen($raw) || !ftruncate($file, strlen($raw))) {
            throw new RuntimeException('Məlumat yazılmadı. Hostinqdə boş yer olduğunu yoxlayın.');
        }
    } finally {
        fclose($file);
    }
}

function letters(): array
{
    return read_store('letters', ['letters' => [], 'hidden' => []]);
}

function update_letters(callable $change): void
{
    update_store('letters', ['letters' => [], 'hidden' => []], $change);
}
