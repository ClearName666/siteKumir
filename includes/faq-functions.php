<?php

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config/database.php';

function getFAQ(mysqli $conn, ?string $category = null, ?int $limit = null): array {
    global $cache;
    $category = $category !== null ? trim($category) : null;
    if ($category === '') {
        $category = null;
    }

    $cacheKey = 'faq_public_' . ($category !== null ? md5($category) : 'all') . '_lim' . ($limit ?? 0);
    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $sql = 'SELECT * FROM faq WHERE is_active = 1';
    $types = '';
    $params = [];

    if ($category !== null) {
        $sql .= ' AND category = ?';
        $types .= 's';
        $params[] = $category;
    }

    $sql .= ' ORDER BY sort_order';

    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ?';
        $types .= 'i';
        $params[] = max(1, $limit);
    }

    if ($types !== '') {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        $faq = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
    } else {
        $res = $conn->query($sql);
        $faq = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    $cache->set($cacheKey, $faq);
    return $faq;
}

function getFAQCategories(mysqli $conn): array {
    global $cache;
    $cacheKey = 'faq_categories_list';

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $result = $conn->query('SELECT DISTINCT category FROM faq WHERE category IS NOT NULL AND category != \'\' AND is_active = 1 ORDER BY category');
    $categories = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row['category'];
        }
        $result->free();
    }

    $cache->set($cacheKey, $categories);
    return $categories;
}

function addFAQQuestion(mysqli $conn, string $name, string $email, string $category, string $question): bool {
    global $cache;

    $cleanName     = safeSubstr(cleanText($name), 0, 150);
    $cleanEmail    = safeSubstr(cleanText($email), 0, 150);
    $cleanCategory = safeSubstr(cleanText($category ?: 'Общее'), 0, 100);
    $cleanQuestion = safeSubstr(cleanText($question), 0, 3000);

    if ($cleanName === '' || $cleanEmail === '' || $cleanQuestion === '') {
        return false;
    }
    if (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }

    $fullQuestion = "От: {$cleanName} ({$cleanEmail})\nВопрос: {$cleanQuestion}";
    $isActive = 0;
    $sortOrder = 0;

    $stmt = $conn->prepare('INSERT INTO faq (question, category, sort_order, is_active, created_at) VALUES (?, ?, ?, ?, NOW())');
    $stmt->bind_param('ssii', $fullQuestion, $cleanCategory, $sortOrder, $isActive);
    $res = $stmt->execute();
    $stmt->close();

    if ($res) {
        $cache->deleteByPrefix('admin_faq_');
        $cache->deleteByPrefix('faq_public_');
        $cache->delete('faq_categories_list');
    }

    return $res;
}
