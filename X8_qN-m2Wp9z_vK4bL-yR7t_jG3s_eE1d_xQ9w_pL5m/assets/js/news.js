document.getElementById('title')?.addEventListener('input', function () {
    const slugEl = document.getElementById('slug');
    if (!slugEl) return;
    slugEl.value = this.value
        .toLowerCase()
        .replace(/[^\w\u0400-\u04FF\s]/g, '')
        .replace(/\s+/g, '-')
        .replace(/^-+|-+$/g, '');
});

function removeImage() {
    if (confirm('Удалить текущее изображение?')) {
        document.querySelector('.existing-image')?.remove();
        const imgInput = document.getElementById('image');
        if (imgInput) imgInput.required = true;
    }
}
