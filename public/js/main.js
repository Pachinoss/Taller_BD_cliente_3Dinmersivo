import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

const scene = new THREE.Scene();
scene.background = new THREE.Color(0x111111); // Fondo oscuro para inmersión

const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
const renderer = new THREE.WebGLRenderer({ antialias: true });
renderer.setSize(window.innerWidth, window.innerHeight);
document.body.appendChild(renderer.domElement);

camera.position.set(2, 2, 5);
const controls = new OrbitControls(camera, renderer.domElement);

// Iluminación
const light = new THREE.DirectionalLight(0xffffff, 1);
light.position.set(5, 5, 5);
scene.add(light);
scene.add(new THREE.AmbientLight(0x404040));

// Cargador de modelo
const loader = new GLTFLoader();
loader.load(
    '/models/3dcoche.glb', // <--- Asegúrate de poner el archivo convertido aquí
    (gltf) => {
        scene.add(gltf.scene);
    },
    (xhr) => console.log((xhr.loaded / xhr.total * 100) + '% cargado'),
    (error) => console.error('Error al cargar:', error)
);

function animate() {
    requestAnimationFrame(animate);
    controls.update();
    renderer.render(scene, camera);
}
animate();
