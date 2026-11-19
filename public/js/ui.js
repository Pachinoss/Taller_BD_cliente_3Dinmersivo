(() => {
    document.body.classList.add('loaded');
    // Una sola salida del loader: escena renderizada o recuperación si no carga.
    const loadingWatchdog = setTimeout(() => window.finishSceneLoading(), 12000);
    window.finishSceneLoading = () => {
        clearTimeout(loadingWatchdog);
        document.querySelector('.loader')?.classList.add('hide');
    };
    setTimeout(() => {
        document.querySelectorAll('.whatsapp-float, .help-bot-toggle').forEach(button => button.classList.add('show'));
    }, 2000);
    const base = window.APP_BASE_PATH || '/';
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let navigationTimer;
    let navigating = false;
    async function navigate(url, replace = false) {
        if (navigating) return;
        navigating = true;
        try {
            if (window.immersiveNavigate && await window.immersiveNavigate(url, false, replace)) {
                navigating = false;
                return;
            }
        } catch (error) { console.warn('Navegación 3D no disponible', error); }
        await window.preparePageExit?.();
        document.body.classList.add('page-leaving');
        navigationTimer = setTimeout(() => replace ? location.replace(url) : location.assign(url), reducedMotion.matches ? 0 : 430);
    }
    document.addEventListener('click', async event => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || !url.pathname.startsWith(base)) return;
        if (document.body.classList.contains('login-open')) {
            event.preventDefault();
            const goingToLiftedOut = ['recuperar', 'restablecer', 'faq', 'privacidad', 'cookies', 'proteccion-datos', 'terminos', 'reembolsos', 'aviso-legal'].includes(url.pathname.slice(base.length).replace(/\/$/, ''));
            if (goingToLiftedOut) document.body.classList.add('scene-travelling');
            await window.hideAuth('login', !goingToLiftedOut);
            if (url.pathname === location.pathname && url.search === location.search) {
                if (url.hash) {
                    history.pushState(null, '', url.href);
                    document.getElementById(decodeURIComponent(url.hash.slice(1)))?.scrollIntoView({ behavior: reducedMotion.matches ? 'instant' : 'smooth' });
                } else {
                    window.scrollTo({ top: 0, behavior: reducedMotion.matches ? 'instant' : 'smooth' });
                }
                return;
            }
            navigate(url.href);
            return;
        }
        if (url.pathname === location.pathname && url.search === location.search) return;
        event.preventDefault();
        navigate(url.href);
    });
    window.addEventListener('pageshow', () => {
        clearTimeout(navigationTimer);
        navigating = false;
        document.body.classList.remove('page-leaving');
    });
    async function request(route, data, method = data === undefined ? 'GET' : 'POST') {
        const response = await fetch(base + 'api/' + route, {
            method,
            headers: { ...(data instanceof FormData ? {} : { 'Content-Type': 'application/json' }), 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
            body: data === undefined ? undefined : (data instanceof FormData ? data : JSON.stringify(data))
        });
        let result;
        try { result = await response.json(); }
        catch { throw new Error('El servidor no ha enviado una respuesta válida. Inténtalo más tarde.'); }
        if (!response.ok || result.status === 'error') throw new Error(result.message || 'No se pudo completar la solicitud');
        return result;
    }
    window.apiRequest = request;
    let toastTimer;
    window.showToast = (message, error = false) => {
        const toast = document.getElementById('app-toast');
        if (!toast) return;
        clearTimeout(toastTimer);
        toast.textContent = message;
        toast.classList.toggle('error', error);
        toast.hidden = false;
        toastTimer = setTimeout(() => { toast.hidden = true; }, 4500);
    };
    let previousFocus;
    let openingAuth = false;
    let authVersion = 0;
    let openingTask = Promise.resolve();
    let closingTask = null;
    window.showAuth = async type => {
        if (openingAuth || closingTask) return;
        const modal = document.getElementById(type + '-modal');
        if (!modal) return;
        if (!modal.classList.contains('hidden')) return;
        const version = ++authVersion;
        previousFocus = document.activeElement;
        if (type === 'login') document.body.classList.add('login-open');
        if (type === 'login' && window.prepareLoginScene) {
            openingAuth = true;
            try {
                openingTask = window.prepareLoginScene();
                await openingTask;
            }
            finally { openingAuth = false; }
        }
        if (version !== authVersion) return;
        modal.classList.remove('hidden');
        modal.querySelector('input, select, button')?.focus();
        window.dispatchEvent(new CustomEvent('auth-modal', { detail: { type, open: true } }));
        if (type === 'appointment') {
            const select = document.getElementById('appointment-vehicle');
            select.replaceChildren(new Option('Cargando vehículos…', ''));
            try {
                const vehicles = await request('vehicles');
                select.replaceChildren(new Option(vehicles.length ? 'Selecciona un vehículo' : 'No tienes vehículos registrados', ''));
                vehicles.forEach(vehicle => select.add(new Option([vehicle.marca, vehicle.modelo, vehicle.matricula].filter(Boolean).join(' '), vehicle.id)));
            } catch (error) {
                select.replaceChildren(new Option('No se pudieron cargar los vehículos', ''));
                window.showToast(error.message, true);
            }
        }
    };
    window.hideAuth = async (type, restoreScene = true) => {
        ++authVersion;
        document.getElementById(type + '-modal')?.classList.add('hidden');
        if (type === 'login') {
            if (closingTask) return closingTask;
            closingTask = (async () => {
                await openingTask;
                if (restoreScene) await window.restoreLoginScene?.();
                else window.dismissLoginScene?.();
                document.body.classList.remove('login-open');
            })();
            try { await closingTask; } finally { closingTask = null; }
        }
        window.dispatchEvent(new CustomEvent('auth-modal', { detail: { type, open: false } }));
        previousFocus?.focus();
    };
    document.addEventListener('keydown', event => {
        const footerModal = document.getElementById('footer-login-modal');
        if (event.key === 'Tab' && footerModal && !footerModal.classList.contains('hidden')) {
            const focusable = [...footerModal.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])')];
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
        }
        if (event.key === 'Escape' && document.body.classList.contains('login-open')) {
            hideAuth('login');
            return;
        }
        if (event.key === 'Escape') document.querySelectorAll('.modal:not(.hidden)').forEach(modal => hideAuth(modal.id.replace('-modal', '')));
    });
    document.addEventListener('click', event => {
        if (event.target.id === 'login-modal') hideAuth('login');
        if (event.target.id === 'footer-login-modal') hideAuth('footer-login');
        const menu = document.querySelector('.menu');
        if (event.target.closest('.menu')) {
            const open = document.querySelector('header').classList.toggle('menu-open');
            menu.setAttribute('aria-expanded', String(open));
        } else if (event.target.closest('nav a')) {
            document.querySelector('header').classList.remove('menu-open');
            menu?.setAttribute('aria-expanded', 'false');
        }
        if (event.target.closest('#register-login')) showAuth('login');
    });
    const value = id => document.getElementById(id).value;
    function bind(id, handler) {
        document.addEventListener('submit', async event => {
            if (event.target.id !== id) return;
            event.preventDefault();
            const button = event.target.querySelector('button[type="submit"]');
            if (button.disabled) return;
            button.disabled = true;
            try { await handler(); }
            catch (error) {
                const errorBox = id === 'register-form' ? document.getElementById('register-error') : null;
                if (errorBox) {
                    errorBox.textContent = error.message || 'No se pudo conectar con el servidor';
                    errorBox.hidden = false;
                } else {
                    window.showToast(error.message || 'No se pudo conectar con el servidor', true);
                }
            }
            finally { button.disabled = false; }
        });
    }
    bind('register-form', async () => {
        document.getElementById('register-error').hidden = true;
        const data = { nombre: value('reg-nombre').trim(), telefono: value('reg-telefono').trim(), email: value('reg-email').trim(), password: value('reg-pass'), pass_conf: value('reg-pass-conf') };
        if (data.password !== data.pass_conf) throw new Error('Las contraseñas no coinciden');
        await request('register', data);
        document.getElementById('register-fields').hidden = true;
        document.getElementById('register-welcome').textContent = `Te damos la bienvenida, ${data.nombre}.`;
        document.getElementById('login-email').value = data.email;
        document.getElementById('register-form').reset();
        const success = document.getElementById('register-success');
        success.hidden = false;
        success.focus();
    });
    bind('login-form', async () => {
        await request('login', { email: value('login-email').trim(), password: value('login-pass') });
        await navigate(base + 'vehicles');
    });
    bind('footer-login-form', async () => {
        const username = value('footer-login-user').trim();
        const password = value('footer-login-pass');
        if (username === 'admin') {
            await request('adminLogin', { username, password });
            await navigate(base + 'admin');
            return;
        }
        await request('login', { email: username, password });
        await navigate(base + 'vehicles');
    });
    document.addEventListener('click', async event => {
        const button = event.target.closest('#logout-button');
        if (!button || button.disabled) return;
        button.disabled = true;
        try {
            await request('logout', {});
            clearTimeout(sessionTimer);
            document.querySelector('meta[name="session-expires"]').content = '0';
            await navigate(base, true);
        }
        catch (error) {
            button.disabled = false;
            window.showToast(error.message, true);
        }
    });
    let sessionTimer;
    window.syncSessionExpiry = () => {
        clearTimeout(sessionTimer);
        const expires = Number(document.querySelector('meta[name="session-expires"]')?.content || 0);
        if (!expires) return;
        const role = document.querySelector('meta[name="session-role"]')?.content;
        const expire = () => location.replace(base + '?login=' + (role === 'admin' ? 'footer-login' : 'login') + '&expired=1');
        if (Date.now() >= expires * 1000) return expire();
        sessionTimer = setTimeout(expire, expires * 1000 - Date.now());
    };
    window.addEventListener('pageshow', window.syncSessionExpiry);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) window.syncSessionExpiry(); });
    window.syncSessionExpiry();
    const loginRequest = new URLSearchParams(location.search);
    if (['login', 'footer-login'].includes(loginRequest.get('login'))) {
        // Consume la petición de acceso: recargar no debe abrir otra vez el modal.
        const cleanUrl = new URL(location.href);
        cleanUrl.searchParams.delete('login');
        cleanUrl.searchParams.delete('expired');
        history.replaceState(history.state, '', cleanUrl.href);
        window.showAuth(loginRequest.get('login'));
        if (loginRequest.has('expired')) window.showToast('Tu sesión ha caducado. Inicia sesión de nuevo.');
    }
})();
