<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';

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

function h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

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

function add_letter(): string
{
    $company = field('company');
    if ($company === '') {
        throw new RuntimeException('Şirkətin adını yazın.');
    }
    $file = $_FILES['image'] ?? null;
    if (!is_array($file) || !is_string($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Məktubun faylı yüklənmədi. Faylı yenidən seçin.');
    }
    // Brauzer hər faylı (PDF də daxil) JPEG-ə çevirib göndərir, ona görə yalnız JPEG qəbul olunur.
    $info = @getimagesize($file['tmp_name']);
    if ($file['size'] > MAX_UPLOAD_BYTES || !$info || $info[2] !== IMAGETYPE_JPEG) {
        throw new RuntimeException('Fayl düzgün şəkil deyil. Başqa fayl seçin.');
    }

    $id = bin2hex(random_bytes(8));
    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0755);
    }
    $path = UPLOAD_DIR . "/$id.jpg";
    if (!@move_uploaded_file($file['tmp_name'], $path)) {
        throw new RuntimeException('panel/uploads qovluğuna yazmaq olmur. Hostinqdə icazələri yoxlayın.');
    }
    chmod($path, 0644);
    $letter = [
        'id' => $id,
        'company' => $company,
        'person' => field('person'),
        'role' => field('role'),
        'image' => "/panel/uploads/$id.jpg",
    ];
    try {
        update_letters(function (array $data) use ($letter): array {
            array_unshift($data['letters'], $letter);
            return $data;
        });
    } catch (Throwable $error) {
        unlink($path);
        throw $error;
    }
    return 'Məktub əlavə edildi və saytda görünür.';
}

function delete_letter(): string
{
    $id = field('id');
    $found = false;
    update_letters(function (array $data) use ($id, &$found): array {
        $kept = array_filter($data['letters'], fn($letter) => $letter['id'] !== $id);
        $found = count($kept) < count($data['letters']);
        $data['letters'] = array_values($kept);
        return $data;
    });
    if (!$found) {
        throw new RuntimeException('Bu məktub artıq silinib.');
    }
    @unlink(UPLOAD_DIR . "/$id.jpg");
    return 'Məktub silindi.';
}

