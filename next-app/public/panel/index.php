<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/publish.php';
require __DIR__ . '/schema.php';
require __DIR__ . '/clean.php';
require __DIR__ . '/view.php';

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

session_name('ce_panel');
session_set_cookie_params([
    'path' => '/panel/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
]);
session_start();
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(32));

function field(string $name, int $max = 120): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function secret(string $name): string
{
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

function csrf_input(string $action): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'
        . '<input type="hidden" name="action" value="' . h($action) . '">';
}

function user(): array
{
    return read_store('user', ['username' => '', 'hash' => '', 'version' => 0]);
}

function login(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $now = time();
    $allowed = false;
    // Cəhd şifrə yoxlanmamışdan əvvəl sayılır ki, paralel sorğular limiti keçməsin.
    update_store('attempts', [], function (array $all) use ($ip, $now, &$allowed): array {
        $all = array_filter($all, fn($item) => $item['since'] > $now - LOGIN_LOCK_SECONDS);
        $item = $all[$ip] ?? ['count' => 0, 'since' => $now];
        $allowed = $item['count'] < MAX_LOGIN_FAILURES;
        if ($allowed) {
            $item['count']++;
        }
        $all[$ip] = $item;
        return $all;
    });
    if (!$allowed) {
        throw new RuntimeException('Çox sayda səhv cəhd oldu. 15 dəqiqə sonra yenidən yoxlayın.');
    }

    $user = user();
    $validPassword = password_verify(secret('password'), $user['hash']);
    if ($user['username'] === '' || !hash_equals($user['username'], field('username')) || !$validPassword) {
        throw new RuntimeException('İstifadəçi adı və ya şifrə yanlışdır.');
    }

    update_store('attempts', [], function (array $all) use ($ip): array {
        unset($all[$ip]);
        return $all;
    });
    session_regenerate_id(true);
    $_SESSION['version'] = $user['version'];
    return '';
}

// Məzmunu dəyişir, saxlayır və saytı yeniləyir.
function save_content(callable $change): void
{
    update_store('content', default_content(), $change);
    publish();
}

function section(array $allowed): string
{
    $section = field('section');
    if (!in_array($section, $allowed, true)) {
        throw new RuntimeException('Bölmə tapılmadı.');
    }
    return $section;
}

function item_key(string $list): string
{
    return isset(LISTS[$list]['path']) ? 'slug' : 'id';
}

function item_index(array $items, string $list, string $id): int
{
    $index = array_search($id, array_column($items, item_key($list)), true);
    if ($index === false) {
        throw new RuntimeException('Bu artıq silinib. Səhifəni yeniləyin.');
    }
    return $index;
}

// Məzmundakı sahəyə istinad: "texts.heroTitle", "services.ofis-temizliyi.prices.perSqm".
function &content_node(array &$content, string $path)
{
    $keys = explode('.', $path);
    if ($keys[0] === 'services') {
        $keys[1] = item_index($content['services'], 'services', $keys[1]);
    }
    $node = &$content;
    foreach ($keys as $key) {
        $node = &$node[$key];
    }
    return $node;
}

// Brauzer hər faylı (PDF də daxil) JPEG və ya PNG-yə çevirib göndərir, ona görə başqa format qəbul olunmur.
function save_upload(string $name, array $options): ?string
{
    $file = array_map(fn($part) => $part[$name] ?? null, $_FILES['files'] ?? []);
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Şəkil yüklənmədi. Faylı yenidən seçin.');
    }
    $info = @getimagesize($file['tmp_name']);
    $type = $options['format'] === 'png' ? IMAGETYPE_PNG : IMAGETYPE_JPEG;
    if ($file['size'] > MAX_UPLOAD_BYTES || !$info || $info[2] !== $type) {
        throw new RuntimeException('Fayl düzgün şəkil deyil. Başqa fayl seçin.');
    }
    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0755);
    }
    $upload = bin2hex(random_bytes(8)) . ($type === IMAGETYPE_PNG ? '.png' : '.jpg');
    if (!@move_uploaded_file($file['tmp_name'], UPLOAD_DIR . "/$upload")) {
        throw new RuntimeException('panel/uploads qovluğuna yazmaq olmur. Hostinqdə icazələri yoxlayın.');
    }
    chmod(UPLOAD_DIR . "/$upload", 0644);
    return "/panel/uploads/$upload";
}

