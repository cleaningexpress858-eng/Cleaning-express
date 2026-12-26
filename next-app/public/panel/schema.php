<?php
// Paneldəki bölmələr və onların sahələri.
declare(strict_types=1);

const SCENES = [
    'home' => 'Ev', 'renovation' => 'Təmir', 'furniture' => 'Yumşaq mebel',
    'object' => 'Obyekt', 'restaurant' => 'Restoran', 'office' => 'Ofis',
];

const MENU = [
    'services' => ['🧹', 'Xidmətlər'],
    'prices' => ['🧮', 'Kalkulyator qiymətləri'],
    'blogs' => ['📰', 'Bloqlar'],
    'letters' => ['📄', 'Tövsiyə məktubları'],
    'videos' => ['🎬', 'Videolar'],
    'contact' => ['📞', 'Əlaqə və sosial şəbəkələr'],
    'texts' => ['✏️', 'Saytın yazıları'],
    'images' => ['🖼️', 'Logo və arxa fonlar'],
    'seo' => ['🔎', 'Google-da görünüş'],
    'password' => ['🔑', 'Şifrəni dəyiş'],
];

const LETTER_FILE = ['format' => 'jpeg', 'side' => 1600, 'pdf' => true];
const PHOTO_FILE = ['format' => 'jpeg', 'side' => 1920];
const LOGO_FILE = ['format' => 'png', 'side' => 700];

// Bir-bir əlavə olunan məzmun. Sahə: ad => [yazı, növ, parametrlər].
const LISTS = [
    'services' => [
        'add' => 'Yeni xidmət', 'path' => '/xidmetler/', 'title' => 'title', 'sub' => 'tagline', 'sortable' => true,
        'fields' => [
            'title' => ['Xidmətin adı', 'text', ['required' => true, 'max' => 80, 'hint' => 'Məs: Xalça təmizliyi']],
            'icon' => ['İkon', 'icon', ['required' => true, 'default' => '✨']],
            'tagline' => ['Qısa yazı (kartda görünür)', 'text', ['required' => true, 'max' => 140]],
            'description' => ['Ətraflı təsvir', 'textarea', ['required' => true, 'max' => 1000]],
            'points' => ['Üstünlüklər (hər sətirdə biri)', 'lines', ['required' => true]],
            'calc' => ['Qiymət necə hesablansın?', 'select', ['options' => [
                'area' => 'Sahə, otaq, sanuzel və pəncərə sayına görə',
                'furniture' => 'Əşya sayına görə (divan, kreslo və s.)',
                'hourly' => 'Saat və xadimə sayına görə',
            ]]],
            'scene' => ['Arxa fon', 'select', ['options' => SCENES]],
        ],
    ],
    'blogs' => [
        'add' => 'Yeni bloq yazısı', 'path' => '/bloq/', 'title' => 'title', 'sub' => 'date', 'sortable' => false,
        'note' => 'Yazılar saytda tarixinə görə düzülür: ən yenisi birinci.',
        'fields' => [
            'title' => ['Başlıq', 'text', ['required' => true, 'max' => 160]],
            'description' => ['Qısa təsvir (bloq siyahısında və Google-da görünür)', 'textarea', ['required' => true, 'max' => 400]],
            'body' => ['Yazının mətni', 'html', ['required' => true]],
            'date' => ['Tarix', 'date', ['required' => true]],
            'author' => ['Müəllif', 'text', ['default' => 'Cleaning Express Komandası']],
        ],
    ],
    'letters' => [
        'add' => 'Yeni məktub', 'title' => 'company', 'sub' => 'person', 'image' => 'image', 'sortable' => true,
        'fields' => [
            'image' => ['Məktubun faylı', 'image', ['required' => true] + LETTER_FILE],
            'company' => ['Şirkətin adı', 'text', ['required' => true, 'hint' => 'Məs: AccessBank QSC']],
            'person' => ['İmzalayan şəxs (istəyə bağlı)', 'text', ['hint' => 'Ad Soyad']],
            'role' => ['Vəzifəsi (istəyə bağlı)', 'text', ['hint' => 'Məs: Direktor']],
        ],
    ],
    'videos' => [
        'add' => 'Yeni video', 'title' => 'title', 'sub' => 'subtitle', 'image' => 'image', 'sortable' => true,
        'fields' => [
            'title' => ['Videonun adı', 'text', ['required' => true]],
            'subtitle' => ['Qısa yazı', 'text', ['max' => 200]],
            'youtube' => ['YouTube linki', 'youtube', ['hint' => 'https://www.youtube.com/watch?v=...', 'help' => 'Boş qalsa, kartda “Tezliklə YouTube-da” yazılır.']],
            'image' => ['Şəkil (YouTube linki yoxdursa görünür)', 'image', ['default' => '/assets/scenes/home.jpg'] + PHOTO_FILE],
        ],
    ],
];

