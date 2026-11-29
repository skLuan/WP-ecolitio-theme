/**
 * EcoLitio Public Client Login (/cliente-login/)
 *
 * Handles interactive authentication UX on `body.eco-public-login`:
 *   1. Show / Hide password visibility toggle (`aria-pressed` & accessible labels).
 *   2. Instant inline view switch between "Acceso de clientes" and "Recuperar contraseña".
 *   3. Secure AJAX form submission (`ecolitio_client_login` & `ecolitio_client_lost_password`)
 *      with clear Spanish inline feedback, loading locks, and smooth redirect on success.
 *
 * @package Ecolitio
 * @since   1.3.0
 */
(function () {
    'use strict';

    if (!document.body || !document.body.classList.contains('eco-public-login')) {
        return;
    }

    var cfg = window.ecoClientLoginConfig || {};
    var ajaxUrl = cfg.ajaxUrl || '/wp-admin/admin-ajax.php';
    var nonce = cfg.nonce || '';

    var loginPanel = document.getElementById('eco-auth-panel-login');
    var resetPanel = document.getElementById('eco-auth-panel-reset');
    var openResetBtn = document.getElementById('eco-open-reset-btn');
    var backLoginBtn = document.getElementById('eco-back-login-btn');

    var loginForm = document.getElementById('eco-client-login-form');
    var loginUser = document.getElementById('eco-login-user');
    var loginPass = document.getElementById('eco-login-pass');
    var loginRemember = document.getElementById('eco-login-remember');
    var loginAlert = document.getElementById('eco-login-alert');
    var loginSubmit = document.getElementById('eco-login-submit');
    var loginSubmitText = document.getElementById('eco-login-submit-text');

    var togglePassBtn = document.getElementById('eco-toggle-pass-btn');

    var resetForm = document.getElementById('eco-client-reset-form');
    var resetUser = document.getElementById('eco-reset-user');
    var resetAlert = document.getElementById('eco-reset-alert');
    var resetSubmit = document.getElementById('eco-reset-submit');
    var resetSubmitText = document.getElementById('eco-reset-submit-text');

    function showBanner(el, type, text) {
        if (!el) return;
        el.classList.remove('is-error', 'is-success');
        el.classList.add(type === 'success' ? 'is-success' : 'is-error');
        el.textContent = text;
        el.hidden = false;
    }

    function hideBanner(el) {
        if (!el) return;
        el.hidden = true;
        el.textContent = '';
    }

    // 1. Show / Hide Password Toggle
    if (togglePassBtn && loginPass) {
        togglePassBtn.addEventListener('click', function () {
            var isHidden = loginPass.type === 'password';
            loginPass.type = isHidden ? 'text' : 'password';
            togglePassBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            togglePassBtn.setAttribute('aria-label', isHidden ? 'Ocultar contraseña' : 'Mostrar contraseña');

            var openIcon = togglePassBtn.querySelector('.eco-eye-open');
            var closedIcon = togglePassBtn.querySelector('.eco-eye-closed');
            if (openIcon) openIcon.hidden = isHidden;
            if (closedIcon) closedIcon.hidden = !isHidden;
        });
    }

    // 2. Inline Switch Between Login & Password Recovery
    if (openResetBtn && loginPanel && resetPanel) {
        openResetBtn.addEventListener('click', function () {
            loginPanel.hidden = true;
            loginPanel.classList.remove('is-active');
            resetPanel.hidden = false;
            resetPanel.classList.add('is-active');
            hideBanner(resetAlert);
            if (resetUser && loginUser && loginUser.value.trim() && !resetUser.value.trim()) {
                resetUser.value = loginUser.value.trim();
            }
            if (resetUser) resetUser.focus();
        });
    }

    if (backLoginBtn && loginPanel && resetPanel) {
        backLoginBtn.addEventListener('click', function () {
            resetPanel.hidden = true;
            resetPanel.classList.remove('is-active');
            loginPanel.hidden = false;
            loginPanel.classList.add('is-active');
            if (loginUser) loginUser.focus();
        });
    }

    // 3. AJAX Client Login Submission
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            e.preventDefault();
            hideBanner(loginAlert);

            var userVal = loginUser ? loginUser.value.trim() : '';
            var passVal = loginPass ? loginPass.value : '';

            if (!userVal) {
                showBanner(loginAlert, 'error', 'Introduce tu correo electrónico o nombre de usuario.');
                if (loginUser) loginUser.focus();
                return;
            }
            if (!passVal) {
                showBanner(loginAlert, 'error', 'Introduce tu contraseña para continuar.');
                if (loginPass) loginPass.focus();
                return;
            }

            var fallbackNonceEl = loginForm.querySelector('input[name="_eco_nonce"]');
            var activeNonce = nonce || (fallbackNonceEl ? fallbackNonceEl.value : '');
            var redirectInput = loginForm.querySelector('input[name="redirect_to"]');

            var body = new URLSearchParams();
            body.append('action', 'ecolitio_client_login');
            body.append('nonce', activeNonce);
            body.append('log', userVal);
            body.append('pwd', passVal);
            if (loginRemember && loginRemember.checked) {
                body.append('rememberme', 'forever');
            }
            if (redirectInput && redirectInput.value) {
                body.append('redirect_to', redirectInput.value);
            }

            if (loginSubmit) loginSubmit.disabled = true;
            if (loginSubmitText) loginSubmitText.textContent = 'Verificando acceso...';

            fetch(ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: body.toString()
            })
                .then(function (res) {
                    return res.json();
                })
                .then(function (payload) {
                    if (payload && payload.success && payload.data && payload.data.redirect) {
                        showBanner(loginAlert, 'success', payload.data.message || 'Acceso verificado. Redirigiendo...');
                        window.location.href = payload.data.redirect;
                        return;
                    }

                    var errMsg =
                        (payload && payload.data && payload.data.message) ||
                        'El correo electrónico o la contraseña no son correctos.';
                    showBanner(loginAlert, 'error', errMsg);
                    if (loginSubmit) loginSubmit.disabled = false;
                    if (loginSubmitText) loginSubmitText.textContent = 'Iniciar sesión';
                })
                .catch(function () {
                    // Fallback to standard server-side POST on /cliente-login/ if network fetch fails
                    loginForm.submit();
                });
        });
    }

    // 4. AJAX Inline Password Recovery Submission
    if (resetForm) {
        resetForm.addEventListener('submit', function (e) {
            e.preventDefault();
            hideBanner(resetAlert);

            var uVal = resetUser ? resetUser.value.trim() : '';
            if (!uVal) {
                showBanner(resetAlert, 'error', 'Introduce tu correo electrónico o nombre de usuario.');
                if (resetUser) resetUser.focus();
                return;
            }

            var fallbackNonceEl = loginForm ? loginForm.querySelector('input[name="_eco_nonce"]') : null;
            var activeNonce = nonce || (fallbackNonceEl ? fallbackNonceEl.value : '');

            var body = new URLSearchParams();
            body.append('action', 'ecolitio_client_lost_password');
            body.append('nonce', activeNonce);
            body.append('user_login', uVal);

            if (resetSubmit) resetSubmit.disabled = true;
            if (resetSubmitText) resetSubmitText.textContent = 'Enviando enlace...';

            fetch(ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                },
                body: body.toString()
            })
                .then(function (res) {
                    return res.json();
                })
                .then(function (payload) {
                    if (payload && payload.success) {
                        showBanner(
                            resetAlert,
                            'success',
                            (payload.data && payload.data.message) ||
                                'Revisa tu bandeja de entrada para restablecer tu contraseña.'
                        );
                        if (resetUser) resetUser.value = '';
                    } else {
                        showBanner(
                            resetAlert,
                            'error',
                            (payload && payload.data && payload.data.message) ||
                                'No se pudo procesar la solicitud. Inténtalo de nuevo.'
                        );
                    }
                    if (resetSubmit) resetSubmit.disabled = false;
                    if (resetSubmitText) resetSubmitText.textContent = 'Enviar enlace de recuperación';
                })
                .catch(function () {
                    showBanner(resetAlert, 'error', 'Error de conexión. Inténtalo de nuevo en unos segundos.');
                    if (resetSubmit) resetSubmit.disabled = false;
                    if (resetSubmitText) resetSubmitText.textContent = 'Enviar enlace de recuperación';
                });
        });
    }
})();
