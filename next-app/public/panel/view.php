<?php
// Panelin görünüşü.
declare(strict_types=1);

function asset(string $name): string
{
    return h($name . '?v=' . filemtime(__DIR__ . "/$name"));
}

function show_head(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="az">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= h($title) ?> — Cleaning Express admin panel</title>
  <link rel="icon" href="/assets/images/logo_v3.png">
  <link rel="stylesheet" href="<?= asset('style.css') ?>">
</head>
<body>
    <?php
}

function show_notice(array $notice): void
{
    ?>
    <p id="notice" class="notice <?= $notice['error'] ? 'error' : '' ?>" role="status" <?= $notice['text'] === '' ? 'hidden' : '' ?>><?= h($notice['text']) ?></p>
    <?php
}

function show_login(array $notice): void
{
    show_head('Giriş');
    ?>
  <main class="login card">
    <img class="logo" src="/assets/images/logo_v3.png" alt="Cleaning Express Service">
    <h1>Admin panelə giriş</h1>
    <?php show_notice($notice) ?>
    <form method="post">
      <?= csrf_input('login') ?>
      <label>İstifadəçi adı <input name="username" required autocomplete="username" autocapitalize="none"></label>
      <label>Şifrə <input name="password" type="password" required autocomplete="current-password"></label>
      <button class="primary">Daxil ol</button>
    </form>
  </main>
</body>
</html>
    <?php
}

function show_panel(array $notice): void
{
    $content = content();
    $section = is_string($_GET['s'] ?? null) && isset(MENU[$_GET['s']]) ? $_GET['s'] : '';
    $edit = is_string($_GET['edit'] ?? null) && isset(LISTS[$section]) ? $_GET['edit'] : null;
    $title = $section === '' ? 'Saytı idarə et' : MENU[$section][1];
    show_head($title);
    ?>
  <header class="top">
    <a href="./"><strong>Cleaning Express</strong> <span>Admin panel</span></a>
    <nav>
      <a href="/?v=<?= time() ?>" target="_blank" rel="noopener">Sayta bax ↗</a>
      <form method="post"><?= csrf_input('logout') ?><button>Çıxış</button></form>
    </nav>
  </header>
  <div class="layout">
    <nav class="menu <?= $section === '' ? 'home' : '' ?>" aria-label="Bölmələr">
      <?php foreach (MENU as $id => [$icon, $name]): ?>
        <a href="./?s=<?= $id ?>" <?= $id === $section ? 'aria-current="page"' : '' ?>><span><?= $icon ?></span> <?= h($name) ?></a>
      <?php endforeach ?>
    </nav>
    <main class="page">
      <?php if ($section !== ''): ?>
        <a class="back" href="<?= $edit === null ? './' : "./?s=$section" ?>">‹ <?= $edit === null ? 'Bütün bölmələr' : h($title) ?></a>
      <?php endif ?>
      <?php
      if ($edit === null) {
          echo '<h1>' . h($title) . '</h1>';
          show_notice($notice);
      }
      if ($section === '') {
          echo '<p class="muted">Dəyişmək istədiyiniz bölməni seçin. Yadda saxladığınız hər şey dərhal saytda görünür.</p>';
      } elseif ($section === 'password') {
          show_password_form();
      } elseif ($edit !== null) {
          show_item_form($section, $edit, $content, $notice);
      } elseif (isset(LISTS[$section])) {
          show_list($section, $content[$section]);
      } else {
          show_form($section, $content);
      }
      ?>
    </main>
  </div>
  <script type="module" src="<?= asset('panel.js') ?>"></script>
</body>
</html>
    <?php
}

