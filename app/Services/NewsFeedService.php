<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use SimpleXMLElement;
use Throwable;

/**
 * External API #5: real, current news.
 *  - category pages  = public RSS feeds of BBC, Al Jazeera, The Guardian, NPR, Antara ...
 *  - search          = Bing News RSS + Google News RSS (any word, any country, any language) + optional NewsAPI.org
 * Everything is cached for a few minutes; failures never throw - the caller gets an empty list + error count.
 *
 * @phpstan-type Item array{title:string,url:string,summary:string,image:?string,source:string,published:?Carbon,category:string}
 */
class NewsFeedService
{
    /** @var int number of feeds that could not be loaded in the last call */
    public int $failed = 0;

    /** Newest articles of a category (feeds of the chosen country + Google/Bing News search). */
    public function headlines(string $category, string $region = 'id', bool $fresh = false, string $range = 'any'): Collection
    {
        $category = config("news.categories.$category") ? $category : 'top';
        $cat = config("news.categories.$category");
        $reg = $this->region($region);
        $jobs = [];

        foreach ($cat['feeds'][$reg['set']] ?? [] as [$name, $url]) {
            $jobs[] = ['url' => $url, 'name' => $name];
        }
        $q = $cat['query'][$reg['set']] ?? $cat['query']['en'];
        $jobs = array_merge($jobs, $this->searchJobs($q, $reg, $range === 'any' ? 'week' : $range, null, null));
        if (! empty($cat['google_top'])) {
            $jobs[] = ['url' => $this->googleTop($reg), 'name' => 'Google News'];
        }

        return $this->finish($this->collect($jobs, $category, $fresh), $range);
    }

    /** Free-text search over Google News + Bing News (+ optional NewsAPI / GNews) and the cached feeds. */
    public function search(string $query, string $region = 'id', string $range = 'any', bool $fresh = false, ?Carbon $from = null, ?Carbon $to = null): Collection
    {
        $reg = $this->region($region);
        $items = $this->collect($this->searchJobs($query, $reg, $range, $from, $to), 'top', $fresh);

        foreach (['newsapi_key' => 'newsApi', 'gnews_key' => 'gnews'] as $cfg => $method) {
            if ($key = config("news.$cfg")) {
                $items = $items->concat($this->$method($query, $reg, $range, $key));
            }
        }

        // also look inside the already cached category feeds (publisher photos included)
        $terms = preg_split('/\s+/', mb_strtolower(trim($query))) ?: [];
        foreach (config('news.categories') as $slug => $cat) {
            foreach ($cat['feeds'] as $list) {
                foreach ($list as [$name, $url]) {
                    foreach ((array) Cache::get($this->cacheKey($url), []) as $it) {
                        $hay = mb_strtolower($it['title'].' '.$it['summary']);
                        if ($terms && collect($terms)->every(fn ($t) => str_contains($hay, $t))) {
                            $items->push($it + ['category' => $slug]);
                        }
                    }
                }
            }
        }

        return $this->finish($items, $range, $from, $to);
    }

    public function region(string $key): array
    {
        return config("news.regions.$key") ?? config('news.regions.id');
    }

    /** @return list<array{url:string,name:string}> */
    private function searchJobs(string $q, array $reg, string $range, ?Carbon $from, ?Carbon $to): array
    {
        $when = ['day' => '1d', 'week' => '7d', 'month' => '30d', 'year' => '365d'][$range] ?? null;
        $gq = $q.($when && ! $from ? " when:$when" : '').($from ? ' after:'.$from->toDateString() : '').($to ? ' before:'.$to->copy()->addDay()->toDateString() : '');
        $g = 'https://news.google.com/rss/search?'.http_build_query(['q' => $gq, 'hl' => $reg['hl'], 'gl' => $reg['gl'], 'ceid' => $reg['ceid']]);
        $b = 'https://www.bing.com/news/search?'.http_build_query(['q' => $q, 'format' => 'rss', 'setlang' => $reg['lang'], 'cc' => $reg['cc']]);

        return [['url' => $b, 'name' => 'Bing News'], ['url' => $g, 'name' => 'Google News']];
    }

    private function googleTop(array $reg): string
    {
        return 'https://news.google.com/rss?'.http_build_query(['hl' => $reg['hl'], 'gl' => $reg['gl'], 'ceid' => $reg['ceid']]);
    }

