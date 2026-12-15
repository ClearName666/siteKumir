/**
 * Управление печатью / сохранением в PDF на странице /terms.php (без инлайнового JS)
 */
(function () {
    'use strict';

    function expandAllAndPrint() {
        var cards = document.querySelectorAll('.hsec-term-card');
        cards.forEach(function (card) {
            card.hidden = false;
            card.classList.add('is-open');
        });
        window.print();
    }

    document.addEventListener('DOMContentLoaded', function () {
        var printBtns = document.querySelectorAll('[data-print-btn]');
        printBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                expandAllAndPrint();
            });
        });

        if (document.body && document.body.getAttribute('data-autoprint') === '1') {
            window.setTimeout(function () {
                expandAllAndPrint();
            }, 350);
        }
    });
})();
