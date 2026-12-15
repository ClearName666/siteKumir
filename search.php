<?php

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Метод не поддерживается'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!checkRateLimit('public_search', 60, 60)) {
    http_response_code(429);
    echo json_encode(['status' => 'error', 'message' => 'Слишком много поисковых запросов. Подождите минуту.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawQuery = cleanText($_GET['q'] ?? '');
$queryLen = utf8Length($rawQuery);

if ($queryLen < 2) {
    echo json_encode(['status' => 'success', 'query' => $rawQuery, 'results' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($queryLen > 80) {
    $rawQuery = safeSubstr($rawQuery, 0, 80);
}

$conn = getDBConnection();
$escapedLike = '%' . strtr($rawQuery, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
$results = [];

// 1. Категории продукции
$stmt = $conn->prepare(
    "SELECT name, description, slug
     FROM product_categories
     WHERE is_active = 1
       AND (name LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')
     ORDER BY sort_order ASC
     LIMIT 5"
);
if ($stmt) {
    $stmt->bind_param('ss', $escapedLike, $escapedLike);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $results[] = [
                'type'    => 'Категория',
                'title'   => (string)($row['name'] ?? ''),
                'snippet' => truncatePlainText((string)($row['description'] ?? ''), 120),
                'url'     => '/products.php?category=' . urlencode((string)($row['slug'] ?? '')),
            ];
        }
        $res->free();
    }
    $stmt->close();
}

// 2. Продукция и оборудование (только в активных категориях, чтобы исключить 404)
$stmt = $conn->prepare(
    "SELECT p.name, p.description, p.full_description, p.slug, c.name AS category_name
     FROM products p
     INNER JOIN product_categories c ON p.category_id = c.id
     WHERE p.is_active = 1
       AND c.is_active = 1
       AND (p.name LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!' OR p.full_description LIKE ? ESCAPE '!')
     ORDER BY p.sort_order ASC
     LIMIT 6"
);
if ($stmt) {
    $stmt->bind_param('sss', $escapedLike, $escapedLike, $escapedLike);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rawDesc = (string)($row['description'] ?: ($row['full_description'] ?? ''));
            $results[] = [
                'type'    => 'Продукция · ' . (string)($row['category_name'] ?? ''),
                'title'   => (string)($row['name'] ?? ''),
                'snippet' => truncatePlainText($rawDesc, 120),
                'url'     => '/products.php?product=' . urlencode((string)($row['slug'] ?? '')),
            ];
        }
        $res->free();
    }
    $stmt->close();
}

// 3. Статьи
$stmt = $conn->prepare(
    "SELECT title, excerpt, content, slug
     FROM articles
     WHERE is_published = 1
       AND (published_at IS NULL OR published_at <= NOW())
       AND (title LIKE ? ESCAPE '!' OR excerpt LIKE ? ESCAPE '!' OR content LIKE ? ESCAPE '!')
     ORDER BY published_at DESC, created_at DESC
     LIMIT 4"
);
if ($stmt) {
    $stmt->bind_param('sss', $escapedLike, $escapedLike, $escapedLike);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rawDesc = (string)($row['excerpt'] ?: ($row['content'] ?? ''));
            $results[] = [
                'type'    => 'Статья',
                'title'   => (string)($row['title'] ?? ''),
                'snippet' => truncatePlainText($rawDesc, 120),
                'url'     => '/articles.php?article=' . urlencode((string)($row['slug'] ?? '')),
            ];
        }
        $res->free();
    }
    $stmt->close();
}

// 4. Новости
$stmt = $conn->prepare(
    "SELECT title, excerpt, content, slug
     FROM news
     WHERE is_published = 1
       AND (published_at IS NULL OR published_at <= NOW())
       AND (title LIKE ? ESCAPE '!' OR excerpt LIKE ? ESCAPE '!' OR content LIKE ? ESCAPE '!')
     ORDER BY published_at DESC
     LIMIT 4"
);
if ($stmt) {
    $stmt->bind_param('sss', $escapedLike, $escapedLike, $escapedLike);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rawDesc = (string)($row['excerpt'] ?: ($row['content'] ?? ''));
            $results[] = [
                'type'    => 'Новость',
                'title'   => (string)($row['title'] ?? ''),
                'snippet' => truncatePlainText($rawDesc, 120),
                'url'     => '/news.php?news=' . urlencode((string)($row['slug'] ?? '')),
            ];
        }
        $res->free();
    }
    $stmt->close();
}

