<?php
require_once __DIR__ . '/security.php';
$conn = getDBConnection();
$menuLinks = getMenuItems($conn);
$footerAddress = (string)getSetting($conn, 'company_address', '');
$footerPhone = (string)getSetting($conn, 'phone', '');
$footerEmail = (string)getSetting($conn, 'company_email', '');
$copyrightText = (string)getSetting($conn, 'copyright_text', '');
$developerText = (string)getSetting($conn, 'developer_text', '');
?>

    <footer class="main-footer" id="sec-footer" data-snap-title="Контакты">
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
                            <a href="https://vk.com/clubntckumir" target="_blank" rel="noopener noreferrer" class="social-link" aria-label="ВКонтакте">
                                <img src="/assets/images/static/icons8-vk.svg" alt="ВКонтакте" loading="lazy">
                            </a>
                            <a href="https://max.ru/u/f9LHodD0cOIOjiPi5KDbFdRV2H_2QaUnyrvGQD5NoGHvd_08qOEdZgorbtM" target="_blank" rel="noopener noreferrer" class="social-link" aria-label="Макс">
                                <img src="/assets/images/static/MAX.svg" alt="Макс" loading="lazy">
                            </a>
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
