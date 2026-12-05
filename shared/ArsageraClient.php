<?php
/**
 * Общий клиент arsagera-core: HTTP, разбор БлогоФорума (bf.arsagera.ru) и материалов
 * УК (arsagera.ru), CLI-помощники. PHP 8.4+, ext-curl, ext-mbstring. Без composer.
 * Парсеры — чистые функции на HTML. Сайт без антибота, обычный curl.
 */
declare(strict_types=1);

final class ArsageraClient
{
    public const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
    public const BF = 'https://bf.arsagera.ru';
    public const MAIN = 'https://arsagera.ru';
    public const PAUSE_US = 1000000; // robots bf: Crawl-delay 3 — вежливая пауза

    public static function bfUrl(): string
    {
        $v = getenv('ARSAGERA_CORE_BF_URL');
        return rtrim(is_string($v) && $v !== '' ? $v : self::BF, '/');
    }

    public static function mainUrl(): string
    {
        $v = getenv('ARSAGERA_CORE_MAIN_URL');
        return rtrim(is_string($v) && $v !== '' ? $v : self::MAIN, '/');
    }

    public static function timeout(): int
    {
        $v = getenv('ARSAGERA_CORE_TIMEOUT');
        return is_string($v) && preg_match('~^\d+$~', $v) === 1 ? (int)$v : 30;
    }

    public static function pauseUs(): int
    {
        $v = getenv('ARSAGERA_CORE_PAUSE_US');
        return is_string($v) && preg_match('~^\d+$~', $v) === 1 ? (int)$v : self::PAUSE_US;
    }

    public static function nowUtc(): string
    {
        return gmdate('Y-m-d H:i:s') . ' UTC';
    }

    /** GET через curl → ['status', 'body']; пауза после запроса. */
    public static function http(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => self::timeout(),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => self::UA,
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: ru-RU,ru;q=0.9'],
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        unset($ch);
        usleep(self::pauseUs());
        return ['body' => is_string($body) ? $body : $err, 'status' => $status];
    }

    /** HTTP-запрос с отказом при статусе ≠ 200. */
    public static function get(string $url): string
    {
        $r = self::http($url);
        if ($r['status'] !== 200) {
            self::fail("HTTP {$r['status']} — {$url}", ['url' => $url, 'hint' => 'страница не открывается — web-research-fallback']);
        }
        if ($r['body'] === '') {
            self::fail('пустой ответ', ['url' => $url]);
        }
        return $r['body'];
    }

    // ------------------------------------------------------------------
    // Разбор (чистые функции)
    // ------------------------------------------------------------------

    /** Текст узла: entity → символы, пробелы схлопнуты, теги убраны. */
    public static function text(string $s): string
    {
        $s = html_entity_decode(preg_replace('~<[^>]+>~u', '', $s) ?? $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('~\s+~u', ' ', $s) ?? $s);
    }

    /** Абзацы из HTML-блока: по <p>, иначе по <br>; пустые убрать. */
    public static function paragraphs(string $html): array
    {
        $html = preg_replace('~<(script|style).*?</\1>~su', '', $html) ?? $html;
        $parts = preg_split('~</p>|<br\s*/?>~iu', $html) ?: [];
        $out = [];
        foreach ($parts as $p) {
            $t = self::text($p);
            if ($t !== '') {
                $out[] = $t;
            }
        }
        return $out;
    }

