const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');
const php = process.env.TEST_PHP_PATH || 'php';
(async () => {
    const browser = await chromium.launch({ headless: true, ...(process.env.TEST_BROWSER_PATH ? { executablePath: process.env.TEST_BROWSER_PATH } : {}) });
    try {
        const page = await browser.newPage({ viewport: { width: 1280, height: 1000 }, reducedMotion: 'reduce' });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const fixtures = {};
        for (const action of ['vehicles', 'cita']) fixtures[action] = execFileSync(php, [path.join(__dirname, 'ui_fixture.php'), action, 'client'], { encoding: 'utf8' }).replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '');
        const diagnosis = JSON.parse(execFileSync(php, ['-r', 'require "app/models/DtcCatalog.php"; echo json_encode((new DtcCatalog())->lookup("P1450", ["marca"=>"Ford","modelo"=>"Focus"]));'], { cwd: root, encoding: 'utf8' }));
        await page.route('**/*', async route => {
            const url = new URL(route.request().url());
            const action = url.pathname.slice(1);
            if (url.origin !== 'http://fixture.test') return route.abort();
            if (fixtures[action]) return route.fulfill({ contentType: 'text/html', body: fixtures[action] });
            if (!/^\/Taller_BD_cliente\/(public\/css\/|img\/)/.test(url.pathname)) return route.abort();
            const file = path.resolve(root, '.' + url.pathname.replace('/Taller_BD_cliente', ''));
            return file.startsWith(root + path.sep) && fs.existsSync(file) ? route.fulfill({ path: file }) : route.abort();
        });
        await page.goto('http://fixture.test/vehicles');
        await page.evaluate(diagnosis => {
            document.body.classList.add('loaded');
            window.testDtcCalls = [];
            window.testArchiveCalls = 0;
            window.testVehicleActive = true;
            window.showToast = () => {};
            window.apiRequest = async (route, data, method) => {
                if (route === 'vehicles' && method === 'DELETE') {
                    window.testArchiveCalls++;
                    window.testVehicleActive = false;
                    return { status: 'success', message: 'Vehículo archivado. Sus citas e historial se conservan.' };
                }
                if (route === 'vehicles') return window.testVehicleActive ? [{ id: 7, marca: 'Ford', modelo: 'Focus', matricula: 'TEST', km_actual: 10, fotos_urls: [] }] : [];
                if (route === 'appointments') return [{ id:42, estado:'cancelada', servicio_nombre:'Mantenimiento', fecha_cita:'2020-01-02 10:00:00', marca:'Ford', modelo:'Focus', matricula:'TEST', vehiculo_archivado_en:window.testVehicleActive ? null : '2026-11-18 12:00:00' }];
                if (route.startsWith('vehicleCatalog')) return { items: [], stale: false };
                if (route.startsWith('dtc?')) { window.testDtcCalls.push(route); return diagnosis; }
                throw new Error('Ruta inesperada de prueba');
            };
        }, diagnosis);
        await page.addScriptTag({ type: 'module', content: fs.readFileSync(path.join(root, 'public/js/vehicles.js'), 'utf8') + '\ninitializeVehicles();' });
        await page.locator('#profile-photo-button').evaluate(element => { element.dataset.selected = '/public/uploads/vehicles/profile.jpg'; });
        await page.addScriptTag({ type: 'module', content: fs.readFileSync(path.join(root, 'public/js/profile.js'), 'utf8') + '\ninitializeProfile();' });
        await page.waitForFunction(() => document.querySelector('#dtc-vehicle').options.length === 2);
        assert.equal(await page.locator('#dtc-vehicle').inputValue(), '7');
        await page.locator('#dtc-panel > summary').click();
        await page.locator('#dtc-code').fill('P1450');
        await page.locator('#dtc-form button').click();
        await page.waitForSelector('#dtc-result:not([hidden])');
        const sent = new URLSearchParams((await page.evaluate(() => window.testDtcCalls))[0].split('?')[1]);
        assert.equal(sent.get('vehiculo_id'), '7');
        assert.equal(await page.locator('#dtc-vehicle-reference').isVisible(), true);
        assert.match(await page.locator('#dtc-vehicle-note').innerText(), /no está confirmada/);
        assert.match(await page.locator('#dtc-sources a').getAttribute('href'), /^https:\/\/static\.nhtsa\.gov/);
        await page.locator('#dtc-vehicle').selectOption('');
        assert.equal(await page.locator('#dtc-result').isVisible(), false, 'Cambiar vehículo oculta el resultado anterior');
        console.log('OK: selector OBD, vehículo enviado, referencia, límites y fuente visibles');
        await page.locator('#garage-panel').evaluate(element => { element.open = true; });
        await page.getByRole('button', { name: 'Archivar', exact: true }).click();
        assert.match(await page.locator('#dashboard-confirm-message').innerText(), /Sus citas y datos se conservarán/);
        await page.locator('#dashboard-confirm button[value="cancel"]').click();
        assert.equal(await page.evaluate(() => window.testArchiveCalls), 0, 'Cancelar no archiva nada');
        await page.getByRole('button', { name: 'Archivar', exact: true }).click();
        await page.locator('#dashboard-confirm-accept').click();
        await page.waitForFunction(() => document.getElementById('garage-count').textContent.startsWith('0 '));
        assert.equal(await page.evaluate(() => window.testArchiveCalls), 1);
        assert.match(await page.locator('#user-appointment-list').innerText(), /Vehículo archivado/);
        assert.equal(await page.locator('#profile-photo').getAttribute('src'), '/public/uploads/vehicles/profile.jpg', 'Archivar no borra la foto de perfil seleccionada');
        console.log('OK: confirmación de archivo, garaje actualizado e historial conservado en pantalla');
        await page.goto('http://fixture.test/cita');
        await page.evaluate(() => {
            document.body.classList.add('loaded');
            window.apiRequest = async route => route === 'vehicles' ? [{ id: 7, marca: 'Ford', modelo: 'Focus', matricula: 'TEST' }] : {};
        });
        await page.addScriptTag({ type: 'module', content: fs.readFileSync(path.join(root, 'public/js/booking-form.js'), 'utf8') + '\ninitializeBookingForm();' });
        await page.locator('[name="servicio"][value="mantenimiento"]').check();
        assert.equal(await page.locator('[value="mantenimiento"]').getAttribute('data-duration'), '105');
        await page.locator('[name="servicio"][value="frenos"]').check();
        assert.equal(await page.locator('[value="frenos"]').getAttribute('data-duration'), '15');
        await page.locator('[name="servicio"][value="diagnostico"]').check();
        assert.equal(await page.locator('[value="diagnostico"]').getAttribute('data-duration'), '30');
        assert.match(await page.locator('#summary-duration').innerText(), /2 h 30 min/);
        assert.deepEqual(errors, []);
        console.log('OK: cita muestra 105/15/30 minutos y suma 2 h 30 min');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
