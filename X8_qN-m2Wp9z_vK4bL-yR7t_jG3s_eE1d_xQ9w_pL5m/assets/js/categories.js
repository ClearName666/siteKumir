document.getElementById('name')?.addEventListener('input', function () {
    const slugEl = document.getElementById('slug');
    if (!slugEl) return;
    slugEl.value = this.value
        .toLowerCase()
        .replace(/[^\w\u0400-\u04FF\s]/g, '')
        .replace(/\s+/g, '-')
        .replace(/^-+|-+$/g, '');
});