function toggle_letter(): string
{
    $id = field('id');
    if (!isset(DEFAULT_LETTERS[$id])) {
        throw new RuntimeException('Məktub tapılmadı.');
    }
    $hide = field('hide') === '1';
    update_letters(function (array $data) use ($id, $hide): array {
        $hidden = array_values(array_diff($data['hidden'], [$id]));
        $data['hidden'] = $hide ? array_merge($hidden, [$id]) : $hidden;
        return $data;
    });
    return $hide ? 'Məktub saytda gizlədildi.' : 'Məktub yenidən saytda görünür.';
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
    try {
        if (!hash_equals($_SESSION['csrf'], field('csrf'))) {
            throw new RuntimeException('Səhifənin vaxtı keçib. Yenidən cəhd edin.');
        }
        $action = field('action');
        $actions = $loggedIn
            ? ['add' => 'add_letter', 'delete' => 'delete_letter', 'toggle' => 'toggle_letter', 'password' => 'change_password']
            : ['login' => 'login'];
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
    header('Location: ./', true, 303);
    exit;
}

$notice = $_SESSION['notice'] ?? ['text' => '', 'error' => false];
unset($_SESSION['notice']);
$data = $loggedIn ? letters() : null;
$asset = fn(string $name): string => $name . '?v=' . filemtime(__DIR__ . "/$name");
?>
<!DOCTYPE html>
<html lang="az">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin panel — Cleaning Express</title>
  <link rel="icon" href="/assets/images/logo_v3.png">
  <link rel="stylesheet" href="<?= h($asset('style.css')) ?>">
</head>
<body>
<?php if (!$loggedIn): ?>
  <main class="login card">
    <img class="logo" src="/assets/images/logo_v3.png" alt="Cleaning Express Service">
    <h1>Admin panelə giriş</h1>
    <?php if ($notice['text'] !== ''): ?>
      <p class="notice <?= $notice['error'] ? 'error' : '' ?>" role="status"><?= h($notice['text']) ?></p>
    <?php endif ?>
    <form method="post">
      <?= csrf_input('login') ?>
      <label>İstifadəçi adı <input name="username" required autocomplete="username" autocapitalize="none"></label>
      <label>Şifrə <input name="password" type="password" required autocomplete="current-password"></label>
      <button class="primary">Daxil ol</button>
    </form>
  </main>
<?php else: ?>
  <header class="top">
    <strong>Cleaning Express — Admin panel</strong>
    <nav>
      <a href="/#tovsiye-mektublari" target="_blank" rel="noopener">Sayta bax ↗</a>
      <form method="post"><?= csrf_input('logout') ?><button>Çıxış</button></form>
    </nav>
  </header>
  <main class="page">
    <h1>Tövsiyə məktubları</h1>
    <p id="notice" class="notice <?= $notice['error'] ? 'error' : '' ?>" role="status" <?= $notice['text'] === '' ? 'hidden' : '' ?>><?= h($notice['text']) ?></p>

    <section class="card">
      <h2>Yeni məktub yüklə</h2>
      <form method="post" enctype="multipart/form-data" id="upload" class="upload">
        <?= csrf_input('add') ?>
        <label class="drop">
          <img id="preview" alt="Seçilmiş məktub" hidden>
          <span id="hint"><b>📄 Fayl seçin</b><small>JPG, PNG, WEBP və ya PDF</small></span>
          <input type="file" id="file" accept="image/jpeg,image/png,image/webp,application/pdf" aria-label="Məktubun faylı">
        </label>
        <div class="fields">
          <label>Şirkətin adı <input name="company" required maxlength="120" placeholder="Məs: AccessBank QSC"></label>
          <label>İmzalayan şəxs (istəyə bağlı) <input name="person" maxlength="120" placeholder="Ad Soyad"></label>
          <label>Vəzifəsi (istəyə bağlı) <input name="role" maxlength="120" placeholder="Məs: Direktor"></label>
          <button class="primary" id="submit" disabled>Məktubu yüklə</button>
        </div>
      </form>
    </section>

    <section class="card">
      <h2>Bütün məktublar</h2>
      <div class="letters">
        <?php foreach ($data['letters'] as $letter): ?>
          <article>
            <img src="<?= h($letter['image']) ?>" alt="" loading="lazy">
            <strong><?= h($letter['company']) ?></strong>
            <span><?= h(implode(' • ', array_filter([$letter['person'], $letter['role']]))) ?></span>
            <form method="post" data-confirm="“<?= h($letter['company']) ?>” məktubu silinsin?">
              <?= csrf_input('delete') ?>
              <input type="hidden" name="id" value="<?= h($letter['id']) ?>">
              <button class="danger">Sil</button>
            </form>
          </article>
        <?php endforeach ?>
        <?php foreach (DEFAULT_LETTERS as $id => [$company, $person, $role]): ?>
          <?php $hidden = in_array($id, $data['hidden'], true) ?>
          <article class="<?= $hidden ? 'hidden-letter' : '' ?>">
            <img src="/assets/images/recommendations/<?= h($id) ?>.jpg" alt="" loading="lazy">
            <strong><?= h($company) ?></strong>
            <span><?= h("$person • $role") ?></span>
            <form method="post">
              <?= csrf_input('toggle') ?>
              <input type="hidden" name="id" value="<?= h($id) ?>">
              <input type="hidden" name="hide" value="<?= $hidden ? '0' : '1' ?>">
              <button><?= $hidden ? 'Saytda göstər' : 'Saytda gizlət' ?></button>
            </form>
          </article>
        <?php endforeach ?>
      </div>
    </section>

    <details class="card">
      <summary>Şifrəni dəyiş</summary>
      <form method="post" class="password">
        <?= csrf_input('password') ?>
        <input type="hidden" name="username" value="<?= h(user()['username']) ?>" autocomplete="username">
        <label>Hazırkı şifrə <input name="current" type="password" required autocomplete="current-password"></label>
        <label>Yeni şifrə (ən azı <?= MIN_PASSWORD_LENGTH ?> simvol) <input name="new" type="password" required minlength="<?= MIN_PASSWORD_LENGTH ?>" autocomplete="new-password"></label>
        <label>Yeni şifrə təkrar <input name="repeat" type="password" required autocomplete="new-password"></label>
        <button class="primary">Şifrəni dəyiş</button>
      </form>
    </details>
  </main>
  <script type="module" src="<?= h($asset('panel.js')) ?>"></script>
<?php endif ?>
</body>
</html>
