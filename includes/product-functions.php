<?php

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config/database.php';

function getProductCategories(mysqli $conn): array {
    global $cache;
    $cacheKey = 'categories_public_all';

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $result = $conn->query('SELECT * FROM product_categories WHERE is_active = 1 ORDER BY sort_order');
    $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    $cache->set($cacheKey, $data);
    return $data;
}

function getCategoryBySlug(mysqli $conn, string $slug): ?array {
    global $cache;
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }

    $cacheKey = 'categories_slug_' . md5($slug);
    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM product_categories WHERE slug = ? AND is_active = 1 LIMIT 1');
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if ($row) {
        $cache->set($cacheKey, $row);
    }
    return $row ?: null;
}

function getProductsByCategory(mysqli $conn, int $categoryId, ?int $limit = null): array {
    global $cache;
    $cacheKey = 'products_cat_' . $categoryId . '_lim_' . ($limit ?? 'all');

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM products p
            JOIN product_categories c ON p.category_id = c.id
            WHERE p.category_id = ? AND p.is_active = 1 AND c.is_active = 1
            ORDER BY p.sort_order';

    if ($limit !== null && $limit > 0) {
        $safeLimit = max(1, $limit);
        $stmt = $conn->prepare($sql . ' LIMIT ?');
        $stmt->bind_param('ii', $categoryId, $safeLimit);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $categoryId);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    $cache->set($cacheKey, $data);
    return $data;
}

function getProductBySlug(mysqli $conn, string $slug): ?array {
    global $cache;
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }

    $cacheKey = 'product_single_' . md5($slug);
    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         JOIN product_categories c ON p.category_id = c.id
         WHERE p.slug = ? AND p.is_active = 1 AND c.is_active = 1
         LIMIT 1'
    );
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if ($row) {
        if (!empty($row['specifications'])) {
            $decoded = json_decode((string)$row['specifications'], true);
            $row['specifications_array'] = is_array($decoded) ? $decoded : [];
        }
        $cache->set($cacheKey, $row);
    }

    return $row ?: null;
}

function renderCategoriesGrid(array $categories): void {
    echo '<div class="categories-grid">';

    foreach ($categories as $category) {
        $slug = (string)($category['slug'] ?? '');
        echo '<div class="category-card" data-category="' . e($slug) . '">';
        echo '<a href="products.php?category=' . e(urlencode($slug)) . '" class="category-link">';

        if (!empty($category['image_path'])) {
            echo '<div class="category-image">';
            echo '<img src="' . e(sanitizeUrl($category['image_path'], '')) . '" alt="' . e($category['name'] ?? '') . '" loading="lazy">';
            echo '</div>';
        }

        echo '<div class="category-content">';
        echo '<h3 class="category-name">' . e($category['name'] ?? '') . '</h3>';

        if (!empty($category['description'])) {
            echo '<p class="category-description">' . e($category['description']) . '</p>';
        }

        echo '<span class="category-action">Смотреть товары →</span>';
        echo '</div>';
        echo '</a>';
        echo '</div>';
    }

    echo '</div>';
}

function renderProductsGrid(array $products, int $columns = 3): void {
    $cols = max(1, min(6, $columns));
    echo '<div class="products-grid" style="grid-template-columns: repeat(' . $cols . ', 1fr);">';

    foreach ($products as $product) {
        $slug = (string)($product['slug'] ?? '');
        echo '<div class="product-card" data-product="' . e($slug) . '">';
        echo '<a href="products.php?product=' . e(urlencode($slug)) . '" class="product-link">';

        if (!empty($product['image_path'])) {
            echo '<div class="product-image">';
            echo '<img src="' . e(sanitizeUrl($product['image_path'], '')) . '" alt="' . e($product['name'] ?? '') . '" loading="lazy">';
            echo '</div>';
        }

        echo '<div class="product-content">';
        echo '<h3 class="product-name">' . e($product['name'] ?? '') . '</h3>';

        if (!empty($product['description'])) {
            echo '<p class="product-description">' . e($product['description']) . '</p>';
        }

        if (!empty($product['price'])) {
            echo '<div class="product-price">';
            echo number_format((float)$product['price'], 0, '.', ' ') . ' ₽';
            echo '</div>';
        }

        echo '<span class="product-action">Подробнее →</span>';
        echo '</div>';
        echo '</a>';
        echo '</div>';
    }

    echo '</div>';
}

function getRelatedProducts(mysqli $conn, int $productId, int $categoryId, int $limit = 3): array {
    $safeLimit = max(1, $limit);
    $stmt = $conn->prepare(
        'SELECT * FROM products
         WHERE category_id = ? AND id != ? AND is_active = 1
         ORDER BY sort_order LIMIT ?'
    );
    $stmt->bind_param('iii', $categoryId, $productId, $safeLimit);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $products;
}

function addProductRequest(mysqli $conn, array $data): bool {
    $productName = safeSubstr(cleanText($data['product_name'] ?? ''), 0, 255);
    $name        = safeSubstr(cleanText($data['name'] ?? ''), 0, 150);
    $phone       = safeSubstr(cleanText($data['phone'] ?? ''), 0, 50);
    $email       = safeSubstr(cleanText($data['email'] ?? ''), 0, 150);
    $quantity    = max(1, min(100000, (int)($data['quantity'] ?? 1)));
    $message     = safeSubstr(cleanText($data['message'] ?? ''), 0, 2000);

    if ($name === '' || $phone === '') {
        return false;
    }
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }

    $stmt = $conn->prepare(
        'INSERT INTO product_requests (product_name, name, phone, email, quantity, message) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('ssssis', $productName, $name, $phone, $email, $quantity, $message);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}