    /** Fetch (cache -> parallel HTTP) and merge. */
    private function collect(array $jobs, string $category, bool $fresh): Collection
    {
        $this->failed = 0;
        $all = collect();
        $missing = [];

        foreach ($jobs as $i => $job) {
            $cached = $fresh ? null : Cache::get($this->cacheKey($job['url']));
            if (is_array($cached)) {
                $all = $all->concat($cached);
            } else {
                $missing[$i] = $job;
            }
        }

        if ($missing) {
            try {
                $responses = Http::pool(function ($pool) use ($missing) {
                    foreach ($missing as $i => $job) {
                        $pool->as((string) $i)->timeout((int) config('news.timeout'))->connectTimeout(5)
                            ->withHeaders(['User-Agent' => config('news.user_agent'), 'Accept' => 'application/rss+xml, application/xml, text/xml, */*'])
                            ->get($job['url']);
                    }
                });
            } catch (Throwable) {
                $responses = [];
            }

            foreach ($missing as $i => $job) {
                $res = $responses[(string) $i] ?? null;
                $items = $res instanceof Response && $res->successful() ? $this->parse($res->body(), $job['name'], $category) : null;
                if ($items === null) {
                    $this->failed++;
                    Cache::put($this->cacheKey($job['url']).':fail', 1, 60);

                    continue;
                }
                Cache::put($this->cacheKey($job['url']), $items, now()->addMinutes((int) config('news.cache_minutes')));
                $all = $all->concat($items);
            }
        }

        return $all->values();
    }

    private function cacheKey(string $url): string
    {
        return 'news:'.md5($url);
    }

    /** De-duplicate, drop empty rows, newest first, optional date range. */
    private function finish(Collection $items, string $range, ?Carbon $from = null, ?Carbon $to = null): Collection
    {
        $days = ['day' => 1, 'week' => 7, 'month' => 30, 'year' => 365][$range] ?? null;
        $min = $from ?: ($days ? now()->subDays($days) : null);
        $max = $to?->copy()->endOfDay();
        $seen = [];

        return $items->filter(fn ($it) => ! empty($it['title']) && ! empty($it['url']))
            ->filter(fn ($it) => ! ($min || $max) || ! $it['published'] || (($min === null || $it['published']->greaterThanOrEqualTo($min)) && ($max === null || $it['published']->lessThanOrEqualTo($max))))
            ->sortByDesc(fn ($it) => $it['published']?->timestamp ?? 0)
            ->filter(function ($it) use (&$seen) {
                $k = preg_replace('/[^a-z0-9]+/', '', mb_strtolower(mb_substr($it['title'], 0, 70)));
                if (isset($seen[$k]) || isset($seen[$it['url']])) {
                    return false;
                }

                return $seen[$k] = $seen[$it['url']] = true;
            })->values();
    }

    /** @return list<array>|null null = unreadable XML */
    public function parse(string $xml, string $feedName, string $category = 'top'): ?array
    {
        $prev = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $doc) {
            return null;
        }

        $nodes = isset($doc->channel->item) ? $doc->channel->item : (isset($doc->item) ? $doc->item : ($doc->entry ?? []));
        $out = [];

        foreach ($nodes as $n) {
            $title = $this->text((string) $n->title);
            $link = (string) $n->link;
            if ($link === '' && isset($n->link['href'])) {
                $link = (string) $n->link['href'];
            }
            $link = $this->realUrl(trim($link));
            $desc = (string) ($n->description ?? $n->summary ?? '');
            $encoded = '';
            foreach ($n->getNamespaces(true) as $ns) {
                $c = $n->children($ns);
                if (isset($c->encoded)) {
                    $encoded = (string) $c->encoded;
                }
            }
            $source = trim((string) ($n->source ?? '')) ?: $this->nsValue($n, ['source']) ?: $feedName;
            $date = (string) ($n->pubDate ?? $n->published ?? $n->updated ?? $this->nsValue($n, ['date']));

            $summary = $this->text($desc);
            if ($summary === $title || str_starts_with($summary, $title)) {
                $summary = trim(mb_substr($summary, mb_strlen($title)));
            }
            if (str_ends_with($title, ' - '.$source)) {
                $title = mb_substr($title, 0, -mb_strlen(' - '.$source));
            }
            if ($title === '' || ! preg_match('#^https?://#i', $link)) {
                continue;
            }

            $out[] = [
                'title' => $title,
                'url' => $link,
                'summary' => mb_substr($summary, 0, 260),
                'image' => $this->image($n, $desc.$encoded),
                'source' => $source,
                'published' => $this->date($date),
                'category' => $category,
            ];
        }