function show_list(string $list, array $items): void
{
    $schema = LISTS[$list];
    if ($list === 'blogs') {
        usort($items, fn(array $a, array $b): int => strcmp($b['date'], $a['date']));
    }
    ?>
    <div class="bar">
      <a class="button primary" href="./?s=<?= $list ?>&amp;edit=new">+ <?= h($schema['add']) ?></a>
      <?php if (isset($schema['note'])): ?><p class="muted"><?= h($schema['note']) ?></p><?php endif ?>
    </div>
    <?php if (!$items): ?><p class="card muted">Hələ heç nə yoxdur.</p><?php endif ?>
    <ul class="items">
      <?php foreach ($items as $i => $item): ?>
        <?php
        $id = $item[item_key($list)];
        $name = $item[$schema['title']];
        $hidden = !empty($item['hidden']);
        $image = $list === 'videos' && $item['youtube'] ? "https://img.youtube.com/vi/{$item['youtube']}/hqdefault.jpg" : ($item[$schema['image'] ?? ''] ?? '');
        ?>
        <li class="card <?= $hidden ? 'is-hidden' : '' ?>">
          <?php if ($image !== ''): ?>
            <img class="<?= $list ?>" src="<?= h($image) ?>" alt="" loading="lazy">
          <?php elseif (isset($item['icon'])): ?>
            <span class="icon"><?= h($item['icon']) ?></span>
          <?php endif ?>
          <div>
            <strong><?= h($name) ?></strong>
            <span><?= $hidden ? 'Saytda gizlidir' : h($item[$schema['sub']]) ?></span>
          </div>
          <form method="post">
            <?= csrf_input('change') ?>
            <input type="hidden" name="section" value="<?= $list ?>">
            <input type="hidden" name="id" value="<?= h($id) ?>">
            <a class="button" href="./?s=<?= $list ?>&amp;edit=<?= h($id) ?>">Dəyiş</a>
            <?php if ($schema['sortable']): ?>
              <button name="do" value="up" aria-label="Yuxarı: <?= h($name) ?>" <?= $i === 0 ? 'disabled' : '' ?>>▲</button>
              <button name="do" value="down" aria-label="Aşağı: <?= h($name) ?>" <?= $i === count($items) - 1 ? 'disabled' : '' ?>>▼</button>
            <?php endif ?>
            <button name="do" value="<?= $hidden ? 'show' : 'hide' ?>"><?= $hidden ? 'Göstər' : 'Gizlət' ?></button>
            <button class="danger" name="do" value="delete" data-confirm="“<?= h($name) ?>” silinsin? Bunu geri qaytarmaq olmur.">Sil</button>
          </form>
        </li>
      <?php endforeach ?>
    </ul>
    <?php
}

function show_item_form(string $list, string $id, array $content, array $notice): void
{
    $schema = LISTS[$list];
    $item = [];
    if ($id !== 'new') {
        $index = array_search($id, array_column($content[$list], item_key($list)), true);
        if ($index === false) {
            echo '<p class="notice error">Bu artıq silinib.</p>';
            return;
        }
        $item = $content[$list][$index];
        $item['body'] = $content['articles'][$id] ?? '';
        $item['points'] = implode("\n", $item['points'] ?? []);
    } elseif ($list === 'blogs') {
        $item['date'] = (new DateTime('now', new DateTimeZone('Asia/Baku')))->format('Y-m-d');
    }
    ?>
    <h1><?= h($id === 'new' ? $schema['add'] : $item[$schema['title']]) ?></h1>
    <?php if ($id !== 'new' && isset($schema['path']) && empty($item['hidden'])): ?>
      <a href="<?= h("{$schema['path']}$id/?v=" . time()) ?>" target="_blank" rel="noopener">Saytdakı səhifəsinə bax ↗</a>
    <?php endif ?>
    <?php show_notice($notice) ?>
    <form method="post" enctype="multipart/form-data" class="card fields" data-save>
      <?= csrf_input('item') ?>
      <input type="hidden" name="section" value="<?= $list ?>">
      <input type="hidden" name="id" value="<?= $id === 'new' ? '' : h($id) ?>">
      <?php foreach ($schema['fields'] as $name => $field) {
          $field[2]['required'] = !empty($field[2]['required']) && !($field[1] === 'image' && $id !== 'new');
          show_field("f[$name]", $name, $field, $item[$name] ?? $field[2]['default'] ?? '');
      } ?>
      <?php show_save() ?>
    </form>
    <?php
}

function show_form(string $section, array $content): void
{
    ?>
    <form method="post" enctype="multipart/form-data" class="groups" data-save>
      <?= csrf_input('form') ?>
      <input type="hidden" name="section" value="<?= $section ?>">
      <?php if ($section === 'prices'): ?>
        <p class="muted">Bütün qiymətlər manatla (₼) yazılır. Müştərinin hesabı “Ən az sifariş”dən az çıxsa, həmin məbləğ göstərilir.</p>
      <?php endif ?>
      <?php foreach (form_groups($section, $content) as $title => $fields): ?>
        <fieldset class="card fields <?= $section ?>">
          <legend><?= h((string) $title) ?></legend>
          <?php foreach ($fields as $path => $field) {
              show_field("f[$path]", str_replace('.', '-', $path), $field, content_node($content, $path));
          } ?>
        </fieldset>
      <?php endforeach ?>
      <?php show_save() ?>
    </form>
    <?php
}

function show_save(): void
{
    ?>
    <div class="save"><button class="primary">Yadda saxla</button></div>
    <?php
}

