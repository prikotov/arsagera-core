# Сайт Арсагера — карта и разметка

Проверено живьём 2026-12-05 (curl, обычный UA). Сайт **без антибота**, обычный curl
проходит. Два хоста: `bf.arsagera.ru` (БлогоФорум, Laravel+Vite) и `arsagera.ru` (УК, PHP).

## bf.arsagera.ru — БлогоФорум

- robots.txt: `User-agent: * / Allow: / / Crawl-delay: 3`. `sitemap.xml` → **404** (Laravel).
  Карта компаний — с главной страницы.
- Главная (~1 МБ): индекс компаний по отраслям, ссылки статей
  `/{отрасль}/{компания}/{статья}` или `/{компания}/{статья}`. ~237 компаний.
  Текст ссылок пуст (иконки) — имя/тикер только на странице статьи.
- Корень компании `/{компания}/` → **302** на последнюю статью. Для компаний с отраслью
  в URL плоский `/{компания}/` может не работать — бери точный URL из индекса.
- Поиск: форма `action="/search"` (GET `q`) → JS-оболочка SPA, результаты через JS.
  `/api/search?q=` → 404 `No query results for model [App\Models\Blog]` (route-model-binding,
  **не поиск**). Надёжный поиск — локальный индекс компаний (`companies.php`).

### Разметка статьи (проверено на ALROSA, blog_id 82)

```html
<div class="post-page__company">
  <p class="post-page__company-name">АЛРОСА (ALRS)</p>      <!-- имя + тикер -->
  <p class="post-page__company-industry">Цветная металлургия</p>
</div>
<div class="post-page__article">
  <section class="article" data-blog-id="82">
    <h1 class="article__title">Итоги 1 п/г 2026 г.: …</h1>
    <header class="article__header"><div class="article__header-inner">
      <time class="article__date" datetime="2026-09-01 17:57">1 сентября</time>
    </div></header>
    <div class="article__wysiwyg"><p>…абзацы анализа…</p></div>
    <div class="article__share">…</div>
  </section>
</div>
<!-- архив компании: href ДО class -->
<a href="https://bf.arsagera.ru/alrosa/itogi-2025-g-…" class="post__link">Итоги 2025</a>
```

- Тело анализа — `article__wysiwyg`, абзацы `<p>` (чистый текст с цифрами: выручка,
  прибыль, долг, дивиденды). Финансовых `<table>` в статье нет (таблицы только про
  индексы на главной/в обзорах).
- Архив компании — `a.post__link` (4–5 прошлых статей), **href идёт до class**.
- Тематические разделы (не компании): `koefficient_pe`, `koefficient_pbv_pb`,
  `makroekonomika`, `metodologiya_ocenki`, `indeks_arsagery`, `issledovaniya_rynkov`,
  `sudebnyj_process_*`, `korporativnoe_upravlenie`. В индексе смешаны с компаниями.
- Покрытие: РФ + зарубежные (BMW, BP, BHP, Biogen…); не все компании покрыты.

## arsagera.ru — материалы УК

- robots.txt: `Disallow: /` для прочих, `Allow: /` для Yandex/Googlebot (кроме /admin,
  /webim, /library/download). `sitemap.xml` → 200, **5861 URL**.
- Разделы аналитики: `/analitika/emitenty/`, `/analitika/indicatars/`,
  `/analitika/indeks_arsagery/`, `/analitika/fondovyj_rynok_rossii/mr{,1,2,3}/` (обзоры),
  `/analitika/issledovanie_korporativnogo_upravleniya_v_rossii/`.
- Страница материалов: `<h1>` + контент в `<main>`/`<article>`/content-блоке.
  Индекс Арсагеры — расчётный индекс отклонения фундаментальной капитализации от рыночной.

## Ловушки

- **href до class** у `post__link` — парсер архива ищет href внутри тега, не по порядку атрибутов.
- **build/assets** просачивается в индекс компаний (Vite-бандлы) — фильтр по `build/`,
  расширениям ассетов и служебным slug.
- **SPA-поиск** не отдаёт результаты в HTML — не трать запросы на `/search?q=`,
  используй локальный индекс.
- **Crawl-delay 3** — вежливая пауза ≥1 с между запросами; `--refresh --names` тяжёлый.
- Разметка изменилась (`статья не разобрана`) — новый снимок в фикстуры, правка парсера, тест.