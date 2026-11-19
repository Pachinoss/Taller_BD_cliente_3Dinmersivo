/* Copyright (c) 2026 GermaX. Todos los derechos reservados.
Consulta COPYRIGHT.txt para el aviso de autoría del proyecto. */
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { initializeBookingForm } from './booking-form.js?v=agenda-archive-20261118';
import { initializeVehicles } from './vehicles.js?v=agenda-archive-20261118';
import { initializeProfile } from './profile.js?v=agenda-archive-20261118';
import { initializeContactForm } from './contact-form.js';
import { initializeAdminWorkshop } from './admin.js?v=vehicle-email-20261111';
import { initializePasswordReset } from './password-reset.js';

initializeBookingForm();
initializeProfile();
            initializeVehicles();
initializeContactForm();
initializeAdminWorkshop();
initializePasswordReset();

const base = window.APP_BASE_PATH || '/';
const route = url => {
    const path = new URL(url, location.href).pathname;
    if ([base, base + 'home', base + 'index.php', base.slice(0, -1)].includes(path)) return 'home';
    if ([base + 'register', base + 'register/'].includes(path)) return 'register';
    if ([base + 'cita', base + 'cita/'].includes(path)) return 'cita';
    if ([base + 'contacto', base + 'contacto/'].includes(path)) return 'contacto';
    if ([base + 'servicios', base + 'servicios/'].includes(path)) return 'servicios';
    if ([base + 'faq', base + 'faq/'].includes(path)) return 'faq';
    if ([base + 'vehicles', base + 'vehicles/'].includes(path)) return 'vehicles';
    if ([base + 'admin', base + 'admin/'].includes(path)) return 'admin';
    if ([base + 'recuperar', base + 'recuperar/'].includes(path)) return 'recuperar';
    if ([base + 'restablecer', base + 'restablecer/'].includes(path)) return 'restablecer';
    for (const legalPath of ['privacidad', 'cookies', 'proteccion-datos', 'terminos', 'reembolsos', 'aviso-legal']) {
        if ([base + legalPath, base + legalPath + '/'].includes(path)) return legalPath;
    }
    return null;
};
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
const host = document.getElementById('stage');
let renderer;
try { renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true }); }
catch (error) { window.finishSceneLoading?.(); }
if (renderer) initializeScene();

