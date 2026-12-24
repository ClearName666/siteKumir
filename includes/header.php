<?php
require_once __DIR__ . '/security.php';
initSecureSession();

$isAdmin = !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_token']);
$headerLogoPath = sanitizeAssetPath((string)getSetting($conn, 'logo_path', ''));
$useVectorBrandEmblem = shouldUseDefaultKumirEmblem($headerLogoPath);
$headerCompanyName = trim((string)getSetting($conn, 'company_name', 'НТЦ КУМИР')) ?: 'НТЦ КУМИР';
$headerPhone = (string)getSetting($conn, 'phone', '');
$headerPhoneHref = preg_replace('/[^0-9+]/', '', $headerPhone) ?? '';
$allMenuItems = getMenuItems($conn);

// Если секция на главной отключена в админке, перенаправляем её якорные ссылки на соответствующие страницы
$hdrShowAdv = ((int)getSetting($conn, 'advantages_of_our_system_view', 1) === 1);
$hdrShowCoop = ((int)getSetting($conn, 'cooperation_section_view', 1) === 1);
$hdrShowArt = ((int)getSetting($conn, 'articles_section_view', 1) === 1);
$hdrShowTerms = ((int)getSetting($conn, 'terms_section_view', 1) === 1);
$hdrShowContacts = ((int)getSetting($conn, 'contacts_section_view', 1) === 1);

$filteredMenuItems = [];
foreach ($allMenuItems as $mRow) {
    $u = trim((string)($mRow['url'] ?? ''));
    $t = trim((string)($mRow['title'] ?? ''));
    if (!$hdrShowAdv && str_contains($u, '#sec-advantages')) {
        continue;
    }
    if (!$hdrShowCoop && str_contains($u, '#sec-cooperation')) {
        continue;
    }
    if (!$hdrShowArt && str_contains($u, '#sec-articles')) {
        $mRow['url'] = '/articles.php';
    }
    if (!$hdrShowTerms && str_contains($u, '#sec-terms')) {
        $mRow['url'] = '/terms.php';
    }
    if (!$hdrShowContacts && str_contains($u, '#sec-contacts')) {
        $mRow['url'] = '/contacts.php';
    }
    if (str_contains($u, 'faq.php') && in_array($t, ['Вопросы и ответы', 'Вопросы и сотрудничество'], true)) {
        $mRow['title'] = 'Вопрос/ответ';
    }
    if (str_contains($u, '#sec-contacts') && $t === 'Контакты и регионы') {
        $mRow['title'] = 'Контакты';
    }
    $filteredMenuItems[] = $mRow;
}

$menuTree = buildPublicMenuTree($filteredMenuItems);
$currentRequestUri = (string)($_SERVER['REQUEST_URI'] ?? '/index.php');

renderGlobalBackgroundLayer($conn);
?>