    /** Slug компании и отрасли из URL статьи bf. */
    public static function urlSlugs(string $url): array
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $seg = array_values(array_filter(explode('/', trim($path, '/')), static fn($x) => $x !== ''));
        // последний сегмент — статья; перед ним компания; ещё перед — отрасль (опц.)
        $n = count($seg);
        $company = $n >= 2 ? $seg[$n - 2] : null;
        $sector = $n >= 3 ? $seg[$n - 3] : null;
        return ['company_slug' => $company, 'sector_slug' => $sector];
    }

    /**
     * Статья БлогоФорума: компания (имя, тикер, отрасль), заголовок, дата, blog_id,
     * абзацы анализа, архив статей компании.
     */
    public static function parseArticle(string $html, string $url): array
    {
        $name = null;
        $ticker = null;
        if (preg_match('~<p class="post-page__company-name">(.*?)</p>~su', $html, $m) === 1) {
            $cn = self::text($m[1]);
            if (preg_match('~^(.*?)\s*\(([A-Z0-9.\-]+)\)\s*$~u', $cn, $mm) === 1) {
                $name = trim($mm[1]);
                $ticker = $mm[2];
            } else {
                $name = $cn;
            }
        }
        $industry = preg_match('~<p class="post-page__company-industry">(.*?)</p>~su', $html, $m) === 1 ? self::text($m[1]) : null;
        $title = preg_match('~<h1 class="article__title">(.*?)</h1>~su', $html, $m) === 1 ? self::text($m[1]) : null;
        $blogId = preg_match('~<section class="article" data-blog-id="(\d+)"~', $html, $m) === 1 ? (int)$m[1] : null;
        $datetime = preg_match('~<time class="article__date" datetime="([^"]+)"~', $html, $m) === 1 ? $m[1] : null;
        $date = $datetime !== null && preg_match('~^(\d{4}-\d{2}-\d{2})~', $datetime, $d) === 1 ? $d[1] : null;

        $paras = [];
        if (preg_match('~<div class="article__wysiwyg">(.*?)</div>\s*(?:<div class="article__share|<footer|<div class="article__tags)~su', $html, $m) === 1) {
            $paras = self::paragraphs($m[1]);
        } elseif (preg_match('~<div class="article__wysiwyg">(.*?)<div class="article__share~su', $html, $m) === 1) {
            $paras = self::paragraphs($m[1]);
        }

        $archive = [];
        $seen = [];
        if (preg_match_all('~<a\b([^>]*\bpost__link\b[^>]*)>~su', $html, $mm) !== false) {
            foreach ($mm[1] as $attrs) {
                if (preg_match('~href="([^"]+)"~u', $attrs, $h) !== 1) {
                    continue;
                }
                $u = html_entity_decode($h[1], ENT_QUOTES, 'UTF-8');
                $u = str_starts_with($u, 'http') ? $u : self::bfUrl() . '/' . ltrim($u, '/');
                if (!isset($seen[$u])) {
                    $seen[$u] = true;
                    $archive[] = $u;
                }
            }
        }

        return [
            'company_name' => $name,
            'ticker' => $ticker,
            'industry' => $industry,
            'title' => $title,
            'blog_id' => $blogId,
            'datetime' => $datetime,
            'date' => $date,
            'paragraphs' => $paras,
            'text' => implode("\n\n", $paras),
            'archive' => $archive,
        ] + self::urlSlugs($url);
    }

    /**
     * Индекс компаний с главной bf: slug компании, отрасль, URL последней статьи.
     * Ссылки статей `/{sector}/{company}/{article}` или `/{company}/{article}`.
     */
    public static function parseCompanyIndex(string $html): array
    {
        $byCompany = [];
        if (preg_match_all('~href="' . preg_quote(self::BF, '~') . '/([^"#?]+)"~u', $html, $mm) === false) {
            return [];
        }
        foreach ($mm[1] as $path) {
            $seg = array_values(array_filter(explode('/', trim($path, '/')), static fn($x) => $x !== ''));
            $n = count($seg);
            if ($n < 2) {
                continue;
            }
            $article = $seg[$n - 1];
            $company = $seg[$n - 2];
            $sector = $n >= 3 ? $seg[$n - 3] : null;
            // отсеять служебные пути и ассеты (не компании)
            if (in_array($company, ['build', 'api', 'search', 'users', 'assets'], true)
                || $sector === 'build' || str_contains($path, 'build/')
                || preg_match('~\.(js|css|png|jpg|jpeg|svg|ico|woff2?|json)$~i', $article) === 1) {
                continue;
            }
            $key = ($sector !== null ? $sector . '/' : '') . $company;
            if (!isset($byCompany[$key])) {
                $byCompany[$key] = [
                    'company_slug' => $company,
                    'sector_slug' => $sector,
                    'latest_url' => self::BF . '/' . $path,
                ];
            }
        }
        return array_values($byCompany);
    }

    /** URL из sitemap.xml. */
    public static function parseSitemap(string $xml): array
    {
        $urls = [];
        if (preg_match_all('~<loc>\s*([^<]+?)\s*</loc>~u', $xml, $mm) !== false) {
            foreach ($mm[1] as $u) {
                $urls[] = html_entity_decode(trim($u), ENT_QUOTES, 'UTF-8');
            }
        }
        return $urls;
    }

    /** Текст страницы материалов arsagera.ru: заголовок + основной контент. */
    public static function parseMaterial(string $html, string $url): array
    {
        $title = preg_match('~<h1[^>]*>(.*?)</h1>~su', $html, $m) === 1 ? self::text($m[1]) : null;
        if ($title === null && preg_match('~<title>(.*?)</title>~su', $html, $m) === 1) {
            $title = self::text($m[1]);
        }
        // основной контент: ищем крупнейший текстовый блок в <main>/article/content
        $body = $html;
        if (preg_match('~<(?:main|article)[^>]*>(.*?)</(?:main|article)>~su', $html, $m) === 1) {
            $body = $m[1];
        } elseif (preg_match('~<div[^>]*class="[^"]*(?:content|article|text)[^"]*"[^>]*>(.*)~su', $html, $m) === 1) {
            $body = $m[1];
        }
        $paras = self::paragraphs($body);
        return ['title' => $title, 'url' => $url, 'paragraphs' => $paras, 'text' => implode("\n\n", $paras)];
    }

    // ------------------------------------------------------------------
    // CLI
    // ------------------------------------------------------------------

    public static function argv(array $argv, array $flags = []): array
    {
        $opt = [];
        $pos = [];
        $n = count($argv);
        for ($i = 1; $i < $n; $i++) {
            $a = $argv[$i];
            if (str_starts_with($a, '--')) {
                $k = substr($a, 2);
                if (in_array($k, $flags, true)) {
                    $opt[$k] = true;
                    continue;
                }
                if (str_contains($k, '=')) {
                    [$k, $v] = explode('=', $k, 2);
                    $opt[$k] = $v;
                    continue;
                }
                $next = $argv[$i + 1] ?? '';
                $opt[$k] = str_starts_with((string)$next, '--') ? '' : $next;
                if ($opt[$k] !== '') {
                    $i++;
                }
            } else {
                $pos[] = $a;
            }
        }
        return [$pos, $opt];
    }

    public static function optString(array $opt, string $key): ?string
    {
        $v = $opt[$key] ?? null;
        return is_string($v) && $v !== '' ? $v : null;
    }

    public static function optFlag(array $opt, string $key): bool
    {
        return ($opt[$key] ?? false) === true;
    }

    public static function optInt(array $opt, string $key, int $min, ?int $default = null, ?int $max = null): ?int
    {
        $v = self::optString($opt, $key);
        if ($v === null) {
            return $default;
        }
        $range = $max === null ? "целое ≥ {$min}" : "целое {$min}…{$max}";
        if (preg_match('~^-?\d+$~', $v) !== 1 || (int)$v < $min || ($max !== null && (int)$v > $max)) {
            self::fail("--{$key}: ожидалось {$range}, получено «{$v}»");
        }
        return (int)$v;
    }

    public static function requireOpt(array $opt, string $key, string $usage): string
    {
        $v = self::optString($opt, $key);
        if ($v === null) {
            self::fail("нужна опция --{$key}", ['usage' => $usage]);
        }
        return $v;
    }

    public static function emit(array $json, int $exit = 0): never
    {
        echo json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE), "\n";
        exit($exit);
    }

    public static function fail(string $error, array $extra = [], int $exit = 1): never
    {
        fwrite(STDERR, 'error: ' . $error . "\n");
        self::emit(['ok' => false, 'error' => $error] + $extra, $exit);
    }

    public static function envelope(string $url, string $operation): array
    {
        return ['ok' => true, 'source' => 'arsagera-core', 'operation' => $operation, 'url' => $url, 'fetched_at' => self::nowUtc()];
    }
}