function show_field(string $name, string $id, array $field, $value): void
{
    [$label, $type, $options] = $field;
    if ($type === 'rows') {
        show_rows($name, $field, $value);
        return;
    }
    if ($type === 'image') {
        show_image($id, $field, (string) $value);
        return;
    }
    if ($type === 'html') {
        show_editor($name, $label, (string) $value);
        return;
    }
    $value = (string) $value;
    $attributes = 'name="' . h($name) . '"'
        . (!empty($options['required']) ? ' required' : '')
        . (isset($options['hint']) ? ' placeholder="' . h($options['hint']) . '"' : '');
    if ($type === 'whatsapp' && $value !== '') {
        $value = "+$value";
    } elseif ($type === 'youtube' && $value !== '') {
        $value = "https://www.youtube.com/watch?v=$value";
    } elseif ($type === 'number') {
        $value = str_replace('.', ',', $value);
    }
    echo '<label class="type-' . $type . '">' . h($label);
    if ($type === 'textarea' || $type === 'lines') {
        echo "<textarea $attributes rows=\"" . ($type === 'lines' ? 5 : 3) . '">' . h($value) . '</textarea>';
    } elseif ($type === 'select') {
        echo "<select $attributes>";
        foreach ($options['options'] as $key => $text) {
            echo '<option value="' . h($key) . '"' . ($key === $value ? ' selected' : '') . '>' . h($text) . '</option>';
        }
        echo '</select>';
    } else {
        $kind = $type === 'date' ? 'type="date"' : ($type === 'number' ? 'inputmode="decimal"' : ($type === 'hours' ? 'inputmode="numeric"' : ''));
        $input = "<input $kind $attributes value=\"" . h($value) . '">';
        echo $type === 'number' ? "<span class=\"money\">$input<b>₼</b></span>" : $input;
    }
    echo (isset($options['help']) ? '<small>' . h($options['help']) . '</small>' : '') . '</label>';
}

function show_rows(string $name, array $field, array $rows): void
{
    [$label, , $options] = $field;
    $show = function (string $key, array $row) use ($name, $options): void {
        echo '<li>';
        foreach ($options['fields'] as $column => $schema) {
            show_field("{$name}[$key][$column]", '', $schema, $row[$column] ?? $schema[2]['default'] ?? '');
        }
        echo '<div class="row-buttons"><button type="button" data-row="up" aria-label="Yuxarı">▲</button>'
            . '<button type="button" data-row="down" aria-label="Aşağı">▼</button>'
            . '<button type="button" data-row="remove" class="danger">Sil</button></div></li>';
    };
    ?>
    <div class="rows" data-rows>
      <b><?= h($label) ?></b>
      <ol><?php foreach ($rows as $i => $row) { $show("r$i", $row); } ?></ol>
      <template><?php $show('NEW', []) ?></template>
      <button type="button" data-row="add">+ <?= h($options['add']) ?></button>
    </div>
    <?php
}

function show_image(string $id, array $field, string $value): void
{
    [$label, , $options] = $field;
    $accept = 'image/jpeg,image/png,image/webp' . (!empty($options['pdf']) ? ',application/pdf' : '');
    ?>
    <div class="image">
      <b><?= h($label) ?></b>
      <label class="drop <?= !empty($options['pdf']) ? 'letter' : '' ?>">
        <img src="<?= h($value) ?>" alt="" <?= $value === '' ? 'hidden' : '' ?>>
        <span><?= $value === '' ? '📄 Fayl seçin' : 'Dəyişmək üçün basın' ?><small><?= empty($options['pdf']) ? 'JPG, PNG və ya WEBP' : 'JPG, PNG, WEBP və ya PDF' ?></small></span>
        <input type="file" accept="<?= $accept ?>" data-image="files[<?= h($id) ?>]" data-format="<?= $options['format'] ?>" data-side="<?= $options['side'] ?>" aria-label="<?= h($label) ?>">
      </label>
    </div>
    <?php
}

function show_editor(string $name, string $label, string $value): void
{
    ?>
    <div class="editor" data-editor>
      <b id="editor-label"><?= h($label) ?></b>
      <div class="tools">
        <button type="button" data-format="h2">Böyük başlıq</button>
        <button type="button" data-format="h3">Kiçik başlıq</button>
        <button type="button" data-format="p">Adi mətn</button>
        <button type="button" data-command="bold"><strong>Qalın</strong></button>
        <button type="button" data-command="insertUnorderedList">• Siyahı</button>
        <button type="button" data-command="insertOrderedList">1. Siyahı</button>
        <button type="button" data-command="createLink">Link</button>
      </div>
      <div class="text" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="editor-label"><?= $value === '' ? '<p><br></p>' : $value ?></div>
      <textarea name="<?= h($name) ?>" hidden><?= h($value) ?></textarea>
    </div>
    <?php
}

function show_password_form(): void
{
    ?>
    <form method="post" class="card fields narrow" data-save>
      <?= csrf_input('password') ?>
      <input type="hidden" name="section" value="password">
      <input type="hidden" name="username" value="<?= h(user()['username']) ?>" autocomplete="username">
      <label>Hazırkı şifrə <input name="current" type="password" required autocomplete="current-password"></label>
      <label>Yeni şifrə (ən azı <?= MIN_PASSWORD_LENGTH ?> simvol) <input name="new" type="password" required minlength="<?= MIN_PASSWORD_LENGTH ?>" autocomplete="new-password"></label>
      <label>Yeni şifrə təkrar <input name="repeat" type="password" required autocomplete="new-password"></label>
      <div class="save"><button class="primary">Şifrəni dəyiş</button></div>
    </form>
    <?php
}
