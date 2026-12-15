<?php
require_once __DIR__ . '/security.php';
$conn = getDBConnection();
$menuLinks = getMenuItems($conn);
$footerAddress = (string)getSetting($conn, 'company_address', '');
$footerPhone = (string)getSetting($conn, 'phone', '');
$footerEmail = (string)getSetting($conn, 'company_email', '');
$copyrightText = (string)getSetting($conn, 'copyright_text', '');
$developerText = (string)getSetting($conn, 'developer_text', '');
$footerVkUrl = sanitizeMediaOrExternalUrl((string)getSetting($conn, 'social_vk_url', 'https://vk.com/clubntckumir'));
$footerMaxUrl = sanitizeMediaOrExternalUrl((string)getSetting($conn, 'social_max_url', 'https://max.ru/u/f9LHodD0cOIOjiPi5KDbFdRV2H_2QaUnyrvGQD5NoGHvd_08qOEdZgorbtM'));
$footerTgUrl = sanitizeMediaOrExternalUrl((string)getSetting($conn, 'social_tg_url', ''));
$footerYtUrl = sanitizeMediaOrExternalUrl((string)getSetting($conn, 'social_youtube_url', ''));
?>

    <footer class="main-footer" id="sec-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>Быстрые ссылки</h3>
                    <ul class="footer-links">
                        <?php foreach ($menuLinks as $row):
                            if ((int)($row['parent_id'] ?? 0) !== 0) {
                                continue;
                            }
                            $rawFooterUrl = trim((string)($row['url'] ?? ''));
                            if ($rawFooterUrl === '' || $rawFooterUrl === '#') {
                                continue;
                            }
                        ?>
                            <li><a href="<?= e(sanitizeUrl($rawFooterUrl)) ?>"><?= e(trim((string)($row['title'] ?? ''))) ?></a></li>
                        <?php endforeach; ?>
                        <li><a href="https://v4.ntckumir.ru/" target="_blank" rel="noopener noreferrer">Личный кабинет клиента</a></li>
                        <li><a href="/privacy.php">Политика обработки персональных данных</a></li>
                    </ul>
                </div>

                <div class="footer-column">
                    <h3>Контакты</h3>
                    <div class="contact-info">
                        <p><?= e($footerAddress) ?></p>
                        <p>Телефон: <?= e($footerPhone) ?></p>
                        <p>Email: <?= e($footerEmail) ?></p>
                    </div>
                    <div class="footer-column">
                        <h3>Мы в соцсетях</h3>
                        <div class="social-links">
                            <?php if ($footerTgUrl !== ''): ?>
                            <a href="<?= e($footerTgUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-link" aria-label="Telegram" title="Telegram">
                                <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M21.4 4.4c.3-.9-.5-1.6-1.4-1.3L3.1 9.7c-.9.3-.9 1.6.1 1.9l4.3 1.3 1.7 5.3c.2.7 1.1.9 1.6.4l2.4-2.4 4.6 3.4c.8.6 1.9.1 2.1-.9l1.5-14.3ZM8.6 12.4l9.1-5.7c.2-.1.4.1.2.3l-7.6 6.9-.3 3.2-1.4-4.7Z"/></svg>
                            </a>
                            <?php endif; ?>
                            <?php if ($footerVkUrl !== ''): ?>
                            <a href="<?= e($footerVkUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-link" aria-label="ВКонтакте">
                                <img src="/assets/images/static/icons8-vk.svg" alt="ВКонтакте" loading="lazy">
                            </a>
                            <?php endif; ?>
                            <?php if ($footerYtUrl !== ''): ?>
                            <a href="<?= e($footerYtUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-link" aria-label="YouTube" title="YouTube">
                                <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M21.6 7.2a2.7 2.7 0 0 0-1.9-1.9C18 4.8 12 4.8 12 4.8s-6 0-7.7.5a2.7 2.7 0 0 0-1.9 1.9C2 8.9 2 12 2 12s0 3.1.4 4.8a2.7 2.7 0 0 0 1.9 1.9c1.7.5 7.7.5 7.7.5s6 0 7.7-.5a2.7 2.7 0 0 0 1.9-1.9c.4-1.7.4-4.8.4-4.8s0-3.1-.4-4.8ZM10 15.2V8.8l5.5 3.2-5.5 3.2Z"/></svg>
                            </a>
                            <?php endif; ?>
                            <?php if ($footerMaxUrl !== ''): ?>
                            <a href="<?= e($footerMaxUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-link" aria-label="Макс">
                                <img src="/assets/images/static/MAX.svg" alt="Макс" loading="lazy">
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <p><?= e($copyrightText) ?>, 2012 &ndash; <?= date('Y') ?><?php if ($developerText !== ''): ?> | <?= e($developerText) ?><?php endif; ?></p>
            </div>
        </div>
    </footer>

    <script src="/assets/js/main.js?version=<?= e($version_code ?? '33') ?>"></script>
