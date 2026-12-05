# arsagera-core

Навык для ИИ-агентов: фундаментальный анализ компаний от УК «Арсагера».

- **БлогоФорум** (`bf.arsagera.ru`) — развёрнутые разборы отчётности: выручка, прибыль,
  долг, рентабельность, дивиденды, риски. Имя и тикер компании, дата, архив прошлых статей.
- **Сайт УК** (`arsagera.ru`) — индекс Арсагеры, аналитика эмитентов и индикаторов,
  обзоры фондового рынка, исследование корпоративного управления.

## Установка

Симлинком в каталог навыков проекта-потребителя:

```bash
ln -s /path/to/arsagera-core /path/to/project/.agents/skills/arsagera-core
```

Требуется PHP 8.4+ с ext-curl и ext-mbstring. Без composer.

## Использование

```bash
php scripts/companies.php --refresh                 # индекс компаний БлогоФорума
php scripts/companies.php --query gazprom           # поиск компании
php scripts/article.php --company alrosa            # последняя статья компании
php scripts/article.php --url https://bf.arsagera.ru/alrosa/itogi-...
php scripts/materials.php --refresh                 # карта материалов arsagera.ru
php scripts/materials.php --url https://arsagera.ru/analitika/indeks_arsagery/
```

Результат — JSON в stdout. Кэш индекса и карты — в `data/`.

## Тесты

```bash
php tests/run.php
```

Офлайн-тесты парсеров на фикстурах (живая разметка), CLI-отказы, структура SKILL.md.

## Лицензия

MIT