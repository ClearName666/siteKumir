document.getElementById('name')?.addEventListener('input', function () {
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
    }
}

document.getElementById('add-spec')?.addEventListener('click', () => {
    const container = document.getElementById('specifications-container');
    if (!container) return;

    const newRow = document.createElement('div');
    newRow.className = 'specification-row row mb-2';
    newRow.innerHTML = `
        <div class="col-md-5">
            <input type="text" name="spec_key[]" class="form-control" placeholder="Название характеристики">
        </div>
        <div class="col-md-5">
            <input type="text" name="spec_value[]" class="form-control" placeholder="Значение">
        </div>
        <div class="col-md-2">
            <button type="button" class="btn btn-danger remove-spec">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(newRow);

    newRow.querySelector('.remove-spec')?.addEventListener('click', () => {
        newRow.remove();
    });
});

document.querySelectorAll('.remove-spec').forEach(button => {
    button.addEventListener('click', function () {
        this.closest('.specification-row')?.remove();
    });
});
