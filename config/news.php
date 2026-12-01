<?php

/**
 * Live news = real articles from real publishers, with the publishers' own photos.
 *  - Category pages: public RSS feeds (Antara, CNN Indonesia, Detik, CNBC Indonesia, BBC, Al Jazeera, The Guardian, NPR,
 *    gCaptain, Splash247, FreightWaves, The Loadstar ...) + Google News RSS + Bing News RSS searches.
 *  - Search: Google News RSS + Bing News RSS (any keyword, any country) and, optionally, NewsAPI.org / GNews with a key in .env.
 *  - Photos: from the feed itself, otherwise the article page's og:image. No cartoons / illustrations are used.
 * Cached for a few minutes, so every visit (and `php artisan news:refresh`, scheduled every 15 minutes) shows the latest news.
 */
return [
    'per_page' => 12,
    'cache_minutes' => (int) env('NEWS_CACHE_MINUTES', 10),
    'timeout' => (int) env('NEWS_TIMEOUT', 8),
    'photo_candidates' => (int) env('NEWS_PHOTO_CANDIDATES', 48),   // how many newest items are checked for a photo
    'user_agent' => env('NEWS_USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36'),
    'newsapi_key' => env('NEWS_API_KEY'),   // https://newsapi.org  (optional)
    'gnews_key' => env('GNEWS_API_KEY'),    // https://gnews.io     (optional)

    // set = which feed list is used ('id' = Indonesian publishers, 'en' = international publishers)
    'regions' => [
        'id' => ['label' => 'Indonesia', 'set' => 'id', 'hl' => 'id', 'gl' => 'ID', 'ceid' => 'ID:id', 'cc' => 'ID', 'lang' => 'id'],
        'global' => ['label' => 'International (English)', 'set' => 'en', 'hl' => 'en-US', 'gl' => 'US', 'ceid' => 'US:en', 'cc' => 'US', 'lang' => 'en'],
        'uk' => ['label' => 'United Kingdom', 'set' => 'en', 'hl' => 'en-GB', 'gl' => 'GB', 'ceid' => 'GB:en', 'cc' => 'GB', 'lang' => 'en'],
        'au' => ['label' => 'Australia', 'set' => 'en', 'hl' => 'en-AU', 'gl' => 'AU', 'ceid' => 'AU:en', 'cc' => 'AU', 'lang' => 'en'],
        'in' => ['label' => 'India', 'set' => 'en', 'hl' => 'en-IN', 'gl' => 'IN', 'ceid' => 'IN:en', 'cc' => 'IN', 'lang' => 'en'],
        'sg' => ['label' => 'Singapore', 'set' => 'en', 'hl' => 'en-SG', 'gl' => 'SG', 'ceid' => 'SG:en', 'cc' => 'SG', 'lang' => 'en'],
    ],

    'ranges' => ['any' => 'Any time', 'day' => 'Today (24 h)', 'week' => 'Past week', 'month' => 'Past month', 'year' => 'Past year'],

    'categories' => [
        'top' => ['label' => 'Terbaru', 'icon' => '🔥', 'google_top' => true,
            'query' => ['id' => 'berita terbaru hari ini', 'en' => 'breaking news'],
            'feeds' => [
                'id' => [['Antara News', 'https://www.antaranews.com/rss/terkini.xml'], ['CNN Indonesia', 'https://www.cnnindonesia.com/rss'], ['detikcom', 'https://rss.detik.com/index.php/detikcom'], ['CNBC Indonesia', 'https://www.cnbcindonesia.com/news/rss']],
                'en' => [['BBC News', 'https://feeds.bbci.co.uk/news/rss.xml'], ['Al Jazeera', 'https://www.aljazeera.com/xml/rss/all.xml'], ['The Guardian', 'https://www.theguardian.com/world/rss'], ['NPR', 'https://feeds.npr.org/1001/rss.xml']],
            ]],
        'politik' => ['label' => 'Politik', 'icon' => '🏛️',
            'query' => ['id' => 'politik OR presiden OR DPR OR pemilu OR menteri', 'en' => 'politics OR president OR election OR parliament'],
            'feeds' => [
                'id' => [['Antara Politik', 'https://www.antaranews.com/rss/politik.xml'], ['CNN Indonesia Nasional', 'https://www.cnnindonesia.com/nasional/rss']],
                'en' => [['BBC Politics', 'https://feeds.bbci.co.uk/news/politics/rss.xml'], ['The Guardian Politics', 'https://www.theguardian.com/politics/rss'], ['NPR Politics', 'https://feeds.npr.org/1014/rss.xml']],
            ]],
        'ekonomi' => ['label' => 'Ekonomi', 'icon' => '📈',
            'query' => ['id' => 'ekonomi OR rupiah OR inflasi OR saham OR bisnis', 'en' => 'economy OR inflation OR stocks OR business OR markets'],
            'feeds' => [
                'id' => [['Antara Ekonomi', 'https://www.antaranews.com/rss/ekonomi.xml'], ['CNN Indonesia Ekonomi', 'https://www.cnnindonesia.com/ekonomi/rss'], ['CNBC Indonesia', 'https://www.cnbcindonesia.com/market/rss']],
                'en' => [['BBC Business', 'https://feeds.bbci.co.uk/news/business/rss.xml'], ['The Guardian Business', 'https://www.theguardian.com/uk/business/rss'], ['NPR Business', 'https://feeds.npr.org/1006/rss.xml']],
            ]],
        'dunia' => ['label' => 'Dunia / Internasional', 'icon' => '🌍',
            'query' => ['id' => 'internasional OR dunia OR perang OR PBB', 'en' => 'world news OR international OR war OR United Nations'],
            'feeds' => [
                'id' => [['Antara Dunia', 'https://www.antaranews.com/rss/dunia.xml'], ['CNN Indonesia Internasional', 'https://www.cnnindonesia.com/internasional/rss']],
                'en' => [['BBC World', 'https://feeds.bbci.co.uk/news/world/rss.xml'], ['Al Jazeera', 'https://www.aljazeera.com/xml/rss/all.xml'], ['The Guardian World', 'https://www.theguardian.com/world/rss'], ['NPR World', 'https://feeds.npr.org/1004/rss.xml']],
            ]],
        'teknologi' => ['label' => 'Teknologi', 'icon' => '💻',
            'query' => ['id' => 'teknologi OR gadget OR AI OR startup', 'en' => 'technology OR AI OR gadgets OR startup'],
            'feeds' => [
                'id' => [['Antara Tekno', 'https://www.antaranews.com/rss/tekno.xml'], ['CNN Indonesia Teknologi', 'https://www.cnnindonesia.com/teknologi/rss']],
                'en' => [['BBC Technology', 'https://feeds.bbci.co.uk/news/technology/rss.xml'], ['The Guardian Technology', 'https://www.theguardian.com/technology/rss'], ['NPR Technology', 'https://feeds.npr.org/1019/rss.xml']],
            ]],
        'olahraga' => ['label' => 'Olahraga', 'icon' => '⚽',
            'query' => ['id' => 'olahraga OR sepak bola OR timnas OR bulutangkis', 'en' => 'sports OR football OR basketball OR tennis'],
            'feeds' => [
                'id' => [['Antara Olahraga', 'https://www.antaranews.com/rss/olahraga.xml'], ['CNN Indonesia Olahraga', 'https://www.cnnindonesia.com/olahraga/rss']],
                'en' => [['BBC Sport', 'https://feeds.bbci.co.uk/sport/rss.xml'], ['The Guardian Sport', 'https://www.theguardian.com/sport/rss']],
            ]],
        'cargo' => ['label' => 'Cargo / Logistik', 'icon' => '🚢',
            'query' => ['id' => 'logistik OR kargo OR pelabuhan OR kapal OR pengiriman barang OR bandara kargo', 'en' => 'shipping OR freight OR cargo OR port OR logistics OR supply chain'],
            'feeds' => [
                'id' => [['gCaptain', 'https://gcaptain.com/feed/'], ['FreightWaves', 'https://www.freightwaves.com/news/feed'], ['The Loadstar', 'https://theloadstar.com/feed/']],
                'en' => [['gCaptain', 'https://gcaptain.com/feed/'], ['Splash247', 'https://splash247.com/feed/'], ['FreightWaves', 'https://www.freightwaves.com/news/feed'], ['The Loadstar', 'https://theloadstar.com/feed/']],
            ]],
    ],
];
