<?php

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config/database.php';

function getArticles(mysqli $conn, ?int $limit = null, int $offset = 0): array {
    global $cache;
    $cacheKey = 'articles_list_v2_limit_' . ($limit ?? 'all') . '_off_' . max(0, $offset);

    $cached = $cache->get($cacheKey, 60);
    if (is_array($cached)) {
        return $cached;
    }

    $sql = 'SELECT * FROM articles WHERE is_published = 1 '
         . 'AND (published_at IS NULL OR published_at <= NOW()) '
         . 'ORDER BY published_at DESC, created_at DESC, id DESC';

    if ($limit !== null) {
        $safeLimit = max(1, $limit);
        $safeOffset = max(0, $offset);
        $stmt = $conn->prepare($sql . ' LIMIT ? OFFSET ?');
        $stmt->bind_param('ii', $safeLimit, $safeOffset);
        $stmt->execute();
        $res = $stmt->get_result();
        $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
    } else {
        $res = $conn->query($sql);
        $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    $cache->set($cacheKey, $data);
    return $data;
}

/** Для поиска по всем темам достаточно заголовков и коротких анонсов. */
function getArticleCards(mysqli $conn): array {
    global $cache;
    $key = 'articles_cards';
    $cards = $cache->get($key, 60);
    if (is_array($cards)) {
        return $cards;
    }
    $sql = "SELECT slug, title, image_path, published_at, created_at, topic,
                   COALESCE(NULLIF(TRIM(excerpt), ''), LEFT(content, 1500)) AS excerpt
            FROM articles WHERE is_published = 1 AND (published_at IS NULL OR published_at <= NOW())
            ORDER BY published_at DESC, created_at DESC, id DESC";
    $result = $conn->query($sql);
    if (!$result) {
        // Поддержка баз до добавления столбца topic.
        return preparePublicationCards(getArticles($conn));
    }
    $cards = preparePublicationCards($result->fetch_all(MYSQLI_ASSOC));
    $cache->set($key, $cards);
    return $cards;
}

function getArticleBySlug(mysqli $conn, string $slug): ?array {
    global $cache;
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }

    $cacheKey = 'article_slug_v2_' . md5($slug);
    $cached = $cache->get($cacheKey, 60);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM articles WHERE slug = ? AND is_published = 1 AND (published_at IS NULL OR published_at <= NOW()) LIMIT 1');
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function getArticlesCount(mysqli $conn): int {
    global $cache;
    $cacheKey = 'articles_list_v2_count';

    $cached = $cache->get($cacheKey, 60);
    if ($cached !== null) {
        return (int)$cached;
    }

    $result = $conn->query('SELECT COUNT(*) AS count FROM articles WHERE is_published = 1 AND (published_at IS NULL OR published_at <= NOW())');
    $row = $result ? $result->fetch_assoc() : null;
    $count = (int)($row['count'] ?? 0);

    $cache->set($cacheKey, $count);
    return $count;
}

function getPopularArticles(mysqli $conn, int $limit = 3): array {
    $safeLimit = max(1, $limit);
    $stmt = $conn->prepare('SELECT * FROM articles WHERE is_published = 1 AND (published_at IS NULL OR published_at <= NOW()) ORDER BY views DESC LIMIT ?');
    $stmt->bind_param('i', $safeLimit);
    $stmt->execute();
    $result = $stmt->get_result();
    $articles = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $articles;
}

function renderArticleCards(array $articles, int $columns = 3): void {
    $cols = max(1, min(6, $columns));
    echo '<div class="articles-grid" style="grid-template-columns: repeat(' . $cols . ', 1fr);">';

    foreach ($articles as $article) {
        $slug = urlencode((string)($article['slug'] ?? ''));
        echo '<article class="article-card">';
        echo '<a href="/articles.php?article=' . e($slug) . '" class="article-link">';

        if (!empty($article['image_path'])) {
            echo '<div class="article-image">';
            echo '<img src="' . e(sanitizeUrl($article['image_path'], '')) . '" alt="' . e($article['title'] ?? '') . '" loading="lazy">';
            echo '</div>';
        }

        echo '<div class="article-content">';
        echo '<h3 class="article-title">' . e($article['title'] ?? '') . '</h3>';

        if (!empty($article['excerpt'])) {
            echo '<p class="article-excerpt">' . e($article['excerpt']) . '</p>';
        }

        echo '<div class="article-meta">';
        if (!empty($article['author'])) {
            echo '<span class="article-author">' . e($article['author']) . '</span>';
        }
        if (!empty($article['published_at'])) {
            $ts = strtotime((string)$article['published_at']);
            if ($ts !== false) {
                echo '<span class="article-date">' . date('d.m.Y', $ts) . '</span>';
            }
        }
        echo '</div>';
        echo '</div>';
        echo '</a>';
        echo '</article>';
    }

    echo '</div>';
}

function incrementArticleViews(mysqli $conn, int $articleId): void {
    $stmt = $conn->prepare('UPDATE articles SET views = views + 1 WHERE id = ?');
    $stmt->bind_param('i', $articleId);
    $stmt->execute();
    $stmt->close();
}

function articleExists(mysqli $conn, string $slug): bool {
    $stmt = $conn->prepare('SELECT 1 FROM articles WHERE slug = ? AND is_published = 1 AND (published_at IS NULL OR published_at <= NOW()) LIMIT 1');
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $res = $stmt->get_result();
    $exists = $res && $res->num_rows > 0;
    $stmt->close();

    return $exists;
}

function getActualViews(mysqli $conn, int $articleId): int {
    $stmt = $conn->prepare('SELECT views FROM articles WHERE id = ?');
    $stmt->bind_param('i', $articleId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    return (int)($row['views'] ?? 0);
}
