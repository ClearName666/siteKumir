const passwordInput = document.getElementById('password');
const passwordConfirmInput = document.getElementById('password_confirm');
const adminForm = passwordInput ? passwordInput.closest('form') : null;

adminForm?.addEventListener('submit', (e) => {
    const pass = passwordInput.value;
    const confirmVal = passwordConfirmInput ? passwordConfirmInput.value : '';

    if (pass !== confirmVal) {
        e.preventDefault();
        alert('Пароли не совпадают!');
        if (passwordConfirmInput) {
            passwordConfirmInput.style.borderColor = 'red';
        }
    }
});