// 5. Вопросы и сотрудничество (строго is_active = 1, без неотмодерированных обращений)
$stmt = $conn->prepare(
    "SELECT question, answer, category
     FROM faq
     WHERE is_active = 1
       AND (question LIKE ? ESCAPE '!' OR answer LIKE ? ESCAPE '!')
     ORDER BY sort_order ASC
     LIMIT 4"
);
if ($stmt) {
    $stmt->bind_param('ss', $escapedLike, $escapedLike);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cat = trim((string)($row['category'] ?? ''));
            $faqUrl = $cat !== '' ? ('/faq.php?category=' . urlencode($cat)) : '/faq.php';
            $results[] = [
                'type'    => 'Вопросы и ответы',
                'title'   => truncatePlainText((string)($row['question'] ?? ''), 100),
                'snippet' => truncatePlainText((string)($row['answer'] ?? ''), 120),
                'url'     => $faqUrl,
            ];
        }
        $res->free();
    }
    $stmt->close();
}

// 6. Готовые решения под ключ (/solutions.php)
$needleLower = utf8ToLower($rawQuery);
$solutionsAdded = 0;
foreach (getTurnkeySolutions($conn) as $solRow) {
    if ($solutionsAdded >= 3) {
        break;
    }
    $solTitle = (string)($solRow['title'] ?? '');
    $solSummary = trim(implode(' · ', array_filter([
        'Оборудование ' . trim((string)($solRow['equipment_note'] ?? '')),
        'Монтаж ' . trim((string)($solRow['install_note'] ?? '')),
        'Сервис ' . trim((string)($solRow['service_note'] ?? '')),
        trim((string)($solRow['price_label'] ?? '')),
    ])));
    if (str_contains(utf8ToLower($solTitle . ' ' . $solSummary), $needleLower)) {
        $solId = (int)($solRow['id'] ?? 0);
        $results[] = [
            'type'    => 'Готовое решение',
            'title'   => $solTitle,
            'snippet' => truncatePlainText($solSummary, 120),
            'url'     => $solId > 0 ? ('/solutions.php?solution=' . $solId) : '/solutions.php',
        ];
        $solutionsAdded++;
    }
}

// 7. Руководства и инструкции (/guides.php)
$guidesAdded = 0;
foreach (getSetupGuides($conn) as $gRow) {
    if ($guidesAdded >= 4) {
        break;
    }
    $gTitle = (string)($gRow['title'] ?? '');
    $gSub = (string)($gRow['subtitle'] ?? '');
    $gSteps = (string)($gRow['steps_text'] ?? '');
    if (str_contains(utf8ToLower($gTitle . ' ' . $gSub . ' ' . $gSteps), $needleLower)) {
        $gId = (int)($gRow['id'] ?? 0);
        $results[] = [
            'type'    => 'Руководство',
            'title'   => $gTitle,
            'snippet' => truncatePlainText($gSub !== '' ? $gSub : $gSteps, 120),
            'url'     => $gId > 0 ? ('/guides.php?guide=' . $gId) : '/guides.php',
        ];
        $guidesAdded++;
    }
}

// 8. Справочник терминов (/#sec-terms или /terms.php)
$termsOnHome = ((int)getSetting($conn, 'terms_section_view', 1) === 1);
$termsAdded = 0;
foreach (getGlossaryTerms($conn) as $tRow) {
    if ($termsAdded >= 4) {
        break;
    }
    $tName = (string)($tRow['term'] ?? '');
    $tDef = (string)($tRow['definition'] ?? '');
    if (str_contains(utf8ToLower($tName . ' ' . $tDef), $needleLower)) {
        $tId = (int)($tRow['id'] ?? 0);
        $termUrl = $termsOnHome
            ? ($tId > 0 ? ('/?term=' . $tId . '#sec-terms') : '/#sec-terms')
            : ($tId > 0 ? ('/terms.php?term=' . $tId) : '/terms.php');
        $results[] = [
            'type'    => 'Справочник терминов',
            'title'   => $tName,
            'snippet' => truncatePlainText($tDef, 120),
            'url'     => $termUrl,
        ];
        $termsAdded++;
    }
}

echo json_encode([
    'status'  => 'success',
    'query'   => $rawQuery,
    'results' => $results,
], JSON_UNESCAPED_UNICODE);
