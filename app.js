import * as THREE from 'three';
import TWEEN from 'three/addons/libs/tween.module.js';
import { TrackballControls } from 'three/addons/controls/TrackballControls.js';
import { CSS3DRenderer, CSS3DObject } from 'three/addons/renderers/CSS3DRenderer.js';

// Layout sizes required by the assignment
const TABLE_COLS = 20, TABLE_ROWS = 10;      // Table: 20 x 10
const GRID_X = 5, GRID_Y = 4, GRID_Z = 10;   // Grid: 5 x 4 x 10

let camera, scene, renderer, controls;
const objects = [];
const targets = { table: [], sphere: [], helix: [], grid: [] };

// ---------------------------------------------------------------
// Load the data from PHP
// ---------------------------------------------------------------
async function loadPeople() {
    const res = await fetch('data.php', { credentials: 'same-origin' });
    if (res.status === 401) {
        window.location.href = 'index.php';
        return [];
    }
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Could not load data');
    return data;
}

// ---------------------------------------------------------------
// Tile colour based on Net Worth
// ---------------------------------------------------------------
function worthClass(value) {
    if (value > 200000) return 'worth-green';
    if (value > 100000) return 'worth-orange';
    return 'worth-red';
}

// ---------------------------------------------------------------
// Build one tile (Image B)
// ---------------------------------------------------------------
function createTile(person) {
    const el = document.createElement('div');
    el.className = 'element ' + worthClass(person.netWorth);
    el.title = `${person.name}\nNet Worth: ${person.netWorthText}`;

    const country = document.createElement('div');
    country.className = 'country';
    country.textContent = person.country;
    el.appendChild(country);

    const age = document.createElement('div');
    age.className = 'age';
    age.textContent = person.age;
    el.appendChild(age);

    const img = document.createElement('img');
    img.className = 'photo';
    img.src = person.photo;
    img.alt = person.name;
    img.referrerPolicy = 'no-referrer';
    el.appendChild(img);

    const name = document.createElement('div');
    name.className = 'name';
    name.textContent = person.name;
    el.appendChild(name);

    const interest = document.createElement('div');
    interest.className = 'interest';
    interest.textContent = person.interest;
    el.appendChild(interest);

    return el;
}