// Tək forma ilə dəyişən bölmələr: qrup başlığı => [məzmundakı yol => sahə].
function form_groups(string $section, array $content): array
{
    switch ($section) {
        case 'contact':
            return [
                'Əlaqə' => [
                    'settings.phone' => ['Telefon nömrəsi', 'phone', ['required' => true]],
                    'settings.whatsapp' => ['WhatsApp nömrəsi', 'whatsapp', ['required' => true, 'help' => 'Kalkulyatordan gələn sifarişlər də bu nömrəyə göndərilir.']],
                    'settings.address' => ['Ünvan', 'text', []],
                ],
                'Sosial şəbəkələr' => [
                    'settings.instagram' => ['Instagram linki', 'url', ['help' => 'Boş qoysanız, ikon saytda görünmür.']],
                    'settings.tiktok' => ['TikTok linki', 'url', []],
                    'settings.facebook' => ['Facebook linki', 'url', []],
                ],
                'WhatsApp düyməsi' => [
                    'texts.waBubble' => ['Düymənin yanında çıxan yazı', 'text', []],
                    'texts.waMessage' => ['Müştərinin göndərəcəyi hazır mesaj', 'textarea', ['required' => true]],
                ],
            ];

        case 'prices':
            $price = fn(string $label): array => [$label, 'number', ['required' => true]];
            $groups = [];
            foreach ($content['services'] as $service) {
                if ($service['calc'] === 'area') {
                    $base = "services.{$service['slug']}.prices";
                    $groups["{$service['icon']} {$service['title']}"] = [
                        "$base.perSqm" => $price('1 m² sahə'),
                        "$base.perRoom" => $price('1 otaq'),
                        "$base.perBathroom" => $price('1 sanuzel'),
                        "$base.perWindow" => $price('1 pəncərə'),
                        "$base.minimum" => $price('Ən az sifariş'),
                    ];
                }
            }
            $groups['🛋️ Mebel və əşyalar'] = [
                'furniture.items' => ['Əşyalar', 'rows', ['add' => 'Əşya əlavə et', 'unique' => 'name', 'fields' => [
                    'icon' => ['İkon', 'icon', ['required' => true, 'default' => '🛋️']],
                    'name' => ['Əşyanın adı', 'text', ['required' => true, 'max' => 60]],
                    'price' => ['1 ədəd', 'number', ['required' => true]],
                ]]],
                'furniture.minimum' => $price('Ən az sifariş (0 – məhdudiyyət yoxdur)'),
            ];
            $groups['⏱️ Saatlıq təmizlik'] = [
                'hourly.packages' => ['Paketlər', 'rows', ['add' => 'Paket əlavə et', 'unique' => 'hours', 'fields' => [
                    'hours' => ['Neçə saat', 'hours', ['required' => true]],
                    'price' => ['1 xadimə', 'number', ['required' => true]],
                ]]],
                'hourly.otherHour' => $price('Paketdə olmayan saat sayı seçilsə, 1 saat'),
                'hourly.supplies' => $price('Vasitələr şirkətdən olsa, 1 xadimə üçün əlavə'),
            ];
            return $groups;

        case 'texts':
            $line = fn(string $label, array $options = []): array => [$label, 'text', $options + ['required' => true, 'max' => 200]];
            $area = fn(string $label, array $options = []): array => [$label, 'textarea', $options + ['required' => true, 'max' => 1500]];
            return [
                'Ana səhifə: yuxarı hissə' => [
                    'texts.heroTitle' => $line('Böyük başlıq', ['help' => '*Ulduz* arasındakı sözlər rəngli görünür.']),
                    'texts.heroText' => $area('Başlığın altındakı yazı'),
                    'texts.heroButton' => $line('Düymənin yazısı'),
                    'texts.statServices' => $line('Xidmət sayının yazısı'),
                    'texts.stat2Value' => $line('2-ci göstərici'),
                    'texts.stat2Text' => $line('2-ci göstəricinin yazısı'),
                    'texts.stat3Value' => $line('3-cü göstərici'),
                    'texts.stat3Text' => $line('3-cü göstəricinin yazısı'),
                ],
                'Ana səhifə: bölmələr' => [
                    'texts.servicesTitle' => $line('Xidmətlər başlığı'),
                    'texts.calcTitle' => $line('Kalkulyator başlığı'),
                    'texts.calcText' => $line('Kalkulyatorun altındakı yazı'),
                    'texts.videosTitle' => $line('Videolar başlığı'),
                    'texts.videosText' => $line('Videoların altındakı yazı'),
                    'texts.lettersTitle' => $line('Tövsiyə məktubları başlığı'),
                    'texts.lettersText' => $line('Məktubların altındakı yazı'),
                    'texts.stepsTitle' => $line('“Necə işləyir?” başlığı'),
                    'steps' => ['“Necə işləyir?” addımları', 'rows', ['add' => 'Addım əlavə et', 'fields' => [
                        'title' => $line('Addımın adı'),
                        'text' => $line('Yazısı', ['max' => 300]),
                    ]]],
                ],
                'Haqqımızda səhifəsi' => [
                    'texts.aboutChip' => $line('Kiçik yazı'),
                    'texts.aboutTitle' => $line('Başlıq'),
                    'texts.aboutText' => $area('Başlığın altındakı yazı'),
                    'texts.missionTitle' => $line('Missiya başlığı'),
                    'texts.missionText' => $area('Missiya yazısı', ['max' => 3000]),
                    'texts.whyTitle' => $line('Üstünlüklər başlığı'),
                    'reasons' => ['Üstünlüklər', 'rows', ['add' => 'Üstünlük əlavə et', 'fields' => [
                        'icon' => ['İkon', 'icon', ['required' => true, 'default' => '✨']],
                        'title' => $line('Adı'),
                        'text' => $line('Yazısı', ['max' => 300]),
                    ]]],
                    'texts.aboutCtaTitle' => $line('Aşağıdakı çağırış başlığı'),
                    'texts.aboutCtaText' => $area('Aşağıdakı çağırış yazısı'),
                ],
                'Xidmətlər səhifəsi' => [
                    'texts.servicesChip' => $line('Kiçik yazı'),
                    'texts.servicesPageTitle' => $line('Başlıq'),
                    'texts.servicesPageText' => $area('Başlığın altındakı yazı'),
                    'texts.serviceCalcText' => $line('Xidmətin öz səhifəsində kalkulyatorun yazısı'),
                ],
                'Bloq səhifəsi' => [
                    'texts.blogChip' => $line('Kiçik yazı'),
                    'texts.blogTitle' => $line('Başlıq'),
                    'texts.blogText' => $area('Başlığın altındakı yazı'),
                    'texts.blogCtaTitle' => $line('Yazıların sonundakı çağırış başlığı'),
                    'texts.blogCtaText' => $area('Yazıların sonundakı çağırış yazısı'),
                ],
                'Saytın aşağı hissəsi' => [
                    'texts.footerText' => $area('Logonun altındakı yazı'),
                    'texts.copyright' => $line('Müəllif hüququ yazısı'),
                ],
            ];

        case 'images':
            $scenes = [];
            foreach (SCENES as $id => $name) {
                $scenes["scenes.$id"] = [$name, 'image', PHOTO_FILE];
            }
            return ['Logo' => ['settings.logo' => ['Saytın logosu', 'image', LOGO_FILE]], 'Arxa fon şəkilləri' => $scenes];

        case 'seo':
            $groups = [];
            foreach (['home' => 'Ana səhifə', 'about' => 'Haqqımızda', 'services' => 'Xidmətlər', 'blog' => 'Bloq'] as $id => $name) {
                $groups[$name] = [
                    "seo.$id.title" => ['Google-da başlıq', 'text', ['required' => true]],
                    "seo.$id.description" => ['Google-da təsvir', 'textarea', ['required' => true, 'max' => 400]],
                ];
            }
            return $groups;
    }
    return [];
}
