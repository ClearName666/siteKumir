<?php
function publicationPageUrl(string $path, int $page, string $q = '', string $topic = ''): string {
    $params = array_filter(['q' => $q, 'topic' => $topic], static fn($value) => $value !== '');
    if ($page > 1) {
        $params['page'] = $page;
    }
    return $params ? $path . '?' . http_build_query($params) : $path;
}

function filterArticleCards(array $cards, string $q, string $topic): array {
    $query = utf8ToLower($q);
    return array_filter($cards, static function ($card) use ($query, $topic) {
        return ($topic === '' || $card['topic'] === $topic)
            && ($query === '' || str_contains(utf8ToLower($card['title'] . ' ' . $card['excerpt'] . ' ' . $card['topic']), $query));
    });
}

function renderArticleList(array $cards, int $page = 1, string $q = '', string $topic = '', ?array $matches = null): void {
    $matches ??= $cards;
    $pages = (int)ceil(count($matches) / PUBLICATIONS_PER_PAGE);
    $items = array_slice($matches, ($page - 1) * PUBLICATIONS_PER_PAGE, PUBLICATIONS_PER_PAGE);
?>
<form class="hsec-articles-toolbar" action="/articles.php" method="get">
    <label class="hsec-search-box" for="homeArticlesSearch">
        <svg class="hsec-search-box__icon" viewBox="0 0 22 22" fill="none" aria-hidden="true">
            <circle cx="9.8" cy="9.8" r="6.3" stroke="currentColor" stroke-width="1.8"/>
            <path d="M14.5 14.5 19 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        <input type="search" name="q" value="<?= e($q) ?>" id="homeArticlesSearch" class="hsec-search-box__input" placeholder="Поиск по статьям..." autocomplete="off" maxlength="100">
    </label>

    <label class="hsec-topic-box" for="homeArticlesTopic">
        <svg class="hsec-topic-box__icon" viewBox="0 0 22 22" fill="none" aria-hidden="true">
            <path d="M11 3.5 3.5 7.5 11 11.5l7.5-4L11 3.5Z" stroke="currentColor" stroke-width="1.65" stroke-linejoin="round"/>
            <path d="M3.5 11.2 11 15.2l7.5-4" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M3.5 14.8 11 18.8l7.5-4" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <select name="topic" id="homeArticlesTopic" class="hsec-topic-box__select" aria-label="Фильтр статей по теме">
            <option value="">По теме</option>
            <?php foreach (array_unique(array_column($cards, 'topic')) as $topicItem): ?>
            <option value="<?= e($topicItem) ?>" <?= $topicItem === $topic ? 'selected' : '' ?>><?= e($topicItem) ?></option>
            <?php endforeach; ?>
        </select>
        <svg class="hsec-topic-box__chevron" viewBox="0 0 14 14" fill="none" aria-hidden="true">
            <path d="m3.5 5.2 3.5 3.6 3.5-3.6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </label>
    <noscript><button type="submit">Найти</button></noscript>
</form>

<div id="homeArticlesResults" aria-live="polite">
    <?php if (!$items): ?>
        <div class="hsec-empty-msg">
            <span>По выбранному запросу статьи не найдены.</span>
            <a class="hsec-reset-link" href="/articles.php">Показать все публикации</a>
        </div>
    <?php else: ?>
        <?php renderPublicationList($items, $page, $pages, '/articles.php', $q, $topic); ?>
    <?php endif; ?>
</div>
<?php
}

function renderPublicationList(array $items, int $page, int $pages, string $path, string $q = '', string $topic = ''): void {
?>
<div class="hsec-articles-grid">
    <?php foreach ($items as $artItem): ?>
    <article class="hsec-article-card">
        <a href="<?= e($artItem['url']) ?>" class="hsec-article-card__media" tabindex="-1" aria-hidden="true">
            <img src="<?= e($artItem['image_url']) ?>" alt="" loading="lazy">
        </a>
        <div class="hsec-article-card__body">
            <div class="hsec-article-card__meta">
                <svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <rect x="2.2" y="3.2" width="11.6" height="10.6" rx="1.8" stroke="currentColor" stroke-width="1.35"/>
                    <path d="M2.2 6.4h11.6M5.4 1.8v2.4M10.6 1.8v2.4" stroke="currentColor" stroke-width="1.35" stroke-linecap="round"/>
                </svg>
                <span><?= e($artItem['date_label'] !== '' ? $artItem['date_label'] : $artItem['topic']) ?></span>
            </div>
            <h3 class="hsec-article-card__title">
                <a href="<?= e($artItem['url']) ?>"><?= e($artItem['title']) ?></a>
            </h3>
            <p class="hsec-article-card__excerpt"><?= eMultiline($artItem['excerpt']) ?></p>
            <div class="hsec-article-card__actions">
                <a href="<?= e($artItem['url']) ?>" class="hsec-article-card__btn">
                    <span>Читать далее</span>
                    <svg viewBox="0 0 14 14" fill="none" aria-hidden="true">
                        <path d="M5.2 3.2 8.8 7l-3.6 3.8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
<nav class="publication-pages" aria-label="Страницы публикаций">
    <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
        <a href="<?= e(publicationPageUrl($path, $i, $q, $topic)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
    <?php endfor; ?>
</nav>
<?php endif; ?>
<?php
}
