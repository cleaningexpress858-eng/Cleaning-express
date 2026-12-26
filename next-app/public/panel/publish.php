<?php
// Panelin məzmununu saytın səhifələrinə yazır. pages/ qovluğundakı şablonlar saytın qurulmuş səhifələridir.
declare(strict_types=1);

const SITE_ROOT = __DIR__ . '/..';
const SITE_URL = 'https://cleaningexpress.az';

function write_public(string $path, string $contents): void
{
    $target = SITE_ROOT . $path;
    if (is_file($target) && file_get_contents($target) === $contents) {
        return;
    }
    $temp = $target . '.' . bin2hex(random_bytes(4));
    if ((!is_dir(dirname($target)) && !@mkdir(dirname($target), 0755, true))
        || @file_put_contents($temp, $contents) !== strlen($contents)
        || !@rename($temp, $target)) {
        @unlink($temp);
        throw new RuntimeException("Dəyişiklik panelə yazıldı, amma sayt yenilənmədi: $path faylına yazmaq olmur. Hostinqdə icazələri və boş yeri yoxlayın.");
    }
    chmod($target, 0644);
}

// Ziyarətçinin görəcəyi məzmun: gizlədilənlər və panelə aid sahələr çıxarılır.
function public_content(array $content): array
{
    unset($content['articles']);
    foreach (['services', 'blogs', 'letters', 'videos'] as $list) {
        $visible = array_filter($content[$list], fn(array $item): bool => empty($item['hidden']));
        $content[$list] = array_values(array_map(fn(array $item): array => array_diff_key($item, ['hidden' => 1]), $visible));
    }
    usort($content['blogs'], fn(array $a, array $b): int => strcmp($b['date'], $a['date']));
    return $content;
}

function render_page(string $template, string $path, array $seo, string $script, array $replace = []): string
{
    $html = (string) file_get_contents(__DIR__ . "/pages/$template.html");
    $url = h(SITE_URL . $path);
    $title = h($seo['title']);
    $description = h($seo['description']);
    $image = SITE_URL . '/assets/images/og-banner.jpg';
    $head = <<<HTML
        <meta name="description" content="$description"/>
        <link rel="canonical" href="$url"/>
        <meta property="og:title" content="$title"/>
        <meta property="og:description" content="$description"/>
        <meta property="og:url" content="$url"/>
        <meta property="og:image" content="$image"/>
        <meta property="og:type" content="website"/>
        <meta name="twitter:card" content="summary_large_image"/>
        $script
        HTML;
    // strtr əvəz olunan mətni təkrar yoxlamır, ona görə məzmundakı oxşar sözlər toxunulmaz qalır.
    $start = strpos($html, '<title>');
    $end = strpos($html, '</title>') + strlen('</title>');
    return strtr(substr($html, 0, $start), $replace)
        . "<title>$title</title>"
        . strtr(substr($html, $end), $replace + ['</head>' => "$head</head>"]);
}

function publish(): void
{
    $lock = fopen(DATA_DIR . '/publish.lock', 'c');
    flock($lock, LOCK_EX);

    $content = content();
    $site = public_content($content);
    $default = public_content(default_content());
    $json = json_encode($site, JSON_FLAGS | JSON_HEX_TAG);
    $version = substr(sha1($json . json_encode($content['articles'])), 0, 12);

    // Brauzer köhnə səhifəni yaddaşdan açsa, versiya uyğun gəlmir və səhifə bir dəfə yenilənir.
    $script = "<script>window.SITE=$json;fetch('/panel/version.txt',{cache:'no-store'}).then(r=>r.ok?r.text():'').then(v=>{"
        . "if(v&&v!=='$version'&&sessionStorage.siteVersion!==v){sessionStorage.siteVersion=v;location.reload()}}).catch(()=>{});";
    $itemScript = "$script</script>";
    $script .= ($site === $default ? '' : "document.documentElement.classList.add('site-loading');") . '</script>';

    $pages = [
        '/' => render_page('home', '/', $site['seo']['home'], $script),
        '/haqqimizda/' => render_page('about', '/haqqimizda/', $site['seo']['about'], $script),
        '/xidmetler/' => render_page('services', '/xidmetler/', $site['seo']['services'], $script),
        '/bloq/' => render_page('blog', '/bloq/', $site['seo']['blog'], $script),
    ];
    foreach ($site['services'] as $service) {
        $path = "/xidmetler/{$service['slug']}/";
        $seo = ['title' => "{$service['title']} — qiyməti hesabla | Cleaning Express Service", 'description' => $service['description']];
        $pages[$path] = render_page('service', $path, $seo, $itemScript, [
            'sablon-slug' => $service['slug'],
            'SABLON_BASLIQ' => h($service['title']),
            'SABLON_IKON' => h($service['icon']),
            'SABLON_QISA' => h($service['tagline']),
            'SABLON_TESVIR' => h($service['description']),
            '<li>SABLON_BEND</li>' => implode('', array_map(fn(string $point): string => '<li>' . h($point) . '</li>', $service['points'])),
        ]);
    }
    foreach ($site['blogs'] as $blog) {
        $path = "/bloq/{$blog['slug']}/";
        $seo = ['title' => "{$blog['title']} — Cleaning Express Service", 'description' => $blog['description']];
        $pages[$path] = render_page('article', $path, $seo, $itemScript, [
            'sablon-slug' => $blog['slug'],
            'SABLON_BASLIQ' => h($blog['title']),
            'SABLON_TARIX' => h($blog['date']),
            'SABLON_MUELLIF' => h($blog['author']),
            '>SABLON_METN<' => '>' . $content['articles'][$blog['slug']] . '<',
        ]);
    }
    foreach ($pages as $path => $html) {
        write_public("{$path}index.html", $html);
    }

    // Silinən və ya gizlədilən xidmət və məqalələrin səhifələrini götürür.
    $old = [];
    update_store('pages', ['paths' => []], function (array $data) use ($pages, &$old): array {
        $old = array_diff($data['paths'], array_keys($pages));
        return ['paths' => array_keys($pages)];
    });
    foreach ($old as $path) {
        @unlink(SITE_ROOT . "{$path}index.html");
        @rmdir(SITE_ROOT . $path);
    }

    $urls = implode('', array_map(fn(string $path): string => '  <url><loc>' . h(SITE_URL . $path) . "</loc></url>\n", array_keys($pages)));
    write_public('/sitemap.xml', '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n$urls</urlset>\n");
    write_public('/panel/version.txt', $version);
    fclose($lock);
}
