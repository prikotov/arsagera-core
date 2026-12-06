# Изменения

## 0.1.1 — 2026-12-06 01:45 UTC

hash: f85cba2511f2871839f22999072f8472c7e7ed253ecf5ac0a3a4560aef6e4e6e

- Публикация на GitHub: поле `package` в SKILL.md. Код и методика без изменений.

## 0.1.0 — 2026-12-05 04:50 UTC

- Первый выпуск. Навык создан по запросу Дмитрия: аналитика УК «Арсагера» (близка по духу —
  фундаментальный анализ). Методика-донор — `TInvestSkills/t-invest-agent/skills/equity-research`
  (webfetch+DuckDuckGo); заменена нормальными парсерами и локальным индексом.
- `shared/ArsageraClient.php`: HTTP (curl, пауза 1 с), чистые парсеры `parseArticle`,
  `parseCompanyIndex`, `parseSitemap`, `parseMaterial`, CLI-помощники.
- `scripts/article.php`: статья БлогоФорума — имя/тикер/отрасль компании, заголовок, дата,
  абзацы анализа, архив статей компании. `--url` или `--company` (плоский slug).
- `scripts/companies.php`: индекс 237 компаний с главной, поиск по slug/отрасли,
  обогащение именем/тикером (`--refresh --names`), кэш `data/companies.json`.
- `scripts/materials.php`: карта sitemap arsagera.ru (5861 URL), разделы аналитики,
  чтение страницы, кэш `data/arsagera-urls.json`.
- Разведка живьём: сайт без антибота; ловушки (href до class, build/assets в индексе,
  SPA-поиск, Crawl-delay 3) — в `references/site.md`.
- Офлайн-тесты на фикстурах (живая разметка 2026-12-05): парсеры + CLI-отказы + структура SKILL.md.