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

const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

function h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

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
        $raw = GUARD . json_encode($data, JSON_FLAGS);
        rewind($file);
        if (fwrite($file, $raw) !== strlen($raw) || !ftruncate($file, strlen($raw))) {
            throw new RuntimeException('Məlumat yazılmadı. Hostinqdə boş yer olduğunu yoxlayın.');
        }
    } finally {
        fclose($file);
    }
}

// Paneldə hələ heç nə dəyişdirilməyibsə, saytın ilkin məzmunu.
function default_content(): array
{
    $read = fn(string $name): array => json_decode((string) file_get_contents(__DIR__ . "/$name.json"), true, 512, JSON_THROW_ON_ERROR);
    return $read('defaults') + ['articles' => $read('defaults-articles')];
}

function content(): array
{
    return read_store('content', default_content());
}