// Artıq heç yerdə istifadə olunmayan yüklənmiş şəkilləri silir.
function remove_unused_uploads(): void
{
    $used = json_encode(content(), JSON_FLAGS);
    foreach (glob(UPLOAD_DIR . '/*.{jpg,png}', GLOB_BRACE) ?: [] as $path) {
        if (!str_contains($used, basename($path)) && filemtime($path) < time() - 60) {
            unlink($path);
        }
    }
}

function save_item(): string
{
    $list = section(array_keys(LISTS));
    $id = field('id');
    $key = item_key($list);
    $item = [];
    foreach (LISTS[$list]['fields'] as $name => $schema) {
        if ($schema[1] !== 'image') {
            $item[$name] = clean_field($schema, $_POST['f'][$name] ?? '');
        }
    }
    foreach (LISTS[$list]['fields'] as $name => [$label, $type, $options]) {
        if ($type === 'image') {
            $image = save_upload($name, $options) ?? ($id === '' ? $options['default'] ?? null : null);
            if ($image !== null) {
                $item[$name] = $image;
            } elseif ($id === '') {
                throw new RuntimeException("“{$label}” seçilməyib.");
            }
        }
    }
    $body = $item['body'] ?? null;
    unset($item['body']);

    save_content(function (array $content) use ($list, $key, $id, $item, $body): array {
        $items = &$content[$list];
        if ($id !== '') {
            $index = item_index($items, $list, $id);
            $items[$index] = $item + $items[$index];
        } else {
            $id = $key === 'id' ? bin2hex(random_bytes(6)) : slugify($item['title']);
            $taken = array_column($items, $key);
            for ($base = $id, $n = 2; in_array($id, $taken, true); $n++) {
                $id = "$base-$n";
            }
            $item = [$key => $id] + $item;
            if ($list === 'letters') {
                array_unshift($items, $item);
            } else {
                $items[] = $item;
            }
            $index = array_search($id, array_column($items, $key), true);
        }
        if ($list === 'services' && $item['calc'] === 'area' && empty($items[$index]['prices'])) {
            $items[$index]['prices'] = array_values(array_filter(array_column($items, 'prices')))[0]
                ?? default_content()['services'][0]['prices'];
        }
        if ($body !== null) {
            $content['articles'][$id] = $body;
        }
        return $content;
    });
    remove_unused_uploads();
    return $id === '' && $list === 'services'
        ? 'Xidmət əlavə edildi. İndi “Kalkulyator qiymətləri” bölməsində qiymətlərini yazın.'
        : 'Yadda saxlanıldı. Sayt yeniləndi.';
}

function change_item(): string
{
    $list = section(array_keys(LISTS));
    $id = field('id');
    $do = field('do');
    save_content(function (array $content) use ($list, $id, $do): array {
        $items = &$content[$list];
        $index = item_index($items, $list, $id);
        if ($do === 'hide') {
            $items[$index]['hidden'] = true;
        } elseif ($do === 'show') {
            unset($items[$index]['hidden']);
        } elseif ($do === 'delete') {
            array_splice($items, $index, 1);
            if ($list === 'blogs') {
                unset($content['articles'][$id]);
            }
        } elseif (LISTS[$list]['sortable'] && ($do === 'up' || $do === 'down')) {
            $other = $index + ($do === 'up' ? -1 : 1);
            if (isset($items[$other])) {
                [$items[$index], $items[$other]] = [$items[$other], $items[$index]];
            }
        }
        if ($list === 'services' && !array_filter($items, fn(array $item): bool => empty($item['hidden']))) {
            throw new RuntimeException('Saytda ən azı bir xidmət qalmalıdır.');
        }
        return $content;
    });
    remove_unused_uploads();
    return ['hide' => 'Saytda gizlədildi.', 'show' => 'Yenidən saytda görünür.', 'delete' => 'Silindi.'][$do] ?? 'Sıra dəyişdi.';
}

