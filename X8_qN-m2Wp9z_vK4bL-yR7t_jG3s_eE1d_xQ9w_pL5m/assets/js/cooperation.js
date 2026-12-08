document.addEventListener('DOMContentLoaded', () => {
    const typeSelect = document.getElementById('coop_item_type');
    if (!typeSelect) return;

    const stepFields = document.querySelectorAll('.js-coop-step-only');
    const cardFields = document.querySelectorAll('.js-coop-card-only');

    const syncTypeVisibility = () => {
        const isCard = typeSelect.value === 'card';
        stepFields.forEach(el => {
            el.style.display = isCard ? 'none' : '';
        });
        cardFields.forEach(el => {
            el.style.display = isCard ? '' : 'none';
        });
    };

    typeSelect.addEventListener('change', syncTypeVisibility);
    syncTypeVisibility();
});