<header class="main-header" id="siteHeader">
    <div class="header-container">
        <div class="header-content">
            <!-- Левый фирменный блок: Эмблема КУМИР | НТЦ КУМИР -->
            <a href="/index.php" class="header-brand" aria-label="<?= e($headerCompanyName) ?> — на главную">
                <span class="header-brand__emblem">
                    <?php if ($useVectorBrandEmblem): ?>
                        <?= renderKumirBrandSvg('header-kumir-svg') ?>
                    <?php else: ?>
                        <img src="/<?= e($headerLogoPath) ?>" alt="<?= e($headerCompanyName) ?>">
                    <?php endif; ?>
                </span>
                <span class="header-brand__divider" aria-hidden="true"></span>
                <span class="header-brand__name"><?= e($headerCompanyName) ?></span>
            </a>

            <!-- Центральное навигационное меню (управляется через админ-панель menu.php) -->
            <nav class="main-nav" aria-label="Основная навигация">
                <?php foreach ($menuTree as $item):
                    $itemTitle = (string)($item['title'] ?? '');
                    $rawItemUrl = trim((string)($item['url'] ?? '#'));
                    $itemUrl = sanitizeUrl($rawItemUrl, '#');
                    $children = (!empty($item['children']) && is_array($item['children'])) ? $item['children'] : [];
                    $hasChildren = count($children) > 0;
                    $isActiveBranch = isMenuBranchActive($item, $currentRequestUri);
                    $isPlaceholderUrl = ($rawItemUrl === '' || $rawItemUrl === '#');
                ?>
                    <?php if ($hasChildren): ?>
                        <div class="nav-item has-dropdown<?= $isActiveBranch ? ' is-active' : '' ?>">
                            <div class="nav-item__head">
                                <?php if ($isPlaceholderUrl): ?>
                                    <button type="button"
                                            class="nav-link nav-dropdown-trigger"
                                            aria-expanded="false"
                                            aria-haspopup="true">
                                        <span><?= e($itemTitle) ?></span>
                                        <svg class="nav-chevron" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                            <path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                <?php else: ?>
                                    <a href="<?= e($itemUrl) ?>" class="nav-link<?= $isActiveBranch ? ' is-active' : '' ?>">
                                        <span><?= e($itemTitle) ?></span>
                                    </a>
                                    <button type="button"
                                            class="nav-chevron-btn"
                                            aria-label="Подменю раздела «<?= e($itemTitle) ?>»"
                                            aria-expanded="false"
                                            aria-haspopup="true">
                                        <svg class="nav-chevron" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                            <path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div class="dropdown-menu" role="menu">
                                <?php foreach ($children as $child):
                                    $childTitle = (string)($child['title'] ?? '');
                                    $childUrl = sanitizeUrl((string)($child['url'] ?? '#'), '#');
                                    $isChildExternal = str_starts_with(strtolower($childUrl), 'http://') || str_starts_with(strtolower($childUrl), 'https://');
                                    $isChildActive = isMenuUrlActive($childUrl, $currentRequestUri, true);
                                ?>
                                    <a href="<?= e($childUrl) ?>"
                                       class="dropdown-item<?= $isChildActive ? ' is-active' : '' ?>"
                                       role="menuitem"
                                       <?= $isChildExternal ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                                        <span><?= e($childTitle) ?></span>
                                        <?php if ($isChildExternal): ?>
                                            <svg class="dropdown-item__ext" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                                                <path d="M4.5 9.5L9.5 4.5M9.5 4.5H5.5M9.5 4.5V8.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        <?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="nav-item<?= $isActiveBranch ? ' is-active' : '' ?>">
                            <a href="<?= e($itemUrl) ?>" class="nav-link<?= $isActiveBranch ? ' is-active' : '' ?>">
                                <span><?= e($itemTitle) ?></span>
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <!-- Правая часть: Поиск + Личный кабинет + Админка + Бургер -->
            <div class="header-right">
                <button type="button"
                        class="header-search-btn"
                        id="openSearchBtn"
                        aria-label="Поиск по сайту (Ctrl+K)"
                        title="Поиск по сайту (Ctrl+K)"
                        aria-haspopup="dialog"
                        aria-controls="siteSearchModal">
                    <svg viewBox="0 0 22 22" fill="none" aria-hidden="true">
                        <circle cx="9.8" cy="9.8" r="6.5" stroke="currentColor" stroke-width="1.85"/>
                        <path d="M14.7 14.7L19 19" stroke="currentColor" stroke-width="1.85" stroke-linecap="round"/>
                    </svg>
                </button>

                <a href="https://v4.ntckumir.ru/"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="btn-header-cta">
                    <svg class="btn-header-cta__icon" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                        <circle cx="9" cy="5.8" r="3" stroke="currentColor" stroke-width="1.7"/>
                        <path d="M3.5 15c0-2.6 2.5-4.4 5.5-4.4s5.5 1.8 5.5 4.4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                    </svg>
                    <span>Личный кабинет</span>
                </a>

                <?php if ($isAdmin): ?>
                    <a href="/admin.php" class="btn-admin" title="Панель администратора">
                        <span class="admin-icon" aria-hidden="true">👑</span>
                        <span class="admin-text">Админка</span>
                    </a>
                <?php endif; ?>

                <button type="button"
                        class="mobile-menu-btn"
                        id="mobileMenuBtn"
                        aria-label="Открыть мобильное меню"
                        aria-expanded="false"
                        aria-controls="mobileMenu">
                    <span class="burger-bars" aria-hidden="true"></span>
                </button>
            </div>
        </div>
    </div>
</header>

