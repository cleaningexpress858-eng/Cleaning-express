# Cleaning Express Service — sayt və admin panel

Sayt Next.js ilə statik HTML kimi qurulur, admin panel (`public/panel/`) isə adi PHP-dir: verilənlər bazası və Firebase lazım deyil.

- `npm run dev` — saytı yerli işlətmək (xidmət və məqalə səhifələri burada yalnız şablon kimi görünür)
- `npm run build` — hostinqə hazır saytı `out/` qovluğunda yaradır (PHP 8.1+ lazımdır)

## Necə işləyir

- `public/panel/defaults.json` və `defaults-articles.json` — saytın ilkin məzmunu.
- Panel dəyişiklikləri `panel/data/` qovluğunda saxlayır və hər dəfə səhifələri yenidən yazır (`publish.php`):
  məzmun səhifəyə `window.SITE` kimi qoyulur, `src/lib/site.js` onu oxuyur.
- Hər xidmətin və məqalənin səhifəsi `panel/pages/` şablonlarından yaradılır.
- Paneldəki bölmələr və sahələr `schema.php`-də yazılıb.

Giriş məlumatları (`panel/data/user.php`), məzmun və yüklənən şəkillər yalnız hostinqdə olur, repoya əlavə edilmir.
