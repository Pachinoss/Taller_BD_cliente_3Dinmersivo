// NODE_PATH=<carpeta de paquetes> node tests/browser_regressions.cjs
// Vistas reales, API simulada: no crea cuentas/citas ni envía correos.
const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const path = require('node:path');
const base = 'http://localhost/Taller_BD_cliente/';
const fixture = path.join(__dirname, 'ui_fixture.php');

(async () => {
    console.log('Iniciando Chromium de prueba…');
    const browser = await chromium.launch({ headless: true });
    const deadline = setTimeout(() => { console.error('Tiempo máximo de prueba agotado'); browser.close(); }, 240000);
    try {
        console.log('Chromium preparado');
        const page = await browser.newPage({ viewport: { width: 1440, height: 1000 }, deviceScaleFactor: 0.5 });
        page.setDefaultTimeout(20000);
        let role = 'guest', documents = 0, emails = 0, status = 'pendiente';
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('console', message => { if (message.type() === 'error') console.log('Navegador:', message.text().slice(0, 180)); });
        page.on('request', request => { if (request.isNavigationRequest() && request.frame() === page.mainFrame()) documents++; });
        await page.route('https://api.web3forms.com/submit', async route => {
            assert.equal(route.request().isNavigationRequest(), false, 'El formulario debe quedarse en la app');
            emails++;
            await route.fulfill({ json: { success: true } });
        });
        await page.route(base + '**', async route => {
            const url = new URL(route.request().url());
            const action = url.pathname.slice('/Taller_BD_cliente/'.length).replace(/\/$/, '') || 'home';
            if (['home', 'contacto', 'vehicles', 'admin'].includes(action)) {
                const html = execFileSync('php', [fixture, action, role], { encoding: 'utf8' });
                return route.fulfill({ contentType: 'text/html', body: html });
            }
            if (action.startsWith('api/')) {
                const api = action.slice(4);
                if (api === 'login') role = 'client';
                if (api === 'adminLogin') role = 'admin';
                if (api === 'logout') role = 'guest';
                if (api === 'adminAppointments') {
                    const data = route.request().postDataJSON();
                    status = route.request().method() === 'DELETE' ? 'deleted' : data.action === 'confirm' ? 'confirmada' : 'cancelada';
                }
                const json = api === 'vehicleCatalog' ? { items: [], stale: false }
                    : ['vehicles', 'appointments'].includes(api) ? []
                    : { status: 'success', message: 'Operación de prueba correcta' };
                return route.fulfill({ json });
            }
            return route.continue();
        });
        await page.goto(base);
        console.log('Inicio cargado; preparando el coche');
        await page.waitForFunction(() => document.querySelector('#stage.scene-ready canvas') && window.immersiveNavigate);
        console.log('Escena preparada');
        await page.evaluate(() => { window.auditCanvas = document.querySelector('#stage canvas'); });
        if (!process.argv.includes('--admin-only')) {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        for (let i = 0; i < 2; i++) {
            console.log('Contacto: abrir', i + 1);
            await page.locator('body > header a[href$="/contacto"]').click();
            console.log('Contacto: esperando formulario');
            await page.waitForSelector('#contact-form[data-initialized="true"]');
            console.log('Contacto: rellenar');
            await page.locator('[name="Tratamiento"][value="Sr."]').check();
            await page.locator('#contact-name').fill('Prueba');
            await page.locator('#contact-surname').fill('Navegación');
            await page.locator('#contact-phone').fill('600000000');
            await page.locator('#contact-email').fill('test@example.test');
            await page.locator('#contact-subject').fill('Prueba sin envío real');
            await page.locator('#contact-message').fill('Comprobación del formulario.');
            await page.locator('#contact-form [type="submit"]').click();
            console.log('Contacto: esperando respuesta');
            await page.waitForFunction(() => document.querySelector('#contact-status')?.textContent.includes('Mensaje enviado'));
            await page.locator('body > header .brand').click();
            console.log('Contacto: volver a inicio');
            await page.waitForSelector('main .hero');
        }
        assert.equal(emails, 2, 'Una petición por envío, incluso después de volver a Contacto');
        console.log('Contacto verificado');
        await page.locator('body > header button[onclick]').click();
        await page.locator('#login-email').fill('test@example.test');
        await page.locator('#login-pass').fill('test-password');
        await page.locator('#login-form [type="submit"]').click();
        await page.waitForSelector('.vehicles-page');
        assert.match(await page.locator('.site-footer').innerText(), /Hola, Cliente de prueba/);
        assert.equal(await page.locator('.site-footer .footer-register-link').count(), 0);
        await page.locator('#logout-button').click();
        await page.waitForSelector('main .hero');
        assert.equal(await page.locator('.site-footer .footer-register-link').count(), 1);
        console.log('Sesión de cliente y footer verificados');
        }
        await page.emulateMedia({ reducedMotion: 'no-preference' });

        await page.locator('.site-footer button.footer-account-button').click();
        console.log('Acceso administrativo abierto');
        await page.locator('#footer-login-user').fill('admin');
        await page.locator('#footer-login-pass').fill('test-password');
        await page.locator('#footer-login-form [type="submit"]').click();
        await page.waitForSelector('.admin-page');
        assert.equal(await page.evaluate(() => window.auditCanvas === document.querySelector('#stage canvas')), true);
        assert.equal(documents, 1, 'Entrar al admin no recarga el documento');
        const delay = await page.locator('.admin-workshop-shutter').evaluate(el => getComputedStyle(el).animationDelay);
        assert.equal(delay, '2s');
        console.log('Entrada a administración sin recarga');
        await page.locator('.admin-workshop-shutter').evaluate(el => Promise.all(el.getAnimations().map(a => a.finished)));
        await page.locator('[data-confirm-appointment]').click();
        await page.waitForSelector('.appointment-status.status-confirmada');
        assert.equal(status, 'confirmada');
        assert.equal(await page.locator('#admin-pending-count').textContent(), '0');
        await page.locator('[data-cancel-appointment]').click();
        await page.locator('[data-cancel-appointment]').click();
        await page.waitForSelector('[data-delete-appointment]');
        assert.equal(status, 'cancelada');
        assert.equal(await page.locator('#admin-pending-count').textContent(), '0');
        await page.locator('[data-delete-appointment]').click();
        await page.locator('#admin-delete-confirm button[value="delete"]').click();
        await page.waitForFunction(() => document.getElementById('admin-appointment-count').textContent === '0');
        assert.equal(status, 'deleted');
        await page.screenshot({ path: '/tmp/mp-audit-admin.png' });
        await page.locator('#logout-button').click();
        await page.waitForSelector('main .hero');
        await page.waitForFunction(() => {
            const canvas = document.querySelector('#stage canvas');
            return !canvas.getAnimations().length && getComputedStyle(canvas).transform === 'matrix(1, 0, 0, 1, 0, 0)';
        });
        assert.equal(await page.evaluate(() => window.auditCanvas === document.querySelector('#stage canvas')), true);
        assert.equal(documents, 1, 'Salir del admin tampoco recarga el documento');
        assert.equal(await page.locator('.modal:not(.hidden)').count(), 0);
        await page.screenshot({ path: '/tmp/mp-audit-home.png' });
        // Una entrada directa también prepara la escena para volver al inicio.
        role = 'admin';
        await page.goto(base + 'admin');
        await page.waitForFunction(() => document.querySelector('#stage.scene-ready canvas') && window.immersiveNavigate);
        await page.locator('#logout-button').click();
        await page.waitForSelector('main .hero');
        assert.equal(documents, 2);
        assert.deepEqual(errors, []);
        console.log('OK: ' + (process.argv.includes('--admin-only') ? '' : 'contacto repetido, footer de sesión, ') +
            'entrada/salida admin sin recarga, confirmación/cancelación/borrado, entrada directa y ausencia de errores JS.');
    } finally { clearTimeout(deadline); await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
