<?php
/**
 * Офлайн-тесты arsagera-core: разбор статьи, индекса компаний, sitemap, материалов
 * на фикстурах (живая разметка 2026-12-05), CLI-отказы. Сеть не трогают.
 * Запуск: php tests/shared/client.php. Код выхода 0/1.
 */
declare(strict_types=1);

require_once __DIR__ . '/../lib.php';
require dirname(__DIR__, 2) . '/shared/ArsageraClient.php';

$skill = dirname(__DIR__, 2);
$art = (string)file_get_contents($skill . '/tests/fixtures/article.html');
check($art !== '', 'fixture article прочитана');

$a = ArsageraClient::parseArticle($art, 'https://bf.arsagera.ru/alrosa/itogi-1-pg-2026-g-padenie-vyrucki');
check(($a['company_name'] ?? '') === 'АЛРОСА', 'parseArticle: company_name');
check(($a['ticker'] ?? '') === 'ALRS', 'parseArticle: ticker');
check(($a['industry'] ?? '') === 'Цветная металлургия', 'parseArticle: industry');
check(str_starts_with((string)($a['title'] ?? ''), 'Итоги 1 п/г 2026'), 'parseArticle: title');
check(($a['blog_id'] ?? 0) === 82, 'parseArticle: blog_id');
check(($a['date'] ?? '') === '2026-09-01', 'parseArticle: date');
check(($a['company_slug'] ?? '') === 'alrosa' && ($a['sector_slug'] ?? null) === null, 'parseArticle: slug плоский');
check(count($a['paragraphs']) === 3 && mb_strlen($a['text'], 'UTF-8') > 100, 'parseArticle: абзацы (' . count($a['paragraphs']) . ')');
check(!str_contains($a['text'], '<'), 'parseArticle: без тегов');
check(count($a['archive']) === 2, 'parseArticle: архив (' . count($a['archive']) . ')');
check(str_contains($a['archive'][0], '/alrosa/itogi-2025'), 'parseArticle: архив href-first');

// отрасль в URL
$b = ArsageraClient::parseArticle($art, 'https://bf.arsagera.ru/cvetnaya_metallurgiya/alrosa/itogi-1-pg-2026');
check(($b['company_slug'] ?? '') === 'alrosa' && ($b['sector_slug'] ?? '') === 'cvetnaya_metallurgiya', 'parseArticle: slug с отраслью');

// индекс компаний
$idxHtml = (string)file_get_contents($skill . '/tests/fixtures/companies.html');
$idx = ArsageraClient::parseCompanyIndex($idxHtml);
check(count($idx) === 4, 'parseCompanyIndex: 4 компании (' . count($idx) . ')');
$slugs = array_column($idx, 'company_slug');
check(in_array('gazprom', $slugs, true) && in_array('sberbank_rossii', $slugs, true), 'parseCompanyIndex: gazprom/sberbank');
check(!in_array('assets', $slugs, true) && !in_array('search', $slugs, true), 'parseCompanyIndex: без build/search');
$g = $idx[array_search('gazprom', $slugs, true)];
check(($g['sector_slug'] ?? '') === 'dobycha_pererabotka_nefti_i_gaza', 'parseCompanyIndex: отрасль');

// sitemap
$sm = ArsageraClient::parseSitemap((string)file_get_contents($skill . '/tests/fixtures/sitemap.xml'));
check(count($sm) === 3 && str_contains($sm[0], '/analitika/emitenty/'), 'parseSitemap: 3 URL');

// материалы
$mat = ArsageraClient::parseMaterial((string)file_get_contents($skill . '/tests/fixtures/material.html'), 'https://arsagera.ru/analitika/indeks_arsagery/');
check(($mat['title'] ?? '') === 'Индекс Арсагеры', 'parseMaterial: title');
check(count($mat['paragraphs']) === 2 && !str_contains($mat['text'], '<'), 'parseMaterial: абзацы');

// urlSlugs
check(ArsageraClient::urlSlugs('https://bf.arsagera.ru/alrosa/itogi-2025')['company_slug'] === 'alrosa', 'urlSlugs: плоский');
// nowUtc
check(preg_match('~^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} UTC$~', ArsageraClient::nowUtc()) === 1, 'nowUtc');

// CLI-отказы без сети
$run = static function (string $script, string $args) use ($skill): array {
    exec('php ' . escapeshellarg($skill . '/scripts/' . $script) . ' ' . $args . ' 2>/dev/null', $o, $rc);
    return [$rc, implode("\n", $o)];
};
foreach ([
    ['article.php', '', '--url', 'article без опций'],
    ['article.php', '--url https://example.com/x', 'bf.arsagera.ru', 'article чужой URL'],
    ['article.php', 'positional --url https://bf.arsagera.ru/alrosa/x', 'позиционных', 'article позиционный'],
    ['article.php', '--company "bad slug!"', 'slug', 'article плохой slug'],
    ['companies.php', 'positional', 'позиционных', 'companies позиционный'],
    ['companies.php', '--limit 0', '--limit', 'companies limit 0'],
    ['materials.php', '--url https://example.com/x', 'arsagera.ru', 'materials чужой URL'],
] as [$script, $args, $needle, $label]) {
    [$rc, $out] = $run($script, $args);
    check($rc === 1 && str_contains($out, '"ok": false') && str_contains($out, $needle), $label);
}

testFinish('shared/client');