<?php
/**
 * arsagera-core / materials — материалы УК на arsagera.ru: карта sitemap, разделы
 * аналитики, чтение страницы.
 *
 * php scripts/materials.php --refresh                 # карта sitemap (5861 URL)
 * php scripts/materials.php --section emitenty        # URL раздела /analitika/emitenty/
 * php scripts/materials.php --query индекс            # поиск по URL
 * php scripts/materials.php --url https://arsagera.ru/analitika/indeks_arsagery/
 * stdout — JSON. Кэш карты: data/arsagera-urls.json.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/shared/ArsageraClient.php';

$usage = 'php scripts/materials.php [--refresh] [--section ИМЯ] [--query ТЕКСТ] [--limit N] | --url URL';
[$pos, $opt] = ArsageraClient::argv($argv, ['refresh']);
if ($pos !== []) {
    ArsageraClient::fail('materials.php не принимает позиционных аргументов', ['usage' => $usage]);
}
$url = ArsageraClient::optString($opt, 'url');

// чтение конкретной страницы
if ($url !== null) {
    if (!str_starts_with($url, ArsageraClient::mainUrl() . '/')) {
        ArsageraClient::fail('--url: ожидался URL на ' . ArsageraClient::mainUrl(), ['usage' => $usage]);
    }
    $m = ArsageraClient::parseMaterial(ArsageraClient::get($url), $url);
    if (($m['text'] ?? '') === '') {
        ArsageraClient::fail('страница не разобрана: нет текста', ['url' => $url]);
    }
    ArsageraClient::emit(ArsageraClient::envelope($url, 'material') + $m);
}

$refresh = ArsageraClient::optFlag($opt, 'refresh');
$section = ArsageraClient::optString($opt, 'section');
$query = ArsageraClient::optString($opt, 'query');
$limit = ArsageraClient::optInt($opt, 'limit', 1, 50, 6000);

$cacheFile = dirname(__DIR__) . '/data/arsagera-urls.json';
$cache = null;
if (!$refresh && is_file($cacheFile)) {
    $cache = json_decode((string)file_get_contents($cacheFile), true);
}
if ($refresh || !is_array($cache)) {
    $xml = ArsageraClient::get(ArsageraClient::mainUrl() . '/sitemap.xml');
    $urls = ArsageraClient::parseSitemap($xml);
    if ($urls === []) {
        ArsageraClient::fail('sitemap не разобран', ['url' => ArsageraClient::mainUrl() . '/sitemap.xml']);
    }
    $cache = ['built_at' => ArsageraClient::nowUtc(), 'count' => count($urls), 'urls' => $urls];
    if (!is_dir(dirname($cacheFile))) {
        mkdir(dirname($cacheFile), 0775, true);
    }
    file_put_contents($cacheFile, json_encode($cache, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

$urls = $cache['urls'] ?? [];
if ($section !== null) {
    $needle = '/' . trim($section, '/') . '/';
    $urls = array_values(array_filter($urls, static fn($u) => str_contains($u, $needle)));
}
if ($query !== null) {
    $q = mb_strtolower($query, 'UTF-8');
    $urls = array_values(array_filter($urls, static fn($u) => str_contains(mb_strtolower($u, 'UTF-8'), $q)));
}
$total = count($urls);
$urls = array_slice($urls, 0, $limit);
ArsageraClient::emit([
    'ok' => true,
    'source' => 'arsagera-core',
    'operation' => 'materials',
    'built_at' => $cache['built_at'] ?? null,
    'total' => $total,
    'count' => count($urls),
    'urls' => $urls,
]);