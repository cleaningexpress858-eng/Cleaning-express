<?php
// "next build"-dən sonra out/ qovluğunu hostinqə hazır hala gətirir: npm run build
declare(strict_types=1);

$out = realpath(__DIR__ . '/../out') ?: exit("Əvvəlcə: npx next build\n");
require "$out/panel/lib.php";
require "$out/panel/publish.php";

// Qurulmuş səhifələr panelin şablonlarına çevrilir
$templates = [
    'home' => 'index.html', 'about' => 'haqqimizda/index.html', 'services' => 'xidmetler/index.html', 'blog' => 'bloq/index.html',
    'service' => 'xidmetler/sablon-slug/index.html', 'article' => 'bloq/sablon-slug/index.html',
];
mkdir("$out/panel/pages");
file_put_contents("$out/panel/pages/.htaccess", "Require all denied\n");
foreach ($templates as $name => $path) {
    rename("$out/$path", "$out/panel/pages/$name.html");
}
foreach (['xidmetler/sablon-slug', 'bloq/sablon-slug'] as $path) {
    exec('rm -r ' . escapeshellarg("$out/$path"));
}

// Köhnə saytın ünvanları yenilərinə yönləndirilir
$redirects = ['haqqimizda.html' => '/haqqimizda/', 'xidmetler.html' => '/xidmetler/', 'bloq.html' => '/bloq/', 'admin.html' => '/panel/', 'admin/index.html' => '/panel/'];
foreach (['login', 'services', 'blogs', 'seo', 'settings'] as $name) {
    $redirects["admin/$name.html"] = '/panel/';
}
$content = content();
foreach (['xidmetler' => $content['services'], 'bloq' => $content['blogs']] as $folder => $items) {
    foreach ($items as $item) {
        $redirects["$folder/{$item['slug']}.html"] = "/$folder/{$item['slug']}/";
    }
}
foreach ($redirects as $path => $target) {
    write_public("/$path", "<!DOCTYPE html>\n<meta charset=\"utf-8\">\n<title>Cleaning Express Service</title>\n<link rel=\"canonical\" href=\"" . SITE_URL . "$target\">\n<meta http-equiv=\"refresh\" content=\"0;url=$target\">\n<a href=\"$target\">Davam et</a>\n");
}

publish();
echo "Hazırdır: out/\n";
