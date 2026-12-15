<?php

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/Cache.php';

$conn = getDBConnection();
if (!isset($cache) || !($cache instanceof Cache)) {
    $cache = new Cache();
}

require_once __DIR__ . '/includes/news-functions.php';
require_once __DIR__ . '/includes/product-functions.php';
require_once __DIR__ . '/includes/article-functions.php';
require_once __DIR__ . '/includes/faq-functions.php';

ini_set('display_errors', '0');

header('Content-Type: application/xml; charset=UTF-8');

$baseUrl = getBaseUrl(false);
$cacheKey = 'sitemap_xml_' . md5($baseUrl);
$cachedXml = $cache->get($cacheKey, 1800);

if (is_string($cachedXml) && $cachedXml !== '') {
    echo $cachedXml;
    exit;
}

function formatSitemapUrl(string $loc, string $priority = '0.5', string $changefreq = 'monthly', ?string $lastmod = null): string {
    $xml = "  <url>\n";
    $xml .= '    <loc>' . e($loc) . "</loc>\n";
    if ($lastmod && !str_starts_with($lastmod, '0000-00-00')) {
        $ts = strtotime($lastmod);
        if ($ts !== false && $ts > 0) {
            $xml .= '    <lastmod>' . date('Y-m-d', $ts) . "</lastmod>\n";
        }
    }
    $xml .= "    <changefreq>{$changefreq}</changefreq>\n";
    $xml .= "    <priority>{$priority}</priority>\n";
    $xml .= "  </url>\n";
    return $xml;
}

$out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// Статические страницы
$out .= formatSitemapUrl($baseUrl . '/', '1.0', 'daily');
$out .= formatSitemapUrl($baseUrl . '/solutions.php', '0.9', 'weekly');
$out .= formatSitemapUrl($baseUrl . '/products.php', '0.9', 'daily');
$out .= formatSitemapUrl($baseUrl . '/guides.php', '0.8', 'weekly');
$out .= formatSitemapUrl($baseUrl . '/terms.php', '0.7', 'monthly');
$out .= formatSitemapUrl($baseUrl . '/news.php', '0.8', 'daily');
$out .= formatSitemapUrl($baseUrl . '/articles.php', '0.8', 'weekly');
$out .= formatSitemapUrl($baseUrl . '/contacts.php', '0.7', 'monthly');
$out .= formatSitemapUrl($baseUrl . '/faq.php', '0.7', 'weekly');
$out .= formatSitemapUrl($baseUrl . '/privacy.php', '0.3', 'yearly');

// Новости
foreach (getNews($conn) as $item) {
    $out .= formatSitemapUrl(
        $baseUrl . '/news.php?news=' . urlencode((string)$item['slug']),
        '0.7',
        'monthly',
        $item['updated_at'] ?? $item['published_at'] ?? null
    );
}

// Статьи
foreach (getArticles($conn) as $article) {
    $out .= formatSitemapUrl(
        $baseUrl . '/articles.php?article=' . urlencode((string)$article['slug']),
        '0.7',
        'monthly',
        $article['updated_at'] ?? $article['published_at'] ?? null
    );
}

// Категории товаров
foreach (getProductCategories($conn) as $cat) {
    $out .= formatSitemapUrl(
        $baseUrl . '/products.php?category=' . urlencode((string)$cat['slug']),
        '0.8',
        'weekly'
    );
}

// Товары
$resProducts = $conn->query('SELECT slug, updated_at, created_at FROM products WHERE is_active = 1');
if ($resProducts) {
    while ($prod = $resProducts->fetch_assoc()) {
        $out .= formatSitemapUrl(
            $baseUrl . '/products.php?product=' . urlencode((string)$prod['slug']),
            '0.9',
            'weekly',
            $prod['updated_at'] ?: ($prod['created_at'] ?? null)
        );
    }
    $resProducts->free();
}

$out .= '</urlset>';

$cache->set($cacheKey, $out);
echo $out;
