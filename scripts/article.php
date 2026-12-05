<?php
/**
 * arsagera-core / article — статья БлогоФорума: компания (имя, тикер, отрасль),
 * заголовок, дата, текст фундаментального анализа, архив статей компании.
 *
 * php scripts/article.php --url https://bf.arsagera.ru/alrosa/itogi-1-pg-2026-g-...
 * php scripts/article.php --company alrosa        # плоский slug → последняя статья
 * stdout — JSON, ошибки — stderr + JSON, код выхода 0/1.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/shared/ArsageraClient.php';

$usage = 'php scripts/article.php --url https://bf.arsagera.ru/alrosa/itogi-... | --company alrosa';
[$pos, $opt] = ArsageraClient::argv($argv);
if ($pos !== []) {
    ArsageraClient::fail('article.php не принимает позиционных аргументов', ['usage' => $usage]);
}
$url = ArsageraClient::optString($opt, 'url');
$company = ArsageraClient::optString($opt, 'company');
if ($url === null && $company === null) {
    ArsageraClient::fail('нужен --url или --company', ['usage' => $usage]);
}
if ($url !== null) {
    if (!str_starts_with($url, ArsageraClient::bfUrl() . '/')) {
        ArsageraClient::fail('--url: ожидался URL на ' . ArsageraClient::bfUrl(), ['usage' => $usage]);
    }
} else {
    if (preg_match('~^[a-z0-9_\-]+$~i', $company) !== 1) {
        ArsageraClient::fail('--company: ожидался slug компании (латиница, цифры, _ -)', ['usage' => $usage]);
    }
    $url = ArsageraClient::bfUrl() . '/' . $company . '/';
}

$html = ArsageraClient::get($url);
$a = ArsageraClient::parseArticle($html, $url);
if (($a['title'] ?? null) === null) {
    ArsageraClient::fail('статья не разобрана: нет заголовка (возможно, это не статья БлогоФорума)', ['url' => $url]);
}
ArsageraClient::emit(ArsageraClient::envelope($url, 'article') + $a);