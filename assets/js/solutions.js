/**
 * Интерактивное переключение карточек-вкладок на странице «Готовое решение под ключ» (/solutions.php)
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var grid = document.getElementById('solutionsGrid');
        if (!grid) {
            return;
        }

        var cards = Array.prototype.slice.call(grid.querySelectorAll('.sol-card'));
        if (!cards.length) {
            return;
        }

        function activateCard(target) {
            cards.forEach(function (card) {
                var isAct = card === target;
                card.classList.toggle('is-featured', isAct);
                card.setAttribute('aria-selected', isAct ? 'true' : 'false');
            });
        }

        cards.forEach(function (card) {
            card.addEventListener('click', function (e) {
                if (e.target && e.target.closest('.sol-card__cta')) {
                    activateCard(card);
                    return;
                }
                activateCard(card);
            });

            card.addEventListener('keydown', function (e) {
                if ((e.key === 'Enter' || e.key === ' ') && e.target === card) {
                    e.preventDefault();
                    activateCard(card);
                }
            });
        });
    });
})();