        return $out;
    }

    private function text(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    private function date(string $v): ?Carbon
    {
        try {
            return $v === '' ? null : Carbon::parse($v)->utc();
        } catch (Throwable) {
            return null;
        }
    }

    /** Bing wraps the real address in .../apiclick.aspx?...&url=REAL */
    private function realUrl(string $url): string
    {
        if (str_contains($url, 'bing.com/news/apiclick') && preg_match('/[?&]url=([^&]+)/', $url, $m)) {
            return urldecode($m[1]);
        }

        return $url;
    }

    /** First value of a namespaced child whose local name is in $names (namespaces differ per provider). */
    private function nsValue(SimpleXMLElement $n, array $names): ?string
    {
        foreach ($n->getNamespaces(true) as $ns) {
            foreach ($n->children($ns) as $name => $child) {
                if (in_array(strtolower($name), $names, true) && trim((string) $child) !== '') {
                    return trim((string) $child);
                }
            }
        }

        return null;
    }

    /** Thumbnail: media:thumbnail / media:content / enclosure / Bing News:Image / first <img> in the text. */
    private function image(SimpleXMLElement $n, string $html): ?string
    {
        $candidates = [];
        foreach ($n->getNamespaces(true) as $ns) {
            foreach ($n->children($ns) as $name => $child) {
                $name = strtolower($name);
                if (in_array($name, ['thumbnail', 'content', 'image'], true)) {
                    $attrs = $child->attributes();   // attributes of a namespaced element must be read this way
                    $u = (string) ($attrs['url'] ?? '') ?: trim((string) $child);
                    $type = strtolower((string) ($attrs['type'] ?? $attrs['medium'] ?? ''));
                    if ($u !== '' && ($type === '' || str_contains($type, 'image'))) {
                        $candidates[] = $u;
                    }
                }
            }
        }
        if (isset($n->enclosure['url']) && str_contains(strtolower((string) $n->enclosure['type']), 'image')) {
            $candidates[] = (string) $n->enclosure['url'];
        }
        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $m)) {
            $candidates[] = html_entity_decode($m[1]);
        }

        foreach ($candidates as $u) {
            if (str_starts_with($u, '//')) {
                $u = 'https:'.$u;
            }
            if (preg_match('#^https?://#i', $u) && ! preg_match('/\.(gif)$/i', $u) && ! str_contains($u, 'pixel')) {
                return preg_replace('#/news/\d+/#', '/news/660/', $u);   // BBC: bigger picture than the 240px thumbnail
            }
        }

        return null;
    }

    /**
     * Keep only articles that have a REAL photo. Looks at the newest N items: the feed's own picture, otherwise the
     * og:image of the article page (Google News links are first resolved to the publisher's address). Results are cached.
     *
     * @return Collection<int, array>
     */
    public function withPhotos(Collection $items, ?int $limit = null): Collection
    {
        $items = $items->take($limit ?? (int) config('news.photo_candidates'))->values()->all();

        // 1) Google News redirect links -> publisher URL (needed to read the photo)
        $this->resolveGoogleLinks($items);

        // 2) og:image for everything still without a picture
        $need = [];
        foreach ($items as $i => $it) {
            if (empty($it['image'])) {
                $cached = Cache::get($this->ogKey($it['url']));
                if ($cached === null) {
                    $need[$i] = $it['url'];
                } elseif ($cached !== '') {
                    $items[$i]['image'] = $cached;
                }
            }
        }
        if ($need) {
            try {
                $responses = Http::pool(function ($pool) use ($need) {
                    foreach ($need as $i => $url) {
                        $pool->as((string) $i)->timeout(6)->connectTimeout(4)->withHeaders(['User-Agent' => config('news.user_agent'), 'Accept' => 'text/html'])->get($url);
                    }
                });
            } catch (Throwable) {
                $responses = [];
            }
            foreach ($need as $i => $url) {
                $res = $responses[(string) $i] ?? null;
                $img = $res instanceof Response && $res->successful() ? $this->ogImage(substr($res->body(), 0, 400000), $url) : null;
                Cache::put($this->ogKey($url), $img ?? '', $img ? now()->addDays(7) : now()->addHours(6));
                if ($img) {
                    $items[$i]['image'] = $img;
                }
            }
        }

        return collect($items)->filter(fn ($it) => ! empty($it['image']))->values();
    }

    private function ogKey(string $url): string
    {
        return 'news:og:'.md5($url);
    }

    /** og:image / twitter:image of an article page, as an absolute URL (logos and icons are ignored). */
    public function ogImage(string $html, string $pageUrl): ?string
    {
        $found = null;
        foreach (['og:image:secure_url', 'og:image', 'twitter:image', 'twitter:image:src'] as $prop) {
            $q = preg_quote($prop, '#');
            if (preg_match('#<meta[^>]+(?:property|name)=["\']'.$q.'["\'][^>]*content=["\']([^"\']+)["\']#i', $html, $m)
                || preg_match('#<meta[^>]+content=["\']([^"\']+)["\'][^>]*(?:property|name)=["\']'.$q.'["\']#i', $html, $m)) {
                $found = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5);
                break;
            }
        }
        if (! $found) {
            return null;
        }
        if (str_starts_with($found, '//')) {
            $found = 'https:'.$found;
        } elseif (str_starts_with($found, '/')) {
            $p = parse_url($pageUrl);
            $found = ($p['scheme'] ?? 'https').'://'.($p['host'] ?? '').$found;
        }
        if (! preg_match('#^https?://#i', $found) || preg_match('#(logo|favicon|placeholder|default[-_]?image|\.svg($|\?))#i', $found)) {
            return null;
        }

        return $found;
    }

    /** @param list<array> $items (modified in place: google links become publisher links) */
    private function resolveGoogleLinks(array &$items): void
    {
        $todo = [];
        foreach ($items as $i => $it) {
            if (str_contains($it['url'], 'news.google.com/') && preg_match('#/articles/([^/?]+)#', $it['url'], $m)) {
                $id = $m[1];
                $hit = Cache::get('news:gurl:'.md5($id));
                if ($hit) {
                    $items[$i]['url'] = $hit;
                } elseif ($hit === null && ($direct = $this->decodeGoogleId($id))) {
                    Cache::put('news:gurl:'.md5($id), $direct, now()->addDays(30));
                    $items[$i]['url'] = $direct;
                } elseif ($hit === null) {
                    $todo[$i] = $id;
                }
            }
        }
        if (! $todo) {
            return;
        }

        try {
            // stage 1: the article page carries a signature + timestamp
            $pages = Http::pool(function ($pool) use ($todo) {
                foreach ($todo as $i => $id) {
                    $pool->as((string) $i)->timeout(6)->withHeaders(['User-Agent' => config('news.user_agent')])->get("https://news.google.com/rss/articles/$id?hl=en-US&gl=US&ceid=US:en");
                }
            });
            $sig = [];
            foreach ($todo as $i => $id) {
                $r = $pages[(string) $i] ?? null;
                if ($r instanceof Response && $r->successful()
                    && preg_match('/data-n-a-sg="([^"]+)"/', $r->body(), $a) && preg_match('/data-n-a-ts="([^"]+)"/', $r->body(), $b)) {
                    $sig[$i] = [$id, $b[1], $a[1]];
                }
            }
            if (! $sig) {
                return;
            }
            // stage 2: ask Google's own endpoint for the publisher URL
            $answers = Http::pool(function ($pool) use ($sig) {
                foreach ($sig as $i => [$id, $ts, $sg]) {
                    $inner = json_encode(['garturlreq', [['X', 'X', ['X', 'X'], null, null, 1, 1, 'US:en', null, 1, null, null, null, null, null, 0, 1], 'X', 'X', 1, [1, 1, 1], 1, 1, null, 0, 0, null, 0], $id, (int) $ts, $sg], JSON_UNESCAPED_SLASHES);
                    $pool->as((string) $i)->timeout(6)->asForm()->withHeaders(['User-Agent' => config('news.user_agent')])
                        ->post('https://news.google.com/_/DotsSplashUi/data/batchexecute', ['f.req' => json_encode([[['Fbv4je', $inner, null, 'generic']]])]);
                }
            });
            foreach ($sig as $i => [$id]) {
                $r = $answers[(string) $i] ?? null;
                $url = $r instanceof Response && $r->successful() ? $this->parseBatchUrl($r->body()) : null;
                if ($url) {
                    Cache::put('news:gurl:'.md5($id), $url, now()->addDays(30));
                    $items[$i]['url'] = $url;
                }
            }
        } catch (Throwable) {
            // keep the Google link; the item simply has no photo and is skipped
        }
    }

    public function parseBatchUrl(string $body): ?string
    {
        $parts = explode("\n\n", $body);
        $data = json_decode($parts[1] ?? '', true);
        $inner = is_array($data) ? ($data[0][2] ?? null) : null;
        $decoded = is_string($inner) ? json_decode($inner, true) : null;
        $url = is_array($decoded) ? ($decoded[1] ?? null) : null;

        return is_string($url) && preg_match('#^https?://#i', $url) ? $url : null;
    }

    /** Old-style Google News ids simply contain the publisher URL (base64). */
    public function decodeGoogleId(string $id): ?string
    {
        $b = base64_decode(strtr($id, '-_', '+/').str_repeat('=', (4 - strlen($id) % 4) % 4), true);
        if ($b === false || $b === '') {
            return null;
        }
        if (str_starts_with($b, "\x08\x13\x22")) {
            $b = substr($b, 3);
        }
        if (str_ends_with($b, "\xd2\x01\x00")) {
            $b = substr($b, 0, -3);
        }
        $b = ord($b[0] ?? "\0") >= 0x80 ? substr($b, 2) : substr($b, 1);

        return preg_match('#^https?://[\x21-\x7e]+$#', $b) ? $b : null;
    }

    /** Optional provider #3: GNews.io (free key). */
    private function gnews(string $q, array $reg, string $range, string $key): Collection
    {
        try {
            $res = Http::timeout((int) config('news.timeout'))->acceptJson()->get('https://gnews.io/api/v4/search', [
                'q' => $q, 'lang' => $reg['lang'], 'max' => 30, 'sortby' => 'publishedAt', 'apikey' => $key,
            ]);

            return $res->successful() ? collect($res->json('articles', []))->map(fn ($a) => [
                'title' => $this->text((string) ($a['title'] ?? '')), 'url' => (string) ($a['url'] ?? ''),
                'summary' => mb_substr($this->text((string) ($a['description'] ?? '')), 0, 260), 'image' => $a['image'] ?? null,
                'source' => (string) ($a['source']['name'] ?? 'GNews'), 'published' => $this->date((string) ($a['publishedAt'] ?? '')), 'category' => 'top',
            ]) : collect();
        } catch (Throwable) {
            return collect();
        }
    }

    /** Optional provider (needs a free key from newsapi.org). */
    private function newsApi(string $q, array $reg, string $range, string $key): Collection
    {
        $from = ['day' => 1, 'week' => 7, 'month' => 30, 'year' => 365][$range] ?? 30;
        try {
            $res = Http::timeout((int) config('news.timeout'))->acceptJson()->get('https://newsapi.org/v2/everything', [
                'q' => $q, 'language' => $reg['lang'], 'sortBy' => 'publishedAt', 'pageSize' => 30, 'apiKey' => $key,
                'from' => now()->subDays($from)->toDateString(),
            ]);
            if (! $res->successful()) {
                return collect();
            }

            return collect($res->json('articles', []))->map(fn ($a) => [
                'title' => $this->text((string) ($a['title'] ?? '')), 'url' => (string) ($a['url'] ?? ''),
                'summary' => mb_substr($this->text((string) ($a['description'] ?? '')), 0, 260),
                'image' => $a['urlToImage'] ?? null, 'source' => (string) ($a['source']['name'] ?? 'NewsAPI'),
                'published' => $this->date((string) ($a['publishedAt'] ?? '')), 'category' => 'top',
            ]);
        } catch (Throwable) {
            return collect();
        }
    }
}
