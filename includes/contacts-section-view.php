<?php
/**
 * Единое представление раздела «Контакты» (макет Figma 09_Контакты)
 * Используется одновременно как секция #sec-contacts на главной странице (/index.php)
 * и как самостоятельная страница (/contacts.php), исключая расхождение дизайна.
 *
 * Ожидает:
 * - mysqli $conn
 * - bool $isStandaloneContactsPage (по умолчанию false)
 */

$isStandaloneContactsPage = !empty($isStandaloneContactsPage);

$contactsMainOffice = getMainOffice($conn);
$contactsMapPoints = getHomeContactsMapPoints($conn);
$contactsByTypeRows = getContactsByType($conn);

$contactsOfficeAddr = trim((string)($contactsMainOffice['address'] ?? ''))
    ?: (trim((string)getSetting($conn, 'company_address', '')) ?: 'г. Иркутск, мкр-н Университетский, 114/2');
$contactsPrimaryPhone = trim((string)($contactsMainOffice['phone'] ?? ''));
$contactsFederalPhone = trim((string)getSetting($conn, 'phone', '8 (800) 222 48 59'));

$contactsPhoneLines = [];
if ($contactsPrimaryPhone !== '') {
    $contactsPhoneLines[] = [
        'num'  => $contactsPrimaryPhone,
        'href' => preg_replace('/[^0-9+]/', '', $contactsPrimaryPhone) ?? '',
        'free' => (bool)preg_match('/^(8|\+?7)\s*\(?800\)?/', $contactsPrimaryPhone),
    ];
}
if ($contactsFederalPhone !== '' && $contactsFederalPhone !== $contactsPrimaryPhone) {
    $contactsPhoneLines[] = [
        'num'  => $contactsFederalPhone,
        'href' => preg_replace('/[^0-9+]/', '', $contactsFederalPhone) ?? '',
        'free' => (bool)preg_match('/^(8|\+?7)\s*\(?800\)?/', $contactsFederalPhone),
    ];
}
foreach ($contactsByTypeRows as $cRow) {
    if (count($contactsPhoneLines) >= 2) {
        break;
    }
    $cType = (string)($cRow['contact_type'] ?? '');
    $cVal = trim((string)($cRow['value'] ?? ''));
    if ($cVal !== '' && in_array($cType, ['phone', 'phone-free', 'mobile'], true)) {
        $dup = false;
        foreach ($contactsPhoneLines as $pl) {
            if ($pl['num'] === $cVal) {
                $dup = true;
                break;
            }
        }
        if (!$dup) {
            $contactsPhoneLines[] = [
                'num'  => $cVal,
                'href' => preg_replace('/[^0-9+]/', '', $cVal) ?? '',
                'free' => ($cType === 'phone-free') || (bool)preg_match('/^(8|\+?7)\s*\(?800\)?/', $cVal),
            ];
        }
    }
}

$contactsEmail = trim((string)($contactsMainOffice['email'] ?? ''))
    ?: (trim((string)getSetting($conn, 'company_email', '')) ?: 'office@ntckumir.ru');
$contactsWorkHours = trim((string)($contactsMainOffice['work_hours'] ?? '')) ?: "Пн — Пт: 9:00 — 18:00\nСб, Вс: выходные";

$socialTgUrl = sanitizeMediaOrExternalUrl((string)getSetting($conn, 'social_tg_url', ''));
$socialVkUrl = sanitizeMediaOrExternalUrl((string)getSetting($conn, 'social_vk_url', 'https://vk.com/clubntckumir'));
$socialYtUrl = sanitizeMediaOrExternalUrl((string)getSetting($conn, 'social_youtube_url', ''));
$socialMaxUrl = sanitizeMediaOrExternalUrl((string)getSetting($conn, 'social_max_url', 'https://max.ru/u/f9LHodD0cOIOjiPi5KDbFdRV2H_2QaUnyrvGQD5NoGHvd_08qOEdZgorbtM'));