<!-- Мобильная / планшетная шторка навигации -->
<div class="mobile-menu" id="mobileMenu" aria-hidden="true">
    <nav class="mobile-nav" aria-label="Мобильная навигация">
        <?php foreach ($menuTree as $mIdx => $item):
            $itemTitle = (string)($item['title'] ?? '');
            $rawItemUrl = trim((string)($item['url'] ?? '#'));
            $itemUrl = sanitizeUrl($rawItemUrl, '#');
            $children = (!empty($item['children']) && is_array($item['children'])) ? $item['children'] : [];
            $hasChildren = count($children) > 0;
            $isPlaceholderUrl = ($rawItemUrl === '' || $rawItemUrl === '#');
            $subId = 'mobSubMenu_' . (int)$mIdx;
        ?>
            <div class="mobile-nav-group">
                <?php if ($hasChildren): ?>
                    <div class="mobile-nav-row">
                        <?php if ($isPlaceholderUrl): ?>
                            <button type="button"
                                    class="mobile-nav-link mobile-submenu-toggle"
                                    aria-expanded="false"
                                    aria-controls="<?= e($subId) ?>">
                                <span><?= e($itemTitle) ?></span>
                                <svg class="nav-chevron" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                    <path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>
                        <?php else: ?>
                            <a href="<?= e($itemUrl) ?>" class="mobile-nav-link"><?= e($itemTitle) ?></a>
                            <button type="button"
                                    class="mobile-submenu-btn mobile-submenu-toggle"
                                    aria-label="Развернуть раздел «<?= e($itemTitle) ?>»"
                                    aria-expanded="false"
                                    aria-controls="<?= e($subId) ?>">
                                <svg class="nav-chevron" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                    <path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="mobile-submenu" id="<?= e($subId) ?>" hidden>
                        <?php foreach ($children as $child):
                            $childUrl = sanitizeUrl((string)($child['url'] ?? '#'), '#');
                            $isChildExternal = str_starts_with(strtolower($childUrl), 'http://') || str_starts_with(strtolower($childUrl), 'https://');
                        ?>
                            <a href="<?= e($childUrl) ?>"
                               class="mobile-submenu-link"
                               <?= $isChildExternal ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                                <?= e((string)($child['title'] ?? '')) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <a href="<?= e($itemUrl) ?>" class="mobile-nav-link"><?= e($itemTitle) ?></a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="mobile-contact">
        <?php if ($headerPhone !== ''): ?>
            <a href="tel:<?= e($headerPhoneHref) ?>" class="mobile-phone-link">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" aria-hidden="true">
                    <path fill="currentColor" d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24c1.12.37 2.33.57 3.57.57c.55 0 1 .45 1 1V20c0 .55-.45 1-1 1c-9.39 0-17-7.61-17-17c0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1c0 1.25.2 2.45.57 3.57c.11.35.03.74-.25 1.02z"/>
                </svg>
                <span><?= e($headerPhone) ?></span>
            </a>
        <?php endif; ?>

        <div class="mobile-actions-grid mobile-actions-grid--single">
            <a href="https://v4.ntckumir.ru/" target="_blank" rel="noopener noreferrer" class="mobile-cta-btn">
                Личный кабинет →
            </a>
        </div>

        <?php if ($isAdmin): ?>
            <div class="mobile-admin-btn">
                <a href="/admin.php" class="btn-admin">
                    <span class="admin-icon" aria-hidden="true">👑</span>
                    <span class="admin-text">Панель администратора</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Модальное окно живого поиска по сайту -->
<div class="hdr-modal-backdrop" id="siteSearchModal" role="dialog" aria-modal="true" aria-labelledby="hdrSearchTitle" hidden>
    <div class="hdr-modal hdr-modal--search">
        <div class="hdr-search-bar">
            <svg class="hdr-search-bar__icon" viewBox="0 0 22 22" fill="none" aria-hidden="true">
                <circle cx="9.8" cy="9.8" r="6.5" stroke="currentColor" stroke-width="1.85"/>
                <path d="M14.7 14.7L19 19" stroke="currentColor" stroke-width="1.85" stroke-linecap="round"/>
            </svg>
            <label for="hdr_search_input" class="sr-only" id="hdrSearchTitle">Поиск по сайту НТЦ КУМИР</label>
            <input type="search"
                   id="hdr_search_input"
                   class="hdr-search-bar__input"
                   placeholder="Поиск продукции, решений, статей и ответов..."
                   autocomplete="off"
                   maxlength="80">
            <button type="button" class="hdr-modal__close" data-close-modal="siteSearchModal" aria-label="Закрыть поиск">✕</button>
        </div>
        <div class="hdr-search-results" id="hdr_search_results" aria-live="polite">
            <div class="hdr-search-hint">Введите минимум 2 символа — например: <strong>модем</strong>, <strong>АСКУЭ</strong>, <strong>телеметрия</strong>.</div>
        </div>
    </div>
