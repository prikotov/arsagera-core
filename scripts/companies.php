<?php
/**
 * arsagera-core / companies — индекс компаний БлогоФорума с главной страницы.
 * Поиск по slug/отрасли (и по имени/тикеру, если индекс обогащён --names).
 *
 * php scripts/companies.php --refresh             # собрать индекс с главной
 * php scripts/companies.php --refresh --names     # + имя/тикер каждой компании (долго)
 * php scripts/companies.php --query gazprom       # поиск по индексу
 * php scripts/companies.php --sector finansovyj_sektor
 * stdout — JSON. Кэш: data/companies.json.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/shared/ArsageraClient.php';

$usage = 'php scripts/companies.php [--refresh] [--names] [--query ТЕКСТ] [--sector SLUG] [--limit N]';
[$pos, $opt] = ArsageraClient::argv($argv, ['refresh', 'names']);
if ($pos !== []) {
    ArsageraClient::fail('companies.php не принимает позиционных аргументов', ['usage' => $usage]);
}
$refresh = ArsageraClient::optFlag($opt, 'refresh');
$names = ArsageraClient::optFlag($opt, 'names');
$query = ArsageraClient::optString($opt, 'query');
$sector = ArsageraClient::optString($opt, 'sector');
$limit = ArsageraClient::optInt($opt, 'limit', 1, null, 1000);

$cacheFile = dirname(__DIR__) . '/data/companies.json';
$cache = null;
if (!$refresh && is_file($cacheFile)) {
    $cache = json_decode((string)file_get_contents($cacheFile), true);
}

if ($refresh || !is_array($cache)) {
    $html = ArsageraClient::get(ArsageraClient::bfUrl() . '/');
    $items = ArsageraClient::parseCompanyIndex($html);
    if ($items === []) {
        ArsageraClient::fail('индекс компаний не разобран с главной', ['url' => ArsageraClient::bfUrl() . '/']);
    }
    if ($names) {
        foreach ($items as $i => $it) {
            $r = ArsageraClient::http($it['latest_url']);
            if ($r['status'] === 200) {
                $a = ArsageraClient::parseArticle($r['body'], $it['latest_url']);
                $items[$i]['company_name'] = $a['company_name'];
                $items[$i]['ticker'] = $a['ticker'];
                $items[$i]['industry'] = $a['industry'];
            }
        }
    }
    $cache = ['built_at' => ArsageraClient::nowUtc(), 'names' => $names, 'count' => count($items), 'items' => $items];
    if (!is_dir(dirname($cacheFile))) {
        mkdir(dirname($cacheFile), 0775, true);
    }
    file_put_contents($cacheFile, json_encode($cache, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
}

$items = $cache['items'] ?? [];
if ($sector !== null) {
    $items = array_values(array_filter($items, static fn($it) => strcasecmp((string)($it['sector_slug'] ?? ''), $sector) === 0));
}
if ($query !== null) {
    $q = mb_strtolower($query, 'UTF-8');
    $items = array_values(array_filter($items, static function ($it) use ($q) {
        foreach (['company_slug', 'sector_slug', 'company_name', 'ticker'] as $f) {
            if (isset($it[$f]) && str_contains(mb_strtolower((string)$it[$f], 'UTF-8'), $q)) {
                return true;
            }
        }
        return false;
    }));
}
$total = count($items);
if ($limit !== null) {
    $items = array_slice($items, 0, $limit);
}
ArsageraClient::emit([
    'ok' => true,
    'source' => 'arsagera-core',
    'operation' => 'companies',
    'built_at' => $cache['built_at'] ?? null,
    'names_enriched' => $cache['names'] ?? false,
    'total' => $total,
    'count' => count($items),
    'items' => $items,
]);