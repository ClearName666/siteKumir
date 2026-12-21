<?php

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config/database.php';

function getContactsByType(mysqli $conn, ?string $type = null): array {
    global $cache;
    $cacheKey = 'contacts_type_' . ($type ? md5($type) : 'all');

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    if ($type !== null && $type !== '') {
        $stmt = $conn->prepare('SELECT * FROM contacts WHERE contact_type = ? AND is_active = 1 ORDER BY sort_order');
        $stmt->bind_param('s', $type);
        $stmt->execute();
        $res = $stmt->get_result();
        $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
    } else {
        $res = $conn->query('SELECT * FROM contacts WHERE is_active = 1 ORDER BY sort_order');
        $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    $cache->set($cacheKey, $data);
    return $data;
}

function getOffices(mysqli $conn): array {
    global $cache;
    $cacheKey = 'offices_all';

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $result = $conn->query('SELECT * FROM offices ORDER BY is_main DESC, sort_order');
    $offices = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    $cache->set($cacheKey, $offices);
    return $offices;
}

function getMainOffice(mysqli $conn): ?array {
    global $cache;
    $cacheKey = 'office_main';

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $result = $conn->query('SELECT * FROM offices WHERE is_main = 1 LIMIT 1');
    $data = $result ? $result->fetch_assoc() : null;

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function getContactIcon(?string $icon): string {
    return match ((string)$icon) {
        'location'   => '📍',
        'email'      => '✉️',
        'support'    => '🛠️',
        'accounting' => '💰',
        'company'    => '🏢',
        'phone'      => '📞',
        'phone-free' => '📞🎯',
        'mobile'     => '📱',
        default      => '📌',
    };
}

function renderContacts(array $contacts): void {
    echo '<div class="contacts-list">';

    foreach ($contacts as $contact) {
        $rawValue = (string)($contact['value'] ?? '');
        $icon = getContactIcon($contact['icon'] ?? '');
        $valueEscaped = e($rawValue);

        echo '<div class="contact-item" data-copy-value="' . $valueEscaped . '" onclick="copyToClipboard(this.dataset.copyValue, this)">';
        echo '<div class="contact-icon">' . $icon . '</div>';
        echo '<div class="contact-content">';
        echo '<h4 class="contact-title">' . e($contact['title'] ?? '') . '</h4>';

        $type = (string)($contact['contact_type'] ?? '');
        if ($type === 'email') {
            echo '<a href="mailto:' . $valueEscaped . '" class="contact-value" onclick="event.stopPropagation();">' . $valueEscaped . '</a>';
        } elseif ($type === 'phone' || $type === 'mobile' || $type === 'phone-free') {
            $phoneNumber = preg_replace('/[^0-9+]/', '', $rawValue) ?? '';
            echo '<a href="tel:' . e($phoneNumber) . '" class="contact-value" onclick="event.stopPropagation();">' . $valueEscaped . '</a>';
        } else {
            echo '<p class="contact-value">' . $valueEscaped . '</p>';
        }

        echo '</div>';
        echo '</div>';
    }

    echo '</div>';
}

function renderOffices(array $offices): void {
    echo '<div class="offices-grid">';

    foreach ($offices as $office) {
        $isMain = !empty($office['is_main']) ? ' main-office' : '';

        echo '<div class="office-card' . $isMain . '">';
        echo '<div class="office-header">';
        echo '<h3 class="office-city">' . e($office['city'] ?? '') . '</h3>';
        if (!empty($office['is_main'])) {
            echo '<span class="office-badge">Главный офис</span>';
        }
        echo '</div>';

        echo '<div class="office-content">';
        echo '<p class="office-address">📍 ' . eMultiline($office['address'] ?? '') . '</p>';

        if (!empty($office['phone'])) {
            $phoneNumber = preg_replace('/[^0-9+]/', '', (string)$office['phone']) ?? '';
            echo '<p class="office-phone">📞 <a href="tel:' . e($phoneNumber) . '">' . e($office['phone']) . '</a></p>';
        }

        if (!empty($office['email'])) {
            echo '<p class="office-email">✉️ <a href="mailto:' . e($office['email']) . '">' . e($office['email']) . '</a></p>';
        }

        if (!empty($office['work_hours'])) {
            echo '<p class="office-hours">🕐 ' . eMultiline($office['work_hours']) . '</p>';
        }
        echo '</div>';
        echo '</div>';
    }

    echo '</div>';
}

function renderFAQ(array $faqItems, bool $collapsible = true): void {
    echo '<div class="faq-list">';

    foreach ($faqItems as $index => $item) {
        $itemId = 'faq-item-' . (int)$index;
        $rawAnswer = (string)($item['answer'] ?? '');
        if ($rawAnswer !== '' && strip_tags($rawAnswer) === $rawAnswer) {
            $formattedAnswer = eMultiline($rawAnswer);
        } else {
            $formattedAnswer = preg_replace('/(^|[\s.,!?;:»"])\/n(?=\s|$|[А-ЯЁ«"(])/u', '$1<br>', $rawAnswer) ?? $rawAnswer;
        }

        echo '<div class="faq-item">';

        if ($collapsible) {
            echo '<input type="checkbox" id="' . $itemId . '" class="faq-toggle">';
            echo '<label for="' . $itemId . '" class="faq-question">';
            echo '<span class="faq-icon">❓</span>';
            echo '<span>' . eMultiline($item['question'] ?? '') . '</span>';
            echo '<span class="faq-arrow">▼</span>';
            echo '</label>';

            echo '<div class="faq-answer">';
            echo '<div class="faq-answer-content">';
            echo $formattedAnswer;
            echo '</div>';
            echo '</div>';
        } else {
            echo '<div class="faq-question-static">';
            echo '<span class="faq-icon">❓</span>';
            echo '<strong>' . eMultiline($item['question'] ?? '') . '</strong>';
            echo '</div>';

            echo '<div class="faq-answer-static">';
            echo $formattedAnswer;
            echo '</div>';
        }

        echo '</div>';
    }

    echo '</div>';
}

function saveFeedback(mysqli $conn, string $name, string $email, string $phone, string $subject, string $message): bool {
    $cleanName    = safeSubstr(cleanText($name), 0, 150);
    $cleanEmail   = safeSubstr(cleanText($email), 0, 150);
    $cleanPhone   = safeSubstr(cleanText($phone), 0, 50);
    $cleanSubject = safeSubstr(cleanText($subject), 0, 100);
    $cleanMessage = safeSubstr(cleanText($message), 0, 4000);

    if ($cleanName === '' || $cleanEmail === '' || $cleanMessage === '') {
        return false;
    }
    if (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }

    $stmt = $conn->prepare('INSERT INTO feedback (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('sssss', $cleanName, $cleanEmail, $cleanPhone, $cleanSubject, $cleanMessage);
    $result = $stmt->execute();
    $stmt->close();

    return $result;
}