</div>

<?php if (publicFormsEnabled($conn)): ?>
<!-- Модальное окно быстрой заявки «Оставить заявку» -->
<div class="hdr-modal-backdrop" id="headerRequestModal" role="dialog" aria-modal="true" aria-labelledby="hdrRequestTitle" hidden>
    <div class="hdr-modal hdr-modal--request">
        <div class="hdr-modal__head">
            <div>
                <h2 class="hdr-modal__title" id="hdrRequestTitle">Оставить заявку</h2>
                <p class="hdr-modal__subtitle">Опишите задачу — специалисты НТЦ КУМИР свяжутся с вами</p>
            </div>
            <button type="button" class="hdr-modal__close" data-close-modal="headerRequestModal" aria-label="Закрыть окно заявки">✕</button>
        </div>

        <form id="hdr_req_form" class="hdr-req-form" action="/contacts.php" method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="send_feedback">
            <div class="hdr-honeypot" aria-hidden="true">
                <input type="text" name="website_url" tabindex="-1" autocomplete="off">
            </div>

            <div class="hdr-req-grid">
                <div class="hdr-req-field">
                    <label for="hdr_req_name">Ваше имя *</label>
                    <input type="text" id="hdr_req_name" name="name" placeholder="Иван Иванов" required maxlength="150">
                </div>
                <div class="hdr-req-field">
                    <label for="hdr_req_phone">Телефон</label>
                    <input type="tel" id="hdr_req_phone" name="phone" placeholder="+7 (___) ___-__-__" maxlength="50">
                </div>
            </div>

            <div class="hdr-req-grid">
                <div class="hdr-req-field">
                    <label for="hdr_req_email">Email *</label>
                    <input type="email" id="hdr_req_email" name="email" placeholder="name@company.ru" required maxlength="150">
                </div>
                <div class="hdr-req-field">
                    <label for="hdr_req_subject">Направление</label>
                    <select id="hdr_req_subject" name="subject">
                        <option value="Коммерческое предложение">Коммерческое предложение</option>
                        <option value="Готовое решение под ключ">Готовое решение под ключ</option>
                        <option value="Подбор оборудования и АСКУЭ">Подбор оборудования и АСКУЭ</option>
                        <option value="Разработка и интеграция">Разработка и интеграция</option>
                        <option value="Техническая поддержка">Техническая поддержка</option>
                        <option value="Сотрудничество">Сотрудничество</option>
                    </select>
                </div>
            </div>

            <div class="hdr-req-field">
                <label for="hdr_req_message">Комментарий или задача *</label>
                <textarea id="hdr_req_message" name="message" rows="3" placeholder="Кратко опишите объект, оборудование или вопрос" required maxlength="4000"></textarea>
            </div>

            <div class="custom-checkbox-wrapper">
                <label class="custom-checkbox-label" for="hdr_req_agreement">
                    <input type="checkbox" id="hdr_req_agreement" name="agreement" required>
                    <span class="checkmark"></span>
                    <span class="label-text">
                        Я согласен с <a href="/privacy.php" target="_blank" rel="noopener noreferrer">политикой обработки персональных данных</a> *
                    </span>
                </label>
            </div>

            <div class="hdr-req-status" id="hdr_req_status" role="status" aria-live="polite" hidden></div>

            <button type="submit" class="hdr-req-submit" id="hdr_req_submit">
                <span>Отправить заявку</span>
                <svg viewBox="0 0 16 16" width="16" height="16" fill="none" aria-hidden="true">
                    <path d="M3.2 8H12.8M12.8 8L8.8 4M12.8 8L8.8 12" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </form>
    </div>
</div>
<?php endif; ?>
