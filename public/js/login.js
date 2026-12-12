(() => {
    'use strict';
    const form = document.getElementById('staff-login');
    const identity = document.getElementById('identity');
    const password = document.getElementById('password');
    const remember = document.getElementById('remember');
    const eye = document.getElementById('eye');
    const caps = document.getElementById('caps');
    const submit = form.querySelector('button[type=submit]');
    const storageKey = 'gadaikuy.staff.identity';
    try {
        const stored = localStorage.getItem(storageKey);
        if (stored) {
            if (!identity.value) identity.value = stored;
            remember.checked = identity.value === stored;
        }
    } catch {}
    remember.addEventListener('change', () => {
        if (!remember.checked) {
            try { localStorage.removeItem(storageKey); } catch {}
        }
    });
    eye.addEventListener('click', () => {
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        eye.setAttribute('aria-pressed', String(visible));
        eye.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        eye.querySelector('use').setAttribute('href', '/assets/icons.svg#' + (visible ? 'eye-off' : 'eye'));
    });
    for (const eventName of ['keyup', 'keydown']) {
        password.addEventListener(eventName, event => {
            caps.hidden = !event.getModifierState?.('CapsLock');
        });
    }
    password.addEventListener('blur', () => { caps.hidden = true; });
    function error(field, message) {
        document.getElementById(field.id + '-error').textContent = message;
        if (message) field.setAttribute('aria-invalid', 'true');
        else field.removeAttribute('aria-invalid');
    }
    [identity, password].forEach(field => field.addEventListener('input', () => error(field, '')));
    form.addEventListener('submit', event => {
        identity.value = identity.value.trim();
        let identityError = '';
        if (!identity.value) identityError = 'Email atau ID Pegawai wajib diisi';
        else if (identity.value.includes('@') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(identity.value)) identityError = 'Format email tidak valid.';
        error(identity, identityError);
        error(password, password.value ? '' : 'Kata sandi wajib diisi.');
        const invalid = form.querySelector('[aria-invalid="true"]');
        if (invalid) {
            event.preventDefault();
            invalid.focus();
            return;
        }
        try {
            if (remember.checked) localStorage.setItem(storageKey, identity.value);
            else localStorage.removeItem(storageKey);
        } catch {}
        submit.disabled = true;
        submit.classList.add('is-busy');
        submit.querySelector('span').textContent = 'Memproses...';
        form.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submit.classList.remove('is-busy');
        submit.querySelector('span').textContent = 'Masuk ke Sistem';
        form.removeAttribute('aria-busy');
    });
})();