// ---------------------------------------------------------------
// Scene setup
// ---------------------------------------------------------------
function init(people) {
    camera = new THREE.PerspectiveCamera(40, window.innerWidth / window.innerHeight, 1, 10000);
    camera.position.z = 3000;

    scene = new THREE.Scene();
    const N = people.length;

    // Tiles start at random positions and fly into place
    people.forEach((person) => {
        const object = new CSS3DObject(createTile(person));
        object.position.set(
            Math.random() * 4000 - 2000,
            Math.random() * 4000 - 2000,
            Math.random() * 4000 - 2000
        );
        scene.add(object);
        objects.push(object);
    });

    // ---- TABLE: 20 columns x 10 rows ----
    const cellW = 140, cellH = 180;
    for (let i = 0; i < N; i++) {
        const col = i % TABLE_COLS;
        const row = Math.floor(i / TABLE_COLS) % TABLE_ROWS;
        const target = new THREE.Object3D();
        target.position.x = (col - (TABLE_COLS - 1) / 2) * cellW;
        target.position.y = -(row - (TABLE_ROWS - 1) / 2) * cellH;
        targets.table.push(target);
    }

    // ---- SPHERE ----
    const vector = new THREE.Vector3();
    for (let i = 0; i < N; i++) {
        const phi = Math.acos(-1 + (2 * i) / N);
        const theta = Math.sqrt(N * Math.PI) * phi;
        const target = new THREE.Object3D();
        target.position.setFromSphericalCoords(800, phi, theta);
        vector.copy(target.position).multiplyScalar(2);
        target.lookAt(vector);
        targets.sphere.push(target);
    }

    // ---- DOUBLE HELIX ----
    // Even tiles go on strand A, odd tiles on strand B,
    // which is rotated 180° (Math.PI) so the two strands twist around each other.
    const perStrand = Math.ceil(N / 2);
    const angleStep = 0.35;   // rotation between tiles on a strand
    const heightStep = 16;    // vertical drop between tiles on a strand
    const radius = 900;
    for (let i = 0; i < N; i++) {
        const strand = i % 2;
        const k = Math.floor(i / 2);
        const theta = k * angleStep + strand * Math.PI + Math.PI;
        const y = -(k * heightStep) + (perStrand * heightStep) / 2;

        const target = new THREE.Object3D();
        target.position.setFromCylindricalCoords(radius, theta, y);
        vector.x = target.position.x * 2;
        vector.y = target.position.y;
        vector.z = target.position.z * 2;
        target.lookAt(vector);
        targets.helix.push(target);
    }

    // ---- GRID: 5 (x) x 4 (y) x 10 (z) ----
    const gapX = 300, gapY = 300, gapZ = 450;
    for (let i = 0; i < N; i++) {
        const x = i % GRID_X;
        const y = Math.floor(i / GRID_X) % GRID_Y;
        const z = Math.floor(i / (GRID_X * GRID_Y)) % GRID_Z;
        const target = new THREE.Object3D();
        target.position.x = (x - (GRID_X - 1) / 2) * gapX;
        target.position.y = -(y - (GRID_Y - 1) / 2) * gapY;
        target.position.z = -(z - (GRID_Z - 1) / 2) * gapZ;
        targets.grid.push(target);
    }

    // ---- Renderer + mouse controls ----
    renderer = new CSS3DRenderer();
    renderer.setSize(window.innerWidth, window.innerHeight);
    document.getElementById('container').appendChild(renderer.domElement);

    controls = new TrackballControls(camera, renderer.domElement);
    controls.minDistance = 500;
    controls.maxDistance = 6000;
    controls.addEventListener('change', render);

    // ---- Buttons ----
    ['table', 'sphere', 'helix', 'grid'].forEach((id) => {
        document.getElementById(id).addEventListener('click', () => {
            document.querySelectorAll('#menu button').forEach((b) => b.classList.remove('active'));
            document.getElementById(id).classList.add('active');
            transform(targets[id], 2000);
        });
    });

    transform(targets.table, 2000);
    window.addEventListener('resize', onWindowResize);
}

// ---------------------------------------------------------------
// Animate tiles to a layout
// ---------------------------------------------------------------
function transform(targetList, duration) {
    TWEEN.removeAll();

    for (let i = 0; i < objects.length; i++) {
        const object = objects[i];
        const target = targetList[i];

        new TWEEN.Tween(object.position)
            .to({ x: target.position.x, y: target.position.y, z: target.position.z },
                Math.random() * duration + duration)
            .easing(TWEEN.Easing.Exponential.InOut)
            .start();

        new TWEEN.Tween(object.rotation)
            .to({ x: target.rotation.x, y: target.rotation.y, z: target.rotation.z },
                Math.random() * duration + duration)
            .easing(TWEEN.Easing.Exponential.InOut)
            .start();
    }

    new TWEEN.Tween({}).to({}, duration * 2).onUpdate(render).start();
}

function onWindowResize() {
    camera.aspect = window.innerWidth / window.innerHeight;
    camera.updateProjectionMatrix();
    renderer.setSize(window.innerWidth, window.innerHeight);
    render();
}

function animate() {
    requestAnimationFrame(animate);
    TWEEN.update();
    controls.update();
}

function render() {
    renderer.render(scene, camera);
}

// ---------------------------------------------------------------
// Start
// ---------------------------------------------------------------
loadPeople()
    .then((people) => {
        if (!people.length) return;
        document.getElementById('loading').style.display = 'none';
        init(people);
        animate();
    })
    .catch((err) => {
        document.getElementById('loading').textContent = 'Error: ' + err.message;
    });