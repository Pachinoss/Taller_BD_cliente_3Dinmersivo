// Vista real con clientes ficticios y transporte simulado; nunca envia correos.
const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');
(async () => {
    const browser = await chromium.launch({
        headless: true,
        ...(process.env.TEST_BROWSER_PATH ? { executablePath: process.env.TEST_BROWSER_PATH } : {})
    });
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 1000 }, reducedMotion: 'reduce' });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const html = execFileSync(process.env.TEST_PHP_PATH || 'php', [path.join(__dirname, 'ui_fixture.php'), 'admin', 'admin'], { encoding: 'utf8' })
            .replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '');
        await page.route('**/*', async route => {
            const url = new URL(route.request().url());
            if (url.origin !== 'http://fixture.test') return route.abort();
            if (url.pathname === '/admin') return route.fulfill({ contentType: 'text/html', body: html });
            if (!/^\/Taller_BD_cliente\/(public\/css\/|img\/)/.test(url.pathname)) return route.abort();
            const file = path.resolve(root, '.' + url.pathname.replace('/Taller_BD_cliente', ''));
            if (!file.startsWith(root + path.sep) || !fs.existsSync(file)) return route.abort();
            return route.fulfill({ path: file });
        });
        await page.goto('http://fixture.test/admin');
        await page.evaluate(() => {
            document.body.classList.add('loaded');
            window.testMailCalls = [];
            window.testMailFail = false;
            window.showToast = () => {};
            window.apiRequest = async (route, data, method) => {
                window.testMailCalls.push({ route, data, method });
                await new Promise(resolve => setTimeout(resolve, 100));
                if (window.testMailFail) throw new Error('No se pudo enviar el correo de prueba.');
                return { status: 'success', message: 'Correo enviado al cliente.' };
            };
        });
        const moduleSource = fs.readFileSync(path.join(root, 'public/js/admin.js'), 'utf8');
        await page.addScriptTag({ type: 'module', content: moduleSource + '\ninitializeAdminWorkshop();\ninitializeAdminWorkshop();' });
        await page.waitForSelector('#admin-vehicle-email-form[data-initialized="true"]', { state: 'attached' });
        const accordion = page.locator('#admin-email-accordion');
        assert.equal(await accordion.evaluate(element => element.open), false, 'El acordeón empieza cerrado');
        assert.equal(await accordion.evaluate(element => !!(document.querySelector('.admin-dtc-section').compareDocumentPosition(element) & Node.DOCUMENT_POSITION_FOLLOWING)), true, 'Los correos quedan debajo de DTC');
        await page.locator('.admin-email-summary').click();
        assert.equal(await accordion.evaluate(element => element.open), true, 'La cabecera abre el acordeón');
        await page.locator('.admin-email-summary').click();
        assert.equal(await accordion.evaluate(element => element.open), false, 'La cabecera cierra el acordeón');
        await page.locator('[data-email-vehicle="1"]').click();
        assert.equal(await accordion.evaluate(element => element.open), true, 'El acceso desde una cita abre el acordeón');
        assert.equal(await page.locator('#admin-email-vehicle').inputValue(), '1');
        assert.equal(await page.locator('#admin-email-recipient').inputValue(), 'test@example.test');
        assert.equal(await page.locator('#admin-email-recipient').getAttribute('readonly'), '');
        await page.locator('#admin-email-subject').fill('Listo para recoger');
        await page.locator('#admin-email-message').fill('Ya puedes recoger tu vehículo.');
        await page.locator('#admin-vehicle-email-form button[type="submit"]').click();
        await page.waitForFunction(() => document.getElementById('admin-email-status').textContent === 'Correo enviado al cliente.');
        assert.equal(await page.locator('#admin-email-message').inputValue(), '');
        const calls = await page.evaluate(() => window.testMailCalls);
        assert.equal(calls.length, 1, 'Inicializar dos veces no duplica el envio');
        assert.deepEqual(calls[0], { route: 'adminVehicleEmail', method: 'POST', data: { vehiculo_id: 1, asunto: 'Listo para recoger', mensaje: 'Ya puedes recoger tu vehículo.' } });
        console.log('OK: selector, destinatario, acceso desde cita y envio sin duplicados');
        await page.evaluate(() => { window.testMailFail = true; });
        await page.locator('#admin-email-message').fill('Este borrador debe conservarse.');
        await page.locator('#admin-vehicle-email-form button[type="submit"]').click();
        await page.waitForSelector('#admin-email-status.is-error');
        assert.equal(await page.locator('#admin-email-message').inputValue(), 'Este borrador debe conservarse.');
        assert.equal(await page.locator('#admin-vehicle-email-form button[type="submit"]').isEnabled(), true);
        console.log('OK: el fallo de correo conserva el borrador y permite reintentar');
        for (const width of [1440, 390]) {
            await page.setViewportSize({ width, height: 1000 });
            const overflow = await page.locator('.admin-email-section').evaluate(element => element.scrollWidth > element.clientWidth);
            assert.equal(overflow, false, 'El formulario cabe en pantalla de ' + width + ' px');
        }
        assert.deepEqual(errors, [], 'Sin errores JavaScript');
        console.log('OK: formulario adaptable a escritorio y movil; sin errores JavaScript');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