function initializeScene() {
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(42, innerWidth / innerHeight, .1, 100);
    const homePosition = new THREE.Vector3(0, 2.4, 8.5);
    const homeLook = new THREE.Vector3(0, 1, 0);
    const look = homeLook.clone();
    camera.position.copy(homePosition);
    renderer.setPixelRatio(Math.min(devicePixelRatio, 1.5));
    renderer.setSize(innerWidth, innerHeight);
    host.appendChild(renderer.domElement);
    scene.add(new THREE.HemisphereLight(0xffffff, 0x444444, 2.5));
    const keyLight = new THREE.DirectionalLight(0xffffff, 2);
    keyLight.position.set(3, 6, 5);
    scene.add(keyLight);
    const car = new THREE.Group();
    car.rotation.y = -Math.PI / 2;
    const elevator = new THREE.Group();
    elevator.add(car);
    scene.add(elevator);
    // Plataforma giratoria de taller, unida al mismo grupo que el vehículo.
    const lift = new THREE.Group();
    const liftMaterial = new THREE.MeshStandardMaterial({ color: 0x26292d, metalness: .78, roughness: .3 });
    const steelMaterial = new THREE.MeshStandardMaterial({ color: 0x92979c, metalness: .88, roughness: .24 });
    const rubberMaterial = new THREE.MeshStandardMaterial({ color: 0x151719, metalness: .12, roughness: .86 });
    const safetyMaterial = new THREE.MeshStandardMaterial({ color: 0xe3262e, metalness: .28, roughness: .42, emissive: 0x330507 });
    const circularPart = (radius, height, material, y, segments = 96) => {
        const mesh = new THREE.Mesh(new THREE.CylinderGeometry(radius, radius, height, segments), material);
        mesh.position.y = y;
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        lift.add(mesh);
        return mesh;
    };
    // Disco de giro con faldón metálico y superficie de agarre.
    circularPart(4.65, .24, liftMaterial, -.145);
    circularPart(4.68, .055, steelMaterial, -.29);
    circularPart(4.48, .025, rubberMaterial, -.0125);
    const turntableTop = new THREE.Mesh(new THREE.CircleGeometry(4.48, 96), rubberMaterial);
    turntableTop.rotation.x = -Math.PI / 2;
    turntableTop.position.y = .001;
    turntableTop.receiveShadow = true;
    lift.add(turntableTop);
    // Aros concéntricos de guía y líneas radiales antideslizantes.
    [4.35, 4.43].forEach((radius, index) => {
        const ring = new THREE.Mesh(new THREE.TorusGeometry(radius, index ? .018 : .035, 8, 96), index ? steelMaterial : safetyMaterial);
        ring.rotation.x = Math.PI / 2;
        ring.position.y = .015;
        lift.add(ring);
    });
    for (let i = 0; i < 24; i++) {
        const angle = i * Math.PI / 12;
        const mark = new THREE.Mesh(new THREE.BoxGeometry(.035, .018, .32), i % 3 === 0 ? safetyMaterial : steelMaterial);
        mark.position.set(Math.sin(angle) * 4.1, .011, Math.cos(angle) * 4.1);
        mark.rotation.y = angle;
        lift.add(mark);
    }
    // Columna robusta prolongada bajo el encuadre, con camisa y collar hidráulico.
    circularPart(1.38, 24, liftMaterial, -12.35, 64);
    circularPart(1.22, 1.8, steelMaterial, -1.2, 64);
    circularPart(1.65, .22, steelMaterial, -.43, 64);
    circularPart(1.52, .18, liftMaterial, -2.08, 64);
    // La marca roja identifica el plato giratorio con la estética del taller.
    const indexMarker = new THREE.Mesh(new THREE.BoxGeometry(.12, .025, .44), safetyMaterial);
    indexMarker.position.set(0, .016, 4.15);
    lift.add(indexMarker);
    car.add(lift);
    let currentRoute = route(location.href);
    // Luz de relleno exclusiva de Servicios, con entrada y salida progresivas.
    const serviceFill = new THREE.PointLight(0xeaf3ff, currentRoute === 'servicios' ? 55 : 0, 10, 2);
    car.add(serviceFill);
    let serviceLightTarget = currentRoute === 'servicios' ? 55 : 0;
    const isLegal = value => ['faq', 'privacidad', 'cookies', 'proteccion-datos', 'terminos', 'reembolsos', 'aviso-legal'].includes(value);
    const isLiftedOut = value => value === 'recuperar' || value === 'restablecer' || isLegal(value);
    if (isLiftedOut(currentRoute)) elevator.position.y = -30;
    host.classList.toggle('legal-stage', isLegal(currentRoute));
    let flight = null;
    let busy = false;
    let loaded = false;
    let manualRotation = car.rotation.y;
    let wheel;
    let frontWheel;
    let headlight;
    let steeringWheel;
    let hood;
    let hoodPivot;
    let hoodCenter;
    let hoodAngle = 0;
    let hoodOpenAngle = 0;
    let hoodOpen = false;
    let hoodManuallyControlled = false;
    let hoodMotion = null;
    let engineInsert;
    let loginReturn = null;
    let sideAxis = 'x';
    let queuedHistory = null;
    let homeRotation = car.rotation.y;
    let modelReady;
    const ready = new Promise(resolve => { modelReady = resolve; });
    new GLTFLoader().load(base + 'public/models/audi.glb', gltf => {
        const model = gltf.scene;
        const box = new THREE.Box3().setFromObject(model);
        const size = box.getSize(new THREE.Vector3());
        sideAxis = size.x < size.z ? 'x' : 'z';
        const scale = 8 / Math.max(size.x, size.y, size.z);
        model.scale.setScalar(scale);
        model.position.copy(box.getCenter(new THREE.Vector3()).multiplyScalar(-scale));
        model.position.y += size.y * scale / 2;
        car.add(model);
        car.updateMatrixWorld(true);
        // Encuadrar una rueda real del modelo, no una coordenada estimada.
        const wheels = [];
        const hoodParts = [];
        model.traverse(object => {
            if (object.isMesh && /INT_STEERING_WHEEL_mm_sw/i.test(object.name)) steeringWheel = object;
            if (object.isMesh && /LOD_A_HOOD_/i.test(object.name)) hoodParts.push(object);
            if (object.isMesh && /HOOD_mm_ext/i.test(object.name)) hood = object;
            if (object.isMesh && /WHEEL_REAR/i.test(object.name)) wheels.push(object);
            if (object.isMesh && /HEADLIGHT_LENS_RIGHT_mm_windows/i.test(object.name)) headlight = object;
        });
        wheels.sort((a, b) => new THREE.Box3().setFromObject(b).getCenter(new THREE.Vector3()).z - new THREE.Box3().setFromObject(a).getCenter(new THREE.Vector3()).z);
        wheel = wheels[0] || model;
        const rearSide = car.worldToLocal(new THREE.Box3().setFromObject(wheel).getCenter(new THREE.Vector3()))[sideAxis];
        const fronts = [];
        model.traverse(object => {
            if (object.isMesh && /LOD_A_WHEEL_mm/i.test(object.name) && !/STEERING/i.test(object.name)) fronts.push(object);
        });
        // La rueda delantera del lado opuesto a la trasera mostrada en registro.
        frontWheel = fronts.find(object => {
            const center = car.worldToLocal(new THREE.Box3().setFromObject(object).getCenter(new THREE.Vector3()));
            return Math.sign(center[sideAxis]) !== Math.sign(rearSide);
        }) || fronts[0] || wheel;
        if (headlight) {
            const lightCenter = car.worldToLocal(new THREE.Box3().setFromObject(headlight).getCenter(new THREE.Vector3()));
            const lengthAxis = sideAxis === 'x' ? 'z' : 'x';
            serviceFill.position.copy(lightCenter);
            serviceFill.position[sideAxis] += (Math.sign(lightCenter[sideAxis]) || 1) * 2.4;
            serviceFill.position[lengthAxis] += (Math.sign(lightCenter[lengthAxis]) || 1) * 1.2;
            serviceFill.position.y += 2.5;
        }
        loaded = true;
        hood ||= model;
        if (hoodParts.length) {
            const bounds = new THREE.Box3();
            const inverse = car.matrixWorld.clone().invert();
            hoodParts.forEach(part => {
                part.geometry.computeBoundingBox();
                const box = part.geometry.boundingBox;
                const matrix = inverse.clone().multiply(part.matrixWorld);
                for (const x of [box.min.x, box.max.x]) for (const y of [box.min.y, box.max.y]) for (const z of [box.min.z, box.max.z]) {
                    bounds.expandByPoint(new THREE.Vector3(x, y, z).applyMatrix4(matrix));
                }
            });
            hoodCenter = bounds.getCenter(new THREE.Vector3());
            const lengthAxis = sideAxis === 'x' ? 'z' : 'x';
            const frontSign = Math.sign(hoodCenter[lengthAxis]) || 1;
            hoodPivot = new THREE.Group();
            hoodPivot.position.copy(hoodCenter);
            hoodPivot.position[lengthAxis] = frontSign < 0 ? bounds.max[lengthAxis] : bounds.min[lengthAxis];
            hoodPivot.position.y = bounds.max.y;
            car.add(hoodPivot);
            car.updateMatrixWorld(true);
            hoodParts.forEach(part => hoodPivot.attach(part));
            hoodOpenAngle = (sideAxis === 'z' ? frontSign : -frontSign) * THREE.MathUtils.degToRad(65);
            // Imagen cenital ficticia bajo el capó, fija al coche y no a la bisagra.
            new THREE.TextureLoader().load(base + 'public/img/engine-bay-v2.png', texture => {
                texture.colorSpace = THREE.SRGBColorSpace;
                texture.anisotropy = Math.min(4, renderer.capabilities.getMaxAnisotropy());
                const width = (bounds.max[sideAxis] - bounds.min[sideAxis]) * .88;
                const depth = (bounds.max[lengthAxis] - bounds.min[lengthAxis]) * .82;
                // Contorno recortado dentro de la silueta de la imagen; excluye el fondo.
                const outline = [[-.25, .46], [.25, .46], [.36, .43], [.40, .40], [.46, .30], [.475, .23],
                [.475, -.06], [.43, -.20], [.40, -.32], [.34, -.40], [.25, -.455],
                [-.25, -.455], [-.34, -.40], [-.40, -.32], [-.43, -.20], [-.475, -.06],
                [-.475, .23], [-.46, .30], [-.40, .40], [-.36, .43]];
                const shape = new THREE.Shape(outline.map(([x, y]) => new THREE.Vector2(x * width, y * depth)));
                const geometry = new THREE.ShapeGeometry(shape);
                const positions = geometry.attributes.position;
                const uv = geometry.attributes.uv;
                for (let i = 0; i < positions.count; i++) {
                    uv.setXY(i, positions.getX(i) / width + .5, positions.getY(i) / depth + .5);
                }
                // Más luminosidad y reflejo suave, conservando la iluminación de la escena.
                const material = new THREE.MeshStandardMaterial({
                    map: texture,
                    roughness: .199,
                    metalness: .925, color: 0xe0e0e0, emissive: 0xffffff, emissiveMap: texture,
                    emissiveIntensity: .18, side: THREE.DoubleSide
                });
                const engineSurface = new THREE.Mesh(geometry, material);
                engineSurface.position.z = .025;
                // Reborde y paredes de la cavidad: aportan profundidad y ocultan el corte.
                const lining = new THREE.Mesh(new THREE.ExtrudeGeometry(shape, {
                    depth: .12, bevelEnabled: true, bevelSegments: 2, steps: 1,
                    bevelSize: .028, bevelThickness: .012
                }), new THREE.MeshStandardMaterial({ color: 0x101114, roughness: .92 }));
                lining.position.z = -.12;
                engineInsert = new THREE.Group();
                engineInsert.add(lining, engineSurface);
                engineInsert.rotation.x = -Math.PI / 2;
                engineInsert.rotation.z = sideAxis === 'z' ? (frontSign < 0 ? Math.PI / 2 : -Math.PI / 9) : (frontSign < 0 ? Math.PI : 0);
                engineInsert.position.copy(hoodCenter);
                engineInsert.position.y = bounds.max.y - .055;
                engineInsert.position[lengthAxis] += frontSign * .08;
                engineInsert.visible = false;
                car.add(engineInsert);
                if (currentRoute === 'cita' && !hoodManuallyControlled && !loginReturn && !document.body.classList.contains('login-open')) setHood(true);
            }, undefined, error => console.warn('No se pudo cargar la textura del motor', error));
            updateHoodButton();
        }
        if (['register', 'cita', 'contacto', 'vehicles', 'servicios'].includes(currentRoute)) {
            const target = currentRoute === 'vehicles' ? dashboardPose() : currentRoute === 'contacto' ? rearPose() : currentRoute === 'cita' ? hoodPose() : currentRoute === 'servicios' ? headlightPose() : registrationPose();
            camera.position.copy(target.position);
            look.copy(target.look);
        }
        // Preparar el primer fotograma antes de descubrir la escena.
        camera.lookAt(look);
        if (currentRoute !== 'admin') renderer.render(scene, camera);
        host.classList.add('scene-ready');
        window.finishSceneLoading?.();
        modelReady(true);
    }, undefined, error => {
        console.error('No se pudo cargar el coche', error);
        window.finishSceneLoading?.();
        modelReady(false);
    });
    function dashboardPose() {
        car.updateMatrixWorld(true);
        const lengthAxis = sideAxis === 'x' ? 'z' : 'x';
        const frontSign = Math.sign(hoodCenter?.[lengthAxis]) || 1;
        const target = steeringWheel
            ? car.worldToLocal(new THREE.Box3().setFromObject(steeringWheel).getCenter(new THREE.Vector3()))
            : new THREE.Vector3(0, 1.4, 0);
        target[sideAxis] *= .35;
        const position = target.clone();
        position[lengthAxis] -= frontSign * 1.45;
        position.y += .55;
        target[lengthAxis] += frontSign * .3;
        return { position: car.localToWorld(position), look: car.localToWorld(target) };
    }
    function rearPose() {
        car.updateMatrixWorld(true);
        const lengthAxis = sideAxis === 'x' ? 'z' : 'x';
        const rearSign = -(Math.sign(hoodCenter?.[lengthAxis]) || 1);
        const outward = new THREE.Vector3();
        outward[lengthAxis] = rearSign;
        outward.applyQuaternion(car.quaternion);
        const center = car.localToWorld(new THREE.Vector3(0, 1, 0));
        const position = center.clone().addScaledVector(outward, 9);
        position.y += 2;
        const right = new THREE.Vector3().crossVectors(new THREE.Vector3(0, 1, 0), outward).normalize();
        const target = center.clone().addScaledVector(right, innerWidth > 800 ? 2.2 : 0);
        return { position, look: target };
    }
    function hoodPose() {
        car.updateMatrixWorld(true);
        const center = hoodCenter ? car.localToWorld(hoodCenter.clone()) : new THREE.Box3().setFromObject(hood).getCenter(new THREE.Vector3());
        const localCenter = car.worldToLocal(center.clone());
        const lengthAxis = sideAxis === 'x' ? 'z' : 'x';
        const forward = new THREE.Vector3();
        forward[lengthAxis] = Math.sign(localCenter[lengthAxis]) || 1;
        forward.applyQuaternion(car.quaternion);
        const position = center.clone().addScaledVector(forward, 3.6);
        position.y += 4.8;
        return { position, look: center };
    }
    function registrationPose(selectedWheel = wheel) {
        car.updateMatrixWorld(true);
        const box = new THREE.Box3().setFromObject(selectedWheel);
        const center = box.getCenter(new THREE.Vector3());
        const localCenter = car.worldToLocal(center.clone());
        const outward = new THREE.Vector3();
        outward[sideAxis] = Math.sign(localCenter[sideAxis]) || 1;
        outward.applyQuaternion(car.quaternion);
        const position = center.clone().addScaledVector(outward, 3.6);
        position.y += .5;
        const right = new THREE.Vector3().crossVectors(new THREE.Vector3(0, 1, 0), outward).normalize();
        const target = center.clone().addScaledVector(right, innerWidth > 800 ? -.65 : 0);
        return { position, look: target };
    }
    function headlightPose() {
        // Vista de Servicios: outward/forward controlan el giro y la distancia;
        // position.y y target.y controlan la altura y la inclinación vertical.
        car.updateMatrixWorld(true);
        const center = new THREE.Box3().setFromObject(headlight || frontWheel || hood).getCenter(new THREE.Vector3());
        const localCenter = car.worldToLocal(center.clone());
        const lengthAxis = sideAxis === 'x' ? 'z' : 'x';
        const outward = new THREE.Vector3();
        outward[sideAxis] = Math.sign(localCenter[sideAxis]) || 1;
        outward.applyQuaternion(car.quaternion);
        const forward = new THREE.Vector3();
        forward[lengthAxis] = Math.sign(localCenter[lengthAxis]) || 1;
        forward.applyQuaternion(car.quaternion);
        const position = center.clone().addScaledVector(outward, 5.9).addScaledVector(forward, 3.1);
        position.y += 1.25;
        const target = center.clone().addScaledVector(outward, 1.2).addScaledVector(forward, -.9);
        target.y -= .45;
        return { position, look: target };
    }
    function moveCamera(target, rotation, orbit = false) {
        return new Promise(resolve => {
            const angleFrom = Math.atan2(camera.position.z, camera.position.x);
            const angleTo = Math.atan2(target.position.z, target.position.x);
            const angleDelta = Math.atan2(Math.sin(angleTo - angleFrom), Math.cos(angleTo - angleFrom));
            flight = {
                from: camera.position.clone(), to: target.position, lookFrom: look.clone(), lookTo: target.look,
                orbit, angleFrom, angleDelta,
                rotationFrom: car.rotation.y, rotationTo: rotation, start: performance.now(), duration: reducedMotion.matches ? 0 : (orbit ? 2100 : 1650), resolve
            };

        });
    }
    let previousTime = performance.now();
    function updateHoodButton() {
        const button = document.getElementById('hood-toggle');
        if (!button) return;
        button.disabled = !hoodPivot;
        button.textContent = hoodOpen ? 'Cerrar capó' : 'Abrir capó';
        button.setAttribute('aria-pressed', String(hoodOpen));
    }
    function setHood(open) {
        if (!hoodPivot) return;
        hoodOpen = open;
        hoodMotion = { from: hoodAngle, to: open ? hoodOpenAngle : 0, start: performance.now(), duration: reducedMotion.matches ? 0 : 1200 };
        updateHoodButton();
    }
    function waitForHoodMotion() {
        return new Promise(resolve => {
            const check = () => hoodMotion ? requestAnimationFrame(check) : resolve();
            check();
        });
    }
    async function closeAppointmentHood() {
        if (currentRoute !== 'cita') return;
        hoodManuallyControlled = true;
        if (!hoodPivot) return;
        if (hoodOpen || hoodMotion || Math.abs(hoodAngle) > 0) {
            setHood(false);
            await waitForHoodMotion();
        }
        hoodAngle = 0;
        hoodPivot.rotation[sideAxis] = 0;
        if (engineInsert) engineInsert.visible = false;
    }
    document.addEventListener('click', event => {
        if (event.target.closest('#hood-toggle') && currentRoute === 'cita' && !busy) {
            hoodManuallyControlled = true;
            setHood(!hoodOpen);
        }
    });
    function animate(time) {
        requestAnimationFrame(animate);
        const dt = Math.min((time - previousTime) / 1000, .1);
        previousTime = time;
        serviceFill.intensity += (serviceLightTarget - serviceFill.intensity) * (1 - Math.exp(-3 * dt));
        if (engineInsert) {
            // Evita que el plano del motor atraviese y parpadee sobre el capó
            // durante los últimos grados del cierre.
            const visibilityAngle = hoodOpen ? .22 : .38;
            engineInsert.visible = Math.abs(hoodAngle) > visibilityAngle;
        }
        if (hoodMotion) {
            const t = hoodMotion.duration ? Math.min((time - hoodMotion.start) / hoodMotion.duration, 1) : 1;
            const eased = t * t * (3 - 2 * t);
            hoodAngle = THREE.MathUtils.lerp(hoodMotion.from, hoodMotion.to, eased);
            hoodPivot.rotation[sideAxis] = hoodAngle;
            if (t === 1) hoodMotion = null;
        }
        if (flight) {
            const t = flight.duration ? Math.min((time - flight.start) / flight.duration, 1) : 1;
            const eased = t * t * t * (t * (6 * t - 15) + 10);
            camera.position.lerpVectors(flight.from, flight.to, eased);
            if (flight.orbit) {
                const radiusFrom = Math.hypot(flight.from.x, flight.from.z);
                const radiusTo = Math.hypot(flight.to.x, flight.to.z);
                const radius = THREE.MathUtils.lerp(radiusFrom, radiusTo, eased) + Math.sin(Math.PI * eased) * 3;
                const angle = flight.angleFrom + flight.angleDelta * eased;
                camera.position.x = Math.cos(angle) * radius;
                camera.position.z = Math.sin(angle) * radius;
                camera.position.y += Math.sin(Math.PI * eased) * .8;
            }
            look.lerpVectors(flight.lookFrom, flight.lookTo, eased);
            car.rotation.y = THREE.MathUtils.lerp(flight.rotationFrom, flight.rotationTo, eased);

            if (t === 1) { const resolve = flight.resolve; flight = null; resolve(); }
        } else if (currentRoute === 'home' && !busy && !loginReturn && !reducedMotion.matches) {
            const height = document.documentElement.scrollHeight - innerHeight;
            const scroll = height > 0 ? scrollY / height : 0;
            car.rotation.y += (manualRotation + scroll * Math.PI * 2 - car.rotation.y) * (1 - Math.exp(-4 * dt));
        }
        camera.lookAt(look);
        if (currentRoute !== 'admin') renderer.render(scene, camera);
    }
    requestAnimationFrame(animate);
    let dragX = null;
    window.addEventListener('pointerdown', event => {
        if (currentRoute === 'home' && !busy && !loginReturn && !event.target.closest('a, button, input, select, .modal')) dragX = event.clientX;
    });
    window.addEventListener('pointermove', event => {
        if (dragX === null || busy || currentRoute !== 'home') return;
        manualRotation += (event.clientX - dragX) * .008;
        dragX = event.clientX;
    });
    ['pointerup', 'pointercancel', 'blur'].forEach(event => window.addEventListener(event, () => { dragX = null; }));
    window.addEventListener('resize', () => {
        camera.aspect = innerWidth / innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(innerWidth, innerHeight);
    });
    window.addEventListener('pageshow', () => {
        document.body.classList.remove('scene-travelling');
        if (loaded) document.querySelector('.loader')?.classList.add('hide');
    });
    async function moveLift(entering) {
        const start = entering ? -30 : 0;
        const end = entering ? 0 : -30;
        elevator.position.y = start;
        if (!reducedMotion.matches) {
            const started = performance.now();
            await new Promise(resolve => {
                const frame = now => {
                    const t = Math.min((now - started) / 1150, 1);
                    const eased = t * t * (3 - 2 * t);
                    elevator.position.y = THREE.MathUtils.lerp(start, end, eased);
                    if (t < 1) requestAnimationFrame(frame); else resolve();
                };
                requestAnimationFrame(frame);
            });
        } else elevator.position.y = end;
    }
    async function visit(url, fromHistory = false, replaceHistory = false) {
        const destination = route(url);
        if (!destination || new URL(url, location.href).origin !== location.origin) return false;
        if (destination === currentRoute && !replaceHistory) return false;
        if (busy) return true;
        busy = true;
        const abort = new AbortController();
        let timeout;
        const deadline = new Promise((_, reject) => {
            timeout = setTimeout(() => { abort.abort(); reject(new Error('Tiempo de carga agotado')); }, 12000);
        });
        try {
            // La vista PHP se prepara mientras la escena actual sigue visible.
            const [page, available] = await Promise.race([Promise.all([
                fetch(url, { signal: abort.signal }).then(async response => ({ response, text: await response.text() })), ready
            ]), deadline]);
            const response = page.response;
            if (!response.ok || !available) return false;
            const html = new DOMParser().parseFromString(page.text, 'text/html');
            if (route(response.url) !== destination) return false;
            const newContent = html.querySelector('main, .auth-page-container');
            const newHeader = html.querySelector('header');
            const oldContent = document.querySelector('main, .auth-page-container');
            const newFooter = html.querySelector('.site-footer');
            const newWorkshop = html.querySelector('.admin-workshop');
            if (!newContent || !newHeader || !newFooter || !oldContent || (destination === 'admin' && !newWorkshop)) return false;
            const leavingAdmin = currentRoute === 'admin';
            const enteringLiftedOut = isLiftedOut(destination) && !isLiftedOut(currentRoute);
            const leavingLiftedOut = isLiftedOut(currentRoute) && !isLiftedOut(destination);
            serviceLightTarget = destination === 'servicios' ? 55 : 0;
            document.body.classList.add('scene-travelling');
            document.body.classList.remove('login-scene', 'login-open');
            loginReturn = null;
            document.querySelectorAll('.modal').forEach(modal => modal.classList.add('hidden'));
            document.querySelector('.loader')?.remove();
            if (currentRoute === 'home') homeRotation = car.rotation.y;
            if (destination !== 'cita') await closeAppointmentHood();
            // El fondo legal es opaco: dejarlo desvanecerse antes de subir el vehículo.
            if (isLegal(currentRoute)) await new Promise(resolve => setTimeout(resolve, reducedMotion.matches ? 0 : 620));
            if (leavingAdmin || leavingLiftedOut) { elevator.position.y = 0; elevator.updateMatrixWorld(true); }
            const pose = destination === 'vehicles' ? dashboardPose() : destination === 'contacto' ? rearPose() : destination === 'register' ? registrationPose() : destination === 'cita' ? hoodPose() : destination === 'servicios' ? headlightPose() : { position: homePosition, look: homeLook };
            if (leavingLiftedOut) elevator.position.y = -30;
            if (isLegal(currentRoute) && !isLegal(destination)) host.classList.remove('legal-stage');
            if (destination === 'admin') {
                document.body.classList.add('workshop-entering');
                if (!isLiftedOut(currentRoute)) {
                    await moveCamera({ position: homePosition, look: homeLook }, car.rotation.y);
                    await moveLift(false);
                }
                host.appendChild(newWorkshop);
                document.body.classList.add('admin-workshop-page');
            } else if (leavingAdmin) {
                await window.closeAdminWorkshop?.();
                elevator.position.y = -30;
                camera.position.copy(pose.position);
                look.copy(pose.look);
                if (destination === 'home') car.rotation.y = homeRotation;
                camera.lookAt(look);
                renderer.render(scene, camera);
                host.querySelector('.admin-workshop')?.remove();
                document.body.classList.remove('admin-workshop-page', 'admin-workshop-closing');
            } else if (enteringLiftedOut) {
                await moveCamera({ position: homePosition, look: homeLook }, car.rotation.y);
                await moveLift(false);
            } else if (leavingLiftedOut) {
                camera.position.copy(pose.position);
                look.copy(pose.look);
                if (destination === 'home') car.rotation.y = homeRotation;
                camera.lookAt(look);
                await moveLift(true);
            } else if (isLiftedOut(destination) && isLiftedOut(currentRoute)) {
                // Entre documentos legales o recuperación, el coche permanece bajo la plataforma.
            } else {
                await moveCamera(pose, destination === 'home' ? homeRotation : car.rotation.y, ['cita', 'contacto', 'servicios'].includes(destination) || ['cita', 'contacto', 'servicios'].includes(currentRoute));
            }
            oldContent.replaceWith(newContent);
            host.classList.toggle('legal-stage', isLegal(destination));
            document.querySelector('header').replaceWith(newHeader);
            document.querySelector('.site-footer').replaceWith(newFooter);
            document.title = html.title;
            for (const selector of ['meta[name="description"]', 'meta[name="robots"]', 'link[rel="canonical"]', 'meta[property^="og:"]', 'script[type="application/ld+json"]']) {
                document.head.querySelectorAll(selector).forEach(node => node.remove());
                html.head.querySelectorAll(selector).forEach(node => document.head.appendChild(node.cloneNode(true)));
            }
            document.querySelector('meta[name="csrf-token"]').content = html.querySelector('meta[name="csrf-token"]').content;
            for (const name of ['session-expires', 'session-role']) {
                document.querySelector(`meta[name="${name}"]`).content = html.querySelector(`meta[name="${name}"]`).content;
            }
            window.syncSessionExpiry?.();
            currentRoute = destination;
            hoodManuallyControlled = false;
            initializeBookingForm();
            initializeProfile();
            initializeVehicles();
            initializeContactForm();
            initializeAdminWorkshop();
            initializePasswordReset();
            updateHoodButton();
            if (destination === 'cita' && engineInsert) setHood(true);
            if (destination === 'home') manualRotation = homeRotation;
            if (!fromHistory && !queuedHistory) history[replaceHistory ? 'replaceState' : 'pushState'](null, '', url);
            window.scrollTo({ top: 0, behavior: 'instant' });
            newContent.getBoundingClientRect();
            await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            document.body.classList.remove('scene-travelling');
            document.body.classList.remove('workshop-entering');
            if (leavingAdmin && !isLiftedOut(destination)) await moveLift(true);
            const heading = newContent.querySelector('h1');
            heading?.setAttribute('tabindex', '-1');
            heading?.focus({ preventScroll: true });
            const hash = new URL(url, location.href).hash;
            if (hash) document.getElementById(decodeURIComponent(hash.slice(1)))?.scrollIntoView();
            return true;
        } finally {
            clearTimeout(timeout);
            busy = false;
            serviceLightTarget = currentRoute === 'servicios' ? 55 : 0;
            document.body.classList.remove('scene-travelling');
            document.body.classList.remove('workshop-entering');
            if (queuedHistory) {
                const next = queuedHistory;
                queuedHistory = null;
                visit(next, true).catch(() => location.reload());
            }
        }
    }
    window.immersiveNavigate = visit;
    window.dismissLoginScene = () => {
        loginReturn = null;
        document.body.classList.remove('login-scene');
    };
    window.preparePageExit = async () => {
        if (currentRoute !== 'cita') return;
        document.body.classList.add('scene-travelling');
        await closeAppointmentHood();
    };
    window.prepareLoginScene = async () => {
        if (currentRoute === 'cita') hoodManuallyControlled = true;
        if (!loaded && !await ready) return;
        if (busy || loginReturn) return;
        busy = true;
        loginReturn = { position: camera.position.clone(), look: look.clone(), rotation: car.rotation.y };
        document.body.classList.add('scene-travelling');
        try {
            await closeAppointmentHood();
            await moveCamera(registrationPose(frontWheel), car.rotation.y, true);
            document.body.classList.add('login-scene');
        } finally {
            busy = false;
            document.body.classList.remove('scene-travelling');
        }
    };
    window.restoreLoginScene = async () => {
        if (!loginReturn || busy) return;
        busy = true;
        const target = loginReturn;
        document.body.classList.add('scene-travelling');
        document.body.classList.remove('login-scene');
        try { await moveCamera(target, target.rotation, true); }
        finally {
            loginReturn = null;
            busy = false;
            document.body.classList.remove('scene-travelling');
        }
    };
    window.addEventListener('popstate', async () => {
        if (busy) { queuedHistory = location.href; return; }
        if (route(location.href) === currentRoute) return;
        try { if (await visit(location.href, true)) return; } catch { }
        location.reload();
    });
}
