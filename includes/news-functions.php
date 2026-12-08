<?php

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config/database.php';

function getNews(mysqli $conn, ?int $limit = null, int $offset = 0): array {
    global $cache;
    $cacheKey = 'news_list_l' . ($limit ?? 'all') . '_o' . max(0, $offset);

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $sql = 'SELECT * FROM news WHERE is_published = 1 ORDER BY published_at DESC';
    if ($limit !== null) {
        $safeLimit = max(1, $limit);
        $safeOffset = max(0, $offset);
        $stmt = $conn->prepare($sql . ' LIMIT ? OFFSET ?');
        $stmt->bind_param('ii', $safeLimit, $safeOffset);
        $stmt->execute();
        $res = $stmt->get_result();
        $news = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
    } else {
        $res = $conn->query($sql);
        $news = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    $cache->set($cacheKey, $news);
    return $news;
}

function getNewsBySlug(mysqli $conn, string $slug): ?array {
    global $cache;
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }

    $cacheKey = 'news_single_' . md5($slug);
    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM news WHERE slug = ? AND is_published = 1 LIMIT 1');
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

function getNewsCount(mysqli $conn): int {
    global $cache;
    $cacheKey = 'news_count_published';

    $cached = $cache->get($cacheKey);
    if ($cached !== null) {
        return (int)$cached;
    }

    $result = $conn->query('SELECT COUNT(*) AS count FROM news WHERE is_published = 1');
    $row = $result ? $result->fetch_assoc() : null;
    $count = (int)($row['count'] ?? 0);

    $cache->set($cacheKey, $count);
    return $count;
}

function getLatestNews(mysqli $conn, int $limit = 3): array {
    global $cache;
    $safeLimit = max(1, $limit);
    $cacheKey = 'news_latest_' . $safeLimit;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM news WHERE is_published = 1 ORDER BY published_at DESC LIMIT ?');
    $stmt->bind_param('i', $safeLimit);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    $cache->set($cacheKey, $data);
    return $data;
}

function incrementNewsViews(mysqli $conn, int $newsId): void {
    $stmt = $conn->prepare('UPDATE news SET views = views + 1 WHERE id = ?');
    $stmt->bind_param('i', $newsId);
    $stmt->execute();
    $stmt->close();
}

function renderNewsCards(array $newsItems, int $columns = 3, bool $stacked = true): void {
    $className = $stacked ? 'news-card-stack' : 'news-card-grid';
    $cols = max(1, min(6, $columns));

    echo '<div class="news-grid" style="grid-template-columns: repeat(' . $cols . ', 1fr);">';

    foreach ($newsItems as $index => $item) {
        echo '<article class="' . $className . '" data-index="' . (int)$index . '">';
        echo '<a href="?news=' . e(urlencode((string)($item['slug'] ?? ''))) . '" class="news-link" aria-label="Читать новость: ' . e($item['title'] ?? '') . '">';

        if (!empty($item['image_path'])) {
            echo '<div class="news-image-container">';
            echo '<img src="' . e(sanitizeUrl($item['image_path'], '')) . '" alt="' . e($item['title'] ?? '') . '" loading="lazy">';
            echo '</div>';
        }

        echo '<div class="news-content">';

        if (!empty($item['published_at'])) {
            $ts = strtotime((string)$item['published_at']);
            if ($ts !== false) {
                echo '<div class="news-date">';
                echo '<span class="date-icon">📅</span>';
                echo '<time datetime="' . date('Y-m-d', $ts) . '">' . date('d.m.Y', $ts) . '</time>';
                echo '</div>';
            }
        }

        echo '<h3 class="news-title">' . e($item['title'] ?? '') . '</h3>';

        if (!empty($item['excerpt'])) {
            echo '<p class="news-excerpt">' . e($item['excerpt']) . '</p>';
        }

        echo '<div class="news-meta">';
        if (!empty($item['author'])) {
            echo '<span class="news-author">' . e($item['author']) . '</span>';
        }
        echo '<span class="read-more">Подробнее →</span>';
        echo '</div>';

        echo '</div>';
        echo '</a>';
        echo '</article>';
    }

    echo '</div>';
}

function renderNewsPagination(int $currentPage, int $totalPages, string $baseUrl = 'news.php'): void {
    if ($totalPages <= 1) {
        return;
    }

    $safeBase = e($baseUrl);
    echo '<div class="pagination">';

    if ($currentPage > 1) {
        echo '<a href="' . $safeBase . '?page=' . ($currentPage - 1) . '" class="page-link prev">← Назад</a>';
    }

    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);

    if ($start > 1) {
        echo '<a href="' . $safeBase . '?page=1" class="page-link">1</a>';
        if ($start > 2) {
            echo '<span class="page-dots">...</span>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        $activeClass = ($i === $currentPage) ? ' active' : '';
        echo '<a href="' . $safeBase . '?page=' . $i . '" class="page-link' . $activeClass . '">' . $i . '</a>';
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            echo '<span class="page-dots">...</span>';
        }
        echo '<a href="' . $safeBase . '?page=' . $totalPages . '" class="page-link">' . $totalPages . '</a>';
    }

    if ($currentPage < $totalPages) {
        echo '<a href="' . $safeBase . '?page=' . ($currentPage + 1) . '" class="page-link next">Вперед →</a>';
    }

    echo '</div>';
}

function getActualNewsViews(mysqli $conn, int $newsId): int {
    $stmt = $conn->prepare('SELECT views FROM news WHERE id = ?');
    $stmt->bind_param('i', $newsId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    return (int)($row['views'] ?? 0);
}
