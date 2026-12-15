/**
 * Интерактивная логика страницы «Руководство по настройке» (/guides.php):
 * - Переключение разделов инструкций слева (с остановкой воспроизведения видео и обновлением ссылки PDF)
 * - Печать / сохранение чистой PDF-инструкции без инлайнового JS
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var layout = document.getElementById('guidesLayout');
        var pdfLink = document.getElementById('guidesPdfLink');
        if (!layout) {
            return;
        }

        var tabBtns = Array.prototype.slice.call(layout.querySelectorAll('.guides-tab-btn'));
        var panes = Array.prototype.slice.call(layout.querySelectorAll('.guide-detail-pane'));

        function pauseAllNativeVideos() {
            var videos = layout.querySelectorAll('video');
            videos.forEach(function (vid) {
                if (!vid.paused) {
                    vid.pause();
                }
            });
        }

        function updatePdfLinkForTab(btn) {
            if (!pdfLink || !btn) {
                return;
            }
            var customPdf = btn.getAttribute('data-pdf-url') || '';
            if (customPdf) {
                pdfLink.setAttribute('href', customPdf);
                pdfLink.setAttribute('download', '');
                pdfLink.removeAttribute('data-print-fallback');
            } else {
                pdfLink.setAttribute('href', '#print-guide');
                pdfLink.removeAttribute('download');
                pdfLink.setAttribute('data-print-fallback', '1');
            }
        }

        tabBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = 'guide-pane-' + (btn.getAttribute('data-guide-id') || '');
                pauseAllNativeVideos();

                tabBtns.forEach(function (b) {
                    var isSel = b === btn;
                    b.classList.toggle('is-active', isSel);
                    b.setAttribute('aria-selected', isSel ? 'true' : 'false');
                });

                panes.forEach(function (pane) {
                    var isTarget = pane.id === targetId;
                    pane.classList.toggle('is-active', isTarget);
                    pane.hidden = !isTarget;
                });

                updatePdfLinkForTab(btn);
            });
        });

        if (pdfLink) {
            pdfLink.addEventListener('click', function (e) {
                if (pdfLink.getAttribute('data-print-fallback') === '1') {
                    e.preventDefault();
                    pauseAllNativeVideos();
                    window.print();
                }
            });
        }
    });
})();