$contactsHomeTitle = trim((string)(getContentBlock($conn, 'contacts_home_title')['content'] ?? '')) ?: 'КОНТАКТЫ';
$contactsHomeSubtitle = trim((string)(getContentBlock($conn, 'contacts_home_subtitle')['content'] ?? '')) ?: 'Свяжитесь с нами удобным способом';
$contactsHomeSubtitle = preg_replace('/^Мы всегда на связи[.!,:\s–—-]*/iu', '', $contactsHomeSubtitle) ?? $contactsHomeSubtitle;
$contactsFormTitle = trim((string)(getContentBlock($conn, 'contacts_form_title')['content'] ?? '')) ?: 'Напишите нам';
$contactsFormSubtitle = trim((string)(getContentBlock($conn, 'contacts_form_subtitle')['content'] ?? '')) ?: 'Оставьте свои данные, и мы свяжемся с вами в ближайшее время, чтобы ответить на вопросы и помочь с решением ваших задач.';
$contactsHeadingTag = $isStandaloneContactsPage ? 'h1' : 'h2';
?>
<section class="home-contacts-section<?= $isStandaloneContactsPage ? ' contacts-standalone-section' : '' ?>"
         id="sec-contacts"
         <?= $isStandaloneContactsPage ? '' : 'data-snap-title="Контакты"' ?>>
    <div class="home-wide-container">
        <header class="hsec-head">
            <<?= $contactsHeadingTag ?> class="hsec-title"><?= e($contactsHomeTitle) ?></<?= $contactsHeadingTag ?>>
            <?php if ($contactsHomeSubtitle !== ''): ?>
            <p class="hsec-subtitle"><?= eMultiline($contactsHomeSubtitle) ?></p>
            <?php endif; ?>
        </header>

        <div class="hsec-contacts-layout">
            <div class="hsec-contacts-top">
                <!-- Левая карточка контактной информации -->
                <aside class="hsec-contacts-info" aria-label="Контактные данные компании">
                    <div class="hsec-cinfo-list">
                        <div class="hsec-cinfo-item">
                            <span class="hsec-cinfo-badge" aria-hidden="true">
                                <svg viewBox="0 0 22 22" fill="none">
                                    <path d="M11 19.2s6-5.2 6-10.1a6 6 0 1 0-12 0c0 4.9 6 10.1 6 10.1Z" fill="currentColor" fill-opacity="0.16" stroke="currentColor" stroke-width="1.7"/>
                                    <circle cx="11" cy="9" r="2.2" fill="currentColor"/>
                                </svg>
                            </span>
                            <div class="hsec-cinfo-body">
                                <h3 class="hsec-cinfo-label">Головной офис</h3>
                                <p class="hsec-cinfo-val"><?= eMultiline($contactsOfficeAddr) ?></p>
                            </div>
                        </div>

                        <?php if (!empty($contactsPhoneLines)): ?>
                        <div class="hsec-cinfo-item">
                            <span class="hsec-cinfo-badge" aria-hidden="true">
                                <svg viewBox="0 0 22 22" fill="none">
                                    <path d="M17.5 14.8v2.2a1.5 1.5 0 0 1-1.6 1.5 14.8 14.8 0 0 1-6.5-2.3 14.5 14.5 0 0 1-4.5-4.5A14.8 14.8 0 0 1 2.6 5.2 1.5 1.5 0 0 1 4.1 3.6h2.2a1.5 1.5 0 0 1 1.5 1.3c.1.7.3 1.5.6 2.1a1.5 1.5 0 0 1-.3 1.6l-.9.9a12 12 0 0 0 4.5 4.5l.9-.9a1.5 1.5 0 0 1 1.6-.3c.6.3 1.4.5 2.1.6a1.5 1.5 0 0 1 1.2 1.4Z" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <div class="hsec-cinfo-body">
                                <h3 class="hsec-cinfo-label">Телефоны</h3>
                                <?php foreach ($contactsPhoneLines as $pLine): ?>
                                <p class="hsec-cinfo-val">
                                    <a href="tel:<?= e($pLine['href']) ?>"><?= e($pLine['num']) ?></a>
                                    <?php if (!empty($pLine['free'])): ?>
                                        <span class="hsec-cinfo-note">(бесплатно по России)</span>
                                    <?php endif; ?>
                                </p>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="hsec-cinfo-item">
                            <span class="hsec-cinfo-badge" aria-hidden="true">
                                <svg viewBox="0 0 22 22" fill="none">
                                    <rect x="3" y="5" width="16" height="12" rx="2.2" stroke="currentColor" stroke-width="1.65"/>
                                    <path d="m4 6.5 7 5 7-5" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <div class="hsec-cinfo-body">
                                <h3 class="hsec-cinfo-label">Email</h3>
                                <p class="hsec-cinfo-val"><a href="mailto:<?= e($contactsEmail) ?>"><?= e($contactsEmail) ?></a></p>
                            </div>
                        </div>

                        <div class="hsec-cinfo-item">
                            <span class="hsec-cinfo-badge" aria-hidden="true">
                                <svg viewBox="0 0 22 22" fill="none">
                                    <circle cx="11" cy="11" r="7.6" stroke="currentColor" stroke-width="1.65"/>
                                    <path d="M11 6.8V11l3 1.8" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <div class="hsec-cinfo-body">
                                <h3 class="hsec-cinfo-label">График работы</h3>
                                <p class="hsec-cinfo-val"><?= eMultiline($contactsWorkHours) ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="hsec-contacts-socials">
                        <span class="hsec-contacts-socials__title">Мы в социальных сетях</span>
                        <div class="hsec-socials-row">
                            <?php if ($socialTgUrl !== ''): ?>
                            <a href="<?= e($socialTgUrl) ?>" target="_blank" rel="noopener noreferrer" class="hsec-social-btn" aria-label="Telegram" title="Telegram">
                                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M17.4 3.7c.2-.7-.4-1.3-1.1-1L2.6 8c-.7.3-.7 1.3.1 1.5l3.5 1.1 1.4 4.3c.2.6.9.7 1.3.3l2-2 3.7 2.8c.7.5 1.6.1 1.7-.7L17.4 3.7ZM7.1 10.2l7.4-4.6c.2-.1.3.1.2.2l-6.2 5.6-.2 2.6-1.2-3.8Z"/></svg>
                            </a>
                            <?php endif; ?>

                            <?php if ($socialVkUrl !== ''): ?>
                            <a href="<?= e($socialVkUrl) ?>" target="_blank" rel="noopener noreferrer" class="hsec-social-btn" aria-label="ВКонтакте" title="ВКонтакте">
                                <span class="hsec-social-btn__txt">vk</span>
                            </a>
                            <?php endif; ?>

                            <?php if ($socialYtUrl !== ''): ?>
                            <a href="<?= e($socialYtUrl) ?>" target="_blank" rel="noopener noreferrer" class="hsec-social-btn" aria-label="YouTube" title="YouTube">
                                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M17.6 6.1a2.2 2.2 0 0 0-1.5-1.5C14.7 4.2 10 4.2 10 4.2s-4.7 0-6.1.4a2.2 2.2 0 0 0-1.5 1.5c-.4 1.4-.4 3.9-.4 3.9s0 2.5.4 3.9a2.2 2.2 0 0 0 1.5 1.5c1.4.4 6.1.4 6.1.4s4.7 0 6.1-.4a2.2 2.2 0 0 0 1.5-1.5c.4-1.4.4-3.9.4-3.9s0-2.5-.4-3.9ZM8.4 12.6V7.4l4.4 2.6-4.4 2.6Z"/></svg>
                            </a>
                            <?php endif; ?>

                            <?php if ($socialMaxUrl !== ''): ?>
                            <a href="<?= e($socialMaxUrl) ?>" target="_blank" rel="noopener noreferrer" class="hsec-social-btn" aria-label="MAX" title="MAX">
                                <span class="hsec-social-btn__txt">max</span>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </aside>

                <!-- Правая карточка: Интерактивная Яндекс.Карта API в синей корпоративной палитре -->
                <div class="hsec-contacts-map-card">
                    <div class="hsec-ymap-stage" id="homeRussiaMapStage">
                        <?php
                        $defaultPinIdx = 0;
                        foreach ($contactsMapPoints as $pIdx => $pt) {
                            if (!empty($pt['is_main'])) {
                                $defaultPinIdx = $pIdx;
                                break;
                            }
                        }
                        $initPt = $contactsMapPoints[$defaultPinIdx] ?? null;
                        ?>

                        <?php if (!empty($contactsMapPoints)): ?>
                        <div class="hsec-ymap-chips" role="toolbar" aria-label="Выбор города или региона на карте">
                            <button type="button"
                                    class="hsec-ymap-chip is-active"
                                    id="ruMapOverviewBtn"
                                    aria-pressed="true">
                                Все регионы
                            </button>
                            <?php foreach ($contactsMapPoints as $pIdx => $pt): ?>
                            <button type="button"
                                    class="hsec-ymap-chip js-ru-city-btn"
                                    data-idx="<?= (int)$pIdx ?>"
                                    data-city="<?= e($pt['city']) ?>"
                                    data-route="<?= e($pt['route']) ?>"
                                    data-address="<?= e($pt['address']) ?>"
                                    data-phone="<?= e($pt['phone']) ?>"
                                    data-email="<?= e($pt['email']) ?>"
                                    data-kind="<?= e($pt['kind'] ?? 'Офис компании') ?>"
                                    data-lat="<?= e((string)$pt['lat']) ?>"
                                    data-lng="<?= e((string)$pt['lng']) ?>"
                                    data-zoom="<?= e((string)($pt['zoom'] ?? 15)) ?>"
                                    data-main="<?= !empty($pt['is_main']) ? '1' : '0' ?>"
                                    aria-pressed="false">
                                <?= e($pt['city']) ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div class="hsec-ymap-canvas"
                             id="homeContactsYandexMap"
                             aria-label="Интерактивная карта офисов и регионов присутствия НТЦ КУМИР"></div>

                        <div class="ru-map-popover" id="homeRussiaPopover" <?= $initPt ? '' : 'hidden' ?>>
                            <div class="ru-map-popover__head">
                                <div>
                                    <strong class="ru-map-popover__city" id="ruPopCity"><?= e($initPt['city'] ?? '') ?></strong>
                                    <span class="ru-map-popover__kind" id="ruPopKind"><?= e($initPt['kind'] ?? '') ?></span>
                                </div>
                                <button type="button" class="ru-map-popover__close" id="ruPopClose" aria-label="Закрыть карточку города">×</button>
                            </div>
                            <div class="ru-map-popover__row">
                                <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M8 14s4.5-3.8 4.5-7.4a4.5 4.5 0 1 0-9 0C3.5 10.2 8 14 8 14Z" stroke="currentColor" stroke-width="1.4"/><circle cx="8" cy="6.5" r="1.5" fill="currentColor"/></svg>
                                <span id="ruPopAddress"><?= e($initPt['address'] ?? '') ?></span>
                            </div>
                            <div class="ru-map-popover__row">
                                <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M12.8 10.8v1.6a1.1 1.1 0 0 1-1.2 1.1 10.8 10.8 0 0 1-4.7-1.7 10.5 10.5 0 0 1-3.3-3.3A10.8 10.8 0 0 1 1.9 3.8 1.1 1.1 0 0 1 3 2.6h1.6a1.1 1.1 0 0 1 1.1.9c.1.5.2 1.1.4 1.6a1.1 1.1 0 0 1-.2 1.1l-.7.7a8.8 8.8 0 0 0 3.3 3.3l.7-.7a1.1 1.1 0 0 1 1.1-.2c.5.2 1.1.3 1.6.4a1.1 1.1 0 0 1 .9 1.1Z" stroke="currentColor" stroke-width="1.35"/></svg>
                                <a id="ruPopPhone" href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string)($initPt['phone'] ?? '')) ?? '') ?>"><?= e($initPt['phone'] ?? '') ?></a>
                            </div>
                            <div class="ru-map-popover__row">
                                <svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><rect x="2" y="3.5" width="12" height="9" rx="1.6" stroke="currentColor" stroke-width="1.35"/><path d="m2.8 4.6 5.2 3.8 5.2-3.8" stroke="currentColor" stroke-width="1.35"/></svg>
                                <a id="ruPopEmail" href="mailto:<?= e($initPt['email'] ?? '') ?>"><?= e($initPt['email'] ?? '') ?></a>
                            </div>
                            <div class="ru-map-popover__actions">
                                <a id="ruPopRoute"
                                   href="<?= e($initPt['route'] ?? '#') ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="ru-map-popover__route">
                                    Открыть в Яндекс.Картах ↗
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (publicFormsEnabled($conn)): ?>
            <!-- Нижняя горизонтальная карточка «Напишите нам» -->
            <div class="hsec-contacts-write" id="contact-request">
                <div class="hsec-write-intro">
                    <span class="hsec-write-badge" aria-hidden="true">
                        <svg viewBox="0 0 28 28" fill="none">
                            <path d="M6 7.5A3.5 3.5 0 0 1 9.5 4h9A3.5 3.5 0 0 1 22 7.5v7A3.5 3.5 0 0 1 18.5 18H12l-5 4v-4.2A3.5 3.5 0 0 1 6 14.5v-7Z" fill="currentColor" fill-opacity="0.16" stroke="currentColor" stroke-width="1.85" stroke-linejoin="round"/>
                            <circle cx="11" cy="11" r="1.2" fill="currentColor"/>
                            <circle cx="14" cy="11" r="1.2" fill="currentColor"/>
                            <circle cx="17" cy="11" r="1.2" fill="currentColor"/>
                        </svg>
                    </span>
                    <div class="hsec-write-copy">
                        <h3 class="hsec-write-title"><?= e($contactsFormTitle) ?></h3>
                        <p class="hsec-write-desc"><?= eMultiline($contactsFormSubtitle) ?></p>
                    </div>
                </div>

                <form id="home_contacts_form" class="hsec-write-form" action="/contacts.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="send_feedback">
                    <input type="hidden" name="source" value="<?= $isStandaloneContactsPage ? 'contacts_page' : 'home_contacts' ?>">
                    <div class="sr-only" aria-hidden="true">
                        <label for="home_contacts_website">Не заполняйте это поле</label>
                        <input type="text" id="home_contacts_website" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="hsec-write-controls">
                        <div class="hsec-write-stack">
                            <label class="hsec-write-field" for="home_contacts_name">
                                <svg viewBox="0 0 18 18" fill="none" aria-hidden="true">
                                    <circle cx="9" cy="6" r="3" stroke="currentColor" stroke-width="1.5"/>
                                    <path d="M3.6 15.2c0-2.6 2.4-4.3 5.4-4.3s5.4 1.7 5.4 4.3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                </svg>
                                <input type="text" id="home_contacts_name" name="name" placeholder="Имя *" required maxlength="150" autocomplete="name">
                            </label>

                            <label class="hsec-write-field" for="home_contacts_email">
                                <svg viewBox="0 0 18 18" fill="none" aria-hidden="true">
                                    <rect x="2.2" y="4" width="13.6" height="10" rx="1.8" stroke="currentColor" stroke-width="1.5"/>
                                    <path d="m3 5.2 6 4.4 6-4.4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                </svg>
                                <input type="email" id="home_contacts_email" name="email" placeholder="Email *" required maxlength="150" autocomplete="email">
                            </label>
                        </div>

                        <label class="hsec-write-field hsec-write-field--msg" for="home_contacts_msg">
                            <svg viewBox="0 0 18 18" fill="none" aria-hidden="true">
                                <path d="M3 4h12a1.4 1.4 0 0 1 1.4 1.4v6.6a1.4 1.4 0 0 1-1.4 1.4H7.2L3.2 16v-2.6A1.4 1.4 0 0 1 1.6 12V5.4A1.4 1.4 0 0 1 3 4Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                            </svg>
                            <textarea id="home_contacts_msg" name="message" rows="2" placeholder="Сообщение *" required maxlength="3500"></textarea>
                        </label>

                        <button type="submit" id="home_contacts_submit" class="hsec-write-submit">
                            <svg viewBox="0 0 18 18" fill="none" aria-hidden="true">
                                <path d="M15.8 2.4 8.2 10m7.6-7.6-4.8 13.4-2.8-5.8-5.8-2.8 13.4-4.8Z" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Отправить</span>
                        </button>
                    </div>

                    <div class="hsec-write-meta">
                        <label class="hsec-write-consent" for="home_contacts_agree">
                            <input type="checkbox" id="home_contacts_agree" name="agreement" value="1" checked required>
                            <span>Согласен с <a href="/privacy.php" target="_blank" rel="noopener noreferrer">политикой конфиденциальности</a></span>
                        </label>
                        <div id="home_contacts_status" class="contacts-inline-status" role="status" aria-live="polite" hidden></div>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