function save_form(): string
{
    $section = section(['contact', 'prices', 'texts', 'images', 'seo']);
    save_content(function (array $content) use ($section): array {
        foreach (form_groups($section, $content) as $fields) {
            foreach ($fields as $path => $schema) {
                $value = $schema[1] === 'image'
                    ? save_upload(str_replace('.', '-', $path), $schema[2])
                    : clean_field($schema, $_POST['f'][$path] ?? '');
                if ($value !== null) {
                    $node = &content_node($content, $path);
                    $node = $value;
                    unset($node);
                }
            }
        }
        return $content;
    });
    remove_unused_uploads();
    return 'Yadda saxlanıldı. Sayt yeniləndi.';
}

function change_password(): string
{
    $new = secret('new');
    if (!password_verify(secret('current'), user()['hash'])) {
        throw new RuntimeException('Hazırkı şifrə yanlışdır.');
    }
    if (mb_strlen($new) < MIN_PASSWORD_LENGTH || strlen($new) > 72) {
        throw new RuntimeException('Yeni şifrə ən azı ' . MIN_PASSWORD_LENGTH . ' simvol olmalıdır (çox uzun da olmasın).');
    }
    if ($new !== secret('repeat')) {
        throw new RuntimeException('Yeni şifrə iki dəfə eyni yazılmayıb.');
    }
    // Versiya artanda başqa cihazlardakı açıq girişlər bağlanır.
    update_store('user', [], function (array $user) use ($new): array {
        $user['hash'] = password_hash($new, PASSWORD_BCRYPT);
        $user['version']++;
        $_SESSION['version'] = $user['version'];
        return $user;
    });
    session_regenerate_id(true);
    return 'Şifrə dəyişdirildi.';
}

$loggedIn = isset($_SESSION['version']) && $_SESSION['version'] === user()['version'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $next = './';
    try {
        // Fayl hostinqin limitindən böyük olanda PHP bütün formanı boş göndərir.
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new RuntimeException('Fayllar çox böyükdür. Şəkilləri bir-bir yükləyin.');
        }
        if (!hash_equals($_SESSION['csrf'], field('csrf'))) {
            throw new RuntimeException('Giriş vaxtı bitib. Paneli yeni pəncərədə açıb daxil olun, sonra bu səhifəni yeniləyin.');
        }
        $action = field('action');
        $actions = $loggedIn
            ? ['item' => 'save_item', 'change' => 'change_item', 'form' => 'save_form', 'password' => 'change_password']
            : ['login' => 'login'];
        if (isset(MENU[field('section')])) {
            $next = './?s=' . field('section');
        }
        if ($loggedIn && $action === 'logout') {
            $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
            session_regenerate_id(true);
        } elseif (isset($actions[$action])) {
            $_SESSION['notice'] = ['text' => $actions[$action](), 'error' => false];
        } else {
            throw new RuntimeException('Giriş vaxtı bitib. Yenidən daxil olun.');
        }
    } catch (RuntimeException $error) {
        $_SESSION['notice'] = ['text' => $error->getMessage(), 'error' => true];
    }
    // panel.js cavabı JSON kimi oxuyur ki, səhv olanda yazılanlar formada qalsın.
    if (($_SERVER['HTTP_X_PANEL'] ?? '') === 'fetch') {
        $notice = $_SESSION['notice'];
        if ($notice['error']) {
            unset($_SESSION['notice']);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($notice + ['next' => $next], JSON_FLAGS);
        exit;
    }
    header("Location: $next", true, 303);
    exit;
}

$notice = $_SESSION['notice'] ?? ['text' => '', 'error' => false];
unset($_SESSION['notice']);
if ($loggedIn) {
    show_panel($notice);
} else {
    show_login($notice);
}
