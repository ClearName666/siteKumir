/**
 * Prime Group Admin Panel JavaScript
 * Оптимизированная и структурированная версия
 */

(function() {
    'use strict';

    const CONFIG = {
        animationDelay: 0.1,
        maxFileSize: 5 * 1024 * 1024,
        allowedImageTypes: ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml', 'image/x-icon', 'image/vnd.microsoft.icon'],
        notificationDuration: 3000
    };

    const Utils = {
        /**
         * Безопасное выполнение callback с обработкой ошибок
         */
        safeExecute(callback, errorMessage = 'Произошла ошибка') {
            try {
                return callback();
            } catch (error) {
                console.error(errorMessage, error);
                Notification.show(errorMessage, 'error');
                return null;
            }
        },

        /**
         * Дебаунс для оптимизации производительности
         */
        debounce(func, wait = 300) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        /**
         * Валидация файла изображения
         */
        validateImageFile(file) {
            const errors = [];
            
            if (!file) {
                errors.push('Файл не выбран');
                return errors;
            }

            if (file.size > CONFIG.maxFileSize) {
                const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
                errors.push(`Файл слишком большой (${sizeMB}MB). Максимальный размер: 5MB`);
            }

            if (file.type && !CONFIG.allowedImageTypes.includes(file.type)) {
                errors.push('Неподдерживаемый тип файла. Разрешены: JPG, PNG, GIF, WEBP, SVG, ICO');
            }

            return errors;
        }
    };

    const Notification = {
        container: null,

        init() {
            if (!this.container) {
                this.container = document.createElement('div');
                this.container.className = 'notifications-container';
                this.container.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 9999;
                `;
                document.body.appendChild(this.container);
            }
        },

        show(message, type = 'info') {
            this.init();

            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            
            const icons = {
                success: 'check-circle',
                error: 'exclamation-circle',
                warning: 'exclamation-triangle',
                info: 'info-circle'
            };

            notification.innerHTML = `
                <i class="fas fa-${icons[type] || icons.info}"></i>
                <span>${this.escapeHtml(message)}</span>
                <button class="notification-close">&times;</button>
            `;

            notification.style.cssText = `
                background: ${this.getBackgroundColor(type)};
                color: white;
                padding: 12px 20px;
                border-radius: 8px;
                margin-bottom: 10px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                display: flex;
                align-items: center;
                gap: 10px;
                animation: slideInRight 0.3s ease;
                position: relative;
                min-width: 300px;
            `;

            const closeBtn = notification.querySelector('.notification-close');
            closeBtn.style.cssText = `
                background: none;
                border: none;
                color: white;
                font-size: 20px;
                cursor: pointer;
                padding: 0 5px;
                margin-left: auto;
                opacity: 0.8;
            `;
            closeBtn.addEventListener('click', () => this.close(notification));

            this.container.appendChild(notification);

            setTimeout(() => this.close(notification), CONFIG.notificationDuration);
        },

        getBackgroundColor(type) {
            const colors = {
                success: '#28a745',
                error: '#dc3545',
                warning: '#ffc107',
                info: '#17a2b8'
            };
            return colors[type] || colors.info;
        },

        close(notification) {
            notification.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        },

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    };

    const SidebarManager = {
        init() {
            const toggleBtn = document.getElementById('toggleSidebar');
            const sidebar = document.getElementById('sidebar');

            if (toggleBtn && sidebar) {
                toggleBtn.addEventListener('click', () => {
                    sidebar.classList.toggle('active');
                    localStorage.setItem('sidebarActive', sidebar.classList.contains('active'));
                });

                const wasActive = localStorage.getItem('sidebarActive') === 'true';
                if (wasActive) {
                    sidebar.classList.add('active');
                }
            }
        }
    };

    const AnimationManager = {
        init() {
            this.animateStatCards();
            this.animateActionButtons();
        },

        animateStatCards() {
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.animationDelay = `${index * CONFIG.animationDelay}s`;
            });
        },

        animateActionButtons() {
            const actionBtns = document.querySelectorAll('.action-btn');
            actionBtns.forEach((btn, index) => {
                btn.style.animationDelay = `${0.5 + index * CONFIG.animationDelay}s`;
            });
        }
    };


    const FileUploadManager = {
        init() {
            this.initDropZones();
            this.initFileInputs();
        },

        initDropZones() {
            document.querySelectorAll('[data-submit-image]').forEach(input => {
                input.addEventListener('change', () => {
                    if (input.files.length) input.form.requestSubmit();
                });
            });
            document.querySelectorAll('.drop-zone').forEach(zone => {
                const input = zone.querySelector('.drop-zone__input');
                if (!input) return;

                input.style.display = 'none';
                
                const thumb = zone.querySelector('.drop-zone__thumb');
                const prompt = zone.querySelector('.drop-zone__prompt');

                zone.addEventListener('click', function(e) {
                    if (e.target !== input) {
                        e.preventDefault();
                        e.stopPropagation();
                        input.click();
                    }
                });

                if (thumb) {
                    thumb.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        input.click();
                    });
                    
                    thumb.style.cursor = 'pointer';
                }

                if (prompt) {
                    prompt.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        input.click();
                    });
                }

                zone.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    zone.classList.add('drop-zone--over');
                });

                zone.addEventListener('dragleave', () => {
                    zone.classList.remove('drop-zone--over');
                });

                zone.addEventListener('drop', (e) => {
                    e.preventDefault();
                    zone.classList.remove('drop-zone--over');
                    
                    if (e.dataTransfer.files.length) {
                        const file = e.dataTransfer.files[0];
                        const transfer = new DataTransfer();
                        transfer.items.add(file);
                        input.files = transfer.files;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                input.addEventListener('change', () => {
                    if (input.files.length) {
                        this.handleFileSelect(input, input.files[0], zone);
                    }
                });
            });
        },

        initFileInputs() {
            document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
                input.addEventListener('change', () => {
                    const previewId = input.dataset.preview;
                    const preview = document.getElementById(previewId);
                    
                    if (preview && input.files && input.files[0]) {
                        this.updateImagePreview(input.files[0], preview);
                    }
                });
            });
        },

        handleFileSelect(input, file, zone) {
            const errors = Utils.validateImageFile(file);
            
            if (errors.length > 0) {
                errors.forEach(error => Notification.show(error, 'error'));
                input.value = '';
                return;
            }

            this.updateDropZonePreview(zone, file);
        },

        updateDropZonePreview(zone, file) {
            const prompt = zone.querySelector('.drop-zone__prompt');
            if (prompt) {
                prompt.remove();
            }

            let thumbnail = zone.querySelector('.drop-zone__thumb');
            
            if (!thumbnail) {
                thumbnail = document.createElement('img');
                thumbnail.className = 'drop-zone__thumb';
                
                thumbnail.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const input = zone.querySelector('.drop-zone__input');
                    if (input) input.click();
                });
                
                const input = zone.querySelector('.drop-zone__input');
                zone.insertBefore(thumbnail, input);
            }

            thumbnail.style.cursor = 'pointer';
            thumbnail.style.maxWidth = '100%';
            thumbnail.style.maxHeight = '150px';
            thumbnail.style.objectFit = 'contain';

            this.updateImagePreview(file, thumbnail);
        },

        updateImagePreview(file, imgElement) {
            const reader = new FileReader();
            
            reader.onload = (e) => {
                imgElement.src = e.target.result;
                imgElement.style.display = 'block';
            };
            
            reader.onerror = () => {
                Notification.show('Ошибка при чтении файла', 'error');
            };
            
            reader.readAsDataURL(file);
        }
    };

    const FormManager = {
        init() {
            this.initFormValidation();
            this.initDynamicFields();
        },

        initFormValidation() {
            document.querySelectorAll('form[data-validate]').forEach(form => {
                form.addEventListener('submit', (e) => {
                    const requiredFields = form.querySelectorAll('[required]');
                    let isValid = true;

                    requiredFields.forEach(field => {
                        field.style.borderColor = '';
                        
                        if (!field.value.trim()) {
                            isValid = false;
                            field.style.borderColor = '#dc3545';
                        }
                    });

                    if (!isValid) {
                        e.preventDefault();
                        Notification.show('Пожалуйста, заполните все обязательные поля', 'error');
                    }
                });
            });
        },

        initDynamicFields() {
            document.querySelectorAll('[data-add-field]').forEach(button => {
                button.addEventListener('click', () => {
                    const targetId = button.dataset.addField;
                    const container = document.getElementById(targetId);
                    
                    if (container) {
                        const template = container.querySelector('.field-template');
                        if (template) {
                            const clone = template.cloneNode(true);
                            clone.classList.remove('field-template');
                            clone.style.display = 'block';
                            
                            clone.querySelectorAll('input, select, textarea').forEach(field => {
                                field.value = '';
                            });
                            
                            container.appendChild(clone);
                            
                            const removeBtn = clone.querySelector('.remove-field');
                            if (removeBtn) {
                                removeBtn.addEventListener('click', () => clone.remove());
                            }
                        }
                    }
                });
            });

            document.querySelectorAll('.remove-field').forEach(button => {
                button.addEventListener('click', function() {
                    const row = this.closest('.field-row, [class*="field"]');
                    if (row) {
                        if (confirm('Удалить это поле?')) {
                            row.remove();
                        }
                    }
                });
            });
        }
    };

    const TableManager = {
        init() {
            this.initSortableHeaders();
            this.initTableSearch();
        },

        initSortableHeaders() {
            const headers = document.querySelectorAll('th[data-sortable]');
            
            headers.forEach(header => {
                header.style.cursor = 'pointer';
                header.addEventListener('click', () => this.sortTable(header));
            });
        },

        sortTable(header) {
            const table = header.closest('table');
            const column = header.dataset.sortable;
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            const currentOrder = header.dataset.order || 'asc';
            const newOrder = currentOrder === 'asc' ? 'desc' : 'asc';
            
            table.querySelectorAll('th[data-sortable]').forEach(h => {
                delete h.dataset.order;
                h.classList.remove('sorted-asc', 'sorted-desc');
                const icon = h.querySelector('.sort-icon');
                if (icon) icon.remove();
            });
            
            header.dataset.order = newOrder;
            header.classList.add(`sorted-${newOrder}`);
            
            let icon = header.querySelector('.sort-icon');
            if (!icon) {
                icon = document.createElement('i');
                icon.className = 'fas sort-icon ml-2';
                header.appendChild(icon);
            }
            icon.className = `fas fa-sort-${newOrder === 'asc' ? 'up' : 'down'} sort-icon ml-2`;
            
            const columnIndex = Array.from(header.parentNode.children).indexOf(header);
            
            rows.sort((a, b) => {
                const aText = a.children[columnIndex]?.textContent.trim() || '';
                const bText = b.children[columnIndex]?.textContent.trim() || '';
                
                return newOrder === 'asc' 
                    ? aText.localeCompare(bText, 'ru')
                    : bText.localeCompare(aText, 'ru');
            });
            
            rows.forEach(row => tbody.appendChild(row));
        },

        initTableSearch() {
            document.querySelectorAll('[data-search]').forEach(input => {
                const handler = Utils.debounce(() => {
                    const searchTerm = input.value.toLowerCase();
                    const tableId = input.dataset.search;
                    const table = document.getElementById(tableId);
                    
                    if (table) {
                        const rows = table.querySelectorAll('tbody tr');
                        rows.forEach(row => {
                            const text = row.textContent.toLowerCase();
                            row.style.display = text.includes(searchTerm) ? '' : 'none';
                        });
                    }
                }, 300);

                input.addEventListener('input', handler);
            });
        }
    };

    const LinkManager = {
        init() {
            this.initLogoutLinks();
            this.initDeleteButtons();
        },

        initLogoutLinks() {
            document.querySelectorAll('a[href*="logout"]').forEach(link => {
                link.addEventListener('click', (e) => {
                    if (!confirm('Вы уверены, что хотите выйти?')) {
                        e.preventDefault();
                    }
                });
            });
        },

        initDeleteButtons() {
            document.querySelectorAll('.btn-delete, [data-delete]').forEach(button => {
                button.addEventListener('click', (e) => {
                    if (!confirm('Вы уверены, что хотите удалить этот элемент? Это действие нельзя отменить.')) {
                        e.preventDefault();
                    }
                });
            });
        }
    };

    const UrlParser = {
        init() {
            const urlParams = new URLSearchParams(window.location.search);
            
            if (urlParams.has('message')) {
                const message = decodeURIComponent(urlParams.get('message'));
                const type = urlParams.get('type') || 'info';
                
                const newUrl = window.location.pathname;
                window.history.replaceState({}, document.title, newUrl);
                
                setTimeout(() => Notification.show(message, type), 100);
            }
        }
    };

    function init() {
        Utils.safeExecute(() => {
            addAnimations();
            
            SidebarManager.init();
            AnimationManager.init();
            FileUploadManager.init();
            FormManager.init();
            TableManager.init();
            LinkManager.init();
            UrlParser.init();
            
            console.log('Admin panel initialized successfully');
        }, 'Ошибка при инициализации админ-панели');
    }

    /**
     * Добавление CSS анимаций
     */
    function addAnimations() {
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideInRight {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            @keyframes slideOutRight {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
            
            .stat-card, .action-btn {
                opacity: 0;
                animation: fadeInUp 0.5s ease forwards;
            }
            
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .drop-zone {
                transition: all 0.3s ease;
            }
            
            .drop-zone--over {
                border-color: #007bff;
                background-color: rgba(0, 123, 255, 0.1);
                transform: scale(1.02);
            }
            
            .drop-zone__thumb {
                max-width: 100%;
                max-height: 150px;
                object-fit: contain;
                border-radius: 4px;
            }
            
            .notification {
                position: relative;
                overflow: hidden;
            }
            
            .notification::after {
                content: '';
                position: absolute;
                bottom: 0;
                left: 0;
                width: 100%;
                height: 3px;
                background: rgba(255, 255, 255, 0.5);
                animation: progressBar ${CONFIG.notificationDuration / 1000}s linear forwards;
            }
            
            @keyframes progressBar {
                from { width: 100%; }
                to { width: 0%; }
            }
            
            .sorted-asc::after,
            .sorted-desc::after {
                content: '';
                display: inline-block;
                margin-left: 5px;
            }
        `;
        document.head.appendChild(style);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.AdminPanel = {
        Notification,
        Utils,
        showNotification: (msg, type) => Notification.show(msg, type)
    };

})();